@props(['job'])
@php
    $grand = \App\Support\JobTotals::dyeing($job->colorBlocks->flatMap->rows);
    $tracksRolls = (bool) $job->enter_roll_weight;
    $colSpan = $tracksRolls ? 7 : 6;
    $toLb = fn (string|int|float $kg): string => \App\Support\Decimal::display((string) ((float) $kg * 2.20462262185));
@endphp
<div class="panel overflow-hidden dyeing-spreadsheet">
    <div class="panel-head">
        <div>
            <h2>{{ $tracksRolls ? 'ডাইং খাতা · Dyeing allocation & rolls' : 'ডাইং খাতা · Dyeing allocation' }}</h2>
            <p class="hint mt-1">রঙ ও ডায়া অনুযায়ী হিসাব · kg &amp; lb</p>
        </div>
        <span class="hint">{{ $job->colorBlocks->count() }} রঙ · colors</span>
    </div>
    <div class="table-wrap">
        <table class="data-table border-collapse">
            <thead>
                <tr class="bg-[#f3f5f8]">
                    <th class="border border-line">রঙ · COLOR</th>
                    <th class="border border-line">ডায়া · DIA</th>
                    <th class="number border border-line">দিয়েছি · GIVEN</th>
                    <th class="number border border-line">ফেরত পেয়েছি · RETURNED</th>
                    <th class="number border border-line">অপচয় · WASTE</th>
                    @if($tracksRolls)
                        <th class="border border-line">রোল নম্বর · ROLLS</th>
                        <th class="border border-line">রোল ওজন · WEIGHTS</th>
                    @else
                        <th class="number border border-line">মোট রোল · TOTAL ROLLS</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @foreach($job->colorBlocks as $blockIndex => $block)
                    @php $totals = \App\Support\JobTotals::dyeing($block->rows); @endphp
                    <tr class="dyeing-spreadsheet-group {{ $blockIndex % 2 === 0 ? 'dyeing-spreadsheet-group-even' : 'dyeing-spreadsheet-group-odd' }}">
                        <th colspan="{{ $colSpan }}" class="border border-line">
                            <span class="dyeing-spreadsheet-color-dot" style="background:{{ $block->color->hex ?? '#cbd9b6' }}"></span>
                            <span>রঙ {{ $blockIndex + 1 }} · {{ $block->color->name }}</span>
                        </th>
                    </tr>
                    @foreach($block->rows as $rowIndex => $row)
                        @php
                            $rolls = collect($row->rolls ?? []);
                            $rowWasteKg = $row->returned_fabric_kg !== null
                                ? \App\Support\Decimal::scale(\App\Support\Decimal::of((string) $row->given_fabric_kg)->minus((string) $row->returned_fabric_kg))
                                : null;
                        @endphp
                        <tr class="{{ $rowIndex % 2 === 1 ? 'row-even bg-[#f7f9fc]' : 'bg-white' }}">
                            <td class="border border-line dyeing-spreadsheet-color">{{ $block->color->name }}</td>
                            <td class="border border-line"><span class="pill">{{ $row->dia }}</span></td>
                            <td class="number border border-line">
                                <div>{{ $row->given_fabric_kg }} kg</div>
                                <div class="hint">{{ $toLb($row->given_fabric_kg) }} lb</div>
                            </td>
                            <td class="number border border-line">
                                @if($row->returned_fabric_kg !== null)
                                    <div>{{ $row->returned_fabric_kg }} kg</div>
                                    <div class="hint">{{ $toLb($row->returned_fabric_kg) }} lb</div>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="number border border-line">
                                @if($rowWasteKg !== null)
                                    <div class="font-semibold text-rose-700">{{ $rowWasteKg }} kg <span class="text-xs font-normal text-muted">({{ $row->waste_percent }}%)</span></div>
                                    <div class="hint">{{ $toLb($rowWasteKg) }} lb</div>
                                @else
                                    —
                                @endif
                            </td>
                            @if($tracksRolls)
                                <td class="border border-line" colspan="2">
                                    @if($rolls->count() > 5)
                                        <details>
                                            <summary class="cursor-pointer font-semibold text-accent">{{ $rolls->count() }} রোল · Expand rolls</summary>
                                            <div class="mt-2 max-h-60 overflow-y-auto space-y-1 text-xs">
                                                @foreach($rolls as $roll)
                                                    <div class="flex justify-between gap-3 border-b border-line/50 pb-0.5">
                                                        <span class="font-mono">{{ $roll['number'] }}</span>
                                                        <span class="tabular-nums">{{ $roll['weight'] }} {{ $roll['unit'] }} ({{ $roll['weight_kg'] }} kg)</span>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </details>
                                    @elseif($rolls->isNotEmpty())
                                        <div class="space-y-0.5 text-xs">
                                            @foreach($rolls as $roll)
                                                <div class="flex justify-between gap-3">
                                                    <span class="font-mono">{{ $roll['number'] }}</span>
                                                    <span class="tabular-nums">{{ $roll['weight'] }} {{ $roll['unit'] }} ({{ $roll['weight_kg'] }} kg)</span>
                                                </div>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="hint">নেই · None</span>
                                    @endif
                                </td>
                            @else
                                <td class="number border border-line">{{ $row->roll_count ?: '—' }}</td>
                            @endif
                        </tr>
                    @endforeach
                    <tr class="dyeing-spreadsheet-subtotal bg-[#f3f5f8] font-semibold">
                        <td colspan="2" class="border border-line">রঙের মোট · {{ $block->color->name }}</td>
                        <td class="number border border-line">
                            <div>{{ $totals['given'] }} kg</div>
                            <div class="hint font-normal">{{ $toLb($totals['given']) }} lb</div>
                        </td>
                        <td class="number border border-line">
                            @if($totals['returned'] !== null)
                                <div>{{ $totals['returned'] }} kg</div>
                                <div class="hint font-normal">{{ $toLb($totals['returned']) }} lb</div>
                            @else
                                —
                            @endif
                        </td>
                        <td class="number border border-line">
                            @if($totals['waste_kg'] !== null)
                                <div class="text-rose-700">{{ $totals['waste_kg'] }} kg <span class="text-xs font-normal text-muted">({{ $totals['waste'] }}%)</span></div>
                                <div class="hint font-normal">{{ $toLb($totals['waste_kg']) }} lb</div>
                            @else
                                —
                            @endif
                        </td>
                        <td colspan="{{ $tracksRolls ? 2 : 1 }}" class="border border-line"></td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="bg-[#eef3e8] font-semibold">
                    <td colspan="2" class="border border-line">সর্বমোট · Grand total</td>
                    <td class="number border border-line">
                        <div>{{ $grand['given'] }} kg</div>
                        <div class="hint font-normal">{{ $toLb($grand['given']) }} lb</div>
                    </td>
                    <td class="number border border-line">
                        @if($grand['returned'] !== null)
                            <div>{{ $grand['returned'] }} kg</div>
                            <div class="hint font-normal">{{ $toLb($grand['returned']) }} lb</div>
                        @else
                            —
                        @endif
                    </td>
                    <td class="number border border-line">
                        @if($grand['waste_kg'] !== null)
                            <div class="text-rose-700">{{ $grand['waste_kg'] }} kg <span class="text-xs font-normal text-muted">({{ $grand['waste'] }}%)</span></div>
                            <div class="hint font-normal">{{ $toLb($grand['waste_kg']) }} lb</div>
                        @else
                            —
                        @endif
                    </td>
                    <td colspan="{{ $tracksRolls ? 2 : 1 }}" class="border border-line"></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
