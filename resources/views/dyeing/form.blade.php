<x-app-layout>
<x-slot name="header"><x-page-heading :title="$job->exists ? 'ডাইং এডিট · Edit dyeing job' : 'নতুন ডাইং · Send fabric to dyeing'" subtitle="রঙ ও ডায়া অনুযায়ী কাপড়ের হিসাব · Simple ledger by color and DIA."><a class="btn btn-secondary" href="{{ route('dyeing-jobs.index') }}">সব ডাইং · All dyeing</a></x-page-heading></x-slot>
<form method="POST" action="{{ $job->exists ? route('dyeing-jobs.update',$job) : route('dyeing-jobs.store') }}" x-data="dyeingForm(@js($form))" class="space-y-4">@csrf @if($job->exists) @method('PUT') @endif
<input type="hidden" name="enter_roll_weight" :value="enterRollWeight ? '1' : '0'">
<section class="panel overflow-hidden">
<div class="panel-head"><div class="flex items-center gap-3"><span class="step">1</span><h2>কোম্পানি ও লট · Company &amp; Lot</h2></div><span class="hint">কাপড়ের ওজন kg-তে · Fabric in kg</span></div>
<div class="grid gap-4 p-5 lg:grid-cols-2">
<div><livewire:company-picker type="dyeing" :selected="(string)old('company_id',$job->company_id ?? '')"/></div>
<div class="grid gap-4 sm:grid-cols-2">
@if($job->exists)
<label class="field">লট নম্বর · Lot<select x-model="lotId" required disabled><option value="">লট বাছাই করুন · Select lot</option>@foreach($lots as $lot)<option value="{{ $lot->id }}">{{ $lot->lot_number }}</option>@endforeach</select><input type="hidden" name="lot_id" :value="lotId"></label>
@else
<div class="field">
    <div class="flex items-center justify-between gap-2">
        <span>লট নম্বর · Lots (এক বা একাধিক · Multi)</span>
        <span class="pill text-[10px]" x-show="lotIds.length" x-text="lotIds.length + ' লট · selected'"></span>
    </div>
    <div class="mt-1 flex max-h-28 flex-wrap gap-1.5 overflow-y-auto rounded-lg border border-line bg-surface p-2">
        @forelse($lots as $lot)
            <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-md border px-2.5 py-1 text-xs font-mono font-semibold transition" :class="isLotSelected('{{ $lot->id }}') ? 'border-accent bg-accent-soft text-ink ring-1 ring-accent' : 'border-line bg-canvas/50 text-muted hover:text-ink'">
                <input type="checkbox" class="h-3.5 w-3.5 rounded border-line text-accent focus:ring-accent" :checked="isLotSelected('{{ $lot->id }}')" @change="toggleLot('{{ $lot->id }}')">
                <span>{{ $lot->lot_number }}</span>
            </label>
        @empty
            <span class="text-xs text-muted">কোনো লট পাওয়া যায়নি · No knitted lots available</span>
        @endforelse
    </div>
    <template x-for="id in lotIds" :key="'lot-h-'+id"><input type="hidden" name="lot_ids[]" :value="id"></template>
</div>
@endif
<label class="field">তারিখ · Date<input type="date" required name="entry_date" value="{{ old('entry_date',$job->entry_date?->format('Y-m-d') ?? now()->toDateString()) }}"></label>
</div>
</div>
<div x-show="loading" class="px-5 pb-4 text-sm text-muted">লোড হচ্ছে · Loading fabric availability...</div><p x-show="loadError" x-text="loadError" class="px-5 pb-4 text-danger"></p>
<template x-if="summary"><div><div class="mx-5 mb-4 grid gap-4 sm:grid-cols-3 items-end"><div class="rounded-lg bg-accent-soft px-4 py-3 text-sm text-muted"><span class="font-semibold text-ink" x-text="summary.knitting_company"></span> · <span x-text="summary.yarns.join(', ')"></span></div><label class="field"><span class="text-sm font-semibold">মোট রঙের সংখ্যা · Colors</span><input type="number" required min="1" max="50" placeholder="রঙের সংখ্যা · Number of colors" x-model="count" @change="resize()" class="text-base font-semibold py-2.5"></label><label class="flex cursor-pointer items-center justify-between gap-3 rounded-lg border border-line bg-surface px-4 py-2.5 transition hover:border-accent" :class="enterRollWeight ? 'border-accent bg-accent-soft/40 ring-1 ring-accent' : ''"><div><div class="text-sm font-semibold text-ink">রোলের ওজন লিখুন · Enter roll weight</div><div class="text-[11px] text-muted" x-text="enterRollWeight ? 'রোল অনুযায়ী আলাদা ওজন · Roll-wise active' : 'মোট ওজনে হিসাব · Total weight only'"></div></div><input type="checkbox" x-model="enterRollWeight" @change="toggleEnterRollWeight()" class="h-4 w-4 rounded border-line text-accent focus:ring-accent" aria-label="রোলের ওজন লিখুন · Enter roll weight"></label></div><div class="table-wrap"><table class="data-table border-collapse"><thead><tr class="bg-[#f3f5f8]"><th class="border border-line">ডায়া · DIA</th><th class="number border border-line">নিটিং কাপড় · KNITTED</th><th class="number border border-line">মজুদ · AVAILABLE</th><th class="number border border-line">বাকি · REMAINING</th></tr></thead><tbody><template x-for="(dia, diaIndex) in summary.rows" :key="rowKey(dia)"><tr :class="diaIndex % 2 === 1 ? 'row-even bg-[#f7f9fc]' : 'bg-white'"><td class="border border-line"><div class="flex flex-wrap items-center gap-2"><span class="pill font-mono font-bold text-xs" x-text="dia.dia"></span><span class="hint text-[11px]" x-show="lotIds.length > 1 && dia.lots?.length" x-text="(dia.lots || []).map(l => l.lot_number + ': ' + format(l.available_kg) + ' kg').join(' + ')"></span></div></td><td class="number border border-line"><div x-text="dia.output_kg+' kg'"></div><div class="hint" x-text="format(fromKg(dia.output_kg,'lb'))+' lb'"></div></td><td class="number border border-line"><div x-text="dia.available_kg+' kg'"></div><div class="hint" x-text="format(fromKg(dia.available_kg,'lb'))+' lb'"></div></td><td class="number border border-line" :class="remaining(dia)?.startsWith('-') ? 'text-danger font-semibold' : 'text-accent'"><div x-text="format(remaining(dia))+' kg'"></div><div class="hint" x-text="format(fromKg(remaining(dia),'lb'))+' lb'"></div></td></tr></template></tbody></table></div></div></template>
</section>
<datalist id="color-master">@foreach($form['colors'] as $color)<option value="{{ $color }}"></option>@endforeach</datalist>
<template x-for="(block,i) in blocks" :key="i"><section class="panel overflow-hidden dyeing-color-panel dyeing-entry-sheet" :class="i % 2 === 0 ? 'dyeing-color-even' : 'dyeing-color-odd'">
<div class="panel-head dyeing-color-head"><div class="flex items-center gap-3"><span class="step" x-text="i+1"></span><div><div class="dyeing-color-kicker" x-text="'রঙ · Color '+(i+1)"></div><label class="flex items-center gap-3"><span class="sr-only">Color</span><input required type="text" list="color-master" :name="'blocks['+i+'][color]'" x-model="block.color" @input="ensureDefaultRolls(block, i)" :aria-label="'Color '+(i+1)" placeholder="রঙের নাম লিখুন · Color name"></label></div></div><span class="hint">নতুন রঙ অটো সেভ হবে</span></div>
<div class="table-wrap"><table class="data-table border-collapse"><thead><tr class="bg-[#f3f5f8]"><th class="border border-line">ডায়া · DIA</th><th class="border border-line"><span>দিয়েছি · GIVEN</span><div class="mt-1 flex gap-1 text-[10px] font-normal"><button type="button" @click="setGivenUnit('lb')" :class="givenUnit==='lb' ? 'rounded bg-accent-soft px-2 py-0.5 text-accent' : 'px-2 py-0.5'">LB</button><button type="button" @click="setGivenUnit('kg')" :class="givenUnit==='kg' ? 'rounded bg-accent-soft px-2 py-0.5 text-accent' : 'px-2 py-0.5'">KG</button></div></th><th class="border border-line"><span>ফেরত পেয়েছি · RETURNED</span><div class="mt-1 flex gap-1 text-[10px] font-normal"><button type="button" @click="setReturnedUnit('lb')" :class="returnedUnit==='lb' ? 'rounded bg-accent-soft px-2 py-0.5 text-accent' : 'px-2 py-0.5'">LB</button><button type="button" @click="setReturnedUnit('kg')" :class="returnedUnit==='kg' ? 'rounded bg-accent-soft px-2 py-0.5 text-accent' : 'px-2 py-0.5'">KG</button></div></th><th class="border border-line">অপচয় · WASTE</th><th class="border border-line">মোট রোল · TOTAL RETURNED ROLLS</th></tr></thead><tbody><template x-for="(row,j) in block.rows" :key="rowKey(row)"><tr :class="j % 2 === 1 ? 'row-even bg-[#f7f9fc]' : 'bg-white'"><td class="border border-line"><span class="pill font-mono font-bold text-xs" x-text="row.dia"></span><input type="hidden" :name="'blocks['+i+'][rows]['+j+'][dia]'" :value="row.dia"></td><td class="border border-line"><input required type="text" inputmode="decimal" x-model="row.givenDisplay" @input="setGiven(row, block, i, $event.target.value)" :aria-label="(block.color || 'Color '+(i+1))+' DIA '+row.dia+' given fabric'"><input type="hidden" :name="'blocks['+i+'][rows]['+j+'][given_fabric_kg]'" :value="row.given_fabric_kg"><div class="hint mt-1"><span x-text="format(row.given_fabric_kg)+' kg'"></span><span> · </span><span x-text="format(fromKg(row.given_fabric_kg,'lb'))+' lb'"></span></div></td><td class="border border-line"><input type="text" inputmode="decimal" x-model="row.returnedDisplay" @input="setReturned(row, $event.target.value)" :aria-label="(block.color || 'Color '+(i+1))+' DIA '+row.dia+' returned fabric'" placeholder="বাকি · Pending"><input type="hidden" :name="'blocks['+i+'][rows]['+j+'][returned_fabric_kg]'" :value="row.returned_fabric_kg"><div class="hint mt-1" x-show="row.returned_fabric_kg!=='' && row.returned_fabric_kg!==null"><span x-text="format(row.returned_fabric_kg)+' kg'"></span><span> · </span><span x-text="format(fromKg(row.returned_fabric_kg,'lb'))+' lb'"></span></div></td><td class="number border border-line"><div x-text="rowWaste(row)===null ? '—' : format(parseFloat(row.given_fabric_kg || 0) - parseFloat(row.returned_fabric_kg || 0))+' kg ('+format(rowWaste(row),2)+'%)'"></div><div class="hint" x-show="rowWaste(row)!==null" x-text="format(fromKg(parseFloat(row.given_fabric_kg || 0) - parseFloat(row.returned_fabric_kg || 0), 'lb'))+' lb'"></div></td><td class="border border-line dyeing-entry-rolls"><input type="hidden" :name="'blocks['+i+'][rows]['+j+'][roll_count]'" :value="row.rollCount || 0"><template x-if="enterRollWeight"><input type="hidden" :name="'blocks['+i+'][rows]['+j+'][rolls_json]'" :value="JSON.stringify((row.rolls || []).map(r => ({number: r.number, weight: r.weight, unit: r.unit})))"></template><div class="dyeing-entry-rolls-box"><div class="flex flex-wrap items-center justify-between gap-2"><label class="flex items-center gap-1.5 text-xs font-semibold text-ink"><span>মোট রোল · Total Rolls</span><input type="number" min="0" max="1000" x-model="row.rollCount" @change="setRollCount(row, block, i, $event.target.value)" :aria-label="'Number of rolls for DIA '+row.dia" class="w-20 text-center font-semibold"></label><span class="hint" x-show="enterRollWeight && row.rolls?.length" x-text="'≈ '+avgRollWeight(row)+' kg / রোল'"></span><div class="flex items-center gap-1.5" x-show="enterRollWeight"><button type="button" class="btn btn-secondary btn-xs" @click="row.rollsExpanded = !row.rollsExpanded" x-text="row.rollsExpanded ? 'বন্ধ করুন · Hide' : 'সব রোল · Expand ('+(row.rolls?.length || 0)+')'"></button><button type="button" class="btn btn-secondary btn-xs" @click="row.rollsExpanded = true; addRoll(row, block, i)">+ রোল</button></div></div><template x-if="enterRollWeight && row.rollsExpanded"><div class="mt-2 max-h-72 overflow-y-auto space-y-1.5 pr-1 border-t border-line pt-2"><template x-for="(roll,k) in row.rolls" :key="k"><div class="dyeing-entry-roll"><select x-model.number="roll.colorIndex" @change="moveRoll(row,k,roll.colorIndex)" :aria-label="'Color for roll '+(roll.number || k+1)"><template x-for="(option,colorIndex) in blocks" :key="colorIndex"><option :value="colorIndex" :disabled="!option.color.trim()" x-text="option.color || 'Color '+(colorIndex+1)"></option></template></select><input required maxlength="100" x-model="roll.number" aria-label="Roll number"><input required type="text" inputmode="decimal" x-model="roll.weight" @input="roll.autoWeight=false; updateRollTotal(row)" aria-label="Roll weight"><select x-model="roll.unit" @change="updateRollTotal(row)" aria-label="Roll unit"><option value="kg">KG</option><option value="lb">LB</option></select><button type="button" class="btn btn-secondary btn-xs text-danger hover:bg-danger-soft" @click="removeRoll(row,k)">বাদ</button></div></template></div></template></div></td></tr></template></tbody><tfoot><tr class="bg-[#eef3e8] font-semibold"><td class="border border-line">রঙের মোট · Subtotal</td><td class="border border-line"><div><span x-text="format(totals(block.rows).given)+' kg'"></span></div><div class="hint font-normal" x-text="format(fromKg(totals(block.rows).given,'lb'))+' lb'"></div></td><td class="border border-line"><div><span x-text="totals(block.rows).returned===null ? '—' : format(totals(block.rows).returned)+' kg'"></span></div><div class="hint font-normal" x-show="totals(block.rows).returned!==null" x-text="format(fromKg(totals(block.rows).returned,'lb'))+' lb'"></div></td><td class="number border border-line"><div x-text="totals(block.rows).waste===null ? '—' : format(parseFloat(totals(block.rows).given || 0) - parseFloat(totals(block.rows).returned || 0))+' kg ('+format(totals(block.rows).waste,2)+'%)'"></div><div class="hint font-normal" x-show="totals(block.rows).waste!==null" x-text="format(fromKg(parseFloat(totals(block.rows).given || 0) - parseFloat(totals(block.rows).returned || 0),'lb'))+' lb'"></div></td><td class="border border-line"></td></tr></tfoot></table></div>
</section></template>
<section class="panel overflow-hidden" x-show="blocks.length">
<div class="panel-head"><h2>সর্বমোট · Grand total</h2><span class="hint">সব ফেরত দিলে অপচয় চূড়ান্ত হবে</span></div>
<div class="grid gap-4 p-5 sm:grid-cols-3"><div class="rounded-lg border border-line p-3"><span class="hint">মোট দিয়েছি · GIVEN</span><div class="mt-1 text-xl font-bold" x-text="format(totals(allRows()).given)+' kg'"></div><div class="hint" x-text="format(fromKg(totals(allRows()).given,'lb'))+' lb'"></div></div><div class="rounded-lg border border-line p-3"><span class="hint">মোট ফেরত · RETURNED</span><div class="mt-1 text-xl font-bold" x-text="totals(allRows()).returned===null ? '—' : format(totals(allRows()).returned)+' kg'"></div><div class="hint" x-show="totals(allRows()).returned!==null" x-text="format(fromKg(totals(allRows()).returned,'lb'))+' lb'"></div></div><div class="rounded-lg border border-line p-3"><span class="hint">মোট অপচয় · WASTE</span><div class="mt-1 text-xl font-bold" x-text="totals(allRows()).waste===null ? '—' : format(parseFloat(totals(allRows()).given || 0) - parseFloat(totals(allRows()).returned || 0))+' kg ('+format(totals(allRows()).waste,2)+'%)'"></div><div class="hint" x-show="totals(allRows()).waste!==null" x-text="format(fromKg(parseFloat(totals(allRows()).given || 0) - parseFloat(totals(allRows()).returned || 0),'lb'))+' lb'"></div></div></div>
@php
    $savedDyeRate = old('rate_per_kg', $job->rate_per_kg !== null ? (string) $job->rate_per_kg : '');
    $defDyeKg = (float) ($defaultDyeingRate ?? 0);
    $defDyeLb = number_format($defDyeKg * 0.45359237, 2);
@endphp
<div class="grid gap-4 border-t border-line p-5 sm:grid-cols-3">
    <div class="field" x-data="{
        factor: 0.45359237,
        rateUnit: 'kg',
        rateKg: @js((string) $savedDyeRate),
        rateDisplay: @js((string) $savedDyeRate),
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
            <span x-text="'এই লটের ডাইং রেট / ' + (rateUnit === 'lb' ? 'পাউন্ড' : 'কেজি') + ' ({{ $currency ?? '৳' }}) · Lot Rate'"></span>
            <span class="flex gap-1 text-[10px] font-normal">
                <button type="button" @click="setRateUnit('kg')" :class="rateUnit === 'kg' ? 'rounded bg-accent-soft px-2 py-0.5 text-accent font-semibold' : 'px-2 py-0.5 text-muted hover:text-ink'">KG</button>
                <button type="button" @click="setRateUnit('lb')" :class="rateUnit === 'lb' ? 'rounded bg-accent-soft px-2 py-0.5 text-accent font-semibold' : 'px-2 py-0.5 text-muted hover:text-ink'">LB</button>
            </span>
        </span>
        <input type="number" step="0.01" min="0" x-model="rateDisplay" @input="updateRate($event.target.value)" :placeholder="rateUnit === 'lb' ? 'ডিফল্ট: {{ $currency ?? '৳' }}{{ $defDyeLb }} / lb' : 'ডিফল্ট: {{ $currency ?? '৳' }}{{ number_format($defDyeKg, 2) }} / kg'" aria-label="Lot dyeing rate">
        <input type="hidden" name="rate_per_kg" :value="rateKg">
        <span class="hint" x-show="parseFloat(rateKg) > 0" x-text="'এই লটের আলাদা রেট: {{ $currency ?? '৳' }}' + parseFloat(rateKg).toFixed(2) + '/kg (≈ {{ $currency ?? '৳' }}' + (parseFloat(rateKg) * factor).toFixed(2) + '/lb)'"></span>
        <span class="hint" x-show="!rateKg || parseFloat(rateKg) <= 0">খালি রাখলে সেটিংসের ডিফল্ট রেট ({{ $currency ?? '৳' }}{{ number_format($defDyeKg, 2) }}/kg · {{ $currency ?? '৳' }}{{ $defDyeLb }}/lb) দিয়ে হিসাব হবে।</span>
    </div>
    <label class="field">ফেরত তারিখ · Return date (optional)<input type="date" name="return_date" value="{{ old('return_date',$job->return_date?->format('Y-m-d')) }}"></label>
    <label class="field">নোট · Notes (optional)<input type="text" name="notes" value="{{ old('notes',$job->notes) }}" placeholder="Optional note..."></label>
</div>
<div class="border-t border-line p-5">
    <x-additional-costs-input
        :items="$job->additional_costs ?? []"
        :presets="['Carrying Cost', 'Labour Cost']"
        title="ডাইং অতিরিক্ত খরচ · Dyeing Additional Costs (Optional)"
        subtitle="ডাইংয়ের গাড়ি ভাড়া, লেবার বা অন্যান্য খরচ যোগ করুন · Add carrying, labour, or other dyeing costs."
        :currency="$currency ?? null"
    />
</div>
<div x-show="excessReturn()" class="mx-5 mb-5 rounded-lg border border-warning-line bg-warning-soft p-4"><label class="flex items-start gap-3"><input type="checkbox" name="confirm_excess_return" value="1" @checked(old('confirm_excess_return'))><span>ফেরত বেশি হয়েছে — নিশ্চিত করুন · Returned exceeds given — confirm.</span></label></div>
</section>
<p x-show="overAllocated()" class="rounded-lg bg-danger-soft p-4 text-sm text-danger" role="alert">মজুদের চেয়ে বেশি কাপড় দেওয়া হয়েছে · Allocation exceeds available fabric for a DIA.</p>
<div class="flex justify-end gap-3"><a class="btn btn-secondary" href="{{ route('dyeing-jobs.index') }}">বাতিল · Cancel</a><button class="btn btn-primary" :disabled="loading || !summary || overAllocated()">{{ $job->exists ? 'সেভ করুন · Save changes' : 'সেভ করুন · Save dyeing job' }}</button></div>
</form></x-app-layout>