<x-app-layout>
    @php
        $toLb = fn (string|int|float $kg): string => \App\Support\Decimal::display((string) ((float) $kg * 2.20462262185));
    @endphp
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-ink">লট {{ $lot->lot_number }} · কাপড় · Fabric</h1>
                <p class="text-xs text-muted">রঙ ও ডায়া অনুযায়ী কাপড়ের হিসাব · Fabric balance by color &amp; DIA.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a class="btn btn-secondary btn-xs" href="{{ route('fabric.index') }}">
                    &larr; সব কাপড় · All Fabric
                </a>
                <a class="btn btn-secondary btn-xs" href="{{ route('lots.show', $lot) }}">
                    লট ট্রেস · Lot Trace &nearr;
                </a>
                <a class="btn btn-primary btn-xs" href="{{ $lot->isUnderpants() ? route('cutting.cutting.create') : route('cutting.body.create') }}">
                    <x-icon name="scissors" class="h-3.5 w-3.5"/>
                    কাটিংয়ে পাঠান · Send to Cutting
                </a>
            </div>
        </div>
    </x-slot>

    <!-- Lot Fabric Summary Cards (Total rolls only — no used/remaining roll counts) -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-4">
        <div class="rounded-xl border border-line bg-surface p-4">
            <span class="text-xs font-semibold text-muted uppercase tracking-wider">মোট কাপড় · Returned from Dyeing</span>
            <div class="text-xl font-bold text-ink mt-1">
                {{ $totalLotReturnedKg }} <span class="text-xs font-normal text-muted">kg</span>
            </div>
            <div class="text-xs text-muted mt-0.5">{{ $toLb($totalLotReturnedKg) }} lb @if($tracksRollWeights ?? true)· {{ $rollsData->count() }} মোট রোল · total rolls @endif</div>
        </div>

        <div class="rounded-xl border border-line bg-surface p-4">
            <span class="text-xs font-semibold text-muted uppercase tracking-wider">কাটিং হয়েছে · Consumed in Cutting</span>
            <div class="text-xl font-bold text-muted mt-1">
                {{ $totalLotUsedKg }} <span class="text-xs font-normal text-muted">kg</span>
            </div>
            <div class="text-xs text-muted mt-0.5">{{ $toLb($totalLotUsedKg) }} lb</div>
        </div>

        <div class="rounded-xl border border-line bg-surface p-4">
            <span class="text-xs font-semibold text-muted uppercase tracking-wider">মজুদ আছে · Current Available Fabric</span>
            <div class="text-xl font-bold text-accent mt-1">
                {{ $totalLotRemainingKg }} <span class="text-xs font-normal text-muted">kg</span>
            </div>
            <div class="text-xs text-muted mt-0.5">{{ $toLb($totalLotRemainingKg) }} lb</div>
        </div>
    </div>

    <!-- Balance by Color & DIA -->
    @if($grouped->isNotEmpty())
        <div class="panel border border-line bg-surface rounded-xl overflow-hidden mb-4">
            <div class="panel-head">
                <h2>রঙ ও ডায়া অনুযায়ী হিসাব · Color &amp; DIA Fabric Balance</h2>
                @if($tracksRollWeights ?? true)<span class="hint">{{ $rollsData->count() }} মোট রোল · total rolls</span>@endif
            </div>
            <div class="table-wrap">
                <table class="data-table border-collapse">
                    <thead>
                        <tr class="bg-[#f3f5f8]">
                            <th class="border border-line">রঙ · COLOR</th>
                            <th class="border border-line">ডায়া · DIA</th>
                            @if($tracksRollWeights ?? true)<th class="number border border-line">মোট রোল · TOTAL ROLLS</th>@endif
                            <th class="number border border-line">মোট কাপড় · RETURNED</th>
                            <th class="number border border-line">কাটিং হয়েছে · CUT</th>
                            <th class="number border border-line">মজুদ আছে · AVAILABLE</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $byColor = $grouped->groupBy('color')->sortKeys();
                        @endphp
                        @foreach($byColor as $colorName => $colorRows)
                            @php
                                $sortedRows = $colorRows->sortBy(fn ($r) => (int) $r['dia'])->values();
                                $colorHex = $sortedRows->first()['hex'] ?? '#cbd9b6';
                                $cRolls = $sortedRows->sum('total_rolls');
                                $cRet = $sortedRows->sum(fn ($r) => (float) $r['total_weight_kg']);
                                $cCut = $sortedRows->sum(fn ($r) => (float) $r['used_weight_kg']);
                                $cAvail = $sortedRows->sum(fn ($r) => (float) $r['remaining_weight_kg']);
                            @endphp
                            <tr class="dyeing-spreadsheet-group {{ $loop->even ? 'dyeing-spreadsheet-group-odd' : 'dyeing-spreadsheet-group-even' }}">
                                <th colspan="{{ ($tracksRollWeights ?? true) ? 6 : 5 }}" class="border border-line text-left">
                                    <span class="dyeing-spreadsheet-color-dot" style="background:{{ $colorHex }}"></span>
                                    <span>রঙ {{ $loop->iteration }} · {{ $colorName }}</span>
                                </th>
                            </tr>
                            @foreach($sortedRows as $gIdx => $grp)
                                <tr class="{{ $gIdx % 2 === 1 ? 'row-even bg-[#f7f9fc]' : 'bg-white' }}">
                                    <td class="border border-line font-semibold">{{ $grp['color'] }}</td>
                                    <td class="border border-line"><span class="pill font-mono font-bold text-xs">{{ $grp['dia'] }}</span></td>
                                    @if($tracksRollWeights ?? true)<td class="number border border-line">{{ $grp['total_rolls'] }}</td>@endif
                                    <td class="number border border-line">
                                        <div>{{ $grp['total_weight_kg'] }} kg</div>
                                        <div class="hint">{{ $toLb($grp['total_weight_kg']) }} lb</div>
                                    </td>
                                    <td class="number border border-line text-muted">
                                        <div>{{ $grp['used_weight_kg'] }} kg</div>
                                        <div class="hint">{{ $toLb($grp['used_weight_kg']) }} lb</div>
                                    </td>
                                    <td class="number border border-line">
                                        <div class="font-bold {{ (float)$grp['remaining_weight_kg'] > 0 ? 'text-accent' : 'text-muted' }}">{{ $grp['remaining_weight_kg'] }} kg</div>
                                        <div class="hint">{{ $toLb($grp['remaining_weight_kg']) }} lb</div>
                                    </td>
                                </tr>
                            @endforeach
                            <tr class="bg-[#f3f5f8] font-semibold">
                                <td colspan="2" class="border border-line">রঙের মোট · {{ $colorName }}</td>
                                @if($tracksRollWeights ?? true)<td class="number border border-line">{{ $cRolls }}</td>@endif
                                <td class="number border border-line">
                                    <div>{{ \App\Support\Decimal::display((string) $cRet) }} kg</div>
                                    <div class="hint font-normal">{{ $toLb($cRet) }} lb</div>
                                </td>
                                <td class="number border border-line">
                                    <div>{{ \App\Support\Decimal::display((string) $cCut) }} kg</div>
                                    <div class="hint font-normal">{{ $toLb($cCut) }} lb</div>
                                </td>
                                <td class="number border border-line text-accent">
                                    <div>{{ \App\Support\Decimal::display((string) $cAvail) }} kg</div>
                                    <div class="hint font-normal">{{ $toLb($cAvail) }} lb</div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="bg-[#eef3e8] font-semibold">
                            <td colspan="2" class="border border-line">সর্বমোট · Total</td>
                            @if($tracksRollWeights ?? true)<td class="number border border-line">{{ $rollsData->count() }}</td>@endif
                            <td class="number border border-line">
                                <div>{{ $totalLotReturnedKg }} kg</div>
                                <div class="hint font-normal">{{ $toLb($totalLotReturnedKg) }} lb</div>
                            </td>
                            <td class="number border border-line">
                                <div>{{ $totalLotUsedKg }} kg</div>
                                <div class="hint font-normal">{{ $toLb($totalLotUsedKg) }} lb</div>
                            </td>
                            <td class="number border border-line text-accent">
                                <div>{{ $totalLotRemainingKg }} kg</div>
                                <div class="hint font-normal">{{ $toLb($totalLotRemainingKg) }} lb</div>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @endif

    @if($tracksRollWeights ?? true)
    <!-- Collapsible Individual Roll Details (Hidden by default) -->
    <details class="panel border border-line bg-surface rounded-xl overflow-hidden">
        <summary class="panel-head cursor-pointer select-none">
            <h2>রোল অনুযায়ী বিবরণ · Itemized Rolls &amp; Cutting History ({{ $rollsData->count() }} মোট রোল)</h2>
            <span class="hint">দেখতে ক্লিক করুন · Click to expand</span>
        </summary>
        <div class="table-wrap">
            <table class="data-table border-collapse">
                <thead>
                    <tr class="bg-[#f3f5f8]">
                        <th class="border border-line">রোল · ROLL NUMBER</th>
                        <th class="border border-line">রঙ · COLOR</th>
                        <th class="border border-line">ডায়া · DIA</th>
                        <th class="number border border-line">মূল ওজন · ORIGINAL</th>
                        <th class="number border border-line">কাটিং · CUT</th>
                        <th class="number border border-line">মজুদ · REMAINING</th>
                        <th class="border border-line">অবস্থা · STATUS</th>
                        <th class="border border-line">কাটিং এন্ট্রি · CUTTING EXECUTIONS</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rollsData as $rIdx => $item)
                        @php
                            $roll = $item['roll'];
                            $colorObj = $roll->getEffectiveColor();
                            $dia = $roll->getEffectiveDia();
                        @endphp
                        <tr class="{{ $rIdx % 2 === 1 ? 'row-even bg-[#f7f9fc]' : 'bg-white' }}">
                            <td class="border border-line"><strong class="font-mono text-ink">{{ $roll->number }}</strong></td>
                            <td class="border border-line">{{ $colorObj?->name ?? '—' }}</td>
                            <td class="border border-line"><span class="pill font-mono font-bold text-xs">{{ $dia ?? '—' }}</span></td>
                            <td class="number border border-line">{{ $item['weight_kg'] }} kg</td>
                            <td class="number border border-line text-muted">{{ $item['used_weight_kg'] }} kg</td>
                            <td class="number border border-line font-bold {{ (float)$item['remaining_weight_kg'] > 0 ? 'text-accent' : 'text-zinc-400' }}">{{ $item['remaining_weight_kg'] }} kg</td>
                            <td class="border border-line">
                                @if($item['is_cut'])
                                    <span class="pill text-[11px]">Fully Cut</span>
                                @elseif($item['is_partial'])
                                    <span class="pill text-[11px]">Partially Cut</span>
                                @else
                                    <span class="pill text-[11px] text-emerald-800">Available</span>
                                @endif
                            </td>
                            <td class="border border-line text-xs">
                                @forelse($roll->cuttingRows as $cRow)
                                    <a href="{{ route('cutting.'.$cRow->cutting_type.'.show', $cRow->cutting_job_id) }}" class="link block">
                                        {{ ucfirst($cRow->cutting_type) }} #{{ $cRow->cutting_job_id }} · {{ $cRow->roll_weight_kg }} kg
                                    </a>
                                @empty
                                    <span class="hint">—</span>
                                @endforelse
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </details>
    @endif
</x-app-layout>