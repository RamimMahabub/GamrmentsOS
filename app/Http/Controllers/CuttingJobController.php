<?php

namespace App\Http\Controllers;

use App\Http\Requests\CuttingRequest;
use App\Models\Color;
use App\Models\CuttingJob;
use App\Models\CuttingJobRoll;
use App\Models\Lot;
use App\Models\ReturnedRoll;
use App\Models\Staff;
use App\Support\CuttingService;
use App\Support\Decimal;
use App\Support\NeckAvailability;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CuttingJobController extends Controller
{
    private function type(Request $request): string
    {
        return $request->route()->defaults['cutting_type'];
    }

    private function check(Request $request, CuttingJob $cuttingJob): void
    {
        abort_unless($cuttingJob->cutting_type === $this->type($request), 404);
    }

    public function index(Request $request): View
    {
        $request->validate(['from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'], 'staff_id' => ['nullable', 'integer'], 'lot_id' => ['nullable', 'integer'], 'color' => ['nullable', 'string', 'max:255'], 'product' => ['nullable', 'string', 'in:sando,underpants']]);
        $type = $this->type($request);
        $product = $request->query('product');
        if ($type === 'cutting') {
            $product = 'underpants';
        } elseif ($type === 'body' || $type === 'neck') {
            $product = 'sando';
        } elseif ($type === 'rib') {
            $product = $product === 'underpants' ? 'underpants' : 'sando';
        }

        $jobsQuery = CuttingJob::with(['staff', 'rows.lot', 'rows.sourceBodyRow', 'rows.roll.dyeingRow.colorBlock.color', 'rows.roll.color'])->where('cutting_type', $type);

        if ($product === 'underpants') {
            $jobsQuery->whereHas('rows.lot', fn ($q) => $q->whereIn('product_type', ['boxer', 'underwear']));
        } elseif ($product === 'sando') {
            $jobsQuery->whereHas('rows.lot', fn ($q) => $q->where('product_type', 'sando'));
        }

        $jobs = $jobsQuery->when($request->from, fn ($q) => $q->whereDate('cutting_date', '>=', $request->from))->when($request->to, fn ($q) => $q->whereDate('cutting_date', '<=', $request->to))->when($request->staff_id, fn ($q) => $q->where('staff_id', $request->staff_id))->when($request->lot_id || $request->color, fn ($q) => $q->whereHas('rows', fn ($q) => $q->when($request->lot_id, fn ($q) => $q->where('lot_id', $request->lot_id))->when($request->color, fn ($q) => $q->where('color', $request->color))))->orderByDesc('cutting_date')->orderByDesc('id')->paginate(25)->withQueryString();

        $lotsQuery = Lot::query();
        if ($product === 'underpants') {
            $lotsQuery->whereIn('product_type', ['boxer', 'underwear']);
        } elseif ($product === 'sando') {
            $lotsQuery->where('product_type', 'sando');
        }

        return view('cutting.index', ['jobs' => $jobs, 'type' => $type, 'product' => $product, 'staffs' => Staff::orderBy('name')->get(), 'lots' => $lotsQuery->orderByDesc('id')->get(), 'colors' => Color::orderBy('name')->pluck('name')]);
    }

    public function create(Request $request): View
    {
        return $this->form($request, new CuttingJob);
    }

    public function edit(Request $request, CuttingJob $cuttingJob): View
    {
        $this->check($request, $cuttingJob);

        return $this->form($request, $cuttingJob);
    }

    private function form(Request $request, CuttingJob $job): View
    {
        $type = $this->type($request);
        $product = $request->query('product');
        if ($type === 'cutting') {
            $product = 'underpants';
        } elseif ($type === 'body' || $type === 'neck') {
            $product = 'sando';
        } elseif ($job->exists && $job->rows->isNotEmpty()) {
            $product = $job->rows->first()->lot?->isUnderpants() ? 'underpants' : 'sando';
        } elseif (! $product && $type === 'rib') {
            $product = 'sando';
        }

        $available = $type === 'neck' ? collect() : ReturnedRoll::with([
            'dyeingJob.lot.dyeingJobs',
            'dyeingRow.colorBlock.color',
            'lot.dyeingJobs',
            'color',
            'cuttingRows' => fn ($query) => $query->whereIn('cutting_type', ['body', 'cutting', 'rib'])->when($job->exists, fn ($query) => $query->where('cutting_job_id', '!=', $job->id)),
        ])->where('is_available', true)->where(function ($q): void {
            $q->whereHas('dyeingJob')->orWhereNotNull('lot_id');
        })->orderBy('number')->get()->map(function ($roll) use ($type, $product): ?array {
            $effectiveLot = $roll->getEffectiveLot();
            if ($effectiveLot) {
                // If cutting type is 'cutting', only show underpants lots
                if ($type === 'cutting' && ! $effectiveLot->isUnderpants()) {
                    return null;
                }
                // If cutting type is 'body', only show sando lots
                if ($type === 'body' && $effectiveLot->isUnderpants()) {
                    return null;
                }
                // If cutting type is 'rib', strictly separate Sando vs Underpants
                if ($type === 'rib') {
                    if ($product === 'underpants' && ! $effectiveLot->isUnderpants()) {
                        return null;
                    }
                    if ($product === 'sando' && $effectiveLot->isUnderpants()) {
                        return null;
                    }
                }
            }

            $usedWeight = Decimal::of(Decimal::sum($roll->cuttingRows->pluck('roll_weight_kg')))
                ->minus(Decimal::sum($roll->cuttingRows->pluck('remaining_fabric_kg')));
            $remainingWeight = Decimal::of($roll->weight_kg)->minus($usedWeight);
            if (! $remainingWeight->isPositive()) {
                return null;
            }

            $colorObj = $roll->getEffectiveColor();

            return [
                'id' => $roll->id,
                'number' => $roll->number,
                'lot_id' => $roll->getEffectiveLotId(),
                'lot' => $effectiveLot?->lot_number ?? '',
                'color' => $colorObj?->name ?? '',
                'color_hex' => $colorObj?->hex ?? '#cbd9b6',
                'dia' => $roll->getEffectiveDia(),
                'weight_kg' => Decimal::scale($remainingWeight),
                'total_weight_kg' => Decimal::scale($roll->weight_kg),
                'tracks_roll_weights' => $effectiveLot ? $effectiveLot->tracksRollWeights() : true,
            ];
        })->filter()->values();
        if ($type === 'neck') {
            $availability = app(NeckAvailability::class);
            $available = CuttingJobRoll::with(['job.staff', 'lot.dyeingJobs', 'roll.dyeingRow.colorBlock.color', 'roll.color',
                'roll.cuttingRows' => fn ($query) => $query->where('cutting_type', 'neck')->when($job->exists, fn ($query) => $query->where('cutting_job_id', '!=', $job->id)),
            ])->where('cutting_type', 'body')->where('dozens', '>', 0)->where('cut_weight_kg', '>', 0)->whereHas('job')
                ->whereHas('roll', fn ($query) => $query->where('is_available', true)->where(fn ($q) => $q->whereHas('dyeingJob')->orWhereNotNull('lot_id')))
                ->orderBy('cutting_job_id')->orderBy('id')->get()->map(fn ($body): array => [
                    'id' => $body->roll_id, 'source_body_row_id' => $body->id, 'body_job_id' => $body->cutting_job_id, 'body_url' => route('cutting.body.show', $body->cutting_job_id), 'body_date' => $body->job->cutting_date->format('d/m/y'), 'body_staff' => $body->job->staff->name, 'batch_number' => $body->batch_number ?? $body->job->batch_number,
                    'number' => $body->roll->number, 'lot_id' => $body->lot_id, 'lot' => $body->lot->lot_number, 'color' => $body->color, 'color_hex' => $body->roll->getEffectiveColor()?->hex ?? '#cbd9b6', 'dia' => $body->dia,
                    'tracks_roll_weights' => $body->lot ? $body->lot->tracksRollWeights() : true,
                    ...$availability->remaining($body, $body->roll->cuttingRows),
                ])->filter(fn (array $body): bool => Decimal::of($body['pieces'])->isPositive())->values();
        }
        $rows = old('rows', $job->exists ? $job->rows->map(fn ($row): array => array_replace($row->only(['roll_id', 'source_body_row_id', 'roll_weight_kg', 'dozens', 'pieces', 'weight_per_dozen', 'weight_unit', 'remaining_fabric']), $row->weight_is_automatic ? ['weight_per_dozen' => ''] : []))->all() : []);
        if ($type === 'neck') {
            $rows = collect($rows)->map(function (array $row) use ($available): array {
                $source = $available->firstWhere('source_body_row_id', $row['source_body_row_id'] ?? null);
                if ($source) {
                    $row['roll_id'] = $source['id'];
                }

                return $row;
            })->all();
        }

        return view('cutting.form', ['job' => $job, 'type' => $type, 'product' => $product, 'staffs' => Staff::where('is_active', true)->orderBy('name')->get(), 'form' => ['isNeck' => $type === 'neck', 'canRecordResults' => $job->exists, 'available' => $available, 'rows' => array_values($rows), 'labels' => config('cutting.labels')]]);
    }

    public function store(CuttingRequest $request, CuttingService $service): RedirectResponse
    {
        $type = $this->type($request);
        $job = $service->save($request->validated(), $type);

        return to_route('cutting.'.$type.'.show', $job)->with('status', 'Cutting job saved.');
    }

    public function update(CuttingRequest $request, CuttingJob $cuttingJob, CuttingService $service): RedirectResponse
    {
        $this->check($request, $cuttingJob);
        $service->save($request->validated(), $this->type($request), $cuttingJob);

        return to_route('cutting.'.$this->type($request).'.show', $cuttingJob)->with('status', 'Cutting job updated.');
    }

    public function show(Request $request, CuttingJob $cuttingJob): View
    {
        $this->check($request, $cuttingJob);

        return view('cutting.show', ['job' => $cuttingJob->load(['staff', 'rows.roll.dyeingRow.colorBlock.color', 'rows.roll.color', 'rows.lot.dyeingJobs', 'rows.sourceBodyRow.job', 'rows.neckRows.job', 'updatedBy']), 'type' => $this->type($request)]);
    }

    public function destroy(Request $request, CuttingJob $cuttingJob, CuttingService $service): RedirectResponse
    {
        $this->check($request, $cuttingJob);
        $type = $this->type($request);
        $product = $cuttingJob->rows->first()?->lot?->isUnderpants() ? 'underpants' : 'sando';
        $service->delete($cuttingJob);

        return to_route('cutting.'.$type.'.index', $type === 'rib' && $product === 'underpants' ? ['product' => 'underpants'] : [])->with('status', $type === 'neck' ? 'Cutting job deleted. Body batches released for neck cutting.' : 'Cutting job deleted. Returned rolls released for body or rib cutting.');
    }
}
