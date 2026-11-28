<x-app-layout>
    <x-slot name="header">
        <x-page-heading :title="'Cutting Batch ' . $summary['batch']" :subtitle="ucfirst($summary['product']) . ' - cut on ' . $summary['cutting_date']?->format('d/m/y')">
            <a class="btn btn-secondary" href="{{ route('cutting-batches.index') }}">Back</a>
        </x-page-heading>
    </x-slot>

    @php
        $cuttingDate = $summary['cutting_date'];
        $offset = function ($date) use ($cuttingDate): string {
            if (! $cuttingDate) {
                return '';
            }
            $days = (int) $cuttingDate->diffInDays($date, false);

            return ($days >= 0 ? '+' : '').$days.'d';
        };
        $label = fn (string $step): string => strtoupper(str_replace('_', ' ', $step));
    @endphp

    <section class="panel p-5 mb-4">
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div><div class="hint">Lot(s)</div><strong>{{ implode(', ', $summary['lots']) }}</strong></div>
            <div><div class="hint">Cut pieces</div><strong>{{ number_format($summary['cut_pieces']) }}</strong></div>
            @if($summary['product'] === 'sando')
                <div><div class="hint">Neck pieces</div><strong>{{ number_format($summary['neck_pieces']) }}</strong></div>
            @endif
            <div><div class="hint">Packed pieces</div><strong>{{ number_format($summary['packing']['pieces']) }}</strong></div>
        </div>
    </section>

    <section class="panel overflow-hidden mb-4">
        <div class="panel-head"><h2>Stage timeline</h2><span class="hint">Days are counted from the cutting date</span></div>
        <div class="table-wrap">
            <table class="data-table border-collapse">
                <thead>
                    <tr class="bg-[#f3f5f8]">
                        <th class="border border-line">Stage</th>
                        <th class="number border border-line">Pieces</th>
                        <th class="number border border-line">Altered</th>
                        <th class="number border border-line">Rejected</th>
                        <th class="border border-line">First day</th>
                        <th class="border border-line">Last day</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="border border-line"><strong>CUTTING</strong></td>
                        <td class="number border border-line">{{ number_format($summary['cut_pieces']) }}</td>
                        <td class="number border border-line">-</td>
                        <td class="number border border-line">-</td>
                        <td class="border border-line">{{ $cuttingDate?->format('d/m/y') }}</td>
                        <td class="border border-line">{{ $cuttingDate?->format('d/m/y') }}</td>
                    </tr>
                    @if($summary['product'] === 'sando')
                        @php $neck = $summary['neck'] ?? null; @endphp
                        <tr>
                            <td class="border border-line"><strong>NECK CUTTING</strong></td>
                            <td class="number border border-line">{{ $neck && $neck['first'] ? number_format($neck['pieces']) : '-' }}</td>
                            <td class="number border border-line">-</td>
                            <td class="number border border-line">-</td>
                            <td class="border border-line">{{ $neck && $neck['first'] ? $neck['first']->format('d/m/y').' ('.$offset($neck['first']).')' : '-' }}</td>
                            <td class="border border-line">{{ $neck && $neck['last'] ? $neck['last']->format('d/m/y').' ('.$offset($neck['last']).')' : '-' }}</td>
                        </tr>
                    @endif
                    @foreach($summary['flow'] as $step)
                        @php $stage = $summary['stages'][$step] ?? null; @endphp
                        <tr>
                            <td class="border border-line">{{ $label($step) }}</td>
                            <td class="number border border-line">{{ $stage ? number_format($stage['pieces']) : '-' }}</td>
                            <td class="number border border-line">{{ $stage ? number_format($stage['altered']) : '-' }}</td>
                            <td class="number border border-line">{{ $stage ? number_format($stage['rejected']) : '-' }}</td>
                            <td class="border border-line">{{ $stage ? $stage['first']->format('d/m/y').' ('.$offset($stage['first']).')' : '-' }}</td>
                            <td class="border border-line">{{ $stage ? $stage['last']->format('d/m/y').' ('.$offset($stage['last']).')' : '-' }}</td>
                        </tr>
                    @endforeach
                    @php $packing = $summary['packing']; @endphp
                    <tr>
                        <td class="border border-line"><strong>PACKING</strong></td>
                        <td class="number border border-line">{{ $packing['first'] ? number_format($packing['pieces']) : '-' }}</td>
                        <td class="number border border-line">-</td>
                        <td class="number border border-line">{{ $packing['first'] ? number_format($packing['rejected']) : '-' }}</td>
                        <td class="border border-line">{{ $packing['first'] ? $packing['first']->format('d/m/y').' ('.$offset($packing['first']).')' : '-' }}</td>
                        <td class="border border-line">{{ $packing['last'] ? $packing['last']->format('d/m/y').' ('.$offset($packing['last']).')' : '-' }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel overflow-hidden mb-4">
        <div class="panel-head"><h2>Cutting entries</h2></div>
        <div class="table-wrap">
            <table class="data-table border-collapse">
                <thead><tr class="bg-[#f3f5f8]"><th class="border border-line">Type</th><th class="border border-line">Date</th><th class="border border-line">Staff</th><th class="border border-line">Lot</th><th class="border border-line">Color / DIA</th><th class="number border border-line">Pieces</th></tr></thead>
                <tbody>
                @foreach($cuttingRows as $row)
                    <tr>
                        <td class="border border-line">{{ ucfirst($row->cutting_type) }}</td>
                        <td class="border border-line"><a class="link" href="{{ route('cutting.'.$row->cutting_type.'.show', $row->job) }}">{{ $row->job->cutting_date->format('d/m/y') }}</a></td>
                        <td class="border border-line">{{ $row->job->staff->name }}</td>
                        <td class="border border-line"><a class="link" href="{{ route('lots.show', $row->lot_id) }}">{{ $row->lot->lot_number }}</a></td>
                        <td class="border border-line">{{ $row->color }} - DIA {{ $row->dia }}</td>
                        <td class="number border border-line">{{ number_format((int) \App\Support\CuttingQuantity::pieces($row)) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel overflow-hidden mb-4">
        <div class="panel-head"><h2>Sewing, QC and iron handoffs</h2></div>
        <div class="table-wrap">
            <table class="data-table border-collapse">
                <thead><tr class="bg-[#f3f5f8]"><th class="border border-line">Date</th><th class="border border-line">Step</th><th class="border border-line">Staff</th><th class="border border-line">Color / DIA</th><th class="number border border-line">Pieces</th><th class="number border border-line">Altered</th><th class="number border border-line">Rejected</th></tr></thead>
                <tbody>
                @forelse($sewingRows as $row)
                    @php
                        $step = $row->stage_data['step'] ?? $row->job->current_step;
                        $isQc = in_array($step, ['qc_phase_1', 'qc_phase_2'], true);
                    @endphp
                    <tr>
                        <td class="border border-line"><a class="link" href="{{ route('sewing-jobs.show', $row->job) }}">{{ $row->job->sewing_date->format('d/m/y') }}</a> <span class="hint">({{ $offset($row->job->sewing_date) }})</span></td>
                        <td class="border border-line">{{ $label($step) }}</td>
                        <td class="border border-line">{{ $row->job->staff->name }}</td>
                        <td class="border border-line">{{ $row->color }} - DIA {{ $row->dia }}</td>
                        <td class="number border border-line">{{ number_format((int) ($row->stage_data['total_pieces'] ?? 0)) }}</td>
                        <td class="number border border-line">{{ $isQc ? number_format((int) $row->{$step.'_altered_pieces'}) : '-' }}</td>
                        <td class="number border border-line">{{ $isQc ? number_format((int) $row->{$step.'_rejected_pieces'}) : ($step === 'neck_finishing' ? number_format((int) $row->rejected_pieces) : '-') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="hint">Nothing has left cutting for sewing yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel overflow-hidden">
        <div class="panel-head"><h2>Packing</h2></div>
        <div class="table-wrap">
            <table class="data-table border-collapse">
                <thead><tr class="bg-[#f3f5f8]"><th class="border border-line">Date</th><th class="border border-line">Staff</th><th class="border border-line">Color / DIA</th><th class="border border-line">Size</th><th class="number border border-line">Packed pcs</th><th class="number border border-line">Rejected</th></tr></thead>
                <tbody>
                @forelse($packingRows as $row)
                    <tr>
                        <td class="border border-line"><a class="link" href="{{ route('packing-jobs.show', $row->job) }}">{{ $row->job->packing_date->format('d/m/y') }}</a> <span class="hint">({{ $offset($row->job->packing_date) }})</span></td>
                        <td class="border border-line">{{ $row->job->staff->name }}</td>
                        <td class="border border-line">{{ $row->color }} - DIA {{ $row->dia }}</td>
                        <td class="border border-line">{{ $row->size }}</td>
                        <td class="number border border-line">{{ number_format($row->total_pieces) }}</td>
                        <td class="number border border-line">{{ number_format($row->rejected_pieces) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="hint">Nothing packed yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-app-layout>
