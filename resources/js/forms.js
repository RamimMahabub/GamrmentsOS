import { Big, decimal, format, toKg, fromKg, priceToKg, priceFromKg, sum, output, waste, split } from './math.js';

export function registerForms(Alpine) {
    const invalid = value => 'invalid:' + String(value);
    const safe = fn => { try { return fn(); } catch { return null; } };

    Alpine.data('weightInput', (initial = {}) => ({
        kg: initial.kg ?? '0', unit: initial.unit ?? 'lb', bagKg: initial.bagKg ?? null, mode: 'weight', text: '',
        init() { this.refresh(); },
        refresh() { this.text = safe(() => this.mode === 'bags' ? format(new Big(this.kg).div(this.bagKg).toString(), 2, true) : format(fromKg(this.kg, this.unit))); },
        change(value = this.text) { this.text = value; this.kg = safe(() => this.mode === 'bags' ? decimal(this.text).times(this.bagKg).toFixed(3, 1) : toKg(this.text, this.unit)) ?? invalid(this.text); },
        switchMode(value) { this.mode = value; this.refresh(); },
        bags() { return this.bagKg ? format(safe(() => new Big(this.kg).div(this.bagKg).toString()), 2, true) : null; },
        format,
        fromKg,
    }));
    Alpine.data('yarnForm', initial => ({
        ...initial, price: '', bag: '', quantityText: '', quantityMode: 'weight', bagsText: '', totalPriceText: '', bagAuto: null, priceAuto: null,
        init() { this.refreshPrice(); this.refreshBag(); this.refreshQuantity(); this.refreshBags(); this.refreshTotalPrice(); },
        hasPositiveKg() { return safe(() => new Big(this.kg).gt('0')) ?? false; },
        hasPositiveBagKg() { return safe(() => this.bagKg !== '' && new Big(this.bagKg).gt('0')) ?? false; },
        hasPositivePriceKg() { return safe(() => this.priceKg !== '' && new Big(this.priceKg).gt('0')) ?? false; },
        parsedBags() { return safe(() => this.bagsText.trim() !== '' ? decimal(this.bagsText) : null); },
        parsedTotalPrice() { return safe(() => this.totalPriceText.trim() !== '' ? decimal(this.totalPriceText) : null); },
        refreshPrice() { this.price = format(safe(() => priceFromKg(this.priceKg, this.unit)), 2); },
        priceChanged() {
            this.priceKg = safe(() => priceToKg(this.price, this.unit)) ?? invalid(this.price);
            const total = this.parsedTotalPrice();
            if ((this.priceAuto === 'kg' || !this.hasPositiveKg()) && this.hasPositivePriceKg() && total && total.gt('0')) {
                this.priceAuto = 'kg';
                this.kg = safe(() => total.div(this.priceKg).toFixed(3, 1)) ?? this.kg;
                this.refreshQuantity();
                this.syncBagsAfterKgChange();
                return;
            }
            this.priceAuto = 'total';
            this.refreshTotalPrice();
        },
        refreshBag() { this.bag = this.bagKg === '' ? '' : format(safe(() => fromKg(this.bagKg, this.bagUnit))); },
        bagChanged() {
            this.bagKg = this.bag === '' ? '' : (safe(() => toKg(this.bag, this.bagUnit, 8)) ?? invalid(this.bag));
            if (!this.hasPositiveBagKg()) {
                if (this.quantityMode === 'bags') {
                    this.quantityMode = 'weight';
                    this.refreshQuantity();
                }
                if (this.bagAuto === 'bags') this.bagsText = '';
                this.bagAuto = null;
                return;
            }
            const bags = this.parsedBags();
            if ((this.bagAuto === 'kg' || !this.hasPositiveKg()) && bags && bags.gt('0')) {
                this.bagAuto = 'kg';
                this.kg = bags.times(this.bagKg).toFixed(3, 1);
                this.refreshQuantity();
                this.syncPriceOrTotalAfterKgChange();
                return;
            }
            this.bagAuto = 'bags';
            this.refreshBags();
        },
        refreshQuantity() { this.quantityText = safe(() => this.quantityMode === 'bags' ? format(new Big(this.kg).div(this.bagKg).toString(), 2, true) : format(fromKg(this.kg, this.weightUnit))) ?? ''; },
        quantityChanged(value = this.quantityText) {
            this.quantityText = value;
            this.kg = safe(() => this.quantityMode === 'bags' ? decimal(this.quantityText).times(this.bagKg).toFixed(3, 1) : toKg(this.quantityText, this.weightUnit)) ?? invalid(this.quantityText);
            if (this.bagAuto === 'kg') this.bagAuto = null;
            if (this.priceAuto === 'kg') this.priceAuto = null;
            this.syncBagsAfterKgChange();
            this.syncPriceOrTotalAfterKgChange();
        },
        syncBagsAfterKgChange() {
            const bags = this.parsedBags();
            if ((this.bagAuto === 'bag' || !this.hasPositiveBagKg()) && bags && bags.gt('0') && this.hasPositiveKg()) {
                this.bagAuto = 'bag';
                this.bagKg = safe(() => new Big(this.kg).div(bags).toFixed(8, 1)) ?? '';
                this.refreshBag();
                return;
            }
            if (this.hasPositiveBagKg()) {
                this.bagAuto = 'bags';
                this.refreshBags();
            }
        },
        refreshBags() {
            this.bagsText = this.hasPositiveBagKg() ? (safe(() => format(new Big(this.kg).div(this.bagKg).toString(), 2, true)) ?? '') : '';
        },
        bagsChanged(value = this.bagsText) {
            this.bagsText = value;
            if (value.trim() === '') {
                if (this.bagAuto === 'bag') {
                    this.bagKg = '';
                    this.refreshBag();
                } else if (this.bagAuto === 'kg') {
                    this.kg = '0';
                    this.refreshQuantity();
                    this.syncPriceOrTotalAfterKgChange();
                }
                this.bagAuto = null;
                return;
            }
            const bags = this.parsedBags();
            if (!bags || !bags.gt('0')) return;
            if (this.bagAuto !== 'kg' && this.hasPositiveKg()) {
                this.bagAuto = 'bag';
                this.bagKg = safe(() => new Big(this.kg).div(bags).toFixed(8, 1)) ?? '';
                this.refreshBag();
                return;
            }
            if (this.hasPositiveBagKg()) {
                this.bagAuto = 'kg';
                this.kg = bags.times(this.bagKg).toFixed(3, 1);
                this.refreshQuantity();
                this.syncPriceOrTotalAfterKgChange();
            }
        },
        refreshTotalPrice() {
            const computed = safe(() => new Big(this.kg).times(this.priceKg).toString());
            this.totalPriceText = computed === null ? '' : format(computed, 2);
        },
        totalPriceChanged(value = this.totalPriceText) {
            this.totalPriceText = value;
            if (value.trim() === '') {
                if (this.priceAuto === 'price') {
                    this.priceKg = '0';
                    this.refreshPrice();
                } else if (this.priceAuto === 'kg') {
                    this.kg = '0';
                    this.refreshQuantity();
                    this.syncBagsAfterKgChange();
                }
                this.priceAuto = null;
                return;
            }
            const total = this.parsedTotalPrice();
            if (!total) return;
            if (this.priceAuto === 'kg' || (!this.hasPositiveKg() && this.hasPositivePriceKg() && total.gt('0'))) {
                this.priceAuto = 'kg';
                this.kg = safe(() => total.div(this.priceKg).toFixed(3, 1)) ?? this.kg;
                this.refreshQuantity();
                this.syncBagsAfterKgChange();
                return;
            }
            if (this.hasPositiveKg()) {
                this.priceAuto = 'price';
                this.priceKg = safe(() => total.div(this.kg).toFixed(6, 1)) ?? invalid(value);
                this.refreshPrice();
            }
        },
        syncPriceOrTotalAfterKgChange() {
            const total = this.parsedTotalPrice();
            if ((this.priceAuto === 'price' || !this.hasPositivePriceKg()) && total && total.gt('0') && this.hasPositiveKg()) {
                this.priceAuto = 'price';
                this.priceKg = safe(() => total.div(this.kg).toFixed(6, 1)) ?? this.priceKg;
                this.refreshPrice();
                return;
            }
            this.priceAuto = 'total';
            this.refreshTotalPrice();
        },
        quantityBags() { return this.bagKg ? format(safe(() => new Big(this.kg).div(this.bagKg).toString()), 2, true) : null; },
        format,
        fromKg,
        priceFromKg,
    }));
    Alpine.data('priceInput', initial => ({
        kg: initial.kg ?? '', unit: initial.unit ?? 'lb', text: '',
        init() { this.refresh(); },
        refresh() { this.text = this.kg === '' ? '' : format(safe(() => priceFromKg(this.kg, this.unit)), 2); },
        change() { this.kg = this.text === '' ? '' : (safe(() => priceToKg(this.text, this.unit)) ?? invalid(this.text)); },
    }));

    Alpine.data('knittingForm', initial => ({
        ...initial, count: initial.rows.length || initial.presets.length, search: '', preview: initial.lotNumber ?? 'Select yarn and date', sequence: 0, yarnModes: {}, outputUnit: 'kg',
        init() {
            this.rows = this.rows.map(row => ({ ...row, modes: {}, displays: {}, outputDisplay: '', outputUnit: 'kg' }));
            if (!this.rows.length) this.resize();
            this.syncYarns();
            this.$watch('unit', () => { this.refreshDisplays(); this.selectedYarns().forEach(y => this.reconcileYarn(y)); });
            this.$watch('selected', () => { this.syncYarns(); this.previewLot(); });
            this.$watch('date', () => this.previewLot());
            this.previewLot();
        },
        visibleYarns() { return this.yarns.filter(y => (y.name + ' ' + y.type).toLowerCase().includes(this.search.toLowerCase())); },
        selectedYarns() { return this.selected.map(id => this.yarns.find(y => y.id === id)).filter(Boolean); },
        yarnAvailable(yarn) { return safe(() => new Big(String(yarn.stock ?? '0')).plus(String(yarn.committed ?? '0')).toString()) ?? '0'; },
        yarnUsed(yarn) { return safe(() => sum(this.rows.map(r => r.quantities[yarn.id] ?? '0'))) ?? '0'; },
        yarnRemaining(yarn) { return safe(() => new Big(this.yarnAvailable(yarn)).minus(this.yarnUsed(yarn)).toString()) ?? null; },
        yarnWeightText(yarn, kg) {
            if (kg === null || kg === undefined || kg === '') return '—';
            const parts = [format(kg) + ' kg'];
            const lb = safe(() => fromKg(kg, 'lb'));
            if (lb !== null) parts.push(format(lb) + ' lb');
            const bags = yarn.bagKg ? safe(() => format(new Big(String(kg)).div(yarn.bagKg).toString(), 2, true)) : null;
            if (bags) parts.push(bags + ' bags');
            return parts.join(' · ');
        },
        yarnShortfall(yarn) { return safe(() => new Big(this.yarnUsed(yarn)).minus(this.yarnAvailable(yarn)).toString()) ?? '0'; },
        isYarnOverStock(yarn) { return safe(() => new Big(this.yarnShortfall(yarn)).gt('0.001')) ?? false; },
        overStockYarns() { return this.selectedYarns().filter(yarn => this.isYarnOverStock(yarn)); },
        overStockMessage() {
            return 'মজুদের চেয়ে বেশি সুতা দেওয়া হয়েছে · Not enough stock: '
                + this.overStockYarns().map(yarn => yarn.name + ' short by ' + format(this.yarnShortfall(yarn)) + ' kg').join(', ');
        },
        syncYarns() {
            this.rows.forEach(row => {
                const next = {};
                this.selected.forEach(id => next[id] = row.quantities[id] ?? '0.000');
                row.quantities = next; row.modes ??= {}; row.displays ??= {}; row.lbDisplays ??= {}; row.kgDisplays ??= {};
            });
            this.refreshDisplays();
        },
        resize() {
            const count = Number(this.count);
            if (!Number.isInteger(count) || count < 1 || count > 100) return;
            if (count < this.rows.length && this.rows.slice(count).some(r => safe(() => new Big(sum(Object.values(r.quantities))).gt('0')))) {
                if (!confirm('Remove the extra DIA rows and their entered quantities?')) { this.count = this.rows.length; return; }
            }
            this.rows = this.rows.slice(0, count);
            while (this.rows.length < count) this.rows.push({ dia: String(this.presets[this.rows.length] ?? ''), waste_percent: '0', quantities: {}, modes: {}, displays: {}, outputDisplay: '', outputUnit: 'kg' });
            this.syncYarns();
            this.selectedYarns().forEach(y => this.reconcileYarn(y));
        },
        cellMode(row, yarn) {
            if (row?.modes?.[yarn.id] === 'bags') return 'bags';
            return this.yarnModes[yarn.id] ?? (this.unit === 'lb' ? 'lb' : 'kg');
        },
        setYarnMode(yarn, mode) {
            this.yarnModes[yarn.id] = mode;
            this.rows.forEach(row => this.refreshCell(row, yarn));
            this.reconcileYarn(yarn);
        },
        refreshDisplays() { this.rows.forEach(row => { this.selectedYarns().forEach(y => this.refreshCell(row, y)); this.refreshOutput(row); }); },
        refreshCell(row, yarn) {
            const mode = this.cellMode(row, yarn);
            row.displays[yarn.id] = safe(() => mode === 'bags' ? format(new Big(row.quantities[yarn.id]).div(yarn.bagKg).toString(), 2, true) : format(fromKg(row.quantities[yarn.id], mode))) ?? '';
        },
        setMode(row, yarn, mode) { row.modes[yarn.id] = mode; this.refreshCell(row, yarn); this.reconcileYarn(yarn); },
        setQuantity(row, yarn) {
            const value = row.displays[yarn.id];
            const mode = this.cellMode(row, yarn);
            row.quantities[yarn.id] = safe(() => mode === 'bags' ? decimal(value).times(yarn.bagKg).toFixed(3, 1) : toKg(value, mode)) ?? invalid(value);
            this.reconcileYarn(yarn);
            this.refreshOutput(row);
        },
        refreshOutput(row) {
            const outKg = this.rowOutput(row);
            row.outputDisplay = outKg === null ? '' : (safe(() => format(fromKg(outKg, this.outputUnit))) ?? '');
        },
        setOutputUnit(unit) {
            this.outputUnit = unit;
            this.rows.forEach(row => this.refreshOutput(row));
        },
        setWaste(row, value) {
            row.waste_percent = value;
            this.refreshOutput(row);
        },
        setOutput(row, value) {
            row.outputDisplay = value;
            const outKg = safe(() => toKg(value, this.outputUnit));
            const input = this.rowInput(row);
            const w = input !== null && outKg !== null ? safe(() => waste(input, outKg)) : null;
            if (w !== null) {
                row.waste_percent = format(w, 2);
            }
        },
        reconcileYarn(yarn) {
            if (!yarn) return;
            const activeRows = this.rows.filter(r => r.displays[yarn.id] && safe(() => decimal(r.displays[yarn.id]).gt('0')));
            if (activeRows.length < 2) return;

            const mode = this.cellMode(activeRows[0], yarn);
            const allBags = mode === 'bags';
            const allWeightNonKg = mode === 'lb';

            if (!allBags && !allWeightNonKg) return;

            activeRows.forEach(r => {
                r.quantities[yarn.id] = safe(() => allBags
                    ? decimal(r.displays[yarn.id]).times(yarn.bagKg).toFixed(3, 1)
                    : toKg(r.displays[yarn.id], mode)
                ) ?? r.quantities[yarn.id];
            });

            const totalEntered = sum(activeRows.map(r => r.displays[yarn.id]));
            const totalKg = allBags
                ? decimal(totalEntered).times(yarn.bagKg).toFixed(3, 1)
                : toKg(totalEntered, mode);

            let currentSum = sum(activeRows.map(r => r.quantities[yarn.id]));
            const drift = new Big(currentSum).minus(totalKg);

            if (!drift.eq('0')) {
                const lastRow = activeRows[activeRows.length - 1];
                const adjusted = new Big(lastRow.quantities[yarn.id]).minus(drift);
                if (adjusted.gte('0')) {
                    lastRow.quantities[yarn.id] = adjusted.toFixed(3);
                }
            }

            if (yarn.stock || yarn.committed) {
                const availableKg = safe(() => new Big(this.yarnAvailable(yarn)));
                if (availableKg && availableKg.gt('0')) {
                    currentSum = sum(activeRows.map(r => r.quantities[yarn.id]));
                    const overStock = new Big(currentSum).minus(availableKg);
                    if (overStock.gt('0') && overStock.lte('0.001')) {
                        const lastRow = activeRows[activeRows.length - 1];
                        const adjusted = new Big(lastRow.quantities[yarn.id]).minus(overStock);
                        if (adjusted.gte('0')) {
                            lastRow.quantities[yarn.id] = adjusted.toFixed(3);
                        }
                    }
                }
            }
        },
        rowInput(row) { return safe(() => sum(Object.values(row.quantities))); },
        rowOutput(row) { const input = this.rowInput(row); return input === null ? null : safe(() => output(input, row.waste_percent)); },
        totals() {
            const input = safe(() => sum(this.rows.map(r => this.rowInput(r))));
            const outputs = this.rows.map(r => this.rowOutput(r));
            const out = outputs.includes(null) ? null : safe(() => sum(outputs));
            return { input, output: out, waste: input !== null && out !== null ? safe(() => waste(input, out)) : null };
        },
        bags(row, yarn) { return yarn.bagKg ? format(safe(() => new Big(row.quantities[yarn.id]).div(yarn.bagKg).toString()), 2, true) : null; },
        async previewLot() {
            if (this.lotNumber) { this.preview = this.lotNumber; return; }
            const ids = this.selected;
            const sequence = ++this.sequence;
            if (!ids.length || !this.date) { this.preview = 'Select yarn and date'; return; }
            const params = new URLSearchParams({ date: this.date });
            ids.forEach(id => params.append('yarn_ids[]', id));
            try {
                const response = await fetch('/api/lots/preview?' + params, { headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error();
                const data = await response.json();
                if (sequence === this.sequence) this.preview = data.lot_number;
            } catch { if (sequence === this.sequence) this.preview = 'Preview unavailable'; }
        },
        format,
        fromKg,
    }));

    Alpine.data('dyeingForm', initial => ({
        enterRollWeight: true, isEditing: false, lotIds: [], ...initial, count: initial.blocks.length ? initial.blocks.length : '', summary: null, loading: false, loadError: '', sequence: 0, givenUnit: 'kg', returnedUnit: 'kg',
        init() {
            this.enterRollWeight = Boolean(this.enterRollWeight);
            if (!Array.isArray(this.lotIds) || !this.lotIds.length) {
                this.lotIds = this.lotId ? [String(this.lotId)] : [];
            } else {
                this.lotIds = this.lotIds.map(String);
                if (!this.lotId && this.lotIds.length) this.lotId = this.lotIds[0];
            }
            this.blocks.forEach((block, blockIndex) => block.rows.forEach(row => {
                const savedRollCount = row.roll_count !== undefined && row.roll_count !== null ? Number(row.roll_count) : null;
                row.lot_id = row.lot_id != null ? String(row.lot_id) : (this.lotId ? String(this.lotId) : '');
                row.touched = true;
                row.rolls ??= [];
                row.rollsExpanded ??= false;
                row.rolls.forEach(roll => { roll.colorIndex ??= blockIndex; });
                if (!row.rolls.length && safe(() => decimal(row.returned_fabric_kg).gt('0'))) {
                    row.rolls.push({ number: this.nextRollNumber(row, block), weight: row.returned_fabric_kg, unit: 'kg', autoNumber: true, autoWeight: false, colorIndex: blockIndex });
                }
                row.rollCount = (!this.enterRollWeight && savedRollCount !== null) ? savedRollCount : row.rolls.length;
            }));
            this.refreshDyeingDisplays();
            if (this.lotIds.length) this.loadLots(true);
        },
        rowKey(row) {
            return String(row.dia);
        },
        isLotSelected(id) {
            return this.lotIds.includes(String(id));
        },
        toggleLot(id) {
            const strId = String(id);
            if (this.lotIds.includes(strId)) {
                this.lotIds = this.lotIds.filter(item => item !== strId);
            } else {
                this.lotIds = [...this.lotIds, strId];
            }
            this.lotId = this.lotIds[0] || '';
            this.loadLots(false);
        },
        toggleEnterRollWeight() {
            if (!this.enterRollWeight) {
                this.blocks.forEach(block => block.rows.forEach(row => {
                    row.rollsExpanded = false;
                }));
                return;
            }
            this.blocks.forEach((block, blockIndex) => block.rows.forEach(row => {
                const desired = Number(row.rollCount || 0);
                if (desired > 0) {
                    this.setRollCount(row, block, blockIndex, desired);
                } else {
                    this.ensureDefaultRolls(block, blockIndex);
                }
            }));
        },
        refreshDyeingDisplays() {
            this.blocks.forEach(block => block.rows.forEach(row => {
                row.givenDisplay = row.given_fabric_kg === '' || row.given_fabric_kg === null ? '' : (safe(() => format(fromKg(row.given_fabric_kg, this.givenUnit))) ?? '');
                row.returnedDisplay = row.returned_fabric_kg === '' || row.returned_fabric_kg === null ? '' : (safe(() => format(fromKg(row.returned_fabric_kg, this.returnedUnit))) ?? '');
            }));
        },
        setGivenUnit(unit) {
            this.givenUnit = unit;
            this.refreshDyeingDisplays();
        },
        setReturnedUnit(unit) {
            this.returnedUnit = unit;
            this.refreshDyeingDisplays();
        },
        setGiven(row, block, i, value) {
            row.givenDisplay = value;
            row.given_fabric_kg = value === '' ? '' : (safe(() => toKg(value, this.givenUnit)) ?? invalid(value));
            row.touched = true;
            this.ensureDefaultRolls(block, i);
        },
        setReturned(row, value) {
            row.returnedDisplay = value;
            row.returned_fabric_kg = value === '' ? '' : (safe(() => toKg(value, this.returnedUnit)) ?? invalid(value));
            this.syncRollsToReturned(row, true);
        },
        fromKg,
        async loadLot(preserve = false) {
            if (this.lotId && !this.lotIds.includes(String(this.lotId))) {
                this.lotIds = [String(this.lotId)];
            } else if (!this.lotId) {
                this.lotIds = [];
            }
            return this.loadLots(preserve);
        },
        async loadLots(preserve = false) {
            this.loading = true; this.loadError = '';
            const sequence = ++this.sequence;
            if (!this.lotIds.length) { this.loading = false; this.summary = null; this.blocks = []; return; }
            try {
                const responses = await Promise.all(this.lotIds.map(async id => {
                    const params = new URLSearchParams();
                    if (this.jobId) params.set('job_id', this.jobId);
                    const response = await fetch('/api/lots/' + id + '/fabric?' + params, { headers: { Accept: 'application/json' } });
                    if (!response.ok) throw new Error();
                    const data = await response.json();
                    return { id: String(id), data };
                }));
                if (sequence !== this.sequence) return;
                const companies = [...new Set(responses.map(r => r.data.knitting_company).filter(Boolean))];
                const yarns = [...new Set(responses.flatMap(r => r.data.yarns || []))];
                const mergedByDia = new Map();
                for (const { id, data } of responses) {
                    for (const row of (data.rows || [])) {
                        const key = String(row.dia);
                        if (!mergedByDia.has(key)) {
                            mergedByDia.set(key, {
                                dia: row.dia,
                                output_kg: '0.000',
                                available_kg: '0.000',
                                lots: [],
                            });
                        }
                        const entry = mergedByDia.get(key);
                        entry.output_kg = Big(entry.output_kg).plus(String(row.output_kg ?? '0')).toFixed(3, 1);
                        entry.available_kg = Big(entry.available_kg).plus(String(row.available_kg ?? '0')).toFixed(3, 1);
                        entry.lots.push({
                            lot_id: id,
                            lot_number: data.lot_number,
                            output_kg: row.output_kg,
                            available_kg: row.available_kg,
                        });
                    }
                }
                const rows = [...mergedByDia.values()].sort((a, b) => Number(a.dia) - Number(b.dia));
                this.summary = {
                    knitting_company: companies.join(', '),
                    yarns,
                    rows,
                };
                if (!preserve && !this.blocks.length) {
                    this.blocks = [];
                }
                this.resize();
            } catch { if (sequence === this.sequence) this.loadError = 'Fabric availability could not be loaded. Refresh and try again.'; }
            finally { if (sequence === this.sequence) this.loading = false; }
        },
        resize() {
            if (!this.summary) return;
            const count = Number(this.count);
            if (!Number.isInteger(count) || count < 1 || count > 50) return;
            if (count < this.blocks.length && this.blocks.slice(count).some(b => b.color || b.rows.some(r => r.touched || r.returned_fabric_kg))) {
                if (!confirm('Remove the extra color blocks and their entered values?')) { this.count = this.blocks.length; return; }
            }
            this.blocks = this.blocks.slice(0, count);
            const makeRow = row => ({
                lot_id: row.lot_id ?? (this.lotId ? String(this.lotId) : ''),
                lot_number: row.lot_number ?? '',
                dia: row.dia,
                given_fabric_kg: '0.000',
                returned_fabric_kg: '',
                rolls: [],
                rollCount: 0,
                rollsExpanded: false,
                touched: false,
            });
            while (this.blocks.length < count) {
                this.blocks.push({ color: '', rows: this.summary.rows.map(makeRow) });
            }
            this.blocks.forEach(block => {
                const existingByKey = new Map(block.rows.map(r => [this.rowKey(r), r]));
                block.rows = this.summary.rows.map(summaryRow => {
                    const key = this.rowKey(summaryRow);
                    const existing = existingByKey.get(key) || block.rows.find(r => !r.lot_id && String(r.dia) === String(summaryRow.dia));
                    if (existing) {
                        existing.lot_id = summaryRow.lot_id ?? existing.lot_id ?? '';
                        existing.lot_number = summaryRow.lot_number ?? existing.lot_number ?? '';
                        return existing;
                    }
                    return makeRow(summaryRow);
                });
            });
            this.summary.rows.forEach(dia => {
                const targetKey = this.rowKey(dia);
                const cells = this.blocks.map(b => b.rows.find(r => this.rowKey(r) === targetKey)).filter(Boolean);
                const fixed = safe(() => sum(cells.filter(c => c.touched).map(c => decimal(c.given_fabric_kg).toString())));
                const remaining = fixed === null ? '0' : Big(dia.available_kg).minus(fixed).toString();
                const untouched = cells.filter(c => !c.touched);
                const portions = split(Big(remaining).lt('0') ? '0' : remaining, untouched.length);
                untouched.forEach((row, index) => row.given_fabric_kg = portions[index]);
            });
            this.blocks.forEach((block, blockIndex) => this.ensureDefaultRolls(block, blockIndex));
            this.refreshDyeingDisplays();
        },
        ensureDefaultRolls(block, blockIndex) {
            block.rows.forEach(row => {
                if (!row.rolls?.length && safe(() => decimal(row.given_fabric_kg).gt('0'))) {
                    row.rolls = [{ number: this.nextRollNumber(row, block), weight: row.given_fabric_kg, unit: 'kg', autoNumber: true, autoWeight: true, colorIndex: blockIndex }];
                    this.updateRollTotal(row);
                } else if (row.rolls?.length === 1) {
                    const roll = row.rolls[0];
                    roll.colorIndex ??= blockIndex;
                    if (roll.autoNumber) roll.number = this.nextRollNumber(row, block);
                    if (roll.autoWeight) {
                        roll.weight = row.given_fabric_kg;
                        roll.unit = 'kg';
                        this.updateRollTotal(row);
                    }
                }
            });
        },
        rollPrefix(row, block) {
            const color = String(block?.color ?? '').replace(/[^a-z0-9]/gi, '').toUpperCase() || 'ROLL';
            return String(row.dia) + color;
        },
        nextRollNumber(row, block) {
            const prefix = this.rollPrefix(row, block);
            const numbers = this.allRows().flatMap(currentRow => currentRow.rolls ?? []).map(roll => roll.number);
            let sequence = 1;
            let number = prefix + String(sequence).padStart(2, '0');
            while (numbers.includes(number)) {
                sequence++;
                number = prefix + String(sequence).padStart(2, '0');
            }
            return number;
        },
        distributeRollWeights(row, total, preserveReturned = false) {
            if (!row.rolls?.length) return;
            const portions = split(total, row.rolls.length);
            row.rolls.forEach((roll, index) => {
                roll.weight = fromKg(portions[index], roll.unit);
            });
            this.updateRollTotal(row, preserveReturned);
        },
        setRollCount(row, block, blockIndex, rawCount) {
            const count = Number(rawCount);
            if (!Number.isInteger(count) || count < 0 || count > 1000) {
                row.rollCount = this.enterRollWeight ? (row.rolls?.length ?? 0) : 0;
                return;
            }
            if (!this.enterRollWeight) {
                row.rollCount = count;
                return;
            }
            row.rolls ??= [];
            const existingTotal = safe(() => {
                if (row.returned_fabric_kg !== '' && row.returned_fabric_kg !== null && decimal(row.returned_fabric_kg).gt('0')) {
                    return decimal(row.returned_fabric_kg).toString();
                }
                if (row.given_fabric_kg !== '' && row.given_fabric_kg !== null && decimal(row.given_fabric_kg).gt('0')) {
                    return decimal(row.given_fabric_kg).toString();
                }
                return '0';
            }) ?? '0';

            if (count === 0) {
                row.rolls = [];
                row.rollCount = 0;
                this.updateRollTotal(row);
                return;
            }

            if (count < row.rolls.length) {
                row.rolls = row.rolls.slice(0, count);
            } else if (count > row.rolls.length) {
                const prefix = this.rollPrefix(row, block);
                const used = new Set(this.allRows().flatMap(r => r.rolls ?? []).map(r => r.number));
                let seq = 1;
                const padWidth = count >= 100 ? 3 : 2;
                while (row.rolls.length < count) {
                    let number = prefix + String(seq).padStart(padWidth, '0');
                    while (used.has(number)) {
                        seq++;
                        number = prefix + String(seq).padStart(padWidth, '0');
                    }
                    used.add(number);
                    row.rolls.push({ number, weight: '', unit: 'kg', autoNumber: true, autoWeight: false, colorIndex: blockIndex });
                    seq++;
                }
            }

            row.rollCount = row.rolls.length;
            this.distributeRollWeights(row, existingTotal);
        },
        avgRollWeight(row) {
            if (!row.rolls?.length) return '0.000';
            const total = safe(() => decimal(row.returned_fabric_kg || '0'));
            if (!total || total.lte('0')) return '0.000';
            return format(total.div(row.rolls.length).toFixed(3, 1));
        },
        addRoll(row, block, blockIndex) {
            row.rolls ??= [];
            const total = safe(() => row.rolls.length
                ? sum(row.rolls.map(roll => toKg(roll.weight, roll.unit)))
                : decimal(row.returned_fabric_kg || '0').toString());
            row.rolls.push({ number: this.nextRollNumber(row, block), weight: '', unit: 'kg', autoNumber: true, autoWeight: false, colorIndex: blockIndex });
            if (total !== null) {
                this.distributeRollWeights(row, total);
            } else {
                this.updateRollTotal(row);
            }
        },
        moveRoll(source, index, targetIndex) {
            const target = this.blocks[Number(targetIndex)]?.rows.find(row => this.rowKey(row) === this.rowKey(source));
            if (!target || target === source) return;
            if (!target.rolls?.length && safe(() => decimal(target.returned_fabric_kg || '0').gt('0'))) {
                alert('Record the existing returned weight as rolls before moving a roll into this color.');
                return;
            }
            target.rolls ??= [];
            const moved = source.rolls.splice(index, 1)[0];
            moved.colorIndex = Number(targetIndex);
            target.rolls.push(moved);
            this.updateRollTotal(source);
            if (!source.rolls.length) source.returned_fabric_kg = '0.000';
            this.updateRollTotal(target);
        },
        removeRoll(row, index) { row.rolls.splice(index, 1); this.updateRollTotal(row); },
        syncRollsToReturned(row, preserveReturned = false) {
            if (!row.rolls?.length || safe(() => decimal(row.returned_fabric_kg).lt('0')) || safe(() => decimal(row.returned_fabric_kg).eq('0'))) return;
            if (row.rolls.length === 1) {
                row.rolls[0].weight = row.returned_fabric_kg;
                row.rolls[0].unit = 'kg';
                row.rolls[0].autoWeight = false;
                return;
            }
            this.distributeRollWeights(row, row.returned_fabric_kg, preserveReturned);
        },
        updateRollTotal(row, preserveReturned = false) {
            row.rollCount = row.rolls?.length ?? 0;
            if (preserveReturned) return;
            row.returned_fabric_kg = row.rolls.length ? (safe(() => sum(row.rolls.map(roll => toKg(roll.weight, roll.unit)))) ?? '') : '';
            row.returnedDisplay = row.returned_fabric_kg === '' || row.returned_fabric_kg === null ? '' : (safe(() => format(fromKg(row.returned_fabric_kg, this.returnedUnit))) ?? '');
        },
        rowWaste(row) { return safe(() => waste(decimal(row.given_fabric_kg).toString(), row.returned_fabric_kg === null || row.returned_fabric_kg === '' ? null : decimal(row.returned_fabric_kg).toString())); },
        totals(rows) {
            const given = safe(() => sum(rows.map(r => decimal(r.given_fabric_kg).toString())));
            const returnedRows = rows.filter(r => r.returned_fabric_kg !== null && r.returned_fabric_kg !== '');
            const returned = returnedRows.length ? safe(() => sum(returnedRows.map(r => decimal(r.returned_fabric_kg).toString()))) : null;
            return { given, returned, waste: given !== null && returned !== null && returnedRows.length === rows.length ? safe(() => waste(given, returned)) : null };
        },
        allRows() { return this.blocks.flatMap(b => b.rows); },
        remaining(dia) {
            const targetKey = this.rowKey(dia);
            const given = safe(() => sum(this.allRows().filter(r => this.rowKey(r) === targetKey).map(r => decimal(r.given_fabric_kg).toString())));
            return given === null ? null : Big(dia.available_kg).minus(given).toString();
        },
        overAllocated() { return this.summary?.rows.some(d => safe(() => new Big(this.remaining(d)).lt('0'))); },
        excessReturn() { return this.allRows().some(r => safe(() => r.returned_fabric_kg !== null && r.returned_fabric_kg !== '' && decimal(r.returned_fabric_kg).gt(decimal(r.given_fabric_kg)))); },
        format,
        fromKg,
    }));

}
