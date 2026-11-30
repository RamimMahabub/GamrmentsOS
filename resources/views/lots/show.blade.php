<x-app-layout>
<x-slot name="header">
    <x-page-heading :title="$lot->lot_number" subtitle="The complete journey of this lot, from yarn to sewn garments.">
        <div class="flex flex-wrap items-center gap-3">
            @if(isset($allLots) && $allLots->count() > 1)
                <div class="flex items-center gap-2">
                    <span class="text-xs text-muted">Switch lot:</span>
                    <div class="flex flex-wrap gap-1">
                        @foreach($allLots as $otherLot)
                            <a href="{{ route('lots.show', $otherLot) }}"
                               class="pill text-xs font-mono {{ $otherLot->id === $lot->id ? 'ring-2 ring-accent font-bold bg-raised' : 'hover:bg-raised' }}">
                                {{ $otherLot->lot_number }}
                                <span class="text-[10px] text-muted">({{ ucfirst($otherLot->current_stage) }})</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
            @php
            $stageBadgeClasses = match($lot->current_stage) {
                'dispatched' => 'bg-emerald-100 text-emerald-900 border-emerald-300 font-bold',
                'packing' => 'bg-indigo-100 text-indigo-800 border-indigo-300',
                'sewing' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
                'cutting' => 'bg-blue-100 text-blue-800 border-blue-300',
                'dyeing' => 'bg-purple-100 text-purple-800 border-purple-300',
                default => 'bg-lime-100 text-lime-900 border-lime-300',
            };
            $stageDotClasses = match($lot->current_stage) {
                'dispatched' => 'bg-emerald-600',
                'packing' => 'bg-indigo-600',
                'sewing' => 'bg-emerald-600',
                'cutting' => 'bg-blue-600',
                'dyeing' => 'bg-purple-600',
                default => 'bg-lime-600',
            };
            @endphp
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold border {{ $stageBadgeClasses }}">
                <span class="h-1.5 w-1.5 rounded-full {{ $stageDotClasses }}"></span>
                {{ $lot->is_dispatched ? 'Dispatched (Finished)' : ucfirst($lot->current_stage) }}
            </span>
            @if($lot->is_dispatched)
                <form method="POST" action="{{ route('lots.undispatch', $lot) }}" class="inline">
                    @csrf
                    <button type="submit" class="btn btn-secondary btn-xs text-muted hover:text-ink" onclick="return confirm('Reopen lot and revert dispatched status?')">
                        Reopen Lot
                    </button>
                </form>
            @else
                <form method="POST" action="{{ route('lots.dispatch', $lot) }}" class="inline">
                    @csrf
                    <button type="submit" class="btn btn-primary btn-xs bg-emerald-700 hover:bg-emerald-800 border-emerald-800 text-white" onclick="return confirm('Mark this lot as Dispatched (production complete)?')">
                        <x-icon name="check" class="h-3.5 w-3.5 mr-1 inline"/>Dispatch Lot
                    </button>
                </form>
            @endif
        </div>
    </x-page-heading>
</x-slot>

@if($lot->current_stage === 'knitting' && isset($allLots) && $allLots->contains(fn($l) => in_array($l->current_stage, ['cutting', 'sewing'])))
    @php
        $activeLot = $allLots->first(fn($l) => in_array($l->current_stage, ['cutting', 'sewing']));
    @endphp
    <div class="mb-6 rounded-xl border border-line bg-surface/90 p-4 flex flex-wrap items-center justify-between gap-3 text-xs">
        <span class="text-muted">
            Viewing <strong>{{ $lot->lot_number }}</strong> (currently in Knitting stage; dyeing, cutting & sewing have not started for this lot yet).
        </span>
        @if($activeLot)
            <a href="{{ route('lots.show', $activeLot) }}" class="btn btn-secondary text-xs">
                Switch to {{ $activeLot->lot_number }} ({{ ucfirst($activeLot->current_stage) }} stage) &rarr;
            </a>
        @endif
    </div>
@endif

<div class="mb-7 flex flex-wrap items-center gap-3 md:gap-4 rounded-xl border border-line bg-surface px-6 py-5 text-sm">
    @if($lot->fabric_source === 'market_purchase')
        <a class="flex items-center gap-2 font-semibold text-accent hover:underline" href="#market-rolls-section"><x-icon name="roll"/>Market Ready Rolls</a>
        <x-icon name="arrow" class="text-faint"/>
        @if($lot->cuttingRows->isNotEmpty())
            <a class="flex items-center gap-2 font-semibold text-accent hover:underline" href="#cutting-section"><x-icon name="scissors"/>Cutting</a>
        @else
            <span class="flex items-center gap-2 text-muted"><x-icon name="scissors"/>Cutting</span>
        @endif
        <x-icon name="arrow" class="text-faint"/>
        @if($lot->sewingRows->isNotEmpty())
            <a class="flex items-center gap-2 font-semibold text-accent hover:underline" href="#sewing-section"><x-icon name="factory"/>Sewing</a>
        @else
            <span class="flex items-center gap-2 text-muted"><x-icon name="factory"/>Sewing</span>
        @endif
        <x-icon name="arrow" class="text-faint"/>
        @if($lot->packingRows->isNotEmpty())
            <a class="flex items-center gap-2 font-semibold text-accent hover:underline" href="#packing-section"><x-icon name="package"/>Packing</a>
        @else
            <span class="flex items-center gap-2 text-muted"><x-icon name="package"/>Packing</span>
        @endif
    @else
        <span class="flex items-center gap-2 font-semibold text-accent"><x-icon name="spool"/>Yarn</span>
        <x-icon name="arrow" class="text-faint"/>
        @if($lot->knittingJob)
            <a class="flex items-center gap-2 font-semibold text-accent hover:underline" href="{{ route('knitting-jobs.show',$lot->knittingJob) }}"><x-icon name="layers"/>Knitting</a>
        @else
            <span class="flex items-center gap-2 font-semibold text-accent"><x-icon name="layers"/>Knitting (Merged)</span>
        @endif
        <x-icon name="arrow" class="text-faint"/>
        @if($lot->dyeingJobs->isNotEmpty())
            <a class="flex items-center gap-2 font-semibold text-accent hover:underline" href="#dyeing-section"><x-icon name="drop"/>Dyeing</a>
        @else
            <span class="flex items-center gap-2 text-muted"><x-icon name="drop"/>Dyeing</span>
        @endif
        <x-icon name="arrow" class="text-faint"/>
        @if(count($dyed))
            <a class="flex items-center gap-2 font-semibold text-accent hover:underline" href="#fabric-section"><x-icon name="roll"/>Dyed Fabric</a>
        @else
            <span class="flex items-center gap-2 text-muted"><x-icon name="roll"/>Dyed Fabric</span>
        @endif
        <x-icon name="arrow" class="text-faint"/>
        @if($lot->cuttingRows->isNotEmpty())
            <a class="flex items-center gap-2 font-semibold text-accent hover:underline" href="#cutting-section"><x-icon name="scissors"/>Cutting</a>
        @else
            <span class="flex items-center gap-2 text-muted"><x-icon name="scissors"/>Cutting</span>
        @endif
        <x-icon name="arrow" class="text-faint"/>
        @if($lot->sewingRows->isNotEmpty())
            <a class="flex items-center gap-2 font-semibold text-accent hover:underline" href="#sewing-section"><x-icon name="factory"/>Sewing</a>
        @else
            <span class="flex items-center gap-2 text-muted"><x-icon name="factory"/>Sewing</span>
        @endif
        <x-icon name="arrow" class="text-faint"/>
        @if($lot->packingRows->isNotEmpty())
            <a class="flex items-center gap-2 font-semibold text-accent hover:underline" href="#packing-section"><x-icon name="package"/>Packing</a>
        @else
            <span class="flex items-center gap-2 text-muted"><x-icon name="package"/>Packing</span>
        @endif
    @endif
</div>

@if(isset($costSummary))
    <div class="mb-7 rounded-2xl border border-line bg-surface p-5 flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-6">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-muted">Cost Per Finished Dozen</span>
                <div class="text-xl font-black text-accent mt-0.5">
                    @if($costSummary['cost_per_dozen'] !== null)
                        {{ $currency }} {{ number_format((float)$costSummary['cost_per_dozen'], 2) }}
                        <span class="text-xs font-normal text-muted">({{ $currency }} {{ number_format((float)$costSummary['cost_per_piece'], 2) }} / pc)</span>
                    @else
                        <span class="text-muted text-sm font-semibold">In production</span>
                    @endif
                </div>
            </div>
            <div class="hidden sm:block h-8 w-px bg-line"></div>
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-muted">Total Production Spent</span>
                <div class="text-lg font-bold text-ink mt-0.5">
                    {{ $currency }} {{ number_format((float)$costSummary['total_cost'], 2) }}
                </div>
            </div>
            @if(!$costSummary['is_complete'])
                <span class="pill bg-amber-50 text-amber-800 border-amber-300 text-xs">
                    ⚠️ {{ count($costSummary['missing_rates']) }} rate(s) missing
                </span>
            @else
                <span class="pill bg-emerald-50 text-emerald-800 border-emerald-300 text-xs">
                    ✓ Rates verified
                </span>
            @endif
        </div>
        <a href="{{ route('lots.cost-sheet', $lot) }}" class="btn btn-secondary text-xs font-semibold">
            View Full Cost Sheet &rarr;
        </a>
    </div>
@endif

@php
    $packingRows = $lot->packingRows;
    $packedPiecesInt = (int) $packingRows->sum('total_pieces');
    $packedPackets = (int) $packingRows->sum('packets');
    $packingRejects = (int) $packingRows->sum('rejected_pieces');
    $fmtDoz = static function (int $pcs): string {
        if ($pcs <= 0) {
            return '0 doz';
        }
        $doz = intdiv($pcs, 12);
        $rem = $pcs % 12;

        return $rem > 0 ? number_format($doz).' doz + '.$rem.' pc' : number_format($doz).' doz';
    };
    $normColor = static fn ($val): string => ($t = trim((string) $val)) !== '' ? mb_strtolower($t) : '—';
    $normSize = static fn ($val): string => ($t = trim((string) $val)) !== '' ? mb_strtoupper($t) : '—';
    $normDia = static fn ($val): string => ($t = trim((string) $val)) !== '' ? $t : '—';

    $byColor = $packingRows->groupBy(fn ($r) => $normColor($r->color))->map(fn ($g, $key) => [
        'label' => $key,
        'pieces' => (int) $g->sum('total_pieces'),
        'packets' => (int) $g->sum('packets'),
    ]);
    $bySize = $packingRows->groupBy(fn ($r) => $normSize($r->size))->map(fn ($g, $key) => [
        'label' => $key,
        'pieces' => (int) $g->sum('total_pieces'),
        'packets' => (int) $g->sum('packets'),
    ]);
    $byDia = $packingRows->groupBy(fn ($r) => $normDia($r->dia))->sortKeys()->map(fn ($g, $key) => [
        'label' => $key,
        'pieces' => (int) $g->sum('total_pieces'),
        'packets' => (int) $g->sum('packets'),
    ]);
    $byCombo = $packingRows->groupBy(fn ($r) => $normColor($r->color).'|'.$normDia($r->dia).'|'.$normSize($r->size))->map(fn ($g) => [
        'color' => $normColor($g->first()->color),
        'dia' => $normDia($g->first()->dia),
        'size' => $normSize($g->first()->size),
        'pieces' => (int) $g->sum('total_pieces'),
        'packets' => (int) $g->sum('packets'),
        'rejected' => (int) $g->sum('rejected_pieces'),
        'entries' => $g->count(),
    ])->sortBy(fn ($c) => $c['color'].'|'.str_pad((string) $c['dia'], 5, '0', STR_PAD_LEFT).'|'.$c['size'])->values();
@endphp

<section class="panel mb-6 overflow-hidden" id="packing-section">
    <div class="panel-head bg-canvas/40">
        <div>
            <h2>প্যাকিং ও তৈরি মাল · Packing & Finished Goods</h2>
            <span class="hint">রঙ, ডায়া ও সাইজ অনুযায়ী মোট প্যাকিং হিসাব · Poly bag, stickers &amp; packets (6 pcs/pkt)</span>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a class="btn btn-secondary text-xs" href="{{ route('lots.packing-materials.index', ['lot_id' => $lot->id]) }}">
                <x-icon name="package" class="h-3.5 w-3.5 mr-1 inline text-muted"/>লট সামগ্রী · Lot Materials
            </a>
            @if($packingRows->isNotEmpty())
                <a class="btn btn-primary text-xs" href="{{ route('packing-jobs.create') }}">+ নতুন প্যাকিং · Record Packing</a>
            @endif
        </div>
    </div>

    @if($packingRows->isEmpty())
        <div class="p-8 text-center text-muted">
            এই লটের এখনো কোনো প্যাকিং এন্ট্রি হয়নি · No packing operations recorded for this lot yet.
            <div class="mt-3">
                <a class="btn btn-secondary text-xs" href="{{ route('packing-jobs.create') }}">প্যাকিংয়ে যান · Go to Packing &rarr;</a>
            </div>
        </div>
    @else
        {{-- Top 4 Summary Cards --}}
        <div class="grid gap-3 p-5 grid-cols-2 sm:grid-cols-4 border-b border-line bg-[#fafafc]">
            <div class="rounded-xl border border-line bg-surface p-4">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-muted">মোট প্যাকিং · Packed Pieces</span>
                <div class="text-xl font-extrabold text-ink mt-1 tabular-nums">
                    {{ number_format($packedPiecesInt) }} <span class="text-xs font-normal text-muted">pcs</span>
                </div>
            </div>
            <div class="rounded-xl border border-line bg-surface p-4">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-muted">মোট ডজন · Total Dozens</span>
                <div class="text-xl font-extrabold text-ink mt-1 tabular-nums">
                    {{ $fmtDoz($packedPiecesInt) }}
                </div>
            </div>
            <div class="rounded-xl border border-line bg-surface p-4">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-muted">মোট প্যাকেট · Packets (6 pcs)</span>
                <div class="text-xl font-extrabold text-accent mt-1 tabular-nums">
                    {{ number_format($packedPackets) }} <span class="text-xs font-normal text-muted">pkts</span>
                </div>
            </div>
            <div class="rounded-xl border border-line bg-surface p-4">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-muted">বাতিল · Rejects / Damage</span>
                <div class="text-xl font-extrabold text-rose-700 mt-1 tabular-nums">
                    {{ number_format($packingRejects) }} <span class="text-xs font-normal text-muted">pcs</span>
                </div>
            </div>
        </div>

        {{-- Color, Size & DIA Totals Overview --}}
        <div class="grid gap-4 p-5 md:grid-cols-3 border-b border-line bg-surface">
            {{-- By Color --}}
            <div class="rounded-xl border border-line bg-canvas/40 p-4">
                <div class="flex items-center justify-between mb-2.5">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-ink">রঙ অনুযায়ী মোট · By Color</h3>
                    <span class="pill text-[10px]">{{ $byColor->count() }} রঙ</span>
                </div>
                <div class="space-y-2">
                    @foreach($byColor as $colorName => $info)
                        <div class="flex items-center justify-between gap-2 rounded-lg border border-line/70 bg-surface px-3 py-2 text-xs">
                            <span class="font-bold text-ink capitalize">{{ $colorName }}</span>
                            <div class="text-right tabular-nums">
                                <div class="font-bold text-ink">{{ $fmtDoz($info['pieces']) }} <span class="font-normal text-muted">({{ number_format($info['pieces']) }} pcs)</span></div>
                                <div class="text-[11px] text-accent font-semibold">{{ number_format($info['packets']) }} pkts</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- By Size --}}
            <div class="rounded-xl border border-line bg-canvas/40 p-4">
                <div class="flex items-center justify-between mb-2.5">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-ink">সাইজ অনুযায়ী মোট · By Size</h3>
                    <span class="pill text-[10px]">{{ $bySize->count() }} সাইজ</span>
                </div>
                <div class="space-y-2">
                    @foreach($bySize as $sizeName => $info)
                        <div class="flex items-center justify-between gap-2 rounded-lg border border-line/70 bg-surface px-3 py-2 text-xs">
                            <span class="font-bold uppercase bg-raised px-2 py-0.5 rounded text-ink">{{ $sizeName }}</span>
                            <div class="text-right tabular-nums">
                                <div class="font-bold text-ink">{{ $fmtDoz($info['pieces']) }} <span class="font-normal text-muted">({{ number_format($info['pieces']) }} pcs)</span></div>
                                <div class="text-[11px] text-accent font-semibold">{{ number_format($info['packets']) }} pkts</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- By DIA --}}
            <div class="rounded-xl border border-line bg-canvas/40 p-4">
                <div class="flex items-center justify-between mb-2.5">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-ink">ডায়া অনুযায়ী মোট · By DIA</h3>
                    <span class="pill text-[10px]">{{ $byDia->count() }} ডায়া</span>
                </div>
                <div class="space-y-2">
                    @foreach($byDia as $diaVal => $info)
                        <div class="flex items-center justify-between gap-2 rounded-lg border border-line/70 bg-surface px-3 py-2 text-xs">
                            <span class="pill font-mono font-bold text-xs">DIA {{ $diaVal }}</span>
                            <div class="text-right tabular-nums">
                                <div class="font-bold text-ink">{{ $fmtDoz($info['pieces']) }} <span class="font-normal text-muted">({{ number_format($info['pieces']) }} pcs)</span></div>
                                <div class="text-[11px] text-accent font-semibold">{{ number_format($info['packets']) }} pkts</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Grouped Color x DIA x Size Matrix --}}
        <div class="border-b border-line">
            <div class="px-5 py-2.5 bg-canvas/40 border-b border-line flex items-center justify-between">
                <span class="text-xs font-bold text-ink">রঙ, ডায়া ও সাইজ সংক্ষিপ্ত হিসাব · Summary by Color, DIA &amp; Size</span>
                <span class="hint">{{ $byCombo->count() }} গ্রুপ</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-sm">
                    <thead>
                        <tr class="bg-raised/80 text-ink">
                            <th class="border border-line px-3 py-2 text-left font-semibold">রঙ · Color</th>
                            <th class="border border-line px-3 py-2 text-left font-semibold">ডায়া · DIA</th>
                            <th class="border border-line px-3 py-2 text-left font-semibold">সাইজ · Size</th>
                            <th class="border border-line px-3 py-2 text-right font-semibold">ডজন · Dozens</th>
                            <th class="border border-line px-3 py-2 text-right font-semibold">মোট পিস · Pieces</th>
                            <th class="border border-line px-3 py-2 text-right font-semibold">প্যাকেট · Packets</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($byCombo as $combo)
                            <tr class="hover:bg-[#edf3dc]/60 even:bg-canvas/40">
                                <td class="border border-line px-3 py-2 font-semibold capitalize">{{ $combo['color'] }}</td>
                                <td class="border border-line px-3 py-2"><span class="pill font-mono text-xs">DIA {{ $combo['dia'] }}</span></td>
                                <td class="border border-line px-3 py-2"><span class="font-bold text-xs uppercase bg-raised px-2 py-0.5 rounded">{{ $combo['size'] }}</span></td>
                                <td class="border border-line px-3 py-2 text-right font-semibold tabular-nums">{{ $fmtDoz($combo['pieces']) }}</td>
                                <td class="border border-line px-3 py-2 text-right font-bold tabular-nums">{{ number_format($combo['pieces']) }} pcs</td>
                                <td class="border border-line px-3 py-2 text-right font-semibold text-accent tabular-nums">{{ number_format($combo['packets']) }} pkts</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="bg-raised/90 font-bold text-ink">
                            <td colspan="3" class="border border-line px-3 py-2.5 text-right">সর্বমোট · Total</td>
                            <td class="border border-line px-3 py-2.5 text-right tabular-nums">{{ $fmtDoz($packedPiecesInt) }}</td>
                            <td class="border border-line px-3 py-2.5 text-right tabular-nums">{{ number_format($packedPiecesInt) }} pcs</td>
                            <td class="border border-line px-3 py-2.5 text-right tabular-nums text-accent">{{ number_format($packedPackets) }} pkts</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        {{-- Expandable Detailed Packing Log --}}
        <details class="bg-surface">
            <summary class="cursor-pointer select-none px-5 py-3 text-xs font-semibold text-muted hover:text-ink flex items-center justify-between">
                <span>বিস্তারিত প্যাকিং এন্ট্রি দেখুন · Detailed Packing Entries ({{ $packingRows->count() }} rows)</span>
                <span class="text-accent">দেখতে ক্লিক করুন &darr;</span>
            </summary>
            <div class="table-wrap border-t border-line">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>তারিখ · Date</th>
                            <th>রঙ · Color</th>
                            <th>ডায়া · DIA</th>
                            <th>সাইজ · Size</th>
                            <th>কর্মী · Operator</th>
                            <th class="number">প্যাকেট · Packets</th>
                            <th class="number">ডজন + পিস · Doz + Pcs</th>
                            <th class="number font-bold">মোট পিস · Total Pcs</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($packingRows->sortByDesc(fn($r) => $r->job?->packing_date?->timestamp ?? 0) as $row)
                            <tr>
                                <td>{{ $row->job?->packing_date?->format('d/m/y') ?? '—' }}</td>
                                <td><strong>{{ $row->color }}</strong></td>
                                <td><span class="pill">DIA {{ $row->dia }}</span></td>
                                <td><span class="font-bold text-xs uppercase bg-[#eee] px-2 py-0.5 rounded">{{ $row->size ?: '—' }}</span></td>
                                <td>{{ $row->job?->staff?->name ?? '—' }}</td>
                                <td class="number font-semibold text-accent">{{ number_format($row->packets) }} pkts</td>
                                <td class="number">{{ (int)$row->dozens }} doz {{ $row->pieces ? '+ '.$row->pieces.' pcs' : '' }}</td>
                                <td class="number font-bold">{{ number_format($row->total_pieces) }} pcs</td>
                                <td>
                                    @if($row->job)
                                        <a class="link text-xs" href="{{ route('packing-jobs.show', $row->job) }}">View job &nearr;</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </details>
    @endif
</section>

@if($lot->fabric_source === 'market_purchase')
    @php $marketTracksRolls = $lot->tracksRollWeights(); @endphp
    <div class="mb-6 panel" id="market-rolls-section">
        <div class="panel-head flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2>{{ $marketTracksRolls ? 'Market Ready Rolls Fabric Source' : 'Market Purchased Fabric Source' }}</h2>
                <span class="hint">{{ $marketTracksRolls ? 'Lot created directly from ready market rolls' : 'Lot created directly from market purchased fabric' }} · {{ $lot->lot_date->format('d/m/y') }}</span>
            </div>
            <a class="link text-xs" href="{{ route('fabric.index', ['lot_id' => $lot->id]) }}">View in Fabric Inventory &rarr;</a>
        </div>
        <div class="grid gap-6 p-6 sm:grid-cols-4 bg-[#fafafc] border-b border-line">
            <div>
                <p class="hint">PRODUCT TYPE</p>
                <p class="mt-1 text-base font-bold capitalize text-ink">{{ $lot->product_type }}</p>
            </div>
            <div>
                <p class="hint">SUPPLIER</p>
                <p class="mt-1 text-base font-bold text-ink">{{ $lot->returnedRolls->first()?->supplier_name ?: 'Market Supplier' }}</p>
            </div>
            <div>
                <p class="hint">PURCHASE PRICE</p>
                <p class="mt-1 text-base font-bold text-accent">{{ $currency }} {{ number_format((float)($lot->returnedRolls->first()?->purchase_price_per_kg ?? 0), 2) }} / kg</p>
            </div>
            <div>
                <p class="hint">TOTAL FABRIC</p>
                <p class="mt-1 text-base font-bold text-ink">{{ $pipeline['roll_weight'] }} kg @if($marketTracksRolls)<span class="text-xs font-normal text-muted">({{ $pipeline['roll_count'] }} rolls)</span>@endif</p>
            </div>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        @if($marketTracksRolls)<th>Roll #</th>@endif
                        <th>Color</th>
                        <th>DIA</th>
                        <th class="number">Weight, KG</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($lot->returnedRolls as $roll)
                        <tr>
                            @if($marketTracksRolls)<td class="font-mono font-bold">{{ $roll->number }}</td>@endif
                            <td>{{ $roll->color?->name ?? '—' }}</td>
                            <td><span class="pill">DIA {{ $roll->dia }}</span></td>
                            <td class="number font-bold">{{ $roll->weight_kg }} kg</td>
                            <td>
                                @if($roll->is_available)
                                    <span class="pill bg-emerald-50 text-emerald-800 border-emerald-300 text-xs">Ready for Cutting</span>
                                @else
                                    <span class="pill bg-gray-100 text-gray-700 border-gray-300 text-xs">Cut / In Production</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@elseif($lot->isMergedDyeing())
    @php
        $mergedSources = $lot->dyeingJobs->flatMap->sources;
        $tracksRollWeights = $lot->tracksRollWeights();
    @endphp
    <div class="mb-6 panel">
        <div class="panel-head">
            <h2>মার্জ করা নিটিং লট · Source Knitting Lots</h2>
            <span class="hint">{{ $lot->lot_date->format('d/m/y') }}</span>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Source Lot</th>
                        <th>Knitting Partner</th>
                        <th>Yarns Used</th>
                        <th>DIA</th>
                        <th class="number">Contributed</th>
                    </tr>
                </thead>
                <tbody>
                    @php $toLbMerged = fn (string|int|float $kg): string => \App\Support\Decimal::display((string) ((float) $kg * 2.20462262185)); @endphp
                    @foreach($mergedSources as $source)
                        @php $sLot = $source->sourceLot; @endphp
                        <tr>
                            <td class="font-mono font-semibold">@if($sLot)<a class="link" href="{{ route('lots.show', $sLot) }}">{{ $sLot->lot_number }}</a>@else — @endif</td>
                            <td>{{ $sLot?->knittingJob?->company?->name ?? '—' }}</td>
                            <td>{{ $sLot?->knittingJob?->yarnLinks?->map(fn ($l) => $l->yarn->name.' ('.$l->yarn->yarn_type.')')->implode(', ') ?: '—' }}</td>
                            <td><span class="pill">{{ $source->dia }}</span></td>
                            <td class="number"><div class="font-semibold">{{ $source->given_fabric_kg }} kg</div><div class="hint">{{ $toLbMerged($source->given_fabric_kg) }} lb</div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <div id="dyeing-section"></div>
    @forelse($lot->dyeingJobs as $job)<div class="mb-6 mt-8 flex items-center justify-between"><div><h2>Dyeing · {{ $job->company->name }}</h2><p class="hint mt-1">Sent {{ $job->entry_date->format('d/m/y') }} · Returned {{ $job->return_date?->format('d/m/y') ?? 'pending' }}</p></div><a class="link text-xs" href="{{ route('dyeing-jobs.show',$job) }}">Job details ↗</a></div><x-dyeing-tables :job="$job"/>@empty<div class="panel p-10 text-center text-muted">No dyeing allocations yet.</div>@endforelse
    @if(count($dyed))
    <div class="panel mt-7" id="fabric-section">
        <div class="panel-head flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2>Fabric Stock (Dyed Fabric)</h2>
                <span class="hint">Balances by color and DIA after dyeing</span>
            </div>
            <a class="link text-xs" href="{{ route('fabric.index', ['lot_id' => $lot->id]) }}">View in Fabric Inventory &rarr;</a>
        </div>
        <div class="table-wrap"><table class="data-table"><thead><tr><th>COLOR</th><th>DIA</th><th class="number">RETURNED</th></tr></thead><tbody>@foreach($dyed as $row)<tr><td>{{ $row['color'] }}</td><td>{{ $row['dia'] }}</td><td class="number"><div>{{ $row['quantity_kg'] }} kg</div><div class="hint">{{ $toLbMerged($row['quantity_kg']) }} lb</div></td></tr>@endforeach</tbody></table></div>
    </div>
    @endif
@else
    @if($lot->mergedDyeingSources->isNotEmpty())
        @php $mergedLots = $lot->mergedDyeingSources->map(fn ($s) => $s->dyeingJob?->lot)->filter()->unique('id'); @endphp
        @if($mergedLots->isNotEmpty())
            <div class="mb-6 rounded-xl border border-accent/40 bg-accent-soft/40 p-4 flex flex-wrap items-center justify-between gap-3">
                <div class="text-sm">
                    <span class="font-semibold text-ink">মার্জ করা ডাইং লটে পাঠানো হয়েছে · Merged into Dyeing Lot:</span>
                    @foreach($mergedLots as $mLot)
                        <a class="link font-mono font-bold ml-2" href="{{ route('lots.show', $mLot) }}">{{ $mLot->lot_number }} ↗</a>
                    @endforeach
                </div>
                <span class="hint">Yarn &amp; knitting cost for the contributed fabric is included in the merged lot's Cost Sheet.</span>
            </div>
        @endif
    @endif
    <div class="mb-6 panel"><div class="panel-head"><h2>Yarn & knitting partner</h2><span class="hint">{{ $lot->lot_date->format('d/m/y') }}</span></div><div class="grid gap-6 p-6 md:grid-cols-2"><div><p class="hint">YARNS USED</p>@foreach($lot->knittingJob->yarnLinks as $link)<a class="link mt-2 block" href="{{ route('yarns.show',$link->yarn) }}">{{ $link->yarn->name }} · {{ $link->yarn->yarn_type }}</a>@endforeach</div><div><p class="hint">KNITTING COMPANY</p><p class="mt-2 font-medium">{{ $lot->knittingJob->company->name }}</p><p class="hint mt-1">{{ $lot->knittingJob->company->address }}</p></div></div></div>
    @php
        $tracksRollWeights = $lot->tracksRollWeights();
        $toLbLot = fn (string|int|float $kg): string => \App\Support\Decimal::display((string) ((float) $kg * 2.20462262185));
        $stageFields = ['input' => 'Yarn issued', 'knitting_loss' => 'Knitting loss', 'output' => 'Knitted fabric', 'given' => 'Sent to dyeing', 'undyed' => 'Grey fabric remaining', 'pending' => 'At dyeing (given weight)', 'dyeing_loss' => 'Dyeing loss / negative = gain', 'returned' => 'Returned dyed fabric'];
        if ($tracksRollWeights) {
            $stageFields['roll_weight'] = 'Recorded roll weight';
        }
    @endphp
    <section class="panel mb-6"><div class="panel-head"><h2>Weight through the stages</h2><span class="hint">All balances in kg &amp; lb</span></div><div class="grid gap-5 p-6 sm:grid-cols-3">
    @foreach($stageFields as $key => $label)
    <div><p class="hint">{{ $label }}</p><p class="mt-2 text-xl font-semibold">{{ $pipeline[$key] }} kg</p><p class="hint text-xs">{{ $toLbLot($pipeline[$key]) }} lb</p></div>
    @endforeach
    </div><div class="border-t p-6 text-sm">@if($tracksRollWeights)<p>{{ $pipeline['roll_count'] }} rolls recorded for the next stage.</p><p>Returned weight without roll details: {{ $pipeline['unitemized'] }} kg ({{ $toLbLot($pipeline['unitemized']) }} lb).</p>@endif<p class="hint {{ $tracksRollWeights ? 'mt-2' : '' }}">Yarn issued = knitting loss + grey fabric remaining + fabric at dyeing + dyeing loss + returned fabric. Dyeing loss uses only rows with recorded returns.</p></div></section>
    <x-knitting-table :job="$lot->knittingJob"/>
    <div class="panel my-6"><div class="panel-head"><h2>Fabric balance by DIA</h2><a class="link text-xs" href="{{ route('dyeing-jobs.create',['lot_id'=>$lot->id]) }}">Send available fabric to dyeing →</a></div><div class="table-wrap"><table class="data-table"><thead><tr><th>DIA</th><th class="number">KNITTED OUTPUT</th><th class="number">GIVEN TO DYEING</th><th class="number">AVAILABLE</th></tr></thead><tbody>@foreach($fabric as $row)<tr><td><span class="pill">{{ $row['dia'] }}</span></td><td class="number"><div>{{ $row['output_kg'] }} kg</div><div class="hint">{{ $toLbLot($row['output_kg']) }} lb</div></td><td class="number"><div>{{ $row['consumed_kg'] }} kg</div><div class="hint">{{ $toLbLot($row['consumed_kg']) }} lb</div></td><td class="number"><div class="font-semibold text-accent">{{ $row['available_kg'] }} kg</div><div class="hint">{{ $toLbLot($row['available_kg']) }} lb</div></td></tr>@endforeach</tbody></table></div></div>
    <div id="dyeing-section"></div>
    @forelse($lot->dyeingJobs as $job)<div class="mb-6 mt-8 flex items-center justify-between"><div><h2>Dyeing · {{ $job->company->name }}</h2><p class="hint mt-1">Sent {{ $job->entry_date->format('d/m/y') }} · Returned {{ $job->return_date?->format('d/m/y') ?? 'pending' }}</p></div><a class="link text-xs" href="{{ route('dyeing-jobs.show',$job) }}">Job details ↗</a></div><x-dyeing-tables :job="$job"/>@empty<div class="panel p-10 text-center text-muted">No dyeing allocations yet.</div>@endforelse
    @if(count($dyed))
    <div class="panel mt-7" id="fabric-section">
        <div class="panel-head flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2>Fabric Stock (Dyed Fabric)</h2>
                <span class="hint">Balances by color and DIA after dyeing</span>
            </div>
            <a class="link text-xs" href="{{ route('fabric.index', ['lot_id' => $lot->id]) }}">View in Fabric Inventory &rarr;</a>
        </div>
        <div class="table-wrap"><table class="data-table"><thead><tr><th>COLOR</th><th>DIA</th><th class="number">RETURNED</th></tr></thead><tbody>@foreach($dyed as $row)<tr><td>{{ $row['color'] }}</td><td>{{ $row['dia'] }}</td><td class="number"><div>{{ $row['quantity_kg'] }} kg</div><div class="hint">{{ $toLbLot($row['quantity_kg']) }} lb</div></td></tr>@endforeach</tbody></table></div>
    </div>
    @endif
@endif

<section class="panel mt-7" id="cutting-section">
    <div class="panel-head">
        <h2>Cutting</h2>
        <span class="hint">
            @if($lot->product_type !== 'sando')
                Underpants cutting step: Cut pieces flow directly into sewing assembly.
            @else
                Body pieces flow into neck cutting with their original lot, color, DIA and dozens.
            @endif
        </span>
    </div>
    @php
        $cuttingRows = $lot->cuttingRows;
        $isUnderpants = $lot->product_type !== 'sando';
    @endphp
    @if($cuttingRows->isEmpty())
        <div class="p-10 text-center text-muted">
            No cutting operations recorded for this lot yet.
            @if(count($dyed) || $lot->fabric_source === 'market_purchase')
                <div class="mt-3">
                    @if($isUnderpants)
                        <a class="btn btn-secondary text-xs" href="{{ route('cutting.cutting.create') }}">Send rolls to Cutting &rarr;</a>
                    @else
                        <a class="btn btn-secondary text-xs" href="{{ route('cutting.body.create') }}">Send returned rolls to Cutting &rarr;</a>
                    @endif
                </div>
            @else
                <p class="hint mt-2 text-xs">This lot is currently at {{ ucfirst($lot->current_stage) }} stage and must complete dyeing before cutting.</p>
            @endif
        </div>
    @else
        @if(!$isUnderpants)
            <div class="p-6"><x-cutting-flow/></div>
        @endif
        @php
            $hasLegacyRib = $cuttingRows->where('cutting_type', 'rib')->isNotEmpty();
            $sections = $isUnderpants
                ? ($hasLegacyRib ? ['cutting', 'rib'] : ['cutting'])
                : ($hasLegacyRib ? ['body', 'neck', 'rib'] : ['body', 'neck']);
            $bodyTotals = \App\Support\CuttingTotals::sum($cuttingRows->where('cutting_type', $isUnderpants ? 'cutting' : 'body'));
        @endphp
        @foreach($sections as $section)
        @php $sectionRows=$cuttingRows->where('cutting_type',$section); $linkedRows=$section === 'neck' ? $sectionRows->whereNotNull('source_body_row_id') : $sectionRows; $cuttingTotals=\App\Support\CuttingTotals::sum($linkedRows); $inputWeight=$section === 'neck' ? $bodyTotals['cut_weight_kg'] : $pipeline['returned']; $assignedWeight=$section === 'neck' ? \App\Support\Decimal::sum($linkedRows->pluck('roll_weight_kg')) : $cuttingTotals['roll_weight_kg']; $uncut=\App\Support\Decimal::scale(\App\Support\Decimal::of($inputWeight)->minus($assignedWeight)); @endphp
        <div class="border-t p-6"><h3 class="mb-3">{{ ucfirst($section) }}</h3>
        @if($section === 'neck')
        @php $assignedPieces=\App\Support\Decimal::sum($linkedRows->map(fn($row) => \App\Support\CuttingQuantity::pieces($row))); $assignedDozens=\App\Support\CuttingQuantity::dozens($assignedPieces); $readyPieces=(string) \App\Support\Decimal::of($bodyTotals['pieces'])->minus($assignedPieces); $readyDozens=\App\Support\CuttingQuantity::dozens($readyPieces); @endphp
        <p class="font-semibold">{{ \App\Support\CuttingQuantity::display($readyPieces) }} ready for neck cutting</p><p><strong>{{ $readyDozens }} dozen ready for neck cutting</strong> · {{ $assignedDozens }} dozen assigned from {{ $bodyTotals['dozens'] }} dozen body-cut pieces.</p>
        @if($sectionRows->count() !== $linkedRows->count())<p class="text-warning">Older neck rows need their body source reviewed; they are excluded from this flow balance.</p>@endif
        @endif
        @if($cuttingTotals['pending_count'])<p class="hint">{{ $cuttingTotals['pending_count'] }} reserved {{ $section === 'neck' ? 'body batches' : 'rolls' }} ({{ $cuttingTotals['pending_weight_kg'] }} kg) await cutting results.</p>@endif<p>{{ $inputWeight }} kg {{ $section === 'neck' ? 'body-cut input' : 'returned' }} = {{ $cuttingTotals['cut_weight_kg'] }} kg cut + {{ $cuttingTotals['waste_kg'] }} kg {{ strtolower(config('cutting.labels.waste_kg')) }}@if($section === 'neck' && $cuttingTotals['pending_count']) + {{ $cuttingTotals['pending_weight_kg'] }} kg pending neck cutting @endif + {{ $uncut }} kg {{ $section === 'neck' ? 'awaiting neck cutting' : 'still uncut' }}.</p><p class="hint">{{ config('cutting.labels.waste_kg') }} includes {{ $cuttingTotals['cutting_scrap_kg'] }} kg {{ strtolower(config('cutting.labels.cutting_scrap_kg')) }} + {{ $cuttingTotals['remaining_fabric_kg'] }} kg {{ strtolower(config('cutting.labels.remaining_fabric_kg')) }}.</p>
        <div class="mt-4"><x-cutting-batches :rows="$sectionRows"/></div></div>
        <x-cutting-summary :rows="$sectionRows" :type="$section"/>
        @endforeach
    @endif
</section>

<section class="panel mt-7" id="sewing-section">
    <div class="panel-head flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2>Sewing</h2>
            <p class="hint mt-1">
                @if($lot->product_type !== 'sando')
                    Underpants assembly: Over Lock &rarr; Lock &rarr; Elastic Join &rarr; QC 1 &rarr; Iron &rarr; QC 2.
                @else
                    Multi-station assembly: Fold &rarr; Lock &rarr; Down &rarr; Neck Join &rarr; Neck Finishing.
                @endif
            </p>
        </div>
        <a class="link text-xs" href="{{ route('sewing-jobs.index', ['lot_id' => $lot->id, 'workflow' => $lot->isUnderpants() ? 'underpants' : 'sando']) }}">Open Sewing Module &rarr;</a>
    </div>

    @php
        $sewingRows = $lot->sewingRows;
        if ($lot->product_type !== 'sando') {
            $sewingSteps = [];
            foreach (\App\Support\UnderpantsSewingConfig::allSubSteps() as $s) {
                $sewingSteps[$s['key']] = $s['label'];
            }
            $sewingSteps['qc_phase_1'] = 'QC Phase 1';
            $sewingSteps['iron'] = 'Iron';
            $sewingSteps['qc_phase_2'] = 'QC Phase 2';
        } else {
            $sewingSteps = [
                'fold' => 'Fold',
                'lock' => 'Lock',
                'down' => 'Down',
                'neck_join' => 'Neck Join',
                'neck_finishing' => 'Neck Finishing',
                'qc_phase_1' => 'QC Phase 1',
                'iron' => 'Iron',
                'qc_phase_2' => 'QC Phase 2',
            ];
        }

        $stepTotals = [];
        foreach ($sewingSteps as $stepKey => $stepLabel) {
            $colDozens = $stepKey . '_dozens';
            $colPieces = $stepKey . '_pieces';
            $totalPieces = \App\Support\Decimal::sum(
                $sewingRows->map(function ($r) use ($stepKey, $colDozens, $colPieces) {
                    if (isset($r->stage_data['total_pieces']) && ($r->stage_data['step'] ?? null) === $stepKey) {
                        return (string) $r->stage_data['total_pieces'];
                    }
                    if ($r->job?->current_step === $stepKey && isset($r->stage_data['dozens'])) {
                        return (string) \App\Support\Decimal::of($r->stage_data['dozens'])->multipliedBy(12)->plus($r->stage_data['pieces'] ?? 0);
                    }
                    if (isset($r->{$colDozens})) {
                        return (string) \App\Support\Decimal::of($r->{$colDozens})->multipliedBy(12)->plus($r->{$colPieces} ?? 0);
                    }
                    return '0';
                })
            );
            $totalDozens = \App\Support\CuttingQuantity::dozens($totalPieces);
            $stepTotals[$stepKey] = [
                'pieces' => $totalPieces,
                'dozens' => $totalDozens,
            ];
        }

        $totalAltered = (int) \App\Support\Decimal::sum($sewingRows->map(fn($r) => (int) $r->qc_phase_1_altered_pieces + (int) $r->qc_phase_2_altered_pieces));
        $totalRejected = (int) \App\Support\Decimal::sum($sewingRows->map(fn($r) => (int) $r->rejected_pieces));

        $qc2DirectPassed = (int) ($stepTotals['qc_phase_2']['pieces'] ?? 0);
        $finishedPieces = (string) $qc2DirectPassed;
        $finishedDozens = \App\Support\CuttingQuantity::dozens($finishedPieces);
    @endphp

    @if($sewingRows->isEmpty())
        <div class="p-10 text-center text-muted">
            No sewing operations recorded for this lot yet.
            <div class="mt-3">
                <a class="btn btn-secondary text-xs" href="{{ route('sewing-jobs.index', ['lot_id' => $lot->id, 'workflow' => $lot->isUnderpants() ? 'underpants' : 'sando']) }}">Go to Sewing &rarr;</a>
            </div>
        </div>
    @else
        <div class="grid gap-3 p-6 grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 border-b border-line">
            @foreach($sewingSteps as $stepKey => $stepLabel)
                <div class="rounded-xl border border-line bg-raised/40 p-4">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-muted">{{ $stepLabel }}</span>
                    <div class="text-lg font-bold text-ink mt-1">
                        {{ \App\Support\Decimal::display($stepTotals[$stepKey]['pieces'], 0, true) }} <span class="text-xs font-normal text-muted">pcs</span>
                    </div>
                    <div class="text-xs text-muted mt-0.5">
                        {{ $stepTotals[$stepKey]['dozens'] }} doz
                    </div>
                </div>
            @endforeach
        </div>

        <div class="p-6 bg-surface/50 border-b border-line flex flex-wrap items-center justify-between gap-4 text-sm">
            <div class="flex flex-wrap items-center gap-3">
                <div>
                    <span class="font-semibold text-ink">Finished Garments (QC 2 Passed):</span>
                    <span class="font-bold text-accent ml-1">{{ \App\Support\Decimal::display($finishedPieces, 0, true) }} pcs</span>
                    <span class="text-muted text-xs">({{ $finishedDozens }} dozen)</span>
                </div>
                @if($totalAltered > 0)
                    <span class="text-blue-700 font-semibold">&bull; {{ \App\Support\Decimal::display($totalAltered, 0, true) }} pcs altered</span>
                @endif
                @if($totalRejected > 0)
                    <span class="text-rose-700 font-semibold">&bull; {{ \App\Support\Decimal::display($totalRejected, 0, true) }} pcs rejected</span>
                @endif
            </div>
            <div class="text-xs text-muted">
                {{ $sewingRows->pluck('sewing_job_id')->unique()->count() }} sewing execution jobs logged
            </div>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Station</th>
                        <th>Operator (Staff)</th>
                        <th>Batch / Color / DIA</th>
                        <th class="number">Completed / Passed</th>
                        <th class="number">Alter / Reject Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($sewingRows->sortByDesc(fn($r) => $r->job?->sewing_date?->timestamp ?? 0) as $row)
                        @php
                            $stepName = $row->job?->current_step ?? 'fold';
                            $rowCompletedPieces = (string) ($row->stage_data['total_pieces'] ?? (isset($row->{$stepName . '_dozens'}) ? \App\Support\Decimal::of($row->{$stepName . '_dozens'})->multipliedBy(12)->plus($row->{$stepName . '_pieces'} ?? 0) : '0'));
                            $rowCompletedDozens = $row->stage_data['dozens'] ?? $row->{$stepName . '_dozens'} ?? 0;
                            $rowCompletedPiecesRemainder = $row->stage_data['pieces'] ?? $row->{$stepName . '_pieces'} ?? 0;
                        @endphp
                        <tr>
                            <td>{{ $row->job?->sewing_date?->format('d/m/y') ?? '—' }}</td>
                            <td>
                                <span class="pill font-medium uppercase text-xs">
                                    {{ str_replace('_', ' ', $stepName) }}
                                </span>
                            </td>
                            <td class="font-medium text-ink">{{ $row->job?->staff?->name ?? '—' }}</td>
                            <td>
                                <strong>{{ $row->color }}</strong> · DIA {{ $row->dia }}
                                @if($row->sourceBodyRow || $row->sourceNeckRow)
                                    <span class="hint block text-[11px]">Body #{{ $row->source_body_row_id }} · Neck #{{ $row->source_neck_row_id }}</span>
                                @endif
                            </td>
                            <td class="number font-semibold">
                                {{ $rowCompletedDozens }} doz {{ $rowCompletedPiecesRemainder }} pc
                                <span class="hint block text-[11px]">({{ \App\Support\Decimal::display($rowCompletedPieces, 0, true) }} pcs)</span>
                            </td>
                            <td class="number text-xs">
                                @if(in_array($stepName, ['qc_phase_1', 'qc_phase_2'], true))
                                    <div class="flex flex-col items-end gap-0.5">
                                        @if($row->{$stepName.'_altered_pieces'} > 0)
                                            <span class="text-blue-700 font-medium">Altered: {{ $row->{$stepName.'_altered_pieces'} }} pcs</span>
                                        @endif
                                        @if($row->{$stepName.'_rejected_pieces'} > 0)
                                            <span class="text-rose-700 font-semibold">Rejected: {{ $row->{$stepName.'_rejected_pieces'} }} pcs</span>
                                        @endif
                                        @if(!$row->{$stepName.'_altered_pieces'} && !$row->{$stepName.'_rejected_pieces'})
                                            <span class="text-emerald-700 font-medium">100% Passed</span>
                                        @endif
                                    </div>
                                @elseif($stepName === 'neck_finishing' && $row->rejected_pieces > 0)
                                    <span class="text-rose-700 font-semibold">{{ $row->rejected_pieces }} pcs rejected</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                @if($row->job)
                                    <a class="link text-xs" href="{{ route('sewing-jobs.show', $row->job) }}">View job &nearr;</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
</x-app-layout>
