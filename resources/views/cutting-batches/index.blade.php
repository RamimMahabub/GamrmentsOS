<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-2.5">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-ink">কাটিং ব্যাচ খাতা · Cutting Batches</h1>
                <p class="text-xs text-muted">প্রতিটি কাটিং ব্যাচ কাটিং থেকে সুইং, কিউসি, আয়রন হয়ে প্যাকিং পর্যন্ত কোথায় আছে দেখুন।</p>
            </div>
        </div>
    </x-slot>

    @php
        $fmtDoz = static function (int $pcs): string {
            if ($pcs <= 0) {
                return '0 doz';
            }
            $doz = intdiv($pcs, 12);
            $rem = $pcs % 12;

            return $rem > 0 ? number_format($doz).' doz + '.$rem.' pc' : number_format($doz).' doz';
        };

        $cell = function (?array $stage, $cuttingDate) use ($fmtDoz): string {
            if (! $stage || ! $stage['first']) {
                return '<span class="text-muted">—</span>';
            }
            $pcs = (int) $stage['pieces'];
            $days = $cuttingDate ? (int) $cuttingDate->diffInDays($stage['first'], false) : null;
            $range = $stage['first']->format('d/m/y').($stage['last']->ne($stage['first']) ? ' – '.$stage['last']->format('d/m/y') : '');
            $dayBadge = $days !== null ? ' ('.($days >= 0 ? '+' : '').$days.'d)' : '';

            return '<div class="font-bold text-ink">'.e($fmtDoz($pcs)).'</div>'
                .'<div class="text-xs text-muted">'.number_format($pcs).' pcs</div>'
                .'<div class="text-[10px] text-faint mt-0.5">'.e($range.$dayBadge).'</div>';
        };

        $currentProduct = request('product', '');
        $sumCut = 0;
        $sumPacked = 0;
        $sumRejected = 0;
    @endphp

    <div class="panel overflow-hidden border border-line bg-surface">
        {{-- Filter & Search Bar --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line bg-canvas/50 px-4 py-3">
            <div class="flex flex-wrap items-center gap-1.5">
                <a href="{{ route('cutting-batches.index', array_filter(request()->except('product'))) }}"
                   class="pill text-xs {{ $currentProduct === '' ? 'ring-1 ring-accent font-bold bg-raised' : 'hover:bg-raised' }}">
                    সব · All ({{ $summaries->count() }})
                </a>
                <a href="{{ route('cutting-batches.index', array_merge(request()->query(), ['product' => 'sando'])) }}"
                   class="pill text-xs {{ $currentProduct === 'sando' ? 'ring-1 ring-accent font-bold bg-raised' : 'hover:bg-raised' }}">
                    স্যান্ডো · Sando
                </a>
                <a href="{{ route('cutting-batches.index', array_merge(request()->query(), ['product' => 'underpants'])) }}"
                   class="pill text-xs {{ $currentProduct === 'underpants' ? 'ring-1 ring-accent font-bold bg-raised' : 'hover:bg-raised' }}">
                    আন্ডারপ্যান্টস · Underpants
                </a>
            </div>

            <form method="GET" action="{{ route('cutting-batches.index') }}" class="flex flex-wrap items-center gap-2">
                @if($currentProduct !== '')
                    <input type="hidden" name="product" value="{{ $currentProduct }}">
                @endif
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 text-muted">
                        <x-icon name="search" class="h-3.5 w-3.5"/>
                    </span>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="ব্যাচ বা লট খুঁজুন..." class="w-44 rounded-lg border border-line bg-surface py-1.5 pl-8 pr-3 text-xs">
                </div>
                <input type="date" name="from" value="{{ request('from') }}" aria-label="Cut from" class="rounded-lg border border-line bg-surface px-2 py-1 text-xs text-ink">
                <span class="text-xs text-muted">-</span>
                <input type="date" name="to" value="{{ request('to') }}" aria-label="Cut to" class="rounded-lg border border-line bg-surface px-2 py-1 text-xs text-ink">
                <button type="submit" class="btn btn-secondary btn-xs">খুঁজুন · Filter</button>
                @if(request()->hasAny(['q', 'from', 'to', 'product']))
                    <a href="{{ route('cutting-batches.index') }}" class="text-xs text-muted hover:text-ink px-1">Reset</a>
                @endif
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-sm">
                <thead>
                    <tr class="bg-raised/80 text-ink">
                        <th class="w-12 border border-line px-3 py-2.5 text-center font-semibold">ক্র:নং</th>
                        <th class="border border-line px-3 py-2.5 text-left font-semibold">কাটিং ব্যাচ ও তারিখ · Batch</th>
                        <th class="border border-line px-3 py-2.5 text-left font-semibold">পণ্য ও লট · Product / Lot</th>
                        <th class="border border-line px-3 py-2.5 text-right font-semibold">কাটিং · Cut</th>
                        <th class="border border-line px-3 py-2.5 text-right font-semibold">নেক · Neck</th>
                        <th class="border border-line px-3 py-2.5 text-right font-semibold">সুইং · Sewing</th>
                        <th class="border border-line px-3 py-2.5 text-right font-semibold">কিউসি ১ · QC 1</th>
                        <th class="border border-line px-3 py-2.5 text-right font-semibold">আয়রন · Iron</th>
                        <th class="border border-line px-3 py-2.5 text-right font-semibold">কিউসি ২ · QC 2</th>
                        <th class="border border-line px-3 py-2.5 text-right font-semibold">প্যাকিং · Packing</th>
                        <th class="border border-line px-3 py-2.5 text-right font-semibold">বাতিল · Rejected</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($summaries as $index => $summary)
                        @php
                            $sewingStart = $summary['sewing_start']
                                ? ['pieces' => collect($summary['stages'])->except(['qc_phase_1', 'iron', 'qc_phase_2'])->max('pieces') ?? 0, 'first' => $summary['sewing_start'], 'last' => $summary['sewing_start']]
                                : null;
                            $rejected = (int) (collect($summary['stages'])->sum('rejected') + $summary['packing']['rejected']);
                            $sumCut += (int) $summary['cut_pieces'];
                            $sumPacked += (int) ($summary['packing']['pieces'] ?? 0);
                            $sumRejected += $rejected;
                        @endphp
                        <tr class="hover:bg-[#edf3dc]/60 even:bg-canvas/40">
                            <td class="border border-line px-3 py-2.5 text-center font-mono text-muted">{{ $index + 1 }}</td>
                            <td class="border border-line px-3 py-2.5 whitespace-nowrap">
                                <a class="font-mono font-bold text-accent hover:underline" href="{{ route('cutting-batches.show', ['batch' => $summary['batch']]) }}">
                                    {{ $summary['batch'] }}
                                </a>
                                <div class="text-xs text-muted tabular-nums">{{ $summary['cutting_date']?->format('d/m/y') }}</div>
                            </td>
                            <td class="border border-line px-3 py-2.5 whitespace-nowrap">
                                <span class="pill text-[11px] font-semibold">
                                    {{ $summary['product'] === 'underpants' ? 'আন্ডারপ্যান্টস · Underpants' : 'স্যান্ডো · Sando' }}
                                </span>
                                <div class="mt-1 font-mono text-xs text-muted">{{ implode(', ', $summary['lots']) }}</div>
                            </td>
                            <td class="border border-line px-3 py-2.5 text-right tabular-nums whitespace-nowrap">
                                <div class="font-bold text-ink">{{ $fmtDoz((int) $summary['cut_pieces']) }}</div>
                                <div class="text-xs text-muted">{{ number_format((int) $summary['cut_pieces']) }} pcs</div>
                            </td>
                            <td class="border border-line px-3 py-2.5 text-right tabular-nums whitespace-nowrap">
                                {!! $summary['product'] === 'sando' ? $cell($summary['neck'] ?? null, $summary['cutting_date']) : '<span class="text-muted">—</span>' !!}
                            </td>
                            <td class="border border-line px-3 py-2.5 text-right tabular-nums whitespace-nowrap">
                                {!! $cell($sewingStart, $summary['cutting_date']) !!}
                            </td>
                            <td class="border border-line px-3 py-2.5 text-right tabular-nums whitespace-nowrap">
                                {!! $cell($summary['stages']['qc_phase_1'] ?? null, $summary['cutting_date']) !!}
                            </td>
                            <td class="border border-line px-3 py-2.5 text-right tabular-nums whitespace-nowrap">
                                {!! $cell($summary['stages']['iron'] ?? null, $summary['cutting_date']) !!}
                            </td>
                            <td class="border border-line px-3 py-2.5 text-right tabular-nums whitespace-nowrap">
                                {!! $cell($summary['stages']['qc_phase_2'] ?? null, $summary['cutting_date']) !!}
                            </td>
                            <td class="border border-line px-3 py-2.5 text-right tabular-nums whitespace-nowrap">
                                {!! $cell($summary['packing']['first'] ? $summary['packing'] : null, $summary['cutting_date']) !!}
                            </td>
                            <td class="border border-line px-3 py-2.5 text-right tabular-nums whitespace-nowrap font-semibold {{ $rejected > 0 ? 'text-rose-700' : 'text-muted' }}">
                                {{ number_format($rejected) }} pcs
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="border border-line px-4 py-8 text-center text-muted">
                                কোনো কাটিং ব্যাচ পাওয়া যায়নি · No cutting batches found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if($summaries->count())
                    <tfoot>
                        <tr class="bg-raised/90 font-bold text-ink">
                            <td colspan="3" class="border border-line px-3 py-3 text-right">সর্বমোট · Total ({{ $summaries->count() }} ব্যাচ)</td>
                            <td class="border border-line px-3 py-3 text-right tabular-nums">
                                <div>{{ $fmtDoz($sumCut) }}</div>
                                <div class="text-xs font-normal text-muted">{{ number_format($sumCut) }} pcs</div>
                            </td>
                            <td colspan="5" class="border border-line px-3 py-3"></td>
                            <td class="border border-line px-3 py-3 text-right tabular-nums text-accent">
                                <div>{{ $fmtDoz($sumPacked) }}</div>
                                <div class="text-xs font-normal text-muted">{{ number_format($sumPacked) }} pcs</div>
                            </td>
                            <td class="border border-line px-3 py-3 text-right tabular-nums {{ $sumRejected > 0 ? 'text-rose-700' : 'text-muted' }}">
                                {{ number_format($sumRejected) }} pcs
                            </td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
</x-app-layout>
