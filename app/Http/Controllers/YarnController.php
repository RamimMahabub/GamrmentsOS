<?php

namespace App\Http\Controllers;

use App\Http\Requests\StockRequest;
use App\Http\Requests\YarnRequest;
use App\Models\DyeingJob;
use App\Models\KnittingJob;
use App\Models\Setting;
use App\Models\Yarn;
use App\Modules\Yarn\StockLedger;
use App\Modules\Yarn\UnitConverter;
use App\Modules\Yarn\YarnService;
use App\Support\Decimal;
use App\Support\JobTotals;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class YarnController extends Controller
{
    public function index(Request $request): View
    {
        $sort = in_array($request->sort, ['name', 'yarn_type', 'country_of_origin', 'price_per_kg'], true) ? $request->sort : 'name';
        $yarns = Yarn::withSum('movements as available_kg', 'quantity_kg')->when($request->q, fn ($query) => $query->where(function ($query) use ($request): void {
            $query->where('name', 'like', '%'.$request->q.'%')->orWhere('yarn_type', 'like', '%'.$request->q.'%')->orWhere('country_of_origin', 'like', '%'.$request->q.'%');
        }))->orderBy($sort, $request->direction === 'desc' ? 'desc' : 'asc')->paginate(25)->withQueryString();

        $allYarns = Yarn::withSum('movements as available_kg', 'quantity_kg')->get();
        $totalKg = '0';
        $totalValuation = '0';
        $totalBags = '0';
        $lowStockCount = 0;
        $inStockCount = 0;

        foreach ($allYarns as $y) {
            $avail = (string) ($y->available_kg ?? '0');
            $totalKg = (string) Decimal::of($totalKg)->plus($avail);

            // Valuation = available_kg * price_per_kg
            $val = Decimal::of($avail)->multipliedBy($y->price_per_kg ?? '0');
            $totalValuation = (string) Decimal::of($totalValuation)->plus($val);

            // Bags
            $bags = UnitConverter::bags($avail, $y->bag_size_kg);
            $totalBags = (string) Decimal::of($totalBags)->plus($bags);

            if (Decimal::of($avail)->isZero() || Decimal::of($avail)->isNegative()) {
                $lowStockCount++;
            } elseif (Decimal::of($avail)->isLessThan('100')) {
                $lowStockCount++;
            } else {
                $inStockCount++;
            }
        }

        $metrics = [
            'total_kg' => $totalKg,
            'total_valuation' => $totalValuation,
            'total_bags' => $totalBags,
            'total_varieties' => $allYarns->count(),
            'low_stock_count' => $lowStockCount,
            'in_stock_count' => $inStockCount,
        ];

        $knittingJobs = KnittingJob::with(['lot', 'company', 'yarnLinks.yarn', 'diaRows'])
            ->when($request->q, fn ($query) => $query->where(function ($query) use ($request): void {
                $query->whereHas('lot', fn ($query) => $query->where('lot_number', 'like', '%'.$request->q.'%'))
                    ->orWhereHas('company', fn ($query) => $query->where('name', 'like', '%'.$request->q.'%'))
                    ->orWhereHas('yarnLinks.yarn', fn ($query) => $query->where('name', 'like', '%'.$request->q.'%'));
            }))
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        $knittingInput = '0';
        $knittingOutput = '0';
        foreach ($knittingJobs as $job) {
            $t = JobTotals::knitting($job);
            $knittingInput = (string) Decimal::of($knittingInput)->plus($t['input']);
            $knittingOutput = (string) Decimal::of($knittingOutput)->plus($t['output']);
        }
        $knittingTotals = [
            'input_kg' => Decimal::scale($knittingInput),
            'output_kg' => Decimal::scale($knittingOutput),
        ];

        $dyeingJobs = DyeingJob::with(['lot', 'company', 'colorBlocks.color', 'colorBlocks.rows', 'sources.sourceLot'])
            ->when($request->q, fn ($query) => $query->where(function ($query) use ($request): void {
                $query->whereHas('lot', fn ($query) => $query->where('lot_number', 'like', '%'.$request->q.'%'))
                    ->orWhereHas('company', fn ($query) => $query->where('name', 'like', '%'.$request->q.'%'))
                    ->orWhereHas('colorBlocks.color', fn ($query) => $query->where('name', 'like', '%'.$request->q.'%'));
            }))
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        $dyeingGiven = '0';
        $dyeingReturned = '0';
        foreach ($dyeingJobs as $job) {
            $t = JobTotals::dyeing($job->colorBlocks->flatMap->rows);
            $dyeingGiven = (string) Decimal::of($dyeingGiven)->plus($t['given']);
            $dyeingReturned = (string) Decimal::of($dyeingReturned)->plus($t['returned']);
        }
        $dyeingTotals = [
            'given_kg' => Decimal::scale($dyeingGiven),
            'returned_kg' => Decimal::scale($dyeingReturned),
        ];

        $activeTab = in_array($request->tab, ['yarn', 'knitting', 'dyeing'], true) ? $request->tab : 'yarn';

        return view('yarns.index', compact(
            'yarns',
            'metrics',
            'knittingJobs',
            'knittingTotals',
            'dyeingJobs',
            'dyeingTotals',
            'activeTab',
        ));
    }

    public function create(): View
    {
        return $this->form(new Yarn);
    }

    public function edit(Yarn $yarn): View
    {
        return $this->form($yarn);
    }

    private function form(Yarn $yarn): View
    {
        $unit = Setting::getValue('default_weight_unit', 'lb');
        $yarnDate = $yarn->yarn_date?->toDateString()
            ?? ($yarn->exists ? $yarn->movements()->where('type', 'purchase')->orderBy('id')->value('movement_date')?->toDateString() : null)
            ?? $yarn->created_at?->toDateString()
            ?? now()->toDateString();
        $form = ['priceKg' => old('price_per_kg', $yarn->price_per_kg ?? '0'), 'unit' => old('price_unit', $yarn->price_unit ?? $unit),
            'bagKg' => old('bag_size_kg', $yarn->bag_size_kg ?? ''), 'bagUnit' => old('bag_size_unit', $yarn->bag_size_unit ?? $unit),
            'kg' => old('initial_kg', '0'), 'weightUnit' => $unit];

        return view('yarns.form', compact('yarn', 'form', 'yarnDate'));
    }

    public function store(YarnRequest $request, YarnService $service): RedirectResponse
    {
        $service->save($request->validated());

        return to_route('yarns.index')->with('status', 'Yarn and opening stock recorded.');
    }

    public function update(YarnRequest $request, Yarn $yarn, YarnService $service): RedirectResponse
    {
        $service->save($request->validated(), $yarn);

        return to_route('yarns.show', $yarn)->with('status', 'Yarn updated.');
    }

    public function show(Yarn $yarn): View
    {
        $movements = $yarn->movements()->with('ref')->orderBy('movement_date')->orderBy('id')->paginate(25);
        $first = $movements->first();
        $running = $first ? (string) $yarn->movements()->where(function ($query) use ($first): void {
            $query->where('movement_date', '<', $first->getRawOriginal('movement_date'))->orWhere(function ($query) use ($first): void {
                $query->where('movement_date', $first->getRawOriginal('movement_date'))->where('id', '<', $first->id);
            });
        })->sum('quantity_kg') : '0';
        $balance = app(StockLedger::class)->balance($yarn);

        return view('yarns.show', compact('yarn', 'movements', 'running', 'balance'));
    }

    public function stock(StockRequest $request, Yarn $yarn, YarnService $service): RedirectResponse
    {
        $service->addStock($yarn, $request->validated());

        return to_route('yarns.index')->with('status', 'Stock purchase recorded.');
    }

    public function destroy(Yarn $yarn, YarnService $service): RedirectResponse
    {
        $service->delete($yarn);

        return to_route('yarns.index')->with('status', 'Yarn deleted.');
    }
}
