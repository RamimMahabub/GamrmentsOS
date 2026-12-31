<x-app-layout>
<x-slot name="header"><x-page-heading :title="'কাটিং খাতা · '.($type === 'cutting' ? 'Underpants Cutting' : ($type === 'rib' && $job->rows->first()?->lot?->isUnderpants() ? 'Underpants Rib' : ($type === 'rib' ? 'Sando Rib' : ucfirst($type)))).' #'.$job->id"><a class="btn btn-secondary" href="{{ route('cutting.'.$type.'.index', $type === 'rib' && $job->rows->first()?->lot?->isUnderpants() ? ['product' => 'underpants'] : []) }}">পিছনে · Back</a><a class="btn btn-primary" href="{{ route('cutting.'.$type.'.edit',$job) }}">এডিট · Edit</a><x-delete-button :action="route('cutting.'.$type.'.destroy',$job)"/></x-page-heading></x-slot>
<x-cutting-flow :type="$type" :product="$job->rows->first()?->lot?->isUnderpants() ? 'underpants' : null"/>
@php
    $displayBatches = $job->rows->pluck('batch_number')->filter()->unique()->values();
    if ($displayBatches->isEmpty() && $job->batch_number) {
        $displayBatches = collect([$job->batch_number]);
    }
@endphp
<div class="panel p-5 mb-4"><p class="font-semibold">{{ $job->cutting_date->format('d/m/y') }} &middot; <a class="link" href="{{ route('staffs.show',$job->staff) }}">{{ $job->staff->name }}</a></p>@if($displayBatches->isNotEmpty())<p class="mt-1 text-sm">Cutting batch: @foreach($displayBatches as $batchName)@if(! $loop->first), @endif<a class="link font-bold" href="{{ route('cutting-batches.show', ['batch' => $batchName]) }}">{{ $batchName }}</a>@endforeach</p>@endif@if($job->notes)<p class="mt-1 text-sm">{{ $job->notes }}</p>@endif</div>
@if($type === 'neck' && $job->rows->contains(fn($row) => $row->source_body_row_id === null))<div class="panel p-4 mb-4"><strong>বডি সোর্স যাচাই করুন · Body source needs review</strong><p class="hint">Use Edit to select completed body batches.</p></div>@endif
@if($job->rows->contains(fn($row)=>$row->cut_weight_kg === null))<div class="panel p-4 mb-4"><strong>ফলাফল বাকি · Results pending</strong><p class="hint">এডিট করে ডজন/ওজন দিন · Use Edit to enter cutting results.</p></div>@endif

@php
    $toLb = fn (string|int|float $kg): string => \App\Support\Decimal::display((string) ((float) $kg * 2.20462262185));
    $grouped = $job->rows->groupBy(fn ($r) => $r->lot_id.'|'.$r->color.'|'.$r->dia);
    $tracksRollWeights = $job->rows->contains(fn ($r) => $r->lot ? $r->lot->tracksRollWeights() : true);
@endphp

<section class="panel overflow-hidden mb-4">
<div class="panel-head"><h2>কাটিং হিসাব · Summary by Lot, Color &amp; DIA</h2><span class="hint">{{ $grouped->count() }} গ্রুপ@if($tracksRollWeights) · {{ $job->rows->count() }} রোল@endif</span></div>
<div class="table-wrap"><table class="data-table border-collapse">
<thead><tr class="bg-[#f3f5f8]">
<th class="border border-line">লট · Lot</th>
<th class="border border-line">রঙ · Color</th>
<th class="border border-line">ডায়া · DIA</th>
@if($tracksRollWeights)<th class="number border border-line">রোল · Rolls</th>@endif
<th class="border border-line">অবস্থা · Status</th>
<th class="number border border-line">পরিমাণ · Dozen / Pc</th>
<th class="number border border-line">{{ $type === 'neck' ? 'Body input weight' : 'মোট ইনপুট · Input' }}</th>
<th class="number border border-line">কাটিং · Cut</th>
<th class="number border border-line">ফেরত কাপড় · Return fabric</th>
<th class="number border border-line">অপচয় / ঝুট · Waste / Jhut</th>
</tr></thead>
<tbody>
@php
    $grandInputKg = 0;
    $grandCutKg = 0;
    $grandRemKg = 0;
    $grandWasteKg = 0;
    $grandAnyDone = false;
@endphp
@foreach($grouped as $gIndex => $groupRows)
@php
    $first = $groupRows->first();
    $t = \App\Support\CuttingTotals::sum($groupRows);
    $inputKg = $groupRows->sum(fn ($r) => (float) $r->roll_weight_kg);
    $remKg = $groupRows->sum(fn ($r) => (float) ($r->remaining_fabric_kg ?? 0));
    $allDone = $groupRows->contains(fn ($r) => $r->cut_weight_kg !== null);
    $pieces = \App\Support\Decimal::sum($groupRows->map(fn ($r) => \App\Support\CuttingQuantity::pieces($r)));
    $grandInputKg += $inputKg;
    if ($t['completed_count']) {
        $grandAnyDone = true;
        $grandCutKg += (float) $t['cut_weight_kg'];
        $grandRemKg += $remKg;
        $grandWasteKg += (float) $t['waste_kg'];
    }
@endphp
<tr class="{{ $loop->even ? 'row-even bg-[#f7f9fc]' : 'bg-white' }}">
<td class="border border-line"><a class="link font-semibold" href="{{ route('lots.show', $first->lot_id) }}">{{ $first->lot->lot_number }}</a>@if($type === 'neck' && $first->sourceBodyRow)<a class="link block text-xs" href="{{ route('cutting.body.show', $first->sourceBodyRow->cutting_job_id) }}">Body #{{ $first->sourceBodyRow->cutting_job_id }}</a>@endif</td>
<td class="border border-line">{{ $first->color }}</td>
<td class="border border-line"><span class="pill">{{ $first->dia }}</span></td>
@if($tracksRollWeights)<td class="number border border-line">{{ $groupRows->count() }}</td>@endif
<td class="border border-line"><span class="pill">{{ $allDone ? 'সম্পন্ন · Done' : 'বাকি · Pending' }}</span></td>
<td class="number border border-line font-semibold">{{ $t['completed_count'] ? ($type === 'neck' ? \App\Support\CuttingQuantity::display($pieces) : $t['dozens'].' doz') : '—' }}</td>
<td class="number border border-line"><div>{{ \App\Support\Decimal::display((string) $inputKg) }} kg</div><div class="hint">{{ $toLb($inputKg) }} lb</div></td>
<td class="number border border-line">
    @if($t['completed_count'])
        <div class="font-semibold">{{ $t['cut_weight_kg'] }} kg</div>
        <div class="hint">{{ $toLb($t['cut_weight_kg']) }} lb</div>
    @else
        —
    @endif
</td>
<td class="number border border-line">
    @if($t['completed_count'])
        <div>{{ \App\Support\Decimal::display((string) $remKg) }} kg</div>
        <div class="hint">{{ $toLb($remKg) }} lb</div>
    @else
        —
    @endif
</td>
<td class="number border border-line">
    @if($t['completed_count'])
        <div class="font-semibold text-rose-700">{{ $t['waste_kg'] }} kg <span class="text-xs font-normal text-muted">({{ $t['waste_percent'] }}%)</span></div>
        <div class="hint">{{ $toLb($t['waste_kg']) }} lb</div>
    @else
        —
    @endif
</td>
</tr>
@endforeach
</tbody>
@if($grouped->isNotEmpty())
@php $grandWastePct = $grandInputKg > 0 && $grandAnyDone ? \App\Support\WasteCalculator::percent((string) $grandInputKg, (string) $grandCutKg) : null; @endphp
<tfoot>
<tr class="bg-[#eef3e8] font-semibold">
<td colspan="{{ $tracksRollWeights ? 6 : 5 }}" class="border border-line text-right">সর্বমোট · Total</td>
<td class="number border border-line"><div>{{ \App\Support\Decimal::display((string) $grandInputKg) }} kg</div><div class="hint font-normal">{{ $toLb($grandInputKg) }} lb</div></td>
<td class="number border border-line">
    @if($grandAnyDone)
        <div>{{ \App\Support\Decimal::display((string) $grandCutKg) }} kg</div>
        <div class="hint font-normal">{{ $toLb($grandCutKg) }} lb</div>
    @else
        —
    @endif
</td>
<td class="number border border-line">
    @if($grandAnyDone)
        <div>{{ \App\Support\Decimal::display((string) $grandRemKg) }} kg</div>
        <div class="hint font-normal">{{ $toLb($grandRemKg) }} lb</div>
    @else
        —
    @endif
</td>
<td class="number border border-line">
    @if($grandAnyDone)
        <div class="text-rose-700">{{ \App\Support\Decimal::display((string) $grandWasteKg) }} kg @if($grandWastePct !== null)<span class="text-xs font-normal text-muted">({{ $grandWastePct }}%)</span>@endif</div>
        <div class="hint font-normal">{{ $toLb($grandWasteKg) }} lb</div>
    @else
        —
    @endif
</td>
</tr>
</tfoot>
@endif
</table></div>
</section>

@if($tracksRollWeights)
<details class="panel overflow-hidden mb-4">
<summary class="panel-head cursor-pointer select-none"><h2>রোল অনুযায়ী বিবরণ · Roll-by-roll details ({{ $job->rows->count() }} রোল)</h2><span class="hint">দেখতে ক্লিক করুন · Click to expand</span></summary>
<div class="table-wrap"><table class="data-table border-collapse">
<thead><tr class="bg-[#f3f5f8]">
<th class="border border-line">রোল · Roll</th>
<th class="border border-line">লট · Lot</th>
<th class="border border-line">রঙ · Color</th>
<th class="border border-line">ডায়া · DIA</th>
<th class="border border-line">অবস্থা · Status</th>
<th class="number border border-line">{{ $type === 'neck' ? 'পরিমাণ · Qty' : 'ডজন · Dozens' }}</th>
<th class="number border border-line">ওজন/ডজন · Wt/doz</th>
<th class="number border border-line">বাকি কাপড় · Remaining fabric</th>
<th class="number border border-line">{{ $type === 'neck' ? 'Body input weight' : 'ইনপুট · Input (kg)' }}</th>
<th class="number border border-line">কাটিং · Cut (kg)</th>
<th class="number border border-line">অপচয় · Waste (kg)</th>
<th class="number border border-line">অপচয় %</th>
</tr></thead>
<tbody>
@foreach($job->rows as $rowIndex => $row)
<tr class="{{ $rowIndex % 2 === 1 ? 'row-even bg-[#f7f9fc]' : 'bg-white' }}">
<td class="border border-line">{{ $row->roll->number }}@if($row->sourceBodyRow)<a class="link block text-xs" href="{{ route('cutting.body.show', $row->sourceBodyRow->cutting_job_id) }}">Body #{{ $row->sourceBodyRow->cutting_job_id }} → Neck #{{ $job->id }}</a>@endif</td>
<td class="border border-line"><a class="link" href="{{ route('lots.show',$row->lot_id) }}">{{ $row->lot->lot_number }}</a></td>
<td class="border border-line">{{ $row->color }}</td>
<td class="border border-line">{{ $row->dia }}</td>
<td class="border border-line"><span class="pill">{{ $row->cut_weight_kg === null ? 'বাকি · Pending' : 'সম্পন্ন · Done' }}</span></td>
<td class="number border border-line font-semibold">{{ $type === 'neck' ? \App\Support\CuttingQuantity::display(\App\Support\CuttingQuantity::pieces($row)) : ($row->dozens ?? '—') }}</td>
<td class="number border border-line">{{ $row->weight_per_dozen === null ? '—' : $row->weight_per_dozen.' '.$row->weight_unit }}@if($row->weight_is_automatic)<span class="hint block">Auto</span>@endif</td>
<td class="number border border-line">{{ $row->cut_weight_kg === null ? '—' : $row->remaining_fabric.' '.$row->remaining_fabric_unit }}</td>
<td class="number border border-line">@if($row->roll_weight_kg !== null)<div>{{ $row->roll_weight_kg }} kg</div><div class="hint">{{ $toLb($row->roll_weight_kg) }} lb</div>@else — @endif</td>
<td class="number border border-line">@if($row->cut_weight_kg !== null)<div class="font-semibold">{{ $row->cut_weight_kg }} kg</div><div class="hint">{{ $toLb($row->cut_weight_kg) }} lb</div>@else — @endif</td>
<td class="number border border-line">@if($row->waste_kg !== null)<div class="text-rose-700">{{ $row->waste_kg }} kg</div><div class="hint">{{ $toLb($row->waste_kg) }} lb</div>@else — @endif</td>
<td class="number border border-line">{{ $row->waste_percent !== null ? $row->waste_percent.'%' : '—' }}</td>
</tr>
@endforeach
</tbody></table></div>
</details>
@endif
</x-app-layout>