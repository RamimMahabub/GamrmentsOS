<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-2.5">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-ink">
                    @if($type === 'rib' && ($product ?? '') === 'underpants')
                        কাটিং খাতা · Underpants Rib Cutting
                    @elseif($type === 'rib')
                        কাটিং খাতা · Sando Rib Cutting
                    @elseif($type === 'cutting')
                        কাটিং খাতা · Underpants Cutting
                    @elseif($type === 'body')
                        কাটিং খাতা · Body Cutting
                    @elseif($type === 'neck')
                        কাটিং খাতা · Neck Cutting
                    @else
                        কাটিং খাতা · Cutting ({{ ucfirst($type) }})
                    @endif
                </h1>
                <p class="text-xs text-muted">Cutting Ledger</p>
            </div>
            <a class="btn btn-primary" href="{{ route('cutting.'.$type.'.create', ($type === 'rib' && ($product ?? '') === 'underpants') ? ['product' => 'underpants'] : []) }}">
                <x-icon name="plus" class="h-4 w-4"/>
                নতুন কাটিং · Add {{ ($type === 'rib' && ($product ?? '') === 'underpants') ? 'Underpants Rib' : ucfirst($type) }}
            </a>
        </div>
    </x-slot>

    @php
        $workflow = ($type === 'cutting' || ($type === 'rib' && ($product ?? '') === 'underpants')) ? 'underpants' : 'sando';
    @endphp
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2.5">
        <div class="stage-tabs">
            <span class="stage-tab is-active">
                <span class="stage-tab-num">১</span><span>কাটিং</span><span class="stage-tab-sub">Cutting</span>
            </span>
            <a href="{{ route('sewing-jobs.index', ['workflow' => $workflow]) }}" class="stage-tab">
                <span class="stage-tab-num">২</span><span>সুইং · আয়রন</span><span class="stage-tab-sub">Sewing · Iron</span>
            </a>
        </div>
        <div class="stage-tabs" role="group" aria-label="পণ্য মোড · Product mode">
            <a href="{{ route('cutting.body.index') }}" class="stage-tab {{ $workflow === 'sando' ? 'is-active' : '' }}">
                <span>স্যান্ডো (গেঞ্জি)</span><span class="stage-tab-sub">Sando (Undershirt)</span>
            </a>
            <a href="{{ route('cutting.cutting.index') }}" class="stage-tab {{ $workflow === 'underpants' ? 'is-active' : '' }}">
                <span>আন্ডারপ্যান্টস (বক্সার)</span><span class="stage-tab-sub">Underpants (Boxer / Underwear)</span>
            </a>
        </div>
    </div>

    <x-cutting-flow :type="$type" :product="$product ?? null"/>

    <div class="panel shadow-2xs border border-line bg-surface rounded-xl overflow-hidden">
        <div class="px-4 py-2.5 border-b border-line/70 flex flex-wrap items-center justify-between gap-2.5">
            <div>
                <span class="text-xs font-semibold text-ink">{{ $jobs->total() }} {{ Str::plural('Job', $jobs->total()) }}</span>
                <span class="text-[11px] text-muted ml-2">· ফেরত কাপড় মজুদে যোগ হয় · Remaining fabric returns to stock</span>
            </div>
            <form class="flex flex-wrap items-center gap-2" method="GET">
                @if(request('product'))
                    <input type="hidden" name="product" value="{{ request('product') }}">
                @endif
                <input id="from-date" type="date" name="from" value="{{ request('from') }}" aria-label="From Date" class="text-xs py-1 px-2 bg-surface border border-line rounded-lg text-ink">
                <span class="text-xs text-muted">-</span>
                <input id="to-date" type="date" name="to" value="{{ request('to') }}" aria-label="To Date" class="text-xs py-1 px-2 bg-surface border border-line rounded-lg text-ink">
                <select name="staff_id" class="text-xs py-1 px-2 bg-surface border border-line rounded-lg text-ink">
                    <option value="">সব মাস্টার · All Masters</option>
                    @foreach($staffs as $staff)
                        <option value="{{ $staff->id }}" @selected(request('staff_id')==$staff->id)>{{ $staff->name }}</option>
                    @endforeach
                </select>
                <select name="lot_id" class="text-xs py-1 px-2 bg-surface border border-line rounded-lg text-ink">
                    <option value="">সব লট · All Lots</option>
                    @foreach($lots as $lot)
                        <option value="{{ $lot->id }}" @selected(request('lot_id')==$lot->id)>{{ $lot->lot_number }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-secondary btn-xs">খুঁজুন · Filter</button>
                @if(request()->hasAny(['from', 'to', 'staff_id', 'lot_id', 'color']))
                    <a href="{{ route('cutting.'.$type.'.index', ($type === 'rib' && ($product ?? '') === 'underpants') ? ['product' => 'underpants'] : []) }}" class="text-xs text-muted hover:text-ink px-1">Reset</a>
                @endif
            </form>
        </div>

        @php
            $toLb = fn (string|int|float $kg): string => \App\Support\Decimal::display((string) ((float) $kg * 2.20462262185));
        @endphp
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-sm">
                <thead>
                    <tr class="bg-raised/80 text-ink">
                        <th class="w-14 border border-line px-3 py-2.5 text-center font-semibold">ক্র:নং</th>
                        <th class="border border-line px-3 py-2.5 text-left font-semibold">তারিখ · Date</th>
                        <th class="border border-line px-3 py-2.5 text-left font-semibold">কাটিং মাস্টার · Master</th>
                        <th class="border border-line px-3 py-2.5 text-left font-semibold">লট ও রঙ · Lot &amp; Color</th>
                        <th class="border border-line px-3 py-2.5 text-right font-semibold">কাপড় দিয়েছি · Given</th>
                        <th class="border border-line px-3 py-2.5 text-right font-semibold">ডজন · Dozens</th>
                        <th class="border border-line px-3 py-2.5 text-right font-semibold">কাটিং ওজন · Cut</th>
                        <th class="border border-line px-3 py-2.5 text-right font-semibold">ফেরত কাপড় · Return fabric</th>
                        <th class="border border-line px-3 py-2.5 text-right font-semibold">অপচয় / ঝুট · Waste / Jhut</th>
                        <th class="border border-line px-3 py-2.5 text-center font-semibold">কাজ · Action</th>
                    </tr>
                </thead>
                <tbody>
                    @php $sumGiven = 0; $sumDozens = 0; $sumCut = 0; $sumReturn = 0; $sumWaste = 0; @endphp
                    @forelse($jobs as $index => $job)
                        @php
                            $totals = \App\Support\CuttingTotals::sum($job->rows);
                            $givenKg = $job->rows->sum(fn ($r) => (float) $r->roll_weight_kg);
                            $returnKg = $job->rows->sum(fn ($r) => (float) ($r->remaining_fabric_kg ?? 0));
                            $sumGiven += $givenKg;
                            $sumReturn += $returnKg;
                            if ($totals['completed_count']) {
                                $sumDozens += (float) $totals['dozens'];
                                $sumCut += (float) $totals['cut_weight_kg'];
                                $sumWaste += (float) $totals['waste_kg'];
                            }
                        @endphp
                        <tr class="hover:bg-[#edf3dc]/60 even:bg-canvas/40">
                            <td class="border border-line px-3 py-2.5 text-center font-mono text-muted">{{ $jobs->firstItem() + $index }}</td>
                            <td class="border border-line px-3 py-2.5 tabular-nums whitespace-nowrap">
                                <a class="font-semibold text-ink hover:underline" href="{{ route('cutting.'.$type.'.show', $job) }}">{{ $job->cutting_date->format('d/m/y') }}</a>
                            </td>
                            <td class="border border-line px-3 py-2.5 font-semibold text-ink">
                                <a class="hover:underline" href="{{ route('staffs.show', $job->staff) }}">{{ $job->staff->name }}</a>
                            </td>
                            <td class="border border-line px-3 py-2.5">
                                <x-cutting-batches :rows="$job->rows" compact/>
                            </td>
                            <td class="border border-line px-3 py-2.5 text-right tabular-nums whitespace-nowrap">
                                <div class="font-semibold text-ink">{{ \App\Support\Decimal::display((string) $givenKg) }} kg</div>
                                <div class="text-xs text-muted">{{ $toLb($givenKg) }} lb</div>
                            </td>
                            <td class="border border-line px-3 py-2.5 text-right font-semibold tabular-nums whitespace-nowrap">
                                @if($totals['completed_count'])
                                    {{ $totals['dozens'] }}
                                @else
                                    <span class="text-xs text-amber-700">{{ $totals['pending_count'] }} pending</span>
                                @endif
                            </td>
                            <td class="border border-line px-3 py-2.5 text-right tabular-nums whitespace-nowrap">
                                @if($totals['completed_count'])
                                    <div class="font-semibold text-ink">{{ $totals['cut_weight_kg'] }} kg</div>
                                    <div class="text-xs text-muted">{{ $toLb($totals['cut_weight_kg']) }} lb</div>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="border border-line px-3 py-2.5 text-right tabular-nums whitespace-nowrap">
                                @if($totals['completed_count'])
                                    <div class="font-semibold text-accent">{{ \App\Support\Decimal::display((string) $returnKg) }} kg</div>
                                    <div class="text-xs text-muted">{{ $toLb($returnKg) }} lb</div>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="border border-line px-3 py-2.5 text-right tabular-nums whitespace-nowrap">
                                @if($totals['completed_count'])
                                    <div class="font-semibold text-rose-700">{{ $totals['waste_kg'] }} kg</div>
                                    <div class="text-xs text-muted">{{ $toLb($totals['waste_kg']) }} lb</div>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="border border-line px-3 py-2.5 text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <a class="btn btn-secondary btn-xs" href="{{ route('cutting.'.$type.'.edit', $job) }}">এডিট</a>
                                    <a class="btn btn-secondary btn-xs" href="{{ route('cutting.'.$type.'.show', $job) }}">দেখুন</a>
                                    <x-delete-button :action="route('cutting.'.$type.'.destroy', $job)" label="Delete job" icon="trash" class="btn btn-danger btn-xs cursor-pointer"/>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="border border-line px-4 py-8 text-center text-muted">
                                কোনো কাটিং এন্ট্রি নেই · No cutting jobs found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if($jobs->count())
                    <tfoot>
                        <tr class="bg-raised/90 font-bold text-ink">
                            <td colspan="4" class="border border-line px-3 py-3 text-right">সর্বমোট · Total</td>
                            <td class="border border-line px-3 py-3 text-right tabular-nums">
                                <div>{{ \App\Support\Decimal::display((string) $sumGiven) }} kg</div>
                                <div class="text-xs font-normal text-muted">{{ $toLb($sumGiven) }} lb</div>
                            </td>
                            <td class="border border-line px-3 py-3 text-right tabular-nums">{{ \App\Support\Decimal::display((string) $sumDozens, 2, true) }}</td>
                            <td class="border border-line px-3 py-3 text-right tabular-nums">
                                <div>{{ \App\Support\Decimal::display((string) $sumCut) }} kg</div>
                                <div class="text-xs font-normal text-muted">{{ $toLb($sumCut) }} lb</div>
                            </td>
                            <td class="border border-line px-3 py-3 text-right tabular-nums text-accent">
                                <div>{{ \App\Support\Decimal::display((string) $sumReturn) }} kg</div>
                                <div class="text-xs font-normal text-muted">{{ $toLb($sumReturn) }} lb</div>
                            </td>
                            <td class="border border-line px-3 py-3 text-right tabular-nums text-rose-700">
                                <div>{{ \App\Support\Decimal::display((string) $sumWaste) }} kg</div>
                                <div class="text-xs font-normal text-muted">{{ $toLb($sumWaste) }} lb</div>
                            </td>
                            <td class="border border-line px-3 py-3"></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>

        @if($jobs->hasPages())
            <div class="px-4 py-3 border-t border-line">
                {{ $jobs->links() }}
            </div>
        @endif
    </div>
</x-app-layout>