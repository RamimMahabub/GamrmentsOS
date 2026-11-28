<x-app-layout>
    <x-slot name="header">
        <x-page-heading title="Cutting Batch Tracking" subtitle="Follow every cutting day through sewing, QC, iron and packing."></x-page-heading>
    </x-slot>

    @php
        $cell = function (?array $stage, $cuttingDate): string {
            if (! $stage || ! $stage['first']) {
                return '<span class="hint">-</span>';
            }
            $days = $cuttingDate ? (int) $cuttingDate->diffInDays($stage['first'], false) : null;
            $range = $stage['first']->format('d/m/y').($stage['last']->ne($stage['first']) ? ' - '.$stage['last']->format('d/m/y') : '');

            return '<strong>'.number_format($stage['pieces']).' pcs</strong><span class="hint block text-[11px]">'.e($range).($days !== null ? ' ('.($days >= 0 ? '+' : '').$days.'d)' : '').'</span>';
        };
    @endphp

    <form method="GET" class="panel p-4 mb-4 flex flex-wrap items-end gap-3">
        <label class="text-xs font-semibold">Search batch / lot<input type="text" name="q" value="{{ request('q') }}" placeholder="Fabric name or lot"></label>
        <label class="text-xs font-semibold">Cut from<input type="date" name="from" value="{{ request('from') }}"></label>
        <label class="text-xs font-semibold">Cut to<input type="date" name="to" value="{{ request('to') }}"></label>
        <label class="text-xs font-semibold">Product
            <select name="product">
                <option value="">All</option>
                <option value="sando" @selected(request('product') === 'sando')>Sando</option>
                <option value="underpants" @selected(request('product') === 'underpants')>Underpants</option>
            </select>
        </label>
        <button class="btn btn-primary">Filter</button>
        <a class="btn btn-secondary" href="{{ route('cutting-batches.index') }}">Clear</a>
    </form>

    <section class="panel overflow-hidden">
        <div class="panel-head"><h2>Batches</h2><span class="hint">{{ $summaries->count() }} batches</span></div>
        <div class="table-wrap">
            <table class="data-table border-collapse">
                <thead>
                    <tr class="bg-[#f3f5f8]">
                        <th class="border border-line">Cutting batch</th>
                        <th class="border border-line">Cut date</th>
                        <th class="border border-line">Product / Lot</th>
                        <th class="number border border-line">Cut pcs</th>
                        <th class="border border-line">Neck cut</th>
                        <th class="border border-line">Sewing start</th>
                        <th class="border border-line">QC 1</th>
                        <th class="border border-line">Iron</th>
                        <th class="border border-line">QC 2</th>
                        <th class="border border-line">Packing</th>
                        <th class="number border border-line">Rejected</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($summaries as $summary)
                    @php
                        $sewingStart = $summary['sewing_start'] ? ['pieces' => collect($summary['stages'])->except(['qc_phase_1', 'iron', 'qc_phase_2'])->max('pieces') ?? 0, 'first' => $summary['sewing_start'], 'last' => $summary['sewing_start']] : null;
                        $rejected = collect($summary['stages'])->sum('rejected') + $summary['packing']['rejected'];
                    @endphp
                    <tr>
                        <td class="border border-line"><a class="link font-bold" href="{{ route('cutting-batches.show', ['batch' => $summary['batch']]) }}">{{ $summary['batch'] }}</a></td>
                        <td class="border border-line">{{ $summary['cutting_date']?->format('d/m/y') }}</td>
                        <td class="border border-line"><span class="pill">{{ ucfirst($summary['product']) }}</span> <span class="hint">{{ implode(', ', $summary['lots']) }}</span></td>
                        <td class="number border border-line">{{ number_format($summary['cut_pieces']) }}</td>
                        <td class="border border-line">{!! $summary['product'] === 'sando' ? $cell($summary['neck'] ?? null, $summary['cutting_date']) : '<span class="hint">-</span>' !!}</td>
                        <td class="border border-line">{!! $cell($sewingStart, $summary['cutting_date']) !!}</td>
                        <td class="border border-line">{!! $cell($summary['stages']['qc_phase_1'] ?? null, $summary['cutting_date']) !!}</td>
                        <td class="border border-line">{!! $cell($summary['stages']['iron'] ?? null, $summary['cutting_date']) !!}</td>
                        <td class="border border-line">{!! $cell($summary['stages']['qc_phase_2'] ?? null, $summary['cutting_date']) !!}</td>
                        <td class="border border-line">{!! $cell($summary['packing']['first'] ? $summary['packing'] : null, $summary['cutting_date']) !!}</td>
                        <td class="number border border-line">{{ number_format($rejected) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="11" class="hint">No cutting batches found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-app-layout>
