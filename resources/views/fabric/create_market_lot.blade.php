<x-app-layout>
    <x-slot name="header">
        <x-page-heading title="নতুন মার্কেট কাপড় · New Lot from Market Rolls" subtitle="রঙ ও ডায়া অনুযায়ী বাজার থেকে কেনা কাপড়ের হিসাব · Simple ledger by color and DIA.">
            <a class="btn btn-secondary" href="{{ route('fabric.index') }}">সব কাপড় · All fabric</a>
        </x-page-heading>
    </x-slot>

    <form method="POST" action="{{ route('fabric.market-lot.store') }}" x-data="{
        productType: 'boxer',
        weightUnit: @js($defaultWeightUnit === 'lb' ? 'lb' : 'kg'),
        defaultPrice: '',
        defaultPriceText: '',
        priceUnit: 'kg',
        currency: @js($currency ?? '৳'),
        previewSando: @js($previewSandoLot ?? ''),
        previewBoxer: @js($previewBoxerLot),
        previewUnderwear: @js($previewUnderwearLot),
        customLotNumber: '',
        enterRollWeight: false,
        colorCount: 2,
        diaCount: 2,
        dias: [32, 34],
        blocks: [],

        get activeLotNumber() {
            if (this.customLotNumber.trim()) return this.customLotNumber;
            if (this.productType === 'sando') return this.previewSando;
            return this.productType === 'boxer' ? this.previewBoxer : this.previewUnderwear;
        },

        init() {
            this.buildStructure();
        },

        toKg(val, unit) {
            let num = parseFloat(val);
            if (isNaN(num) || num <= 0) return 0;
            return unit === 'lb' ? num * 0.45359237 : num;
        },

        fromKg(kg, unit) {
            let num = parseFloat(kg);
            if (isNaN(num) || num <= 0) return 0;
            return unit === 'lb' ? num / 0.45359237 : num;
        },

        setWeightUnit(unit) {
            if (this.weightUnit === unit) return;
            this.blocks.forEach(block => block.rows.forEach(row => {
                if (row.totalWeight !== '' && row.totalWeight !== null) {
                    let kg = this.toKg(row.totalWeight, this.weightUnit);
                    if (kg > 0) {
                        row.totalWeight = this.format(this.fromKg(kg, unit));
                    }
                }
                row.totalUnit = unit;
            }));
            this.weightUnit = unit;
        },

        setPriceUnit(unit) {
            if (this.priceUnit === unit) return;
            let kg = parseFloat(this.defaultPrice);
            this.priceUnit = unit;
            if (!isNaN(kg) && kg > 0) {
                this.defaultPriceText = this.format(this.fromKg(kg, unit), 2);
            }
        },

        updateDefaultPrice(value = this.defaultPriceText) {
            this.defaultPriceText = value;
            let num = parseFloat(value);
            if (value === '' || isNaN(num) || num < 0) {
                this.defaultPrice = '';
                return;
            }
            this.defaultPrice = this.priceUnit === 'lb' ? (num * 0.45359237).toFixed(6) : String(num);
        },

        buildStructure() {
            let currentDias = [...this.dias];
            while (currentDias.length < this.diaCount) {
                let last = currentDias.length ? currentDias[currentDias.length - 1] : 30;
                currentDias.push(last + 2);
            }
            if (currentDias.length > this.diaCount) {
                currentDias = currentDias.slice(0, this.diaCount);
            }
            this.dias = currentDias;

            let newBlocks = [];
            for (let i = 0; i < this.colorCount; i++) {
                let existingBlock = this.blocks[i];
                let blockColor = existingBlock ? existingBlock.color : '';
                let rows = [];

                for (let j = 0; j < this.dias.length; j++) {
                    let diaVal = this.dias[j];
                    let existingRow = existingBlock ? existingBlock.rows.find(r => r.dia == diaVal) : null;
                    if (existingRow) {
                        rows.push(existingRow);
                    } else {
                        rows.push({
                            dia: diaVal,
                            totalWeight: '',
                            totalUnit: this.weightUnit,
                            totalPrice: '',
                            rollCount: 0,
                            rollsExpanded: false,
                            rolls: []
                        });
                    }
                }
                newBlocks.push({
                    color: blockColor,
                    rows: rows
                });
            }
            this.blocks = newBlocks;
        },

        resizeColors() {
            let count = parseInt(this.colorCount) || 1;
            if (count < 1) count = 1;
            if (count > 20) count = 20;
            this.colorCount = count;
            this.buildStructure();
        },

        resizeDias() {
            let count = parseInt(this.diaCount) || 1;
            if (count < 1) count = 1;
            if (count > 20) count = 20;
            this.diaCount = count;
            this.buildStructure();
        },

        syncDia(dIdx, newVal) {
            let val = parseInt(newVal) || 30;
            this.dias[dIdx] = val;
            this.blocks.forEach((block, bIdx) => {
                if (block.rows[dIdx]) {
                    block.rows[dIdx].dia = val;
                    block.rows[dIdx].rolls.forEach((r, rIdx) => {
                        if (r.autoNumber) {
                            r.number = this.generateRollNumber(bIdx, val, rIdx + 1, block.color);
                        }
                    });
                }
            });
        },

        generateRollNumber(colorIdx, dia, rollSeq, colorName) {
            let colCode = String(colorName || '').replace(/[^a-z0-9]/gi, '').toUpperCase();
            if (colCode.length > 3) colCode = colCode.substring(0, 3);
            if (!colCode) colCode = 'C' + (colorIdx + 1);
            let seq = String(rollSeq).padStart(2, '0');
            return dia + colCode + '-' + seq;
        },

        updateColorName(block, colorIdx) {
            block.rows.forEach(row => {
                row.rolls.forEach((roll, rIdx) => {
                    if (roll.autoNumber) {
                        roll.number = this.generateRollNumber(colorIdx, row.dia, rIdx + 1, block.color);
                    }
                });
            });
        },

        toggleEnterRollWeight() {
            if (!this.enterRollWeight) {
                this.blocks.forEach(block => block.rows.forEach(row => {
                    row.rollsExpanded = false;
                }));
                return;
            }
            this.blocks.forEach((block, bIdx) => block.rows.forEach(row => {
                let desired = parseInt(row.rollCount) || 0;
                if (desired > 0) {
                    this.setRollCount(row, block, bIdx, desired);
                } else if (row.rolls.length === 0 && (parseFloat(row.totalWeight) || 0) > 0) {
                    this.setRollCount(row, block, bIdx, 1);
                }
            }));
        },

        setRollCount(row, block, colorIdx, rawCount) {
            let count = parseInt(rawCount);
            if (isNaN(count) || count < 0 || count > 1000) {
                row.rollCount = this.enterRollWeight ? row.rolls.length : 0;
                return;
            }
            row.rollCount = count;
            if (!this.enterRollWeight) {
                return;
            }
            let totalKg = this.rowWeightKg(row);
            if (count === 0) {
                row.rolls = [];
                return;
            }
            if (count < row.rolls.length) {
                row.rolls = row.rolls.slice(0, count);
            } else {
                while (row.rolls.length < count) {
                    let seq = row.rolls.length + 1;
                    row.rolls.push({
                        number: this.generateRollNumber(colorIdx, row.dia, seq, block.color),
                        weight: '',
                        unit: this.weightUnit,
                        purchase_price_per_kg: row.totalPrice || (this.defaultPrice ? this.format(this.defaultPrice, 2) : ''),
                        autoNumber: true
                    });
                }
            }
            if (totalKg > 0) {
                let perRoll = totalKg / row.rolls.length;
                row.rolls.forEach(roll => {
                    roll.weight = this.format(this.fromKg(perRoll, roll.unit));
                });
            }
        },

        addRollToRow(row, block, colorIdx) {
            let nextSeq = row.rolls.length + 1;
            let lastRoll = row.rolls[row.rolls.length - 1];
            row.rolls.push({
                number: this.generateRollNumber(colorIdx, row.dia, nextSeq, block.color),
                weight: '',
                unit: lastRoll ? lastRoll.unit : this.weightUnit,
                purchase_price_per_kg: row.totalPrice || (this.defaultPrice ? this.format(this.defaultPrice, 2) : ''),
                autoNumber: true
            });
            row.rollCount = row.rolls.length;
        },

        removeRollFromRow(row, rollIdx) {
            row.rolls.splice(rollIdx, 1);
            row.rollCount = row.rolls.length;
        },

        avgRollWeight(row) {
            if (!row.rolls.length) return '0.000';
            let kg = this.rowWeightKg(row);
            return kg > 0 ? this.format(kg / row.rolls.length) : '0.000';
        },

        rowWeightKg(row) {
            if (!this.enterRollWeight) {
                return this.toKg(row.totalWeight, this.weightUnit);
            }
            let sum = 0;
            for (let r of row.rolls) {
                sum += this.toKg(r.weight, r.unit);
            }
            return sum;
        },

        rowCost(row) {
            let defaultP = parseFloat(this.defaultPrice) || 0;
            if (!this.enterRollWeight) {
                let w = this.rowWeightKg(row);
                if (w <= 0) return 0;
                let p = parseFloat(row.totalPrice);
                if (isNaN(p) || p <= 0) p = defaultP;
                return w * p;
            }
            let total = 0;
            for (let r of row.rolls) {
                let w = this.toKg(r.weight, r.unit);
                if (w > 0) {
                    let p = parseFloat(r.purchase_price_per_kg);
                    if (isNaN(p) || p <= 0) p = defaultP;
                    total += w * p;
                }
            }
            return total;
        },

        colorRollsCount(block) {
            let count = 0;
            for (let row of block.rows) {
                if (this.enterRollWeight) {
                    for (let r of row.rolls) {
                        if ((parseFloat(r.weight) || 0) > 0) count++;
                    }
                } else {
                    count += parseInt(row.rollCount) || 0;
                }
            }
            return count;
        },

        colorWeightKg(block) {
            let sum = 0;
            for (let row of block.rows) {
                sum += this.rowWeightKg(row);
            }
            return sum;
        },

        colorCost(block) {
            let sum = 0;
            for (let row of block.rows) {
                sum += this.rowCost(row);
            }
            return sum;
        },

        totalRollsCount() {
            let count = 0;
            for (let block of this.blocks) {
                count += this.colorRollsCount(block);
            }
            return count;
        },

        grandTotalWeightKg() {
            let sum = 0;
            for (let block of this.blocks) {
                sum += this.colorWeightKg(block);
            }
            return sum;
        },

        grandTotalCost() {
            let total = 0;
            for (let block of this.blocks) {
                total += this.colorCost(block);
            }
            return total;
        },

        format(val, decimals = 3) {
            let num = parseFloat(val);
            if (isNaN(num)) return (0).toFixed(decimals);
            return num.toFixed(decimals);
        }
    }" class="space-y-4">
        @csrf
        <input type="hidden" name="enter_roll_weight" :value="enterRollWeight ? '1' : '0'">

        <!-- Step 1: Product, Lot & Structure (Dyeing-Style) -->
        <section class="panel overflow-hidden">
            <div class="panel-head">
                <div class="flex items-center gap-3">
                    <span class="step">1</span>
                    <h2>পণ্য, লট ও সাপ্লায়ার · Product, Lot &amp; Supplier</h2>
                </div>
                <span class="hint">মার্কেট থেকে কেনা কাপড় · Market fabric</span>
            </div>

            <div class="grid gap-4 p-5 sm:grid-cols-3">
                <label class="field">
                    <span>পণ্যের ধরন · Product Type</span>
                    <select name="product_type" x-model="productType" required>
                        <option value="sando">স্যান্ডো (গেঞ্জি) · Sando (Undershirt)</option>
                        <option value="boxer">বক্সার · Boxer</option>
                        <option value="underwear">আন্ডারওয়্যার · Underwear</option>
                    </select>
                </label>

                <label class="field">
                    <span>লট নম্বর · Lot Number</span>
                    <input type="text" name="lot_number" x-model="customLotNumber" :placeholder="activeLotNumber">
                    <span class="hint">খালি রাখলে অটো হবে: <b x-text="activeLotNumber"></b></span>
                </label>

                <label class="field">
                    <span>তারিখ · Date</span>
                    <input type="date" required name="lot_date" value="{{ old('lot_date', now()->toDateString()) }}">
                </label>
            </div>

            <div class="grid gap-4 border-t border-line px-5 py-4 sm:grid-cols-2 items-end">
                <label class="field">
                    <span>সাপ্লায়ার · Fabric Supplier / Market Source</span>
                    <input type="text" name="supplier_name" value="{{ old('supplier_name') }}" placeholder="দোকান বা সাপ্লায়ারের নাম...">
                </label>

                <div class="field">
                    <span class="flex items-center justify-between gap-2 text-[11px] font-semibold text-[#50525d]">
                        <span x-text="'দর (প্রতি ' + (priceUnit === 'lb' ? 'পাউন্ড' : 'কেজি') + ') · Price / ' + priceUnit + ' ({{ $currency ?? '৳' }})'"></span>
                        <span class="flex gap-1 text-[10px] font-normal">
                            <button type="button" @click="setPriceUnit('lb')" :class="priceUnit === 'lb' ? 'rounded bg-accent-soft px-2 py-0.5 text-accent font-semibold' : 'px-2 py-0.5'">LB</button>
                            <button type="button" @click="setPriceUnit('kg')" :class="priceUnit === 'kg' ? 'rounded bg-accent-soft px-2 py-0.5 text-accent font-semibold' : 'px-2 py-0.5'">KG</button>
                        </span>
                    </span>
                    <input type="number" step="0.01" min="0" x-model="defaultPriceText" @input="updateDefaultPrice($event.target.value)" :placeholder="priceUnit === 'lb' ? '0.00 / lb' : '0.00 / kg'" aria-label="Default purchase price">
                    <input type="hidden" name="default_purchase_price_per_kg" :value="defaultPrice ? format(defaultPrice, 2) : ''">
                    <span class="hint" x-show="parseFloat(defaultPrice) > 0" x-text="priceUnit === 'lb' ? '≈ ' + format(defaultPrice, 2) + ' {{ $currency ?? '৳' }} / kg' : '≈ ' + format(parseFloat(defaultPrice) * 0.45359237, 2) + ' {{ $currency ?? '৳' }} / lb'"></span>
                </div>
            </div>

            <div class="grid gap-4 border-t border-line bg-[#fafafc] px-5 py-4 sm:grid-cols-3 items-end">
                <label class="field">
                    <span class="text-sm font-semibold">মোট রঙের সংখ্যা · Colors</span>
                    <input type="number" min="1" max="20" required x-model.number="colorCount" @change="resizeColors()" class="text-base font-semibold py-2">
                </label>

                <label class="field">
                    <span class="text-sm font-semibold">মোট ডায়া · DIAs</span>
                    <input type="number" min="1" max="20" required x-model.number="diaCount" @change="resizeDias()" class="text-base font-semibold py-2">
                </label>

                <label class="flex cursor-pointer items-center justify-between gap-3 rounded-lg border border-line bg-surface px-4 py-2.5 transition hover:border-accent" :class="enterRollWeight ? 'border-accent bg-accent-soft/40 ring-1 ring-accent' : ''">
                    <div>
                        <div class="text-sm font-semibold text-ink">রোলের ওজন লিখুন · Enter roll weight</div>
                        <div class="text-[11px] text-muted" x-text="enterRollWeight ? 'রোল অনুযায়ী আলাদা ওজন · Roll-wise active' : 'মোট ওজনে হিসাব · Total weight only'"></div>
                    </div>
                    <input type="checkbox" x-model="enterRollWeight" @change="toggleEnterRollWeight()" class="h-4 w-4 rounded border-line text-accent focus:ring-accent" aria-label="রোলের ওজন লিখুন · Enter roll weight">
                </label>
            </div>

            <div class="border-t border-line px-5 py-3 flex flex-wrap items-center gap-2">
                <span class="text-xs font-semibold text-muted mr-1">ডায়া · DIAs:</span>
                <template x-for="(dia, dIdx) in dias" :key="dIdx">
                    <div class="inline-flex items-center gap-1.5 rounded-lg border border-line bg-surface px-2.5 py-1">
                        <span class="text-[11px] font-semibold text-muted" x-text="'ডায়া ' + (dIdx + 1)"></span>
                        <input type="number" min="1" max="999" x-model.number="dias[dIdx]" @change="syncDia(dIdx, dias[dIdx])" class="w-16 text-center text-xs font-bold font-mono py-0.5 px-1 rounded border border-line bg-surface" required>
                    </div>
                </template>
            </div>
        </section>

        <datalist id="color-master">
            @foreach($colorOptions as $color)
                <option value="{{ $color }}"></option>
            @endforeach
        </datalist>

        <!-- Color Blocks (Exact Dyeing Spreadsheet Style) -->
        <template x-for="(block, i) in blocks" :key="i">
            <section class="panel overflow-hidden dyeing-color-panel dyeing-entry-sheet" :class="i % 2 === 0 ? 'dyeing-color-even' : 'dyeing-color-odd'">
                <div class="panel-head dyeing-color-head">
                    <div class="flex items-center gap-3">
                        <span class="step" x-text="i + 1"></span>
                        <div>
                            <div class="dyeing-color-kicker" x-text="'রঙ · Color ' + (i + 1)"></div>
                            <label class="flex items-center gap-3">
                                <span class="sr-only">Color</span>
                                <input required type="text" list="color-master" :name="'blocks['+i+'][color]'" x-model="block.color" @input="updateColorName(block, i)" :aria-label="'Color '+(i+1)" placeholder="রঙের নাম লিখুন · Color name">
                            </label>
                        </div>
                    </div>
                    <span class="hint">নতুন রঙ অটো সেভ হবে</span>
                </div>

                <div class="table-wrap">
                    <table class="data-table border-collapse">
                        <thead>
                            <tr class="bg-[#f3f5f8]">
                                <th class="border border-line">ডায়া · DIA</th>
                                <th class="border border-line">
                                    <span>কাপড়ের ওজন · WEIGHT</span>
                                    <div class="mt-1 flex gap-1 text-[10px] font-normal">
                                        <button type="button" @click="setWeightUnit('lb')" :class="weightUnit==='lb' ? 'rounded bg-accent-soft px-2 py-0.5 text-accent font-semibold' : 'px-2 py-0.5'">LB</button>
                                        <button type="button" @click="setWeightUnit('kg')" :class="weightUnit==='kg' ? 'rounded bg-accent-soft px-2 py-0.5 text-accent font-semibold' : 'px-2 py-0.5'">KG</button>
                                    </div>
                                </th>
                                <th class="border border-line">দর · PRICE / KG</th>
                                <th class="border border-line">মোট রোল · TOTAL ROLLS</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="(row, j) in block.rows" :key="row.dia">
                                <tr :class="j % 2 === 1 ? 'row-even bg-[#f7f9fc]' : 'bg-white'">
                                    <td class="border border-line">
                                        <span class="pill font-mono font-bold text-xs" x-text="row.dia"></span>
                                        <input type="hidden" :name="'blocks['+i+'][rows]['+j+'][dia]'" :value="row.dia">
                                    </td>
                                    <td class="border border-line">
                                        <template x-if="!enterRollWeight">
                                            <div>
                                                <input type="text" inputmode="decimal" x-model="row.totalWeight" :name="'blocks['+i+'][rows]['+j+'][weight]'" :placeholder="'ওজন ('+weightUnit+')'" :aria-label="(block.color || 'Color '+(i+1))+' DIA '+row.dia+' weight'">
                                                <input type="hidden" :name="'blocks['+i+'][rows]['+j+'][unit]'" :value="weightUnit">
                                                <div class="hint mt-1" x-show="rowWeightKg(row) > 0">
                                                    <span x-text="format(rowWeightKg(row)) + ' kg'"></span>
                                                    <span> · </span>
                                                    <span x-text="format(fromKg(rowWeightKg(row), 'lb')) + ' lb'"></span>
                                                </div>
                                            </div>
                                        </template>
                                        <template x-if="enterRollWeight">
                                            <div>
                                                <div class="font-semibold text-ink" x-text="format(rowWeightKg(row)) + ' kg'"></div>
                                                <div class="hint" x-text="format(fromKg(rowWeightKg(row), 'lb')) + ' lb'"></div>
                                            </div>
                                        </template>
                                    </td>
                                    <td class="border border-line">
                                        <template x-if="!enterRollWeight">
                                            <div>
                                                <input type="number" step="0.01" min="0" x-model="row.totalPrice" :name="'blocks['+i+'][rows]['+j+'][purchase_price_per_kg]'" :placeholder="parseFloat(defaultPrice) > 0 ? format(defaultPrice, 2) : '0.00'" class="w-28" aria-label="Purchase price">
                                                <div class="hint mt-1" x-show="rowCost(row) > 0" x-text="currency + ' ' + format(rowCost(row), 2)"></div>
                                            </div>
                                        </template>
                                        <template x-if="enterRollWeight">
                                            <div class="font-semibold text-ink" x-text="rowCost(row) > 0 ? (currency + ' ' + format(rowCost(row), 2)) : '—'"></div>
                                        </template>
                                    </td>
                                    <td class="border border-line dyeing-entry-rolls">
                                        <template x-if="enterRollWeight">
                                            <input type="hidden" :name="'blocks['+i+'][rows]['+j+'][rolls_json]'" :value="JSON.stringify((row.rolls || []).map(r => ({number: r.number, weight: r.weight, unit: r.unit, purchase_price_per_kg: r.purchase_price_per_kg})))">
                                        </template>
                                        <div class="dyeing-entry-rolls-box">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <label class="flex items-center gap-1.5 text-xs font-semibold text-ink">
                                                    <span>মোট রোল · Total Rolls</span>
                                                    <input type="number" min="0" max="1000" x-model="row.rollCount" @change="setRollCount(row, block, i, $event.target.value)" :aria-label="'Number of rolls for DIA '+row.dia" class="w-20 text-center font-semibold">
                                                </label>
                                                <span class="hint" x-show="enterRollWeight && row.rolls.length" x-text="'≈ ' + avgRollWeight(row) + ' kg / রোল'"></span>
                                                <div class="flex items-center gap-1.5" x-show="enterRollWeight">
                                                    <button type="button" class="btn btn-secondary btn-xs" @click="row.rollsExpanded = !row.rollsExpanded" x-text="row.rollsExpanded ? 'বন্ধ করুন · Hide' : 'সব রোল · Expand (' + row.rolls.length + ')'"></button>
                                                    <button type="button" class="btn btn-secondary btn-xs" @click="row.rollsExpanded = true; addRollToRow(row, block, i)">+ রোল</button>
                                                </div>
                                            </div>
                                            <template x-if="enterRollWeight && row.rollsExpanded">
                                                <div class="mt-2 max-h-72 overflow-y-auto space-y-1.5 pr-1 border-t border-line pt-2">
                                                    <template x-for="(roll, k) in row.rolls" :key="k">
                                                        <div class="dyeing-entry-roll">
                                                            <input required maxlength="100" x-model="roll.number" @input="roll.autoNumber=false" :name="'blocks['+i+'][rows]['+j+'][rolls]['+k+'][number]'" placeholder="Roll #" aria-label="Roll number">
                                                            <input required type="text" inputmode="decimal" x-model="roll.weight" :name="'blocks['+i+'][rows]['+j+'][rolls]['+k+'][weight]'" placeholder="ওজন" aria-label="Roll weight">
                                                            <select x-model="roll.unit" :name="'blocks['+i+'][rows]['+j+'][rolls]['+k+'][unit]'" aria-label="Roll unit">
                                                                <option value="kg">KG</option>
                                                                <option value="lb">LB</option>
                                                            </select>
                                                            <input type="number" step="0.01" min="0" x-model="roll.purchase_price_per_kg" :name="'blocks['+i+'][rows]['+j+'][rolls]['+k+'][purchase_price_per_kg]'" :placeholder="parseFloat(defaultPrice) > 0 ? format(defaultPrice, 2) : 'দর'" aria-label="Purchase price">
                                                            <button type="button" class="btn btn-secondary btn-xs text-danger hover:bg-danger-soft" @click="removeRollFromRow(row, k)">বাদ</button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </template>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                        <tfoot>
                            <tr class="bg-[#eef3e8] font-semibold">
                                <td class="border border-line">রঙের মোট · Subtotal</td>
                                <td class="border border-line">
                                    <div x-text="format(colorWeightKg(block)) + ' kg'"></div>
                                    <div class="hint font-normal" x-text="format(fromKg(colorWeightKg(block), 'lb')) + ' lb'"></div>
                                </td>
                                <td class="border border-line" x-text="colorCost(block) > 0 ? (currency + ' ' + format(colorCost(block), 2)) : '—'"></td>
                                <td class="border border-line">
                                    <span x-show="enterRollWeight" x-text="colorRollsCount(block) + ' রোল'"></span>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>
        </template>

        <!-- Grand Total (Exact Dyeing Style) -->
        <section class="panel overflow-hidden" x-show="blocks.length">
            <div class="panel-head">
                <h2>সর্বমোট · Grand total</h2>
                <span class="hint">সব রঙ ও ডায়া মিলিয়ে মোট হিসাব</span>
            </div>
            <div class="grid gap-4 p-5" :class="enterRollWeight ? 'sm:grid-cols-4' : 'sm:grid-cols-3'">
                <div class="rounded-lg border border-line p-3">
                    <span class="hint">মোট রঙ · COLORS</span>
                    <div class="mt-1 text-xl font-bold" x-text="blocks.length"></div>
                </div>
                <div class="rounded-lg border border-line p-3" x-show="enterRollWeight">
                    <span class="hint">মোট রোল · TOTAL ROLLS</span>
                    <div class="mt-1 text-xl font-bold" x-text="totalRollsCount()"></div>
                </div>
                <div class="rounded-lg border border-line p-3">
                    <span class="hint">মোট ওজন · TOTAL WEIGHT</span>
                    <div class="mt-1 text-xl font-bold text-accent" x-text="format(grandTotalWeightKg()) + ' kg'"></div>
                    <div class="hint" x-text="format(fromKg(grandTotalWeightKg(), 'lb')) + ' lb'"></div>
                </div>
                <div class="rounded-lg border border-line p-3">
                    <span class="hint">মোট টাকা · TOTAL VALUE</span>
                    <div class="mt-1 text-xl font-bold text-ink" x-text="currency + ' ' + format(grandTotalCost(), 2)"></div>
                </div>
            </div>
        </section>

        <div class="flex justify-end gap-3">
            <a class="btn btn-secondary" href="{{ route('fabric.index') }}">বাতিল · Cancel</a>
            <button class="btn btn-primary" :disabled="grandTotalWeightKg() <= 0">
                সেভ করুন · Save lot
            </button>
        </div>
    </form>
</x-app-layout>
