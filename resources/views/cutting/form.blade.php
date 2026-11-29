<x-app-layout><x-slot name="header"><x-page-heading :title="($job->exists ? 'কাটিং এডিট · Edit' : 'নতুন কাটিং · Add').' ('.($type === 'cutting' ? 'Underpants Cutting' : ($type === 'rib' && ($product ?? '') === 'underpants' ? 'Underpants Rib' : ($type === 'rib' ? 'Sando Rib' : ucfirst($type)))).')'"><a class="btn btn-secondary" href="{{ route('cutting.'.$type.'.index', ($type === 'rib' && ($product ?? '') === 'underpants') ? ['product' => 'underpants'] : []) }}">পিছনে · Back</a></x-page-heading></x-slot>
<x-cutting-flow :type="$type" :product="$product ?? ($job->exists && $job->rows->first()?->lot?->isUnderpants() ? 'underpants' : null)"/>
<form method="POST" action="{{ $job->exists ? route('cutting.'.$type.'.update',$job) : route('cutting.'.$type.'.store') }}" x-data="cuttingForm(@js($form))" class="space-y-4">@csrf @if($job->exists) @method('PUT') @endif
@php
    $cuttingRatesSetting = \App\Models\Setting::getValue('cutting_rates', ['body' => '0', 'cutting' => '0', 'neck' => '0', 'rib' => '0']);
    $defaultCutRate = (string) ($cuttingRatesSetting[$type] ?? ($type === 'cutting' ? ($cuttingRatesSetting['body'] ?? '0') : '0'));
    $costCurrency = \App\Models\Setting::getValue('currency_label', '৳');
@endphp
<section class="panel p-5 space-y-4">
    <div class="grid gap-4 sm:grid-cols-4">
        <label class="field">তারিখ · Date<input type="date" required name="cutting_date" value="{{ old('cutting_date',$job->cutting_date?->toDateString() ?? now()->toDateString()) }}"></label>
        <label class="field">কাটিং মাস্টার · Cutting man<select required name="staff_id"><option value="">মাস্টার বাছাই করুন · Choose staff</option>@foreach($staffs as $staff)<option value="{{ $staff->id }}" @selected(old('staff_id',$job->staff_id)==$staff->id)>{{ $staff->name }}</option>@endforeach</select></label>
        <label class="field">
            <span>এই ধাপের রেট / ডজন ({{ $costCurrency }}) · Step Rate / Doz</span>
            <input type="number" step="0.01" min="0" name="rate_per_dozen" value="{{ old('rate_per_dozen', $job->rate_per_dozen !== null ? number_format((float) $job->rate_per_dozen, 2, '.', '') : '') }}" placeholder="ডিফল্ট · Default: {{ $costCurrency }}{{ number_format((float) $defaultCutRate, 2) }}">
        </label>
        <label class="field">নোট · Notes<input type="text" name="notes" value="{{ old('notes',$job->notes) }}" placeholder="Optional note..."></label>
    </div>
    <x-additional-costs-input
        :items="$job->additional_costs ?? []"
        :presets="['Carrying Cost', 'Labour Cost', 'Helper Cost']"
        title="কাটিং অতিরিক্ত খরচ · Cutting Additional Costs (Optional)"
        subtitle="গাড়ি ভাড়া, লেবার বা এই কাটিং ধাপের অন্যান্য খরচ · Add carrying, labour, or other cutting costs."
        :currency="$costCurrency"
    />
</section>

@if($job->exists)
<section class="panel">
    <div class="panel-head flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2>{{ $type === 'neck' ? 'বডি ব্যাচ · Selected body batches' : 'কাটিং হিসাব · Selected fabric' }}</h2>
            <span class="hint">{{ $type === 'neck' ? 'ডায়া অনুযায়ী ডজন ও পিস লিখুন · Enter dozen & pieces by DIA.' : 'মোট ওজন অনুযায়ী ডজন ও পিস লিখুন · Enter dozen & pieces by total weight.' }}</span>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <label x-show="lotTracksRolls" x-cloak class="roll-group-select text-xs"><input type="checkbox" x-model="selectByRoll">রোল দিয়ে দেখুন · Select by roll</label>
            <button type="submit" class="btn btn-primary btn-sm" :disabled="invalid">
                সেভ করুন · Save changes
            </button>
        </div>
    </div>
<div x-show="!showRollMode" class="table-wrap"><table class="data-table border-collapse"><thead><tr class="bg-[#f3f5f8]"><th class="border border-line">লট / রঙ / ডায়া · Lot / Color / DIA</th><th class="number border border-line">{{ $type === 'neck' ? 'বডি ওজন · Body input' : 'মোট ওজন · Input' }}</th><th class="border border-line">ডজন ও পিস · Dozen &amp; Pc</th><th class="border border-line"><span>{{ $type === 'neck' ? 'ওজন/ডজন · Wt/doz after neck' : 'ওজন/ডজন রিব সহ · Wt/doz with rib' }}</span><div class="mt-1 flex gap-1 text-[10px] font-normal"><button type="button" @click="setGroupWeightUnit('lb')" :class="groupWeightUnit==='lb' ? 'rounded bg-accent-soft px-2 py-0.5 text-accent font-semibold' : 'px-2 py-0.5'">LB</button><button type="button" @click="setGroupWeightUnit('kg')" :class="groupWeightUnit==='kg' ? 'rounded bg-accent-soft px-2 py-0.5 text-accent font-semibold' : 'px-2 py-0.5'">KG</button></div></th>@if($type !== 'neck')<th class="border border-line"><span>ফেরত কাপড় · Return fabric</span><div class="mt-1 flex gap-1 text-[10px] font-normal"><button type="button" @click="setGroupRemainingUnit('lb')" :class="groupRemainingUnit==='lb' ? 'rounded bg-accent-soft px-2 py-0.5 text-accent font-semibold' : 'px-2 py-0.5'">LB</button><button type="button" @click="setGroupRemainingUnit('kg')" :class="groupRemainingUnit==='kg' ? 'rounded bg-accent-soft px-2 py-0.5 text-accent font-semibold' : 'px-2 py-0.5'">KG</button></div></th>@endif<th class="number border border-line">কাটিং · Cut</th><th class="number border border-line">অপচয় / ঝুট · Waste / Jhut</th><th class="number border border-line">অপচয় %</th><th class="border border-line"></th></tr></thead><tbody>
<template x-for="(group, gIndex) in groupedRows" :key="group.key"><tr :class="gIndex % 2 === 1 ? 'row-even bg-[#f7f9fc]' : 'bg-white'">
<td class="border border-line"><div class="font-semibold text-ink" x-text="group.lot + ' / ' + group.color + ' / DIA ' + group.dia"></div><div class="hint" x-show="lotTracksRolls" x-text="group.count + ' {{ $type === 'neck' ? 'ব্যাচ · batches' : 'রোল · rolls' }}'"></div>@if($type === 'neck')<div class="hint" x-show="group.availableQtyStr" x-text="'Available: ' + group.availableQtyStr"></div>@endif<p class="text-danger text-xs" x-show="group.invalid">{{ $type === 'neck' ? 'Quantity or cut weight exceeds available body input.' : 'Cut weight plus remaining fabric exceeds input weight.' }}</p></td>
<td class="number border border-line"><div class="font-semibold" x-text="group.inputKgStr + ' kg'"></div><div class="hint" x-text="format(fromKg(group.inputKgStr, 'lb')) + ' lb'"></div></td>
<td class="border border-line"><div class="flex items-center gap-2"><label class="block"><span class="block text-[10px] text-muted">ডজন · Doz</span><input type="number" min="0" step="1" class="w-20 font-semibold" x-model="groupInputs[group.key].dozens" @input="applyGroupResult(group.key)" placeholder="0"></label><label class="block"><span class="block text-[10px] text-muted">পিস · Pc</span><input type="number" min="0" step="1" class="w-16 font-semibold" x-model="groupInputs[group.key].pieces" @input="applyGroupResult(group.key)" placeholder="0"></label></div></td>
<td class="border border-line"><input class="w-28 font-mono text-xs font-semibold px-2 py-1 border rounded" type="text" inputmode="decimal" :placeholder="group.autoWt || 'Auto'" x-model="groupInputs[group.key].weight_per_dozen" @input="applyGroupResult(group.key)"><div class="text-[11px] mt-1" x-show="!String(groupInputs[group.key].weight_per_dozen ?? '').trim() && group.autoWt"><span class="text-emerald-700 font-mono">Auto: <strong x-text="group.autoWt"></strong> <span x-text="(groupInputs[group.key].weight_unit || groupWeightUnit) + '/doz'"></span></span></div></td>
@if($type !== 'neck')<td class="border border-line"><input class="w-24" type="text" inputmode="decimal" x-model="groupInputs[group.key].remaining_fabric" @input="applyGroupResult(group.key)"><div class="hint mt-1"><span x-text="groupRemainingKg(group.key) + ' kg'"></span><span> · </span><span x-text="format(fromKg(groupRemainingKg(group.key), 'lb')) + ' lb'"></span></div></td>@endif
<td class="number border border-line"><div class="font-semibold" x-text="group.cutKgStr === '-' ? '-' : group.cutKgStr + ' kg'"></div><div class="hint" x-show="group.cutKgStr !== '-'" x-text="format(fromKg(group.cutKgStr, 'lb')) + ' lb'"></div></td>
<td class="number border border-line"><div class="text-rose-700" x-text="group.wasteKgStr === '-' ? '-' : group.wasteKgStr + ' kg'"></div><div class="hint" x-show="group.wasteKgStr !== '-'" x-text="format(fromKg(group.wasteKgStr, 'lb')) + ' lb'"></div></td>
<td class="number border border-line" x-text="group.wastePctStr === '-' ? '-' : group.wastePctStr + '%'"></td>
<td class="border border-line"><button type="button" class="link text-danger" @click="removeGroup(group.key)">বাদ</button></td>
</tr></template></tbody></table>
<template x-if="!showRollMode"><div>
<template x-for="(row,index) in rows" :key="'h-'+row.roll_id"><div>
<input type="hidden" :name="`rows[${index}][roll_id]`" :value="row.roll_id">
<input type="hidden" :name="`rows[${index}][roll_weight_kg]`" :value="row.roll_weight_kg">
@if($type === 'neck')<input type="hidden" :name="`rows[${index}][source_body_row_id]`" :value="row.source_body_row_id">@endif
<input type="hidden" :name="`rows[${index}][quantity_mode]`" :value="row.quantity_mode">
<input type="hidden" :name="`rows[${index}][quantity_dozens]`" :value="row.quantity_dozens">
<input type="hidden" :name="`rows[${index}][quantity_pieces]`" :value="row.quantity_pieces">
<input type="hidden" :name="`rows[${index}][dozens]`" :value="row.dozens">
<input type="hidden" :name="`rows[${index}][weight_per_dozen]`" :value="row.weight_per_dozen">
<input type="hidden" :name="`rows[${index}][weight_unit]`" :value="row.weight_unit">
<input type="hidden" :name="`rows[${index}][remaining_fabric]`" :value="row.remaining_fabric">
</div></template>
</div></template>
</div>
<template x-if="showRollMode"><div class="table-wrap"><table class="data-table"><thead><tr><th>Batch / Lot / Color / DIA</th><th>{{ $type === 'neck' ? 'Body input weight' : 'Roll weight' }}, kg</th><th>{{ $type === 'neck' ? 'Quantity' : 'Dozens' }}</th><th>{{ $type === 'neck' ? 'Weight / dozen after neck cut' : 'Weight / dozen' }}</th><th>Unit</th><th>{{ config('cutting.labels.remaining_fabric_kg') }} (entered)</th><th>{{ config('cutting.labels.cut_weight_kg') }}, kg</th><th>{{ config('cutting.labels.cutting_scrap_kg') }}, kg</th><th>{{ config('cutting.labels.remaining_fabric_kg') }}, kg</th><th>{{ config('cutting.labels.waste_kg') }}, kg</th><th>Waste %</th><th></th></tr></thead><tbody>
<template x-for="(row,index) in rows" :key="row.roll_id"><tr :class="index % 2 === 1 ? 'row-even bg-[#f7f9fc]' : 'bg-white'">
<td><input type="hidden" :name="`rows[${index}][roll_id]`" :value="row.roll_id"><input type="hidden" :name="`rows[${index}][roll_weight_kg]`" :value="row.roll_weight_kg">@if($type === 'neck')<input type="hidden" :name="`rows[${index}][source_body_row_id]`" :value="row.source_body_row_id"><a class="link block" x-show="roll(row).body_job_id" :href="roll(row).body_url" x-text="'Body #' + roll(row).body_job_id + ' → neck'"></a>@endif<span x-text="`${roll(row).number || 'Unavailable batch — remove and select a completed body batch'} / ${roll(row).lot || ''} / ${roll(row).color || ''} / ${roll(row).dia || ''}`"></span><p class="text-danger" x-show="values(row).invalid">Cut weight plus remaining fabric must fit the input weight.</p></td>
<td class="number" x-text="inputWeight(row)"></td>
<td>@if($type === 'neck' || $type === 'body' || $type === 'cutting')<x-cutting-quantity :named="true"/>@else<input class="w-28" aria-label="Dozens" type="number" min="0.001" step="0.001" x-model="row.dozens" :name="`rows[${index}][dozens]`">@endif</td>
<td>
    <div class="space-y-1">
        <input class="w-32 font-mono text-xs font-semibold px-2 py-1 border rounded" aria-label="Weight per dozen" type="number" min="0.000001" step="0.000001" :placeholder="rawAutoWeight(row) || 'Auto'" x-model="row.weight_per_dozen" :name="`rows[${index}][weight_per_dozen]`">
        <div class="text-[11px] leading-tight">
            <template x-if="!String(row.weight_per_dozen ?? '').trim() && rawAutoWeight(row)">
                <span class="inline-flex items-center gap-1 font-mono text-emerald-700 bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-200">
                    <span class="font-sans text-[10px] uppercase font-bold text-emerald-800">Auto:</span>
                    <strong x-text="rawAutoWeight(row)"></strong>
                    <span class="text-muted text-[10px]" x-text="row.weight_unit + '/doz'"></span>
                </span>
            </template>
            <template x-if="String(row.weight_per_dozen ?? '').trim()">
                <span class="text-accent font-medium">Custom override</span>
            </template>
        </div>
    </div>
</td>
<td><select aria-label="Weight unit" x-model="row.weight_unit" :name="`rows[${index}][weight_unit]`"><option value="kg">kg</option><option value="lb">lb</option></select></td>
<td>@if($type === 'neck')<span class="hint">Body pieces; neck offcuts become scrap</span>@else<input class="w-28" aria-label="Remaining fabric" type="number" min="0" step="0.001" x-model="row.remaining_fabric" :name="`rows[${index}][remaining_fabric]`">@endif</td>
@foreach(['cut_weight_kg','cutting_scrap_kg','remaining_fabric_kg','waste_kg','waste_percent'] as $key)<td class="number" x-text="values(row).{{ $key }} ?? '-'"></td>@endforeach
<td><button type="button" class="link" @click="rows.splice(index,1)">Remove</button></td>
</tr></template></tbody></table></div></template>
<div class="flex flex-wrap items-center justify-between gap-3 p-4 bg-[#fafafc] border-t border-line">
    <div class="text-xs text-muted">
        <span class="font-bold text-ink" x-text="rows.length + ' {{ $type === 'neck' ? 'batches' : 'rolls' }} configured'"></span>
        <span> · Save changes immediately here without scrolling down</span>
    </div>
    <div class="flex items-center gap-3">
        <a class="btn btn-secondary btn-sm" href="{{ route('cutting.'.$type.'.index', ($type === 'rib' && ($product ?? '') === 'underpants') ? ['product' => 'underpants'] : []) }}">Cancel</a>
        <button type="submit" class="btn btn-primary" :disabled="invalid">
            Save changes
        </button>
    </div>
</div>
</section>
<section class="panel"><div class="panel-head"><h2>Summary by lot, color and DIA</h2><span class="hint">Total waste = cutting scrap + remaining fabric.</span></div><div class="table-wrap"><table class="data-table"><thead><tr><th>Lot / Color / DIA</th>@foreach(config('cutting.labels') as $key=>$label)<th>{{ $type === 'neck' && $key === 'roll_weight_kg' ? 'Body input weight' : $label }}{{ str_ends_with($key,'_kg') ? ', kg' : '' }}</th>@endforeach</tr></thead><tbody><template x-for="(group, gIdx) in summary" :key="group.label"><tr :class="gIdx % 2 === 1 ? 'row-even bg-[#f7f9fc]' : 'bg-white'"><td x-text="group.label"></td>@foreach(config('cutting.labels') as $key=>$label)<td class="number" x-text="group.{{ $key }}"></td>@endforeach</tr></template></tbody></table></div></section>
@endif

<section class="panel cutting-roll-picker">
    <div class="panel-head"><div><h2>{{ $type === 'neck' ? 'বডি ব্যাচ বাছাই · Completed body batches' : 'রোল বাছাই · Available returned rolls' }}</h2><p class="hint mt-1">{{ $type === 'neck' ? 'বডি ব্যাচ বাছাই করে পরিমাণ লিখুন' : 'লট বাছাই করে রঙ ও ডায়া অনুযায়ী রোল নিন' }}</p></div><span class="pill" aria-live="polite"><span x-text="rows.length"></span>&nbsp;{{ $type === 'neck' ? 'ব্যাচ · selected' : 'রোল · selected' }}</span></div>
    <div class="grid gap-4 p-5 sm:grid-cols-2 xl:grid-cols-4">
        <label class="field">লট নম্বর · Lot<select x-model="lot" @change="changeLot()"><option value="">লট বাছাই করুন · Choose lot</option><template x-for="item in lots" :key="item.id"><option :value="String(item.id)" x-text="item.name"></option></template></select></label>
        <label class="field">খুঁজুন · Search<input type="search" x-model="search" :disabled="!lot" placeholder="রোল, রঙ বা ডায়া..."></label>
        <label class="field">রঙ · Color<select x-model="color" :disabled="!lot" @change="dia = ''"><option value="">সব রঙ · All colors</option><template x-for="item in colors" :key="item"><option :value="item" x-text="item"></option></template></select></label>
        <label class="field">ডায়া · DIA<select x-model="dia" :disabled="!lot"><option value="">সব ডায়া · All DIA</option><template x-for="item in dias" :key="item"><option :value="item" x-text="item"></option></template></select></label>
    </div>
    <div x-show="!lot" class="roll-picker-empty"><span class="roll-picker-symbol"><x-icon name="layers"/></span><h3>{{ $type === 'neck' && $form['available']->isEmpty() ? 'No completed body batches available' : 'Start with a lot number' }}</h3><p class="hint">{{ $type === 'neck' ? 'Completed body batches with dozens still available appear here. Complete body results first.' : 'Its available colors, DIAs and rolls will appear here.' }}</p></div>
    <div x-show="lot" x-cloak class="px-6 pb-6">
        <div class="roll-lot-heading"><div><p class="eyebrow">{{ $type === 'neck' ? 'Body cut → ready for neck' : 'Returned fabric' }}</p><h3 x-text="selectedLot?.name"></h3><p class="hint"><template x-if="lotTracksRolls"><span><span x-text="filtered.length"></span> {{ $type === 'neck' ? 'body batches' : 'available rolls' }} <span aria-hidden="true">&middot;</span> </span></template><span x-text="weight(filtered)"></span> kg <span aria-hidden="true">&middot;</span> <span x-text="colorGroups.length"></span> colors @if($type === 'neck')<strong class="ml-2" x-text="availableTotal(filtered) + ' ready'"></strong>@endif</p></div>
            <div class="flex flex-wrap items-center gap-4">
                <label x-show="lotTracksRolls" x-cloak class="roll-group-select"><input type="checkbox" x-model="selectByRoll">রোল দিয়ে বাছাই · Select by roll</label>
                <label class="roll-group-select"><input type="checkbox" :checked="allSelected(filtered)" x-effect="$el.indeterminate = partiallySelected(filtered)" :disabled="!filtered.length" @change="selectRolls(filtered, $event.target.checked)"><span x-text="lotTracksRolls ? 'Select visible rolls' : 'সব বাছাই · Select all'"></span></label>
            </div>
        </div>
        <div class="space-y-5">
            <template x-for="group in colorGroups" :key="group.color">
                <section class="roll-color-group">
                    <div class="roll-color-heading"><label class="roll-color-name"><input type="checkbox" :aria-label="'Select all ' + group.color + ' batches'" :checked="allSelected(group.rolls)" x-effect="$el.indeterminate = partiallySelected(group.rolls)" @change="selectRolls(group.rolls, $event.target.checked)"><span class="h-3 w-3 rounded-full border border-line" :style="{backgroundColor: group.hex}"></span><span x-text="group.color"></span></label><div class="roll-color-meta"><span x-text="group.dias.length + ' DIAs'"></span><span x-show="lotTracksRolls" x-text="group.rolls.length + ' batches'"></span>@if($type === 'neck')<strong x-text="availableTotal(group.rolls)"></strong>@endif<strong x-text="weight(group.rolls) + ' kg'"></strong><span class="pill" x-show="selectedCount(group.rolls)" x-text="selectedCount(group.rolls) + ' selected'"></span></div></div>
                    <div class="roll-table-wrap"><table class="roll-selection-table"><thead><tr><th scope="col">ডায়া · DIA</th><th scope="col"><div><span x-text="showRollMode ? 'Rolls / select individually or by DIA' : (isNeck ? 'নেক কাটিংয়ের পরিমাণ লিখুন · Enter quantity for neck' : 'কাটিংয়ের ওজন লিখুন · Enter weight to cut')"></span>@if($type !== 'neck')<div x-show="!showRollMode" class="mt-1 flex gap-1 text-[10px] font-normal"><button type="button" @click="setWeightEntryUnit('lb')" :class="weightEntryUnit==='lb' ? 'rounded bg-accent-soft px-2 py-0.5 text-accent font-semibold' : 'px-2 py-0.5'">LB</button><button type="button" @click="setWeightEntryUnit('kg')" :class="weightEntryUnit==='kg' ? 'rounded bg-accent-soft px-2 py-0.5 text-accent font-semibold' : 'px-2 py-0.5'">KG</button></div>@endif</div></th><th scope="col" class="number">{{ $type === 'neck' ? 'মজুদ · Available' : 'মজুদ ওজন · Available' }}</th></tr></thead><tbody>
                        <template x-for="diaGroup in group.dias" :key="diaGroup.dia"><tr>
                            <th scope="row"><label class="roll-dia-label"><input type="checkbox" :aria-label="'Select ' + group.color + ' DIA ' + diaGroup.dia + ' rolls'" :checked="allSelected(diaGroup.rolls)" x-effect="$el.indeterminate = partiallySelected(diaGroup.rolls)" @change="selectRolls(diaGroup.rolls, $event.target.checked)"><span class="roll-dia-number" x-text="diaGroup.dia"></span></label><span class="hint roll-dia-count" x-show="lotTracksRolls" x-text="diaGroup.rolls.length + ' {{ $type === 'neck' ? 'batches' : 'rolls' }}'"></span></th>
                            <td>
                                @if($type !== 'neck')
                                <div x-show="!showRollMode" class="flex flex-wrap items-center gap-3 py-1">
                                    <div class="flex items-center gap-1.5">
                                        <input type="text" inputmode="decimal" x-model="diaWeights[diaWeightKey(group.color, diaGroup.dia)]" @input="setDiaWeight(group.color, diaGroup.dia, diaGroup.rolls, $event.target.value)" :placeholder="'ওজন ('+weightEntryUnit+')'" :aria-label="'Weight to cut for '+group.color+' DIA '+diaGroup.dia" class="w-36 font-semibold">
                                        <span class="text-xs font-semibold uppercase text-muted" x-text="weightEntryUnit"></span>
                                    </div>
                                    <button type="button" class="btn btn-secondary btn-xs" @click="fillFullDiaWeight(group.color, diaGroup.dia, diaGroup.rolls)">সব নিন · Full</button>
                                    <button type="button" x-show="selectedCount(diaGroup.rolls) > 0" class="btn btn-secondary btn-xs text-danger" @click="setDiaWeight(group.color, diaGroup.dia, diaGroup.rolls, '')">মুছুন · Clear</button>
                                    <div class="text-xs text-muted" x-show="selectedCount(diaGroup.rolls) > 0">
                                        <strong class="text-accent" x-text="selectedWeightForDia(diaGroup.rolls) + ' kg'"></strong>
                                        <span> · </span>
                                        <span x-text="format(fromKg(selectedWeightForDia(diaGroup.rolls), 'lb')) + ' lb'"></span>
                                        <span x-show="lotTracksRolls"> · <span x-text="selectedCount(diaGroup.rolls) + ' রোল · rolls'"></span></span>
                                    </div>
                                </div>
                                @else
                                <div x-show="!showRollMode" class="flex flex-wrap items-center gap-3 py-1">
                                    <div class="flex items-center gap-2">
                                        <label class="flex items-center gap-1 text-xs text-muted">
                                            <span>ডজন · Doz</span>
                                            <input type="number" min="0" step="1" class="w-20 font-semibold" x-model="diaNeckInput(group.color, diaGroup.dia).dozens" @input="setDiaNeckQuantity(group.color, diaGroup.dia, diaGroup.rolls)" :aria-label="'Dozens for '+group.color+' DIA '+diaGroup.dia" placeholder="0">
                                        </label>
                                        <label class="flex items-center gap-1 text-xs text-muted">
                                            <span>পিস · Pc</span>
                                            <input type="number" min="0" step="1" class="w-16 font-semibold" x-model="diaNeckInput(group.color, diaGroup.dia).pieces" @input="setDiaNeckQuantity(group.color, diaGroup.dia, diaGroup.rolls)" :aria-label="'Pieces for '+group.color+' DIA '+diaGroup.dia" placeholder="0">
                                        </label>
                                    </div>
                                    <button type="button" class="btn btn-secondary btn-xs" @click="fillFullDiaNeck(group.color, diaGroup.dia, diaGroup.rolls)">সব নিন · Full</button>
                                    <button type="button" x-show="selectedCount(diaGroup.rolls) > 0 || diaNeckErrors[diaWeightKey(group.color, diaGroup.dia)]" class="btn btn-secondary btn-xs text-danger" @click="clearDiaNeck(group.color, diaGroup.dia, diaGroup.rolls)">মুছুন · Clear</button>
                                    <div class="text-xs text-muted" x-show="selectedCount(diaGroup.rolls) > 0">
                                        <strong class="text-accent" x-text="selectedQuantityForDia(diaGroup.rolls)"></strong>
                                        <span> · </span>
                                        <span x-text="selectedNeckWeightForDia(diaGroup.rolls) + ' kg'"></span>
                                        <span> · </span>
                                        <span x-text="format(fromKg(selectedNeckWeightForDia(diaGroup.rolls), 'lb')) + ' lb'"></span>
                                        <span x-show="lotTracksRolls"> · <span x-text="selectedCount(diaGroup.rolls) + ' ব্যাচ · batches'"></span></span>
                                    </div>
                                    <p class="text-xs text-danger" x-show="diaNeckErrors[diaWeightKey(group.color, diaGroup.dia)]" x-text="diaNeckErrors[diaWeightKey(group.color, diaGroup.dia)]"></p>
                                </div>
                                @endif
                                <template x-if="showRollMode"><div class="roll-choice-grid"><template x-for="roll in diaGroup.rolls" :key="roll.id"><div class="roll-choice flex-col items-stretch" :class="{'is-selected': selected(roll.id)}"><label class="flex cursor-pointer items-center gap-3"><input type="checkbox" :aria-label="'Select batch ' + roll.number" :checked="selected(roll.id)" @change="toggle(roll)"><span class="min-w-0 flex-1">@if($type === 'neck')<strong class="block text-base text-ink" x-text="availableQuantity(roll) + ' available'"></strong><span class="hint block" x-text="(roll.batch_number ? 'Batch ' + roll.batch_number + ' · ' : '') + 'Body #' + roll.body_job_id + ' · ' + roll.body_date + ' · ' + roll.body_staff"></span>@endif<span class="roll-choice-number" x-text="roll.number"></span><span class="roll-choice-weight"><span x-text="roll.weight_kg"></span> kg <span x-show="roll.total_weight_kg && roll.weight_kg !== roll.total_weight_kg" class="text-muted text-[11px] font-normal" x-text="'(remains of ' + roll.total_weight_kg + ' kg)'"></span> {{ $type === 'neck' ? 'body pieces' : '' }}</span></span></label>@if($type === 'neck')<template x-if="selected(roll.id)"><div class="mt-3"><x-cutting-quantity row="selectedRow(roll.id)"/></div></template>@else<template x-if="selected(roll.id)"><div class="mt-2.5 pt-2 border-t border-line/60" @click.stop><div class="flex items-center justify-between gap-2 text-xs"><span class="text-muted font-medium">Cut weight:</span><div class="flex items-center gap-1"><input type="number" step="0.001" min="0.001" :max="roll.weight_kg" class="h-7 w-20 text-xs px-2 py-1 text-right font-semibold rounded-lg border border-line bg-surface focus:border-accent" x-model="selectedRow(roll.id).roll_weight_kg" @input="syncRollWeight(selectedRow(roll.id), roll)" aria-label="Weight to cut from this roll"><span class="text-muted font-mono text-[11px]">kg</span></div></div><div class="mt-1 flex items-center justify-between text-[11px]"><span x-show="isPartial(selectedRow(roll.id), roll)" class="text-accent font-medium" x-text="remainingRollWeight(selectedRow(roll.id), roll) + ' kg will remain'"></span><span x-show="!isPartial(selectedRow(roll.id), roll)" class="text-muted">Full roll selected</span><button type="button" x-show="isPartial(selectedRow(roll.id), roll)" @click="selectedRow(roll.id).roll_weight_kg = roll.weight_kg" class="text-[10px] text-accent font-semibold hover:underline">Reset to full</button></div></div></template>@endif</div></template></div></template>
                            </td>
                            <td class="number roll-dia-weight">@if($type === 'neck')<div class="font-semibold text-ink" x-text="availableTotal(diaGroup.rolls)"></div>@endif<div x-text="weight(diaGroup.rolls) + ' kg'"></div><div class="hint" x-text="format(fromKg(weight(diaGroup.rolls), 'lb')) + ' lb'"></div></td>
                        </tr></template>
                    </tbody></table></div>
                </section>
            </template>
        </div>
        <div x-show="!filtered.length" class="roll-picker-empty"><h3>No available batches match</h3><p class="hint">{{ $type === 'neck' ? 'Complete body cutting results first. Fully assigned batches are excluded.' : 'Try another filter or record returned rolls in a dyeing job.' }}</p></div>
        <p class="hint mt-4">Selections stay below when you switch lots. {{ $type === 'neck' ? 'Body batches can be split across neck jobs. Each job reserves only its selected pieces and the corresponding body weight.' : 'Uncut weight remains available for future cutting jobs.' }}</p>
    </div>
</section>
<section class="panel cutting-spreadsheet-panel" x-show="rows.length" x-cloak><div class="panel-head"><h2>বাছাইকৃত কাপড় · Selected fabric by origin</h2><span class="hint">Lot · color · DIA · weight</span></div><div class="table-wrap"><table class="data-table border-collapse"><thead><tr class="bg-[#f3f5f8]"><th class="border border-line">লট · LOT</th><th class="border border-line">রঙ · COLOR</th><th class="border border-line">ডায়া · DIA</th><th class="number border border-line">ওজন · WEIGHT</th><th class="number border border-line">পরিমাণ · QUANTITY</th><th class="border border-line">অবস্থা · STATUS</th></tr></thead><tbody><template x-for="(batch, bIdx) in selectedBatches" :key="batch.key"><tr :class="bIdx % 2 === 1 ? 'row-even bg-[#f7f9fc]' : 'bg-white'"><td class="border border-line" x-text="batch.lot"></td><td class="border border-line"><span class="inline-flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full border border-line" :style="{backgroundColor: batch.hex}"></span><span x-text="batch.color"></span></span></td><td class="border border-line"><span class="pill" x-text="batch.dia"></span></td><td class="number border border-line"><div class="font-semibold" x-text="batch.weightKgStr + ' kg'"></div><div class="hint" x-text="format(fromKg(batch.weightKgStr, 'lb')) + ' lb'"></div></td><td class="number border border-line" x-text="batch.hasDozens ? (isNeck ? batch.quantity : batch.dozens + ' dozen') : '—'"></td><td class="border border-line" x-text="batch.hasDozens ? 'Ready' : 'Pending'"></td></tr></template></tbody></table></div></section>
@if(! $job->exists)
<template x-if="!showRollMode"><div>
<template x-for="(row,index) in rows" :key="'create-h-'+row.roll_id"><div><input type="hidden" :name="`rows[${index}][roll_id]`" :value="row.roll_id"><input type="hidden" :name="`rows[${index}][roll_weight_kg]`" :value="row.roll_weight_kg">@if($type === 'neck')<input type="hidden" :name="`rows[${index}][source_body_row_id]`" :value="row.source_body_row_id"><input type="hidden" :name="`rows[${index}][quantity_mode]`" :value="row.quantity_mode"><input type="hidden" :name="`rows[${index}][quantity_dozens]`" :value="row.quantity_dozens"><input type="hidden" :name="`rows[${index}][quantity_pieces]`" :value="row.quantity_pieces"><input type="hidden" :name="`rows[${index}][weight_unit]`" :value="row.weight_unit || 'kg'"><input type="hidden" :name="`rows[${index}][remaining_fabric]`" :value="row.remaining_fabric || '0'">@endif</div></template>
</div></template>
<section class="panel" x-show="showRollMode" x-cloak><div class="panel-head"><div><h2>Selected {{ $type === 'neck' ? 'body batches' : 'rolls' }}</h2><p class="hint">{{ $type === 'neck' ? 'Enter the quantity to reserve now, for example 10 dozen 4 pc. Weight per dozen is calculated automatically from the selected body weight, with zero waste. The unselected quantity stays available.' : 'Save your selection now. Add dozens, weights and remaining fabric later through Edit.' }}</p></div><span class="pill" x-text="rows.length + ' batches'"></span></div>
<template x-if="showRollMode"><div class="table-wrap"><table class="data-table"><thead><tr><th>Roll number</th><th>Lot</th><th>Color</th><th>DIA</th>@if($type === 'neck')<th>Quantity for neck</th>@endif<th class="number">Weight, kg</th><th></th></tr></thead><tbody>
<template x-for="(row,index) in rows" :key="row.roll_id"><tr :class="index % 2 === 1 ? 'row-even bg-[#f7f9fc]' : 'bg-white'"><td><input type="hidden" :name="`rows[${index}][roll_id]`" :value="row.roll_id"><input type="hidden" :name="`rows[${index}][roll_weight_kg]`" :value="row.roll_weight_kg">@if($type === 'neck')<input type="hidden" :name="`rows[${index}][source_body_row_id]`" :value="row.source_body_row_id"><p class="font-semibold" x-text="'Body #' + roll(row).body_job_id"></p>@endif<span class="font-semibold" x-text="roll(row).number"></span></td><td x-text="roll(row).lot"></td><td x-text="roll(row).color"></td><td x-text="roll(row).dia"></td>@if($type === 'neck')<td><x-cutting-quantity :named="true"/></td>@endif<td class="number" x-text="inputWeight(row)"></td><td><button type="button" class="link" @click="rows.splice(index,1)">Remove</button></td></tr></template>
</tbody></table></div></template></section>
@endif
<p class="hint">{{ $job->exists ? 'Rows with quantities contribute to productivity. Blank weight uses the actual input weight automatically; measured weights override it.' : ($type === 'neck' ? 'Selected body quantities use their allocated input weight automatically, with zero waste unless a measured weight is entered.' : 'Save your rolls now, then enter dozens through Edit. Blank weight per dozen is calculated automatically.') }}</p><button class="btn btn-primary" :disabled="invalid">Save cutting job</button>
</form></x-app-layout>
