<x-app-layout>
<x-slot name="header"><x-page-heading :title="$job->exists ? 'Edit knitting shipment' : 'Assign shipment to knitting'" subtitle="Simple ledger entry by DIA."><a class="btn btn-secondary" href="{{ route('knitting-jobs.index') }}">All shipments</a></x-page-heading></x-slot>
<form method="POST" action="{{ $job->exists ? route('knitting-jobs.update',$job) : route('knitting-jobs.store') }}" x-data="knittingForm(@js($form))" class="space-y-4">@csrf @if($job->exists) @method('PUT') @endif
<section class="panel overflow-hidden">
<div class="panel-head"><div class="flex items-center gap-3"><span class="step">1</span><h2>পণ্য, কোম্পানি ও সুতা · Product, Company &amp; Yarn</h2></div><span class="pill" x-text="preview"></span></div>
<div class="border-b border-line bg-canvas/40 px-5 py-3.5 flex flex-wrap items-center justify-between gap-3">
    <span class="text-xs font-semibold text-ink">এই নিটিং লটটি কোন পণ্যের জন্য? · Product Type</span>
    <select name="product_type" class="py-1.5 px-3 text-xs font-semibold rounded-lg border border-line bg-surface text-ink">
        <option value="sando" @selected(old('product_type', $job->lot?->product_type ?? 'sando') === 'sando')>স্যান্ডো (গেঞ্জি) · Sando (Undershirt)</option>
        <option value="boxer" @selected(old('product_type', $job->lot?->product_type ?? 'sando') === 'boxer')>বক্সার (আন্ডারপ্যান্টস) · Boxer</option>
        <option value="underwear" @selected(old('product_type', $job->lot?->product_type ?? 'sando') === 'underwear')>আন্ডারওয়্যার (আন্ডারপ্যান্টস) · Underwear</option>
    </select>
</div>
<div class="grid gap-4 p-5 lg:grid-cols-2">
<div><livewire:company-picker type="knitting" :selected="(string)old('company_id',$job->company_id ?? '')"/></div>
<div>
<div class="mb-2 flex items-center justify-between gap-2"><span class="text-sm font-medium">Select yarn</span><input type="text" x-model="search" placeholder="Find yarn..." aria-label="Search yarn" class="w-44"></div>
<div class="grid gap-2 sm:grid-cols-2"><template x-for="yarn in visibleYarns()" :key="yarn.id"><label class="flex cursor-pointer items-center gap-2.5 rounded-lg border border-line px-3 py-2.5" :class="selected.includes(yarn.id) ? 'bg-accent-soft border-accent-line' : ''"><input type="checkbox" :value="yarn.id" x-model="selected"><span class="text-sm"><span class="block font-semibold" x-text="yarn.name"></span><span class="hint" x-text="'মজুদ · Available '+yarnWeightText(yarn, yarnAvailable(yarn))"></span></span></label></template></div>
<template x-for="id in selected" :key="id"><input type="hidden" name="yarn_ids[]" :value="id"></template>
<p x-show="!yarns.length" class="hint">Add yarn inventory before assigning a shipment.</p>
</div>
</div>
</section>

<section class="panel overflow-hidden">
<div class="panel-head"><div class="flex items-center gap-3"><span class="step">2</span><h2>নিটিং খাতা · Ledger</h2></div><label class="flex items-center gap-2 text-sm">মোট ডায়ার সংখ্যা · Total number of DIA <input type="number" min="1" max="100" x-model="count" @change="resize()" required class="w-20"></label><label class="flex items-center gap-2 text-sm">তারিখ · Date <input required type="date" name="entry_date" x-model="date" class="w-auto"></label></div>
<input type="hidden" name="input_unit" :value="unit">
<datalist id="dia-presets">@foreach($form['presets'] as $preset)<option value="{{ $preset }}"></option>@endforeach</datalist>
<div class="table-wrap"><table class="data-table border-collapse">
<thead><tr class="bg-[#f3f5f8]">
<th class="border border-line">ডায়া · DIA</th>
<template x-for="yarn in selectedYarns()" :key="yarn.id"><th class="border border-line"><span x-text="yarn.name"></span><div class="mt-0.5 text-[10px] font-normal"><div class="hint" x-text="'মজুদ · Available '+yarnWeightText(yarn, yarnAvailable(yarn))"></div><div class="text-[10px]" :class="isYarnOverStock(yarn) ? 'font-semibold text-danger' : 'text-accent'" x-text="'বাকি · Left '+yarnWeightText(yarn, yarnRemaining(yarn))"></div></div><div class="mt-1 flex gap-1 text-[10px] font-normal"><button type="button" @click="setYarnMode(yarn,'lb')" :class="cellMode(null,yarn)==='lb' ? 'rounded bg-accent-soft px-2 py-0.5 text-accent' : 'px-2 py-0.5'">LB</button><button type="button" @click="setYarnMode(yarn,'kg')" :class="cellMode(null,yarn)==='kg' ? 'rounded bg-accent-soft px-2 py-0.5 text-accent' : 'px-2 py-0.5'">KG</button><button type="button" x-show="yarn.bagKg" @click="setYarnMode(yarn,'bags')" :class="cellMode(null,yarn)==='bags' ? 'rounded bg-accent-soft px-2 py-0.5 text-accent' : 'px-2 py-0.5'">Bags</button></div></th></template>
<th class="number border border-line">সুতা দিয়েছি · TOTAL INPUT</th>
<th class="number border border-line"><span>কাপড় পেয়েছি · FABRIC OUTPUT</span><div class="mt-1 flex justify-end gap-1 text-[10px] font-normal"><button type="button" @click="setOutputUnit('lb')" :class="outputUnit==='lb' ? 'rounded bg-accent-soft px-2 py-0.5 text-accent' : 'px-2 py-0.5'">LB</button><button type="button" @click="setOutputUnit('kg')" :class="outputUnit==='kg' ? 'rounded bg-accent-soft px-2 py-0.5 text-accent' : 'px-2 py-0.5'">KG</button></div></th>
<th class="border border-line">অপচয় · WASTE</th>
</tr></thead>
<tbody>
<template x-for="(row,i) in rows" :key="i"><tr :class="i % 2 === 1 ? 'row-even bg-[#f7f9fc]' : 'bg-white'">
<td class="border border-line"><input type="text" inputmode="numeric" list="dia-presets" :name="'rows['+i+'][dia]'" x-model="row.dia" :aria-label="'DIA for row '+(i+1)" required style="min-width:70px;max-width:85px"></td>
<template x-for="yarn in selectedYarns()" :key="yarn.id"><td class="border border-line">
<input type="text" inputmode="decimal" x-model="row.displays[yarn.id]" @input="setQuantity(row,yarn)" :aria-label="yarn.name+' input for DIA '+row.dia" required>
<input type="hidden" :name="'rows['+i+'][quantities]['+yarn.id+']'" :value="row.quantities[yarn.id]">
<div class="hint mt-1"><span x-text="format(row.quantities[yarn.id])+' kg'"></span><span> · </span><span x-text="format(fromKg(row.quantities[yarn.id],'lb'))+' lb'"></span><span x-show="yarn.bagKg" x-text="' · '+bags(row,yarn)+' bags'"></span></div>
</td></template>
<td class="number border border-line"><div x-text="format(rowInput(row))+' kg'"></div><div class="hint mt-1" x-text="format(fromKg(rowInput(row),'lb'))+' lb'"></div></td>
<td class="number border border-line"><input type="text" inputmode="decimal" x-model="row.outputDisplay" @input="setOutput(row, $event.target.value)" :aria-label="'Fabric output for DIA '+row.dia" class="text-right font-semibold text-accent" style="min-width:85px;max-width:110px"><div class="hint mt-1"><span x-text="format(rowOutput(row))+' kg'"></span><span> · </span><span x-text="format(fromKg(rowOutput(row),'lb'))+' lb'"></span></div></td>
<td class="border border-line"><div class="flex items-center gap-1.5"><button type="button" class="rounded border border-accent-line px-1.5 py-1 text-[10px]" @click="setWaste(row,'0')">0%</button><button type="button" class="rounded border border-accent-line px-1.5 py-1 text-[10px]" @click="setWaste(row,'1')">1%</button><input type="text" inputmode="decimal" :name="'rows['+i+'][waste_percent]'" x-model="row.waste_percent" @input="setWaste(row, $event.target.value)" :aria-label="'Waste percent for DIA '+row.dia" required style="min-width:55px;max-width:70px"><span class="hint">%</span></div><div class="hint mt-1" x-show="parseFloat(rowInput(row)) > 0"><span x-text="format(Math.max(0, parseFloat(rowInput(row)) - parseFloat(rowOutput(row))))+' kg'"></span><span> · </span><span x-text="format(fromKg(Math.max(0, parseFloat(rowInput(row)) - parseFloat(rowOutput(row))), 'lb'))+' lb'"></span></div></td>
</tr></template>
</tbody>
<tfoot><tr class="bg-[#eef3e8] font-semibold">
<td class="border border-line" :colspan="selected.length+1">সর্বমোট · Total</td>
<td class="number border border-line"><div x-text="format(totals().input)+' kg'"></div><div class="hint font-normal" x-text="format(fromKg(totals().input,'lb'))+' lb'"></div></td>
<td class="number border border-line"><div x-text="format(totals().output)+' kg'"></div><div class="hint font-normal" x-text="format(fromKg(totals().output,'lb'))+' lb'"></div></td>
<td class="border border-line"><div x-text="totals().waste===null ? '—' : format(Math.max(0, parseFloat(totals().input) - parseFloat(totals().output)))+' kg ('+format(totals().waste,2)+'%)'"></div><div class="hint font-normal" x-show="totals().waste!==null" x-text="format(fromKg(Math.max(0, parseFloat(totals().input) - parseFloat(totals().output)),'lb'))+' lb'"></div></td>
</tr></tfoot>
</table></div>
<p x-show="overStockYarns().length" x-text="overStockMessage()" class="mx-5 mt-4 rounded-lg border border-danger-line bg-danger-soft px-4 py-3 text-sm text-danger" role="alert"></p>
@php
    $savedKnitRate = old('rate_per_kg', $job->rate_per_kg !== null ? (string) $job->rate_per_kg : '');
    $defKnitKg = (float) ($defaultKnittingRate ?? 0);
    $defKnitLb = number_format($defKnitKg * 0.45359237, 2);
@endphp
<div class="grid gap-4 border-t border-line p-5 sm:grid-cols-3">
    <div class="field" x-data="{
        factor: 0.45359237,
        rateUnit: 'kg',
        rateKg: @js((string) $savedKnitRate),
        rateDisplay: @js((string) $savedKnitRate),
        setRateUnit(u) {
            if (this.rateUnit === u) return;
            this.rateUnit = u;
            let n = parseFloat(this.rateKg);
            if (isNaN(n) || n <= 0) { this.rateDisplay = ''; return; }
            this.rateDisplay = u === 'lb' ? (n * this.factor).toFixed(2) : n.toFixed(2);
        },
        updateRate(val) {
            this.rateDisplay = val;
            let n = parseFloat(val);
            if (val === '' || isNaN(n) || n < 0) { this.rateKg = ''; return; }
            this.rateKg = this.rateUnit === 'lb' ? (n / this.factor).toFixed(2) : n.toFixed(2);
        }
    }">
        <span class="flex items-center justify-between gap-2 text-[11px] font-semibold text-[#50525d]">
            <span x-text="'এই লটের নিটিং রেট / ' + (rateUnit === 'lb' ? 'পাউন্ড' : 'কেজি') + ' ({{ $currency ?? '৳' }}) · Lot Rate'"></span>
            <span class="flex gap-1 text-[10px] font-normal">
                <button type="button" @click="setRateUnit('kg')" :class="rateUnit === 'kg' ? 'rounded bg-accent-soft px-2 py-0.5 text-accent font-semibold' : 'px-2 py-0.5 text-muted hover:text-ink'">KG</button>
                <button type="button" @click="setRateUnit('lb')" :class="rateUnit === 'lb' ? 'rounded bg-accent-soft px-2 py-0.5 text-accent font-semibold' : 'px-2 py-0.5 text-muted hover:text-ink'">LB</button>
            </span>
        </span>
        <input type="number" step="0.01" min="0" x-model="rateDisplay" @input="updateRate($event.target.value)" :placeholder="rateUnit === 'lb' ? 'ডিফল্ট: {{ $currency ?? '৳' }}{{ $defKnitLb }} / lb' : 'ডিফল্ট: {{ $currency ?? '৳' }}{{ number_format($defKnitKg, 2) }} / kg'" aria-label="Lot knitting rate">
        <input type="hidden" name="rate_per_kg" :value="rateKg">
        <span class="hint" x-show="parseFloat(rateKg) > 0" x-text="'এই লটের আলাদা রেট: {{ $currency ?? '৳' }}' + parseFloat(rateKg).toFixed(2) + '/kg (≈ {{ $currency ?? '৳' }}' + (parseFloat(rateKg) * factor).toFixed(2) + '/lb)'"></span>
        <span class="hint" x-show="!rateKg || parseFloat(rateKg) <= 0">খালি রাখলে সেটিংসের ডিফল্ট রেট ({{ $currency ?? '৳' }}{{ number_format($defKnitKg, 2) }}/kg · {{ $currency ?? '৳' }}{{ $defKnitLb }}/lb) দিয়ে হিসাব হবে।</span>
    </div>
    <label class="field">ডেলিভারি তারিখ · Delivery date (optional)<input name="delivery_date" type="date" value="{{ old('delivery_date',$job->delivery_date?->format('Y-m-d')) }}" :min="date"></label>
    <label class="field">নোট · Notes (optional)<input name="notes" type="text" value="{{ old('notes',$job->notes) }}" placeholder="Optional note..."></label>
</div>
<div class="border-t border-line p-5">
    <x-additional-costs-input
        :items="$job->additional_costs ?? []"
        :presets="['Carrying Cost', 'Labour Cost']"
        title="নিটিং অতিরিক্ত খরচ · Knitting Additional Costs (Optional)"
        subtitle="নিটিংয়ের গাড়ি ভাড়া, লেবার বা অন্যান্য খরচ যোগ করুন · Add carrying, labour, or other knitting costs."
        :currency="$currency ?? null"
    />
</div>
</section>
<div class="flex justify-end gap-3"><a class="btn btn-secondary" href="{{ route('knitting-jobs.index') }}">Cancel</a><button class="btn btn-primary" :disabled="!selected.length || overStockYarns().length > 0">{{ $job->exists ? 'Save shipment changes' : 'Assign shipment' }}</button></div>
</form></x-app-layout>