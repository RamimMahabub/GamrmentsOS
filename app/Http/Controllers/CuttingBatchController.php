<?php

namespace App\Http\Controllers;

use App\Models\CuttingJobRoll;
use App\Models\PackingJobRow;
use App\Models\SewingJobRow;
use App\Support\CuttingQuantity;
use App\Support\Decimal;
use App\Support\SewingService;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class CuttingBatchController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'product' => ['nullable', 'in:sando,underpants'],
            'q' => ['nullable', 'string', 'max:150'],
        ]);

        $originRows = CuttingJobRoll::with(['job', 'lot'])
            ->whereIn('cutting_type', ['body', 'cutting'])
            ->whereNotNull('batch_number')
            ->whereHas('job', fn ($q) => $q
                ->when($request->from, fn ($q) => $q->whereDate('cutting_date', '>=', $request->from))
                ->when($request->to, fn ($q) => $q->whereDate('cutting_date', '<=', $request->to)))
            ->when($request->q, fn ($q) => $q->where(fn ($q) => $q
                ->where('batch_number', 'like', '%'.$request->q.'%')
                ->orWhereHas('lot', fn ($q) => $q->where('lot_number', 'like', '%'.$request->q.'%'))))
            ->get();

        $groupedOrigins = $originRows->groupBy('batch_number');
        $batchNumbers = $groupedOrigins->keys()->all();

        $preloadedNeckRows = $batchNumbers === [] ? collect() : CuttingJobRoll::with('job')
            ->whereIn('batch_number', $batchNumbers)
            ->where('cutting_type', 'neck')
            ->get()
            ->groupBy('batch_number');
        $preloadedSewingRows = $batchNumbers === [] ? collect() : SewingJobRow::with('job')
            ->whereIn('batch_number', $batchNumbers)
            ->get()
            ->groupBy('batch_number');
        $preloadedPackingRows = $batchNumbers === [] ? collect() : PackingJobRow::with('job')
            ->whereIn('batch_number', $batchNumbers)
            ->get()
            ->groupBy('batch_number');

        $summaries = $groupedOrigins
            ->map(fn (Collection $rows, string $batch): array => $this->summarize(
                $batch,
                $rows,
                $preloadedNeckRows->get($batch, collect()),
                $preloadedSewingRows->get($batch, collect()),
                $preloadedPackingRows->get($batch, collect()),
            ))
            ->when($request->product, fn (Collection $items) => $items->where('product', $request->product))
            ->sortByDesc(fn (array $summary): string => $summary['cutting_date']?->toDateString().'|'.$summary['batch'])
            ->take(300)
            ->values();

        return view('cutting-batches.index', ['summaries' => $summaries]);
    }

    public function show(Request $request): View
    {
        $batch = (string) $request->validate(['batch' => ['required', 'string', 'max:150']])['batch'];
        $cuttingRows = CuttingJobRoll::with(['job.staff', 'lot', 'roll'])->where('batch_number', $batch)->orderBy('cutting_type')->orderBy('id')->get();
        abort_if($cuttingRows->isEmpty(), 404);

        $sewingRows = SewingJobRow::with(['job.staff', 'lot'])->where('batch_number', $batch)->get()
            ->sortBy(fn (SewingJobRow $row): string => $row->job->sewing_date->toDateString().'|'.str_pad((string) $row->id, 10, '0', STR_PAD_LEFT))->values();
        $packingRows = PackingJobRow::with(['job.staff', 'lot'])->where('batch_number', $batch)->get()
            ->sortBy(fn (PackingJobRow $row): string => $row->job->packing_date->toDateString().'|'.str_pad((string) $row->id, 10, '0', STR_PAD_LEFT))->values();

        $origin = $cuttingRows->whereIn('cutting_type', ['body', 'cutting']);

        return view('cutting-batches.show', [
            'summary' => $this->summarize($batch, $origin->isNotEmpty() ? $origin : $cuttingRows),
            'cuttingRows' => $cuttingRows,
            'sewingRows' => $sewingRows,
            'packingRows' => $packingRows,
        ]);
    }

    /**
     * @param  Collection<int, CuttingJobRoll>  $originRows
     * @param  Collection<int, CuttingJobRoll>|null  $neckRows
     * @param  Collection<int, SewingJobRow>|null  $sewingRows
     * @param  Collection<int, PackingJobRow>|null  $packingRows
     * @return array<string, mixed>
     */
    private function summarize(
        string $batch,
        Collection $originRows,
        ?Collection $neckRows = null,
        ?Collection $sewingRows = null,
        ?Collection $packingRows = null,
    ): array {
        $first = $originRows->first();
        $isUnderpants = (bool) $first->lot?->isUnderpants();
        $cuttingDate = $originRows->map(fn (CuttingJobRoll $row) => $row->job?->cutting_date)->filter()->sort()->first();
        $cutPieces = Decimal::sum($originRows->map(fn (CuttingJobRoll $row): string => CuttingQuantity::pieces($row)));

        $neck = ['pieces' => 0, 'first' => null, 'last' => null];
        foreach (($neckRows ?? CuttingJobRoll::with('job')->where('batch_number', $batch)->where('cutting_type', 'neck')->get()) as $row) {
            $neck['pieces'] += (int) CuttingQuantity::pieces($row);
            if ($row->job?->cutting_date) {
                $this->touch($neck, $row->job->cutting_date);
            }
        }

        $stages = [];
        $batchSewingRows = $sewingRows ?? SewingJobRow::with('job')->where('batch_number', $batch)->get();
        foreach ($batchSewingRows as $row) {
            $step = $row->stage_data['step'] ?? $row->job->current_step;
            $stage = &$stages[$step];
            $stage ??= ['pieces' => 0, 'altered' => 0, 'rejected' => 0, 'first' => null, 'last' => null];
            $stage['pieces'] += $this->stagePieces($row, $step);
            if (in_array($step, ['qc_phase_1', 'qc_phase_2'], true)) {
                $stage['altered'] += (int) $row->{$step.'_altered_pieces'};
                $stage['rejected'] += (int) $row->{$step.'_rejected_pieces'};
            } elseif ($step === 'neck_finishing') {
                $stage['rejected'] += (int) $row->rejected_pieces;
            }
            $this->touch($stage, $row->job->sewing_date);
            unset($stage);
        }

        $packing = ['pieces' => 0, 'rejected' => 0, 'first' => null, 'last' => null];
        foreach (($packingRows ?? PackingJobRow::with('job')->where('batch_number', $batch)->get()) as $row) {
            $packing['pieces'] += (int) $row->total_pieces;
            $packing['rejected'] += (int) $row->rejected_pieces;
            $this->touch($packing, $row->job->packing_date);
        }

        $flow = $isUnderpants ? SewingService::getUnderpantsFlow() : SewingService::getSandoFlow();
        $sewingStarts = collect($stages)->filter(fn (array $stage, string $step): bool => ! in_array($step, ['qc_phase_1', 'iron', 'qc_phase_2'], true))->pluck('first')->filter()->sort()->first();

        return [
            'batch' => $batch,
            'product' => $isUnderpants ? 'underpants' : 'sando',
            'cutting_date' => $cuttingDate,
            'lots' => $originRows->pluck('lot.lot_number')->unique()->values()->all(),
            'cut_pieces' => (int) $cutPieces,
            'neck_pieces' => $neck['pieces'],
            'neck' => $neck,
            'flow' => $flow,
            'stages' => $stages,
            'sewing_start' => $sewingStarts,
            'packing' => $packing,
        ];
    }

    private function stagePieces(SewingJobRow $row, string $step): int
    {
        if (isset($row->stage_data['total_pieces'])) {
            return (int) $row->stage_data['total_pieces'];
        }

        return in_array($step, SewingService::STEPS, true) ? (int) $row->{$step.'_dozens'} * 12 + (int) $row->{$step.'_pieces'} : 0;
    }

    /**
     * @param  array<string, mixed>  $stage
     */
    private function touch(array &$stage, CarbonInterface $date): void
    {
        if ($stage['first'] === null || $date->lt($stage['first'])) {
            $stage['first'] = $date;
        }
        if ($stage['last'] === null || $date->gt($stage['last'])) {
            $stage['last'] = $date;
        }
    }
}
