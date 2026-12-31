@props(['job'])
@php
    $totals = \App\Support\JobTotals::knitting($job);
    $toLb = fn (string|int|float $kg): string => \App\Support\Decimal::display((string) ((float) $kg * 2.20462262185));
@endphp
<div class="panel overflow-hidden">
    <div class="panel-head">
        <h2>নিটিং খাতা · Knitting output by DIA</h2>
        <span class="hint">kg &amp; lb</span>
    </div>
    <div class="table-wrap">
        <table class="data-table border-collapse">
            <thead>
                <tr class="bg-[#f3f5f8]">
                    <th class="border border-line">ডায়া · DIA</th>
                    @foreach($job->yarnLinks as $link)
                        <th class="number border border-line">{{ $link->yarn?->name ?? 'Yarn' }}</th>
                    @endforeach
                    <th class="number border border-line">সুতা দিয়েছি · TOTAL INPUT</th>
                    <th class="number border border-line">কাপড় পেয়েছি · FABRIC OUTPUT</th>
                    <th class="number border border-line">অপচয় · WASTE</th>
                </tr>
            </thead>
            <tbody>
                @foreach($job->diaRows as $rowIndex => $row)
                    <tr class="{{ $rowIndex % 2 === 1 ? 'row-even bg-[#f7f9fc]' : 'bg-white' }}">
                        <td class="border border-line"><span class="pill">{{ $row->dia }}</span></td>
                        @foreach($job->yarnLinks as $link)
                            @php $qty = (string) ($row->yarnLines->firstWhere('yarn_id', $link->yarn_id)?->quantity_kg ?? '0.000'); @endphp
                            <td class="number border border-line">
                                <div>{{ \App\Support\Decimal::display($qty) }} kg</div>
                                <div class="hint mt-1">{{ $toLb($qty) }} lb</div>
                            </td>
                        @endforeach
                        <td class="number border border-line">
                            <div>{{ \App\Support\Decimal::display((string) $row->input_kg) }} kg</div>
                            <div class="hint mt-1">{{ $toLb($row->input_kg) }} lb</div>
                        </td>
                        <td class="number border border-line">
                            <div class="font-semibold text-accent">{{ \App\Support\Decimal::display((string) $row->output_fabric_kg) }} kg</div>
                            <div class="hint mt-1">{{ $toLb($row->output_fabric_kg) }} lb</div>
                        </td>
                        @php $rowWasteKg = \App\Support\Decimal::scale(\App\Support\Decimal::of((string) $row->input_kg)->minus((string) $row->output_fabric_kg)); @endphp
                        <td class="number border border-line">
                            <div class="font-semibold text-rose-700">{{ \App\Support\Decimal::display($rowWasteKg) }} kg <span class="text-xs font-normal text-muted">({{ $row->waste_percent }}%)</span></div>
                            <div class="hint mt-1">{{ $toLb($rowWasteKg) }} lb</div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="bg-[#eef3e8] font-semibold">
                    <td class="border border-line" colspan="{{ $job->yarnLinks->count() + 1 }}">সর্বমোট · Total</td>
                    <td class="number border border-line">
                        <div>{{ \App\Support\Decimal::display($totals['input']) }} kg</div>
                        <div class="hint font-normal">{{ $toLb($totals['input']) }} lb</div>
                    </td>
                    <td class="number border border-line">
                        <div>{{ \App\Support\Decimal::display($totals['output']) }} kg</div>
                        <div class="hint font-normal">{{ $toLb($totals['output']) }} lb</div>
                    </td>
                    <td class="number border border-line">
                        @if($totals['waste'] !== null)
                            <div class="text-rose-700">{{ \App\Support\Decimal::display($totals['waste_kg']) }} kg <span class="text-xs font-normal text-muted">({{ $totals['waste'] }}%)</span></div>
                            <div class="hint font-normal">{{ $toLb($totals['waste_kg']) }} lb</div>
                        @else
                            —
                        @endif
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>