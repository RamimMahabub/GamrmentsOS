@props(['job'])
@php
    $grand = \App\Support\JobTotals::dyeing($job->colorBlocks->flatMap->rows);
    $tracksRolls = (bool) $job->enter_roll_weight;
    $colSpan = $tracksRolls ? 7 : 6;
@endphp
<div class="panel overflow-hidden dyeing-spreadsheet">
    <div class="panel-head">
        <div>
            <h2>{{ $tracksRolls ? 'ডাইং খাতা · Dyeing allocation & rolls' : 'ডাইং খাতা · Dyeing allocation' }}</h2>
            <p class="hint mt-1">রঙ ও ডায়া অনুযায়ী হিসাব · all weights in kg</p>
        </div>
        <span class="hint">{{ $job->colorBlocks->count() }} রঙ · colors</span>
    </div>
    <div class="table-wrap">
        <table class="data-table border-collapse">
            <thead>
                <tr class="bg-[#f3f5f8]">
                    <th class="border border-line">রঙ · COLOR</th>
                    <th class="border border-line">ডায়া · DIA</th>
                    <th class="number border border-line">দিয়েছি · GIVEN KG</th>
                    <th class="number border border-line">ফেরত পেয়েছি · RETURNED KG</th>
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
                        @php $rolls = collect($row->rolls ?? []); @endphp
                        <tr class="{{ $rowIndex % 2 === 1 ? 'row-even bg-[#f7f9fc]' : 'bg-white' }}">
                            <td class="border border-line dyeing-spreadsheet-color">{{ $block->color->name }}</td>
                            <td class="border border-line"><span class="pill">{{ $row->dia }}</span></td>
                            <td class="number border border-line">{{ $row->given_fabric_kg }} kg</td>
                            <td class="number border border-line">{{ $row->returned_fabric_kg !== null ? $row->returned_fabric_kg.' kg' : '—' }}</td>
                            <td class="number border border-line">{{ $row->waste_percent === null ? '—' : $row->waste_percent.'%' }}</td>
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
                        <td class="number border border-line">{{ $totals['given'] }} kg</td>
                        <td class="number border border-line">{{ $totals['returned'] !== null ? $totals['returned'].' kg' : '—' }}</td>
                        <td class="number border border-line">{{ $totals['waste'] === null ? '—' : $totals['waste'].'%' }}</td>
                        <td colspan="{{ $tracksRolls ? 2 : 1 }}" class="border border-line"></td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="bg-[#eef3e8] font-semibold">
                    <td colspan="2" class="border border-line">সর্বমোট · Grand total</td>
                    <td class="number border border-line">{{ $grand['given'] }} kg</td>
                    <td class="number border border-line">{{ $grand['returned'] === null ? '—' : $grand['returned'].' kg' }}</td>
                    <td class="number border border-line">{{ $grand['waste'] === null ? '—' : $grand['waste'].'%' }}</td>
                    <td colspan="{{ $tracksRolls ? 2 : 1 }}" class="border border-line"></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>