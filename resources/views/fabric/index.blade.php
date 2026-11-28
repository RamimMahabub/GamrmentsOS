<x-app-layout>
    @php
        $toLb = fn (string|int|float $kg): string => \App\Support\Decimal::display((string) ((float) $kg * 2.20462262185));
    @endphp
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-2.5">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-ink">কাপড় · Fabric</h1>
                <p class="text-xs text-muted">ডাইং থেকে ফেরত কাপড়ের খাতা · Returned fabric ready for cutting.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a class="btn btn-secondary" href="{{ route('fabric.market-lot.create') }}">
                    <x-icon name="plus" class="h-4 w-4"/>
                    নতুন মার্কেট কাপড় · Add Market Rolls
                </a>
                <a class="btn btn-primary" href="{{ route('cutting.body.create') }}">
                    <x-icon name="scissors" class="h-4 w-4"/>
                    কাটিংয়ে পাঠান · Send to Cutting
                </a>
            </div>
        </div>
    </x-slot>

    <div class="panel overflow-hidden border border-line bg-surface">
        {{-- 4-Tab Bar + Search --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line bg-canvas/50 px-4 py-3">
            <div class="stage-tabs">
                <a href="{{ route('yarns.index', ['tab' => 'yarn']) }}" class="stage-tab">
                    <span class="stage-tab-num">১</span><span>সুতা</span><span class="stage-tab-sub">Yarn</span>
                </a>
                <a href="{{ route('yarns.index', ['tab' => 'knitting']) }}" class="stage-tab">
                    <span class="stage-tab-num">২</span><span>নিটিং</span><span class="stage-tab-sub">Knitting</span>
                </a>
                <a href="{{ route('yarns.index', ['tab' => 'dyeing']) }}" class="stage-tab">
                    <span class="stage-tab-num">৩</span><span>ডাইং</span><span class="stage-tab-sub">Dyeing</span>
                </a>
                <span class="stage-tab is-active">
                    <span class="stage-tab-num">৪</span><span>কাপড়</span><span class="stage-tab-sub">Fabric</span><span class="stage-tab-count">{{ $lotSummaries->count() }}</span>
                </span>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <div class="flex items-center gap-1">
                    <a href="{{ route('fabric.index', array_merge(request()->query(), ['status' => 'all'])) }}"
                       class="pill text-xs {{ $status === 'all' ? 'ring-1 ring-accent font-bold bg-raised' : 'hover:bg-raised' }}">সব · All</a>
                    <a href="{{ route('fabric.index', array_merge(request()->query(), ['status' => 'available'])) }}"
                       class="pill text-xs {{ $status === 'available' ? 'ring-1 ring-accent font-bold bg-raised' : 'hover:bg-raised' }}">মজুদ · Available</a>
                    <a href="{{ route('fabric.index', array_merge(request()->query(), ['status' => 'exhausted'])) }}"
                       class="pill text-xs {{ $status === 'exhausted' ? 'ring-1 ring-accent font-bold bg-raised' : 'hover:bg-raised' }}">শেষ · Cut</a>
                </div>
                <a class="stage-add-btn" href="{{ route('fabric.market-lot.create') }}">
                    <span class="stage-add-btn-icon"><x-icon name="plus" class="h-3.5 w-3.5"/></span>
                    <span>মার্কেট কাপড়</span><span class="stage-add-btn-sub">Add Market Rolls</span>
                </a>
                <form method="GET" action="{{ route('fabric.index') }}" class="flex items-center gap-1.5">
                    @if($status !== 'all')
                        <input type="hidden" name="status" value="{{ $status }}">
                    @endif
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 text-muted">
                            <x-icon name="search" class="h-3.5 w-3.5"/>
                        </span>
                        <input type="text" name="q" value="{{ request('q') }}" placeholder="খুঁজুন · Search..." class="w-44 rounded-lg border border-line bg-surface py-1.5 pl-8 pr-3 text-xs">
                    </div>
                    @if(request()->filled('q'))
                        <a href="{{ route('fabric.index') }}" class="text-xs text-muted hover:text-ink">Reset</a>
                    @endif
                </form>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-sm">
                <thead>
                    <tr class="bg-raised/80 text-ink">
                        <th class="w-14 border border-line px-3 py-2.5 text-center font-semibold">ক্র:নং</th>
                        <th class="border border-line px-3 py-2.5 text-left font-semibold">লট · Lot Identity</th>
                        <th class="border border-line px-3 py-2.5 text-left font-semibold">ডাইং পার্টনার · Dyeing House</th>
                        <th class="border border-line px-3 py-2.5 text-left font-semibold">রঙ ও ডায়া · Colors &amp; DIAs</th>
                        <th class="border border-line px-3 py-2.5 text-right font-semibold">মোট কাপড় · Returned</th>
                        <th class="border border-line px-3 py-2.5 text-right font-semibold">কাটিং হয়েছে · Cut</th>
                        <th class="border border-line px-3 py-2.5 text-right font-semibold">মজুদ আছে · Available Fabric</th>
                        <th class="border border-line px-3 py-2.5 text-center font-semibold">কাজ · Action</th>
                    </tr>
                </thead>
                <tbody>
                    @php $sumRet = 0; $sumCut = 0; $sumAvail = 0; @endphp
                    @forelse($lotSummaries as $index => $item)
                        @php
                            $lot = $item['lot'];
                            $sumRet += (float) $item['returned_kg'];
                            $sumCut += (float) $item['cut_weight_kg'];
                            $sumAvail += (float) $item['remaining_kg'];
                        @endphp
                        <tr class="hover:bg-[#edf3dc]/60 even:bg-canvas/40">
                            <td class="border border-line px-3 py-2.5 text-center font-mono text-muted">{{ $index + 1 }}</td>
                            <td class="border border-line px-3 py-2.5 font-mono font-semibold whitespace-nowrap">
                                <a href="{{ route('fabric.show', $lot) }}" class="hover:underline">{{ $lot->lot_number }}</a>
                                @if($lot->product_type !== 'sando')
                                    <span class="pill ml-1 text-[10px]">{{ ucfirst($lot->product_type) }}</span>
                                @endif
                                @if($lot->fabric_source === 'market_purchase')
                                    <span class="block text-[10px] font-sans text-blue-700">মার্কেট · Market</span>
                                @endif
                            </td>
                            <td class="border border-line px-3 py-2.5 font-semibold text-ink">
                                {{ $item['dyeing_houses']->isNotEmpty() ? $item['dyeing_houses']->implode(', ') : '—' }}
                            </td>
                            <td class="border border-line px-3 py-2.5">
                                <div class="flex flex-wrap items-center gap-1 max-w-sm">
                                    @foreach($item['colors'] as $c)
                                        <span class="inline-flex items-center gap-1 rounded border border-line bg-surface px-1.5 py-0.5 text-xs font-medium text-ink">
                                            <span class="h-2 w-2 rounded-full border border-line shrink-0" style="background-color: {{ $c['hex'] }}"></span>
                                            {{ $c['name'] }}
                                        </span>
                                    @endforeach
                                    @foreach($item['dias'] as $dia)
                                        <span class="pill font-mono text-[10px] px-1.5">D{{ $dia }}</span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="border border-line px-3 py-2.5 text-right tabular-nums whitespace-nowrap">
                                <div class="font-semibold text-ink">{{ $item['returned_kg'] }} kg</div>
                                <div class="text-xs text-muted">{{ $toLb($item['returned_kg']) }} lb</div>
                            </td>
                            <td class="border border-line px-3 py-2.5 text-right tabular-nums whitespace-nowrap">
                                <div class="font-medium text-muted">{{ $item['cut_weight_kg'] }} kg</div>
                                <div class="text-xs text-muted">{{ $toLb($item['cut_weight_kg']) }} lb</div>
                            </td>
                            <td class="border border-line px-3 py-2.5 text-right tabular-nums whitespace-nowrap">
                                @if(! $item['is_exhausted'])
                                    <div class="font-bold text-accent">{{ $item['remaining_kg'] }} kg</div>
                                    <div class="text-xs text-muted">{{ $toLb($item['remaining_kg']) }} lb</div>
                                @else
                                    <span class="pill text-xs text-muted">শেষ · All Cut</span>
                                @endif
                            </td>
                            <td class="border border-line px-3 py-2.5 text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <a class="btn btn-secondary btn-xs" href="{{ route('fabric.show', $lot) }}">দেখুন · View Details</a>
                                    @if(! $item['is_exhausted'])
                                        <a class="btn btn-primary btn-xs" href="{{ $lot->product_type !== 'sando' ? route('cutting.cutting.create') : route('cutting.body.create') }}">কাটিং →</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="border border-line px-4 py-8 text-center text-muted">
                                কোনো কাপড় মজুদ নেই · No fabric available yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if($lotSummaries->count())
                    <tfoot>
                        <tr class="bg-raised/90 font-bold text-ink">
                            <td colspan="4" class="border border-line px-3 py-3 text-right">সর্বমোট · Total</td>
                            <td class="border border-line px-3 py-3 text-right tabular-nums">
                                <div>{{ \App\Support\Decimal::display((string) $sumRet) }} kg</div>
                                <div class="text-xs font-normal text-muted">{{ $toLb($sumRet) }} lb</div>
                            </td>
                            <td class="border border-line px-3 py-3 text-right tabular-nums">
                                <div>{{ \App\Support\Decimal::display((string) $sumCut) }} kg</div>
                                <div class="text-xs font-normal text-muted">{{ $toLb($sumCut) }} lb</div>
                            </td>
                            <td class="border border-line px-3 py-3 text-right tabular-nums text-accent">
                                <div>{{ \App\Support\Decimal::display((string) $sumAvail) }} kg</div>
                                <div class="text-xs font-normal text-muted">{{ $toLb($sumAvail) }} lb</div>
                            </td>
                            <td class="border border-line px-3 py-3"></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
</x-app-layout>