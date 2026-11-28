import { Big, decimal, format, toKg, fromKg } from './math.js';

export function cuttingPieces(row) {
    if (!row.quantity_mode) return row.pieces == null ? decimal(row.dozens).times('12') : decimal(row.pieces);
    if (!['dozen', 'pieces', 'dozen_pieces'].includes(row.quantity_mode)) throw new Error('Choose a quantity unit.');
    const dozens = row.quantity_mode === 'pieces' ? new Big('0') : decimal(row.quantity_dozens);
    const pieces = row.quantity_mode === 'dozen' ? new Big('0') : decimal(row.quantity_pieces);
    if (!dozens.eq(dozens.round(0)) || !pieces.eq(pieces.round(0)) || (row.quantity_mode === 'dozen_pieces' && pieces.gt('11'))) throw new Error('Enter whole dozens and pieces; extra pieces must be 0 to 11.');
    return dozens.times('12').plus(pieces);
}
export function quantityText(pieces) {
    const count = decimal(pieces);
    const dozens = count.div('12').round(0, 0);
    const remainder = count.minus(dozens.times('12'));
    return [dozens.gt('0') ? `${dozens} dozen` : '', remainder.gt('0') ? `${remainder} pc` : ''].filter(Boolean).join(' ') || '0 pc';
}
function quantityFields(pieces) {
    const count = decimal(pieces);
    if (!count.eq(count.round(0))) return { quantity_mode: '', pieces: count.toFixed(3), dozens: count.div('12').toFixed(3) };
    const dozens = count.div('12').round(0, 0);
    const remainder = count.minus(dozens.times('12'));
    return { quantity_mode: 'dozen_pieces', quantity_dozens: dozens.toString(), quantity_pieces: remainder.toString(), pieces: count.toFixed(3), dozens: count.div('12').toFixed(3) };
}
function availablePieces(roll) { return roll.pieces == null ? decimal(roll.dozens).times('12') : decimal(roll.pieces); }

export function cuttingInputWeight(row, roll) {
    const availableWeight = decimal(roll.weight_kg);
    if (!roll.source_body_row_id) {
        if (!row.roll_weight_kg) return availableWeight.toFixed(3);
        try {
            const entered = decimal(row.roll_weight_kg);
            return (entered.gt(availableWeight) ? availableWeight : entered).toFixed(3);
        } catch {
            return availableWeight.toFixed(3);
        }
    }
    const pieces = cuttingPieces(row);
    if (pieces.eq(availablePieces(roll))) return availableWeight.toFixed(3);
    const proportionalWeight = new Big(decimal(roll.body_weight_kg ?? roll.weight_kg).times(pieces).div(roll.body_pieces == null ? decimal(roll.body_dozens ?? roll.dozens).times('12') : decimal(roll.body_pieces)).toFixed(3));
    return (proportionalWeight.gt(availableWeight) ? availableWeight : proportionalWeight).toFixed(3);
}

export function cuttingRow(row, roll) {
    const pieces = row.quantity_mode || roll.source_body_row_id ? cuttingPieces(row) : decimal(row.dozens).times('12');
    const dozens = pieces.div('12');
    const automatic = !String(row.weight_per_dozen ?? '').trim();
    const remaining = new Big(toKg(row.remaining_fabric || '0', row.weight_unit));
    const weight = new Big(cuttingInputWeight(row, roll));
    const cut = automatic ? weight.minus(remaining) : new Big(dozens.times(toKg(row.weight_per_dozen, row.weight_unit, 8)).toFixed(3));
    const perKg = automatic ? cut.times('12').div(pieces).toFixed(8) : toKg(row.weight_per_dozen, row.weight_unit, 8);
    const enteredWeight = automatic ? cut.times('12').div(pieces.times(row.weight_unit === 'lb' ? '0.45359237' : '1')).toFixed(6) : decimal(row.weight_per_dozen).toFixed(6);
    const scrap = weight.minus(cut).minus(remaining);
    const waste = scrap;
    return { automatic, weight_per_dozen: enteredWeight, weight_per_dozen_kg: perKg, dozens: dozens.toFixed(3), pieces: pieces.toFixed(3), roll_weight_kg: weight.toFixed(3), cut_weight_kg: cut.toFixed(3), cutting_scrap_kg: scrap.toFixed(3), remaining_fabric_kg: remaining.toFixed(3), waste_kg: waste.toFixed(3), waste_percent: weight.eq('0') ? '0.00' : waste.times('100').div(weight).toFixed(2), invalid: dozens.lte('0') || (roll.source_body_row_id && pieces.gt(availablePieces(roll))) || (!automatic && decimal(row.weight_per_dozen).lte('0')) || (automatic && (new Big(perKg).gt('9999999999.99999999') || new Big(enteredWeight).gt('999999999999.999999'))) || cut.lt('0') || scrap.lt('0') };
}
export function cuttingSummary(rows, available) {
    const groups = new Map();
    const add = (key, values) => {
        const total = groups.get(key) || Object.fromEntries(['dozens', 'pieces', 'roll_weight_kg', 'cut_weight_kg', 'cutting_scrap_kg', 'remaining_fabric_kg', 'waste_kg'].map(key => [key, '0.000']));
        for (const key of Object.keys(total)) total[key] = new Big(total[key]).plus(values[key]).toFixed(3);
        groups.set(key, total);
    };
    for (const row of rows) {
        const roll = available.find(roll => String(roll.id) === String(row.roll_id));
        if (!roll) continue;
        try { const values = cuttingRow(row, roll); add(`${roll.lot ? roll.lot + ' / ' : ''}${roll.color} / DIA ${roll.dia}`, values); add('Grand total', values); } catch { /* Incomplete inputs have no preview yet. */ }
    }
    return [...groups].sort(([a], [b]) => a === 'Grand total' ? 1 : b === 'Grand total' ? -1 : a.localeCompare(b)).map(([label, totals]) => ({ label, ...totals, dozens: new Big(totals.pieces).div('12').toFixed(3), waste_percent: new Big(totals.roll_weight_kg).eq('0') ? '0.00' : new Big(totals.waste_kg).times('100').div(totals.roll_weight_kg).toFixed(2) }));
}
export function registerCutting(Alpine) {
    Alpine.data('cuttingForm', config => ({
        canRecordResults: true, isNeck: false, ...config, search: '', lot: '', color: '', dia: '', selectByRoll: false, weightEntryUnit: 'kg', groupWeightUnit: 'kg', groupRemainingUnit: 'kg', diaWeights: {}, diaNeckInputs: {}, diaNeckErrors: {}, groupNeckErrors: {}, groupInputs: {},
        init() {
            for (const row of this.rows) {
                if (row.pieces != null || row.dozens != null) {
                    if (!row.quantity_mode) Object.assign(row, quantityFields(cuttingPieces(row)));
                } else {
                    row.quantity_mode = 'dozen_pieces';
                    row.quantity_dozens = '';
                    row.quantity_pieces = '0';
                }
            }
            const first = this.available.find(roll => this.selected(roll.id));
            if (first) this.lot = String(first.lot_id);
            this.syncDiaWeightsFromSelection();
            this.syncDiaNeckQuantitiesFromSelection();
            this.initGroupInputs();
        },
        rowGroupKey(row) {
            const source = this.roll(row);
            return `${source.lot_id ?? ''}:${source.color ?? ''}:${source.dia ?? ''}`;
        },
        initGroupInputs() {
            const grouped = new Map();
            for (const row of this.rows) {
                const source = this.roll(row);
                if (!source.id) continue;
                const key = this.rowGroupKey(row);
                if (!grouped.has(key)) grouped.set(key, []);
                grouped.get(key).push(row);
            }
            for (const [key, list] of grouped) {
                this.groupInputs[key] = this.buildGroupInput(list);
            }
        },
        buildGroupInput(list) {
            let totalPieces = new Big('0');
            let hasAnyQty = false;
            let totalRem = new Big('0');
            let weightPerDoz = '';
            let weightUnit = 'kg';
            for (const r of list) {
                if (r.weight_unit) weightUnit = r.weight_unit;
                if (String(r.weight_per_dozen ?? '').trim() !== '') weightPerDoz = String(r.weight_per_dozen);
                try { totalRem = totalRem.plus(decimal(toKg(r.remaining_fabric || '0', r.weight_unit || 'kg'))); } catch {}
                try {
                    const p = cuttingPieces(r);
                    if (p.gt('0')) { totalPieces = totalPieces.plus(p); hasAnyQty = true; }
                } catch {}
            }
            if (weightUnit) this.groupWeightUnit = weightUnit;
            const fields = hasAnyQty ? quantityFields(totalPieces) : { quantity_dozens: '', quantity_pieces: '0' };
            return {
                dozens: fields.quantity_dozens ?? '',
                pieces: fields.quantity_pieces ?? '0',
                weight_per_dozen: weightPerDoz,
                weight_unit: weightUnit,
                remaining_fabric: totalRem.gt('0') ? totalRem.toFixed(3) : '0',
            };
        },
        get groupedRows() {
            const groups = new Map();
            for (const row of this.rows) {
                const source = this.roll(row);
                if (!source.id) continue;
                const key = this.rowGroupKey(row);
                if (!groups.has(key)) {
                    groups.set(key, {
                        key,
                        lot: source.lot,
                        color: source.color,
                        hex: source.color_hex || '#686a74',
                        dia: source.dia,
                        rows: [],
                        inputKg: new Big('0'),
                        cutKg: new Big('0'),
                        scrapKg: new Big('0'),
                        remKg: new Big('0'),
                        wasteKg: new Big('0'),
                        hasCalc: false,
                        invalid: false,
                    });
                }
                const g = groups.get(key);
                g.rows.push(row);
                try { g.inputKg = g.inputKg.plus(decimal(cuttingInputWeight(row, source))); } catch {}
                const v = this.values(row);
                if (v.cut_weight_kg != null) {
                    g.hasCalc = true;
                    try { g.cutKg = g.cutKg.plus(decimal(v.cut_weight_kg)); } catch {}
                    try { g.scrapKg = g.scrapKg.plus(decimal(v.cutting_scrap_kg || '0')); } catch {}
                    try { g.remKg = g.remKg.plus(decimal(v.remaining_fabric_kg || '0')); } catch {}
                    try { g.wasteKg = g.wasteKg.plus(decimal(v.waste_kg || '0')); } catch {}
                    if (v.invalid) g.invalid = true;
                }
            }
            return [...groups.values()].map(g => {
                if (!this.groupInputs[g.key]) {
                    this.groupInputs[g.key] = this.buildGroupInput(g.rows);
                }
                const inputStr = g.inputKg.toFixed(3);
                const gi = this.groupInputs[g.key];
                const remKg = (() => { try { return decimal(toKg(gi.remaining_fabric || '0', this.groupRemainingUnit)); } catch { return new Big('0'); } })();
                let totPcs = new Big('0');
                try { totPcs = decimal(gi.dozens || '0').times('12').plus(decimal(gi.pieces || '0')); } catch {}
                const rawWt = String(gi.weight_per_dozen ?? '').trim();
                const customWt = rawWt !== '' && (() => { try { return decimal(rawWt).gt('0'); } catch { return false; } })() ? rawWt : '';
                const wtUnit = gi.weight_unit || this.groupWeightUnit || 'kg';

                let autoWt = '';
                let cutKg = null;
                let jhutKg = null;
                let wastePct = null;
                let isInvalid = g.invalid;
                let availableQtyStr = '';

                if (this.isNeck) {
                    const availForGroup = this.available.filter(b => `${b.lot_id ?? ''}:${b.color ?? ''}:${b.dia ?? ''}` === g.key);
                    const maxPcs = availForGroup.reduce((sum, b) => sum.plus(availablePieces(b)), new Big('0'));
                    availableQtyStr = quantityText(maxPcs);
                    if (totPcs.lte('0') || totPcs.gt(maxPcs)) isInvalid = true;
                }

                if (totPcs.gt('0') && g.inputKg.gt('0')) {
                    const netKg = g.inputKg.minus(remKg);
                    if (netKg.gt('0')) {
                        const perDozKg = netKg.div(totPcs.div('12'));
                        autoWt = fromKg(perDozKg.toFixed(6), wtUnit);
                    }
                    if (!customWt) {
                        cutKg = netKg;
                        jhutKg = new Big('0');
                    } else {
                        try {
                            cutKg = new Big(totPcs.div('12').times(toKg(customWt, wtUnit, 8)).toFixed(3));
                            jhutKg = g.inputKg.minus(remKg).minus(cutKg);
                        } catch {}
                    }
                    if (cutKg !== null && jhutKg !== null) {
                        if (cutKg.lt('0') || jhutKg.lt('0')) isInvalid = true;
                        wastePct = g.inputKg.gt('0') ? jhutKg.div(g.inputKg).times('100').toFixed(2) : '0.00';
                    }
                }

                return {
                    ...g,
                    invalid: isInvalid,
                    count: g.rows.length,
                    availableQtyStr,
                    inputKgStr: inputStr,
                    cutKgStr: cutKg !== null ? cutKg.toFixed(3) : '-',
                    scrapKgStr: jhutKg !== null ? jhutKg.toFixed(3) : '-',
                    remKgStr: remKg.toFixed(3),
                    wasteKgStr: jhutKg !== null ? jhutKg.toFixed(3) : '-',
                    wastePctStr: wastePct !== null ? wastePct : '-',
                    autoWt,
                };
            });
        },
        setGroupRemainingUnit(unit) {
            const prevUnit = this.groupRemainingUnit;
            this.groupRemainingUnit = unit;
            for (const key of Object.keys(this.groupInputs)) {
                const raw = String(this.groupInputs[key].remaining_fabric ?? '').trim();
                if (raw !== '' && raw !== '0') {
                    try {
                        const kg = toKg(raw, prevUnit);
                        this.groupInputs[key].remaining_fabric = format(fromKg(kg, unit));
                    } catch {}
                }
                this.applyGroupResult(key);
            }
        },
        setGroupWeightUnit(unit) {
            this.groupWeightUnit = unit;
            for (const key of Object.keys(this.groupInputs)) {
                this.groupInputs[key].weight_unit = unit;
                this.applyGroupResult(key);
            }
        },
        applyGroupResult(key) {
            const gi = this.groupInputs[key];
            if (!gi) return;
            const groupRows = this.rows.filter(r => this.rowGroupKey(r) === key);
            if (!groupRows.length) return;

            let totalPieces;
            try {
                const d = String(gi.dozens ?? '').trim() === '' ? new Big('0') : decimal(gi.dozens);
                const p = String(gi.pieces ?? '').trim() === '' ? new Big('0') : decimal(gi.pieces);
                if (p.gte('12')) {
                    const extra = p.div('12').round(0, 0);
                    gi.dozens = d.plus(extra).toString();
                    gi.pieces = p.minus(extra.times('12')).toString();
                }
                totalPieces = decimal(gi.dozens || '0').times('12').plus(decimal(gi.pieces || '0'));
            } catch {
                return;
            }

            if (totalPieces.lte('0')) {
                for (const r of groupRows) {
                    r.quantity_mode = 'dozen_pieces';
                    r.quantity_dozens = '';
                    r.quantity_pieces = '0';
                    r.dozens = '';
                    r.pieces = '';
                    r.weight_per_dozen = '';
                    r.remaining_fabric = '0';
                }
                return;
            }

            if (this.isNeck) {
                const rawWt = String(gi.weight_per_dozen ?? '').trim();
                const customWt = rawWt !== '' && (() => { try { return decimal(rawWt).gt('0'); } catch { return false; } })() ? rawWt : '';
                const wtUnit = gi.weight_unit || this.groupWeightUnit || 'kg';
                const availBatches = this.available
                    .filter(b => `${b.lot_id ?? ''}:${b.color ?? ''}:${b.dia ?? ''}` === key)
                    .sort((a, b) => a.number.localeCompare(b.number, undefined, { numeric: true }));
                const maxPieces = availBatches.reduce((sum, b) => sum.plus(availablePieces(b)), new Big('0'));
                if (totalPieces.gt(maxPieces)) {
                    this.groupNeckErrors[key] = true;
                    for (const r of groupRows) {
                        r.weight_unit = wtUnit;
                        r.weight_per_dozen = customWt;
                    }
                    return;
                }
                delete this.groupNeckErrors[key];
                let remaining = totalPieces;
                const nextGroupRows = [];
                for (const batch of availBatches) {
                    if (remaining.lte('0')) break;
                    const avail = availablePieces(batch);
                    if (avail.lte('0')) continue;
                    const take = remaining.lt(avail) ? remaining : avail;
                    const row = this.newRow(batch);
                    Object.assign(row, quantityFields(take));
                    row.weight_unit = wtUnit;
                    row.weight_per_dozen = customWt;
                    row.remaining_fabric = '0';
                    nextGroupRows.push(row);
                    remaining = remaining.minus(take);
                }
                const firstIndex = this.rows.findIndex(r => this.rowGroupKey(r) === key);
                const otherRows = this.rows.filter(r => this.rowGroupKey(r) !== key);
                if (firstIndex >= 0) {
                    otherRows.splice(Math.min(firstIndex, otherRows.length), 0, ...nextGroupRows);
                } else {
                    otherRows.push(...nextGroupRows);
                }
                this.rows = otherRows;
                this.syncDiaNeckQuantitiesFromSelection();
                return;
            }

            const weights = groupRows.map(r => {
                try { return decimal(cuttingInputWeight(r, this.roll(r))); } catch { return new Big('0'); }
            });
            const totalWeight = weights.reduce((a, b) => a.plus(b), new Big('0'));
            const totalRem = (() => { try { return decimal(toKg(gi.remaining_fabric || '0', this.groupRemainingUnit)); } catch { return new Big('0'); } })();

            const intTotalPieces = Number(totalPieces.round(0, 1).toString());
            const rawWt = String(gi.weight_per_dozen ?? '').trim();
            const customWt = rawWt !== '' && (() => { try { return decimal(rawWt).gt('0'); } catch { return false; } })() ? rawWt : '';
            const wtUnit = gi.weight_unit || this.groupWeightUnit || 'kg';
            const wtPerPieceKg = customWt ? (() => { try { return decimal(toKg(customWt, wtUnit, 8)).div('12'); } catch { return null; } })() : null;

            const maxPieces = weights.map(w => {
                if (!wtPerPieceKg || !wtPerPieceKg.gt('0')) return intTotalPieces;
                return Math.floor(Number(w.div(wtPerPieceKg).toString()));
            });

            const shares = weights.map((w, idx) => {
                if (maxPieces[idx] <= 0) return 0;
                const raw = totalWeight.gt('0') ? Math.floor(intTotalPieces * Number(w.div(totalWeight).toString())) : 0;
                return Math.min(maxPieces[idx], raw);
            });
            let assigned = shares.reduce((a, b) => a + b, 0);
            let diff = intTotalPieces - assigned;
            const order = weights.map((w, idx) => ({ w, idx })).sort((a, b) => b.w.cmp(a.w));
            let guard = 0;
            while (diff > 0 && order.length && guard < order.length * 1000) {
                const target = order[guard % order.length].idx;
                if (shares[target] < maxPieces[target]) {
                    shares[target]++;
                    diff--;
                }
                guard++;
            }
            guard = 0;
            while (diff < 0 && order.length && guard < order.length * 1000) {
                const target = order[guard % order.length].idx;
                if (shares[target] > 0) {
                    shares[target]--;
                    diff++;
                }
                guard++;
            }

            const activeIndices = groupRows.map((_, idx) => idx).filter(idx => shares[idx] > 0);
            const activeWeightTotal = activeIndices.reduce((acc, idx) => acc.plus(weights[idx]), new Big('0'));

            let remAssigned = new Big('0');
            groupRows.forEach((r, idx) => {
                const pcs = shares[idx];
                r.weight_unit = wtUnit;
                r.weight_per_dozen = customWt;
                if (pcs > 0) {
                    const f = quantityFields(new Big(pcs));
                    r.quantity_mode = 'dozen_pieces';
                    r.quantity_dozens = f.quantity_dozens;
                    r.quantity_pieces = f.quantity_pieces;
                    r.pieces = new Big(pcs).toFixed(3);
                    r.dozens = new Big(pcs).div('12').toFixed(3);
                    if (totalRem.gt('0') && activeWeightTotal.gt('0')) {
                        const maxRemForRoll = wtPerPieceKg
                            ? weights[idx].minus(wtPerPieceKg.times(pcs))
                            : weights[idx];
                        const isLastActive = idx === activeIndices[activeIndices.length - 1];
                        let part = isLastActive
                            ? totalRem.minus(remAssigned)
                            : totalRem.times(weights[idx]).div(activeWeightTotal).round(3, 1);
                        if (part.lt('0')) part = new Big('0');
                        if (maxRemForRoll.gte('0') && part.gt(maxRemForRoll)) part = maxRemForRoll.round(3, 0);
                        remAssigned = remAssigned.plus(part);
                        r.remaining_fabric = fromKg(part.toFixed(3), wtUnit);
                    } else {
                        r.remaining_fabric = '0';
                    }
                } else {
                    r.quantity_mode = '';
                    r.quantity_dozens = '';
                    r.quantity_pieces = '0';
                    r.dozens = '';
                    r.pieces = '';
                    r.weight_per_dozen = '';
                    r.remaining_fabric = '0';
                }
            });
        },
        removeGroup(key) {
            this.rows = this.rows.filter(r => this.rowGroupKey(r) !== key);
            delete this.groupInputs[key];
            delete this.groupNeckErrors[key];
            this.syncDiaWeightsFromSelection();
            this.syncDiaNeckQuantitiesFromSelection();
        },
        diaWeightKey(color, dia) { return `${this.lot}|${color}|${dia}`; },
        diaNeckInput(color, dia) {
            const key = this.diaWeightKey(color, dia);
            if (!this.diaNeckInputs[key]) {
                this.diaNeckInputs[key] = { dozens: '', pieces: '' };
            }
            return this.diaNeckInputs[key];
        },
        availablePiecesForDia(rolls) {
            return rolls.reduce((sum, roll) => sum.plus(availablePieces(roll)), new Big('0'));
        },
        selectedPiecesForDia(rolls) {
            const ids = new Set(rolls.map(r => String(r.id)));
            return this.rows
                .filter(row => ids.has(String(row.roll_id)))
                .reduce((sum, row) => {
                    try { return sum.plus(cuttingPieces(row)); } catch { return sum; }
                }, new Big('0'));
        },
        selectedQuantityForDia(rolls) {
            return quantityText(this.selectedPiecesForDia(rolls));
        },
        selectedNeckWeightForDia(rolls) {
            const ids = new Set(rolls.map(r => String(r.id)));
            const total = this.rows
                .filter(row => ids.has(String(row.roll_id)))
                .reduce((sum, row) => {
                    try { return sum.plus(decimal(cuttingInputWeight(row, this.roll(row)))); } catch { return sum; }
                }, new Big('0'));
            return total.toFixed(3);
        },
        syncDiaNeckQuantitiesFromSelection() {
            if (!this.isNeck) return;
            for (const group of this.colorGroups) {
                for (const diaGroup of group.dias) {
                    const key = this.diaWeightKey(group.color, diaGroup.dia);
                    const pcs = this.selectedPiecesForDia(diaGroup.rolls);
                    if (pcs.gt('0')) {
                        const f = quantityFields(pcs);
                        this.diaNeckInputs[key] = {
                            dozens: f.quantity_dozens ?? '0',
                            pieces: f.quantity_pieces ?? '0',
                        };
                    } else {
                        this.diaNeckInputs[key] = { dozens: '', pieces: '' };
                    }
                    delete this.diaNeckErrors[key];
                }
            }
        },
        setDiaNeckQuantity(color, dia, rolls) {
            const key = this.diaWeightKey(color, dia);
            const input = this.diaNeckInput(color, dia);
            const ids = new Set(rolls.map(r => String(r.id)));
            this.rows = this.rows.filter(row => !ids.has(String(row.roll_id)));
            const rawDoz = String(input.dozens ?? '').trim();
            const rawPcs = String(input.pieces ?? '').trim();
            if (!rawDoz && !rawPcs) {
                delete this.diaNeckErrors[key];
                if (this.canRecordResults) this.initGroupInputs();
                return;
            }
            let d;
            let p;
            try {
                d = rawDoz === '' ? new Big('0') : decimal(rawDoz);
                p = rawPcs === '' ? new Big('0') : decimal(rawPcs);
                if (!d.eq(d.round(0)) || !p.eq(p.round(0)) || d.lt('0') || p.lt('0')) {
                    this.diaNeckErrors[key] = 'Enter whole dozens and pieces.';
                    return;
                }
            } catch {
                this.diaNeckErrors[key] = 'Enter whole dozens and pieces.';
                return;
            }
            if (p.gte('12')) {
                const extra = p.div('12').round(0, 0);
                d = d.plus(extra);
                p = p.minus(extra.times('12'));
                input.dozens = d.toString();
                input.pieces = p.toString();
            }
            const targetPieces = d.times('12').plus(p);
            if (targetPieces.lte('0')) {
                delete this.diaNeckErrors[key];
                if (this.canRecordResults) this.initGroupInputs();
                return;
            }
            const maxPieces = this.availablePiecesForDia(rolls);
            if (targetPieces.gt(maxPieces)) {
                this.diaNeckErrors[key] = 'Exceeds available (' + quantityText(maxPieces) + ')';
                return;
            }
            delete this.diaNeckErrors[key];
            let remaining = targetPieces;
            for (const roll of rolls) {
                if (remaining.lte('0')) break;
                const avail = availablePieces(roll);
                if (avail.lte('0')) continue;
                const take = remaining.lt(avail) ? remaining : avail;
                const row = this.newRow(roll);
                Object.assign(row, quantityFields(take));
                this.rows.push(row);
                remaining = remaining.minus(take);
            }
            if (this.canRecordResults) this.initGroupInputs();
        },
        fillFullDiaNeck(color, dia, rolls) {
            const maxPieces = this.availablePiecesForDia(rolls);
            const f = quantityFields(maxPieces);
            const input = this.diaNeckInput(color, dia);
            input.dozens = f.quantity_dozens ?? '0';
            input.pieces = f.quantity_pieces ?? '0';
            this.setDiaNeckQuantity(color, dia, rolls);
        },
        clearDiaNeck(color, dia, rolls) {
            const input = this.diaNeckInput(color, dia);
            input.dozens = '';
            input.pieces = '';
            this.setDiaNeckQuantity(color, dia, rolls);
        },
        selectedWeightForDia(rolls) {
            const ids = new Set(rolls.map(r => String(r.id)));
            const total = this.rows
                .filter(row => ids.has(String(row.roll_id)))
                .reduce((sum, row) => {
                    try { return sum.plus(decimal(row.roll_weight_kg || '0')); } catch { return sum; }
                }, new Big('0'));
            return total.toFixed(3);
        },
        syncDiaWeightsFromSelection() {
            for (const group of this.colorGroups) {
                for (const diaGroup of group.dias) {
                    const key = this.diaWeightKey(group.color, diaGroup.dia);
                    const kg = this.selectedWeightForDia(diaGroup.rolls);
                    this.diaWeights[key] = new Big(kg).gt('0') ? format(fromKg(kg, this.weightEntryUnit)) : '';
                }
            }
        },
        setWeightEntryUnit(unit) {
            this.weightEntryUnit = unit;
            this.syncDiaWeightsFromSelection();
        },
        setDiaWeight(color, dia, rolls, rawValue) {
            const key = this.diaWeightKey(color, dia);
            this.diaWeights[key] = rawValue;
            const ids = new Set(rolls.map(r => String(r.id)));
            this.rows = this.rows.filter(row => !ids.has(String(row.roll_id)));
            const text = String(rawValue ?? '').trim();
            if (!text) return;
            let targetKg;
            try {
                targetKg = decimal(toKg(text, this.weightEntryUnit));
            } catch {
                return;
            }
            if (targetKg.lte('0')) return;

            let remaining = targetKg;
            for (const roll of rolls) {
                if (remaining.lte('0')) break;
                const avail = decimal(roll.weight_kg);
                if (avail.lte('0')) continue;
                const take = remaining.lt(avail) ? remaining : avail;
                const row = this.newRow(roll);
                row.roll_weight_kg = take.toFixed(3);
                this.rows.push(row);
                remaining = remaining.minus(take);
            }
        },
        fillFullDiaWeight(color, dia, rolls) {
            const fullKg = this.weight(rolls);
            const display = format(fromKg(fullKg, this.weightEntryUnit));
            this.setDiaWeight(color, dia, rolls, display);
        },
        groupRemainingKg(key) {
            const raw = String(this.groupInputs[key]?.remaining_fabric ?? '').trim();
            if (!raw) return '0.000';
            try { return toKg(raw, this.groupRemainingUnit); } catch { return '0.000'; }
        },
        fromKg,
        format,
        changeLot() { this.search = ''; this.color = ''; this.dia = ''; if (!this.lotTracksRolls) this.selectByRoll = false; this.syncDiaWeightsFromSelection(); this.syncDiaNeckQuantitiesFromSelection(); },
        get lotTracksRolls() {
            if (this.canRecordResults && this.rows.length > 0) {
                return this.rows.some(r => this.roll(r).tracks_roll_weights !== false);
            }
            if (this.lot) {
                return this.lotRolls.some(r => r.tracks_roll_weights !== false);
            }
            return false;
        },
        get showRollMode() { return this.selectByRoll && this.lotTracksRolls; },
        get lotRolls() { return this.available.filter(roll => String(roll.lot_id) === this.lot); },
        get selectedLot() { return this.lots.find(item => String(item.id) === this.lot); },
        get filtered() { return this.lotRolls.filter(roll => (!this.search || `${roll.number} ${roll.color} ${roll.dia}`.toLowerCase().includes(this.search.toLowerCase())) && (!this.color || roll.color === this.color) && (!this.dia || String(roll.dia) === this.dia)); },
        get lots() { return [...new Map(this.available.map(roll => [roll.lot_id, { id: roll.lot_id, name: roll.lot }])).values()]; },
        get colors() { return [...new Set(this.lotRolls.map(roll => roll.color))].sort(); },
        get dias() { return [...new Set(this.lotRolls.filter(roll => !this.color || roll.color === this.color).map(roll => String(roll.dia)))].sort((a, b) => Number(a) - Number(b)); },
        get colorGroups() {
            const colors = new Map();
            for (const roll of this.filtered) {
                if (!colors.has(roll.color)) colors.set(roll.color, new Map());
                const dias = colors.get(roll.color);
                const key = String(roll.dia);
                if (!dias.has(key)) dias.set(key, []);
                dias.get(key).push(roll);
            }
            return [...colors].sort(([a], [b]) => a.localeCompare(b)).map(([color, dias]) => {
                const groups = [...dias].sort(([a], [b]) => Number(a) - Number(b)).map(([dia, rolls]) => ({ dia, rolls: rolls.sort((a, b) => a.number.localeCompare(b.number, undefined, { numeric: true })) }));
                return { color, hex: groups[0].rolls[0].color_hex || '#686a74', dias: groups, rolls: groups.flatMap(group => group.rolls) };
            });
        },
        weight(rolls) { return rolls.reduce((total, roll) => total.plus(roll.weight_kg), new Big('0')).toFixed(3); },
        dozens(rolls) { return rolls.reduce((total, roll) => total.plus(availablePieces(roll)), new Big('0')).div('12').toFixed(3); },
        availableQuantity(roll) { return quantityText(availablePieces(roll)); },
        availableTotal(rolls) { return quantityText(rolls.reduce((total, roll) => total.plus(availablePieces(roll)), new Big('0'))); },
        quantity(row) { try { return quantityText(cuttingPieces(row)); } catch { return '-'; } },
        normalizePieces(row) {
            if (row.quantity_pieces == null || String(row.quantity_pieces).trim() === '' || isNaN(row.quantity_pieces)) return;
            try {
                const piecesDec = decimal(row.quantity_pieces);
                if (piecesDec.gte(12)) {
                    const extraDozens = piecesDec.div(12).round(0, 0); // floor towards zero
                    const remainder = piecesDec.minus(extraDozens.times(12));
                    const currentDozens = row.quantity_dozens && !isNaN(row.quantity_dozens) ? decimal(row.quantity_dozens) : new Big(0);
                    row.quantity_dozens = currentDozens.plus(extraDozens).toString();
                    row.quantity_pieces = remainder.toString();
                }
            } catch {
                return;
            }
            this.syncQuantity(row);
        },
        syncQuantity(row) { try { row.pieces = cuttingPieces({ ...row, pieces: null }).toFixed(3); row.dozens = new Big(row.pieces).div('12').toFixed(3); } catch { /* Keep incomplete input editable. */ } },
        changeQuantityMode(row) {
            const pieces = decimal(row.pieces ?? '0');
            const fields = quantityFields(pieces);
            row.quantity_dozens = row.quantity_mode === 'dozen' && pieces.mod('12').gt('0') ? '' : (fields.quantity_dozens ?? '');
            row.quantity_pieces = row.quantity_mode === 'pieces' ? pieces.toString() : (fields.quantity_pieces ?? '0');
            this.syncQuantity(row);
        },
        selectedCount(rolls) { return rolls.filter(roll => this.selected(roll.id)).length; },
        allSelected(rolls) { return rolls.length > 0 && this.selectedCount(rolls) === rolls.length; },
        partiallySelected(rolls) { const count = this.selectedCount(rolls); return count > 0 && count < rolls.length; },
        selectRolls(rolls, checked) {
            if (checked) {
                for (const roll of rolls) {
                    if (!this.selected(roll.id)) this.rows.push(this.newRow(roll));
                }
            } else {
                const ids = new Set(rolls.map(roll => String(roll.id)));
                this.rows = this.rows.filter(row => !ids.has(String(row.roll_id)));
            }
            this.syncDiaWeightsFromSelection();
            this.syncDiaNeckQuantitiesFromSelection();
            if (this.canRecordResults) this.initGroupInputs();
        },
        newRow(roll) {
            return {
                roll_id: roll.id,
                source_body_row_id: roll.source_body_row_id,
                roll_weight_kg: roll.weight_kg,
                dozens: '',
                weight_per_dozen: '',
                weight_unit: 'kg',
                remaining_fabric: '0',
                ...(this.isNeck ? quantityFields(availablePieces(roll)) : {}),
            };
        },
        isPartial(row, roll) {
            if (!row || !roll || !row.roll_weight_kg) return false;
            try { return decimal(row.roll_weight_kg).lt(decimal(roll.weight_kg)); } catch { return false; }
        },
        remainingRollWeight(row, roll) {
            if (!row || !roll || !row.roll_weight_kg) return '0.000';
            try {
                const diff = decimal(roll.weight_kg).minus(decimal(row.roll_weight_kg));
                return diff.lt('0') ? '0.000' : diff.toFixed(3);
            } catch { return '0.000'; }
        },
        syncRollWeight(row, roll) {
            if (!row || !roll || !row.roll_weight_kg) return;
            try {
                const entered = decimal(row.roll_weight_kg);
                const max = decimal(roll.weight_kg);
                if (entered.gt(max)) row.roll_weight_kg = roll.weight_kg;
            } catch { }
        },
        selected(id) { return this.rows.some(row => String(row.roll_id) === String(id)); },
        selectedRow(id) { return this.rows.find(row => String(row.roll_id) === String(id)); },
        remainingDozens(roll) { try { const remaining = availablePieces(roll).minus(cuttingPieces(this.selectedRow(roll.id))); return remaining.lt('0') ? '-' : remaining.div('12').toFixed(3); } catch { return '-'; } },
        remainingForRow(row) { return this.remainingQuantity(this.available.find(source => String(source.id) === String(row.roll_id))); },
        remainingQuantity(roll) { try { const remaining = availablePieces(roll).minus(cuttingPieces(this.selectedRow(roll.id))); return remaining.lt('0') ? 'Exceeds available quantity' : quantityText(remaining) + ' remain for later'; } catch { return 'Enter a valid quantity'; } },
        toggle(roll) { if (this.selected(roll.id)) this.rows = this.rows.filter(row => String(row.roll_id) !== String(roll.id)); else this.rows.push(this.newRow(roll)); this.syncDiaNeckQuantitiesFromSelection(); },
        roll(row) { return this.available.find(roll => String(roll.id) === String(row.roll_id)) || {}; },
        rawAutoWeight(row) { try { return cuttingRow(row, this.roll(row)).weight_per_dozen; } catch { return ''; } },
        autoWeight(row) { if (String(row.weight_per_dozen ?? '').trim()) return ''; try { return 'Auto: ' + cuttingRow(row, this.roll(row)).weight_per_dozen; } catch { return 'Auto from input weight'; } },
        values(row) { if (this.pending(row)) return {}; try { return cuttingRow(row, this.roll(row)); } catch { return {}; } },
        inputWeight(row) { try { return cuttingInputWeight(row, this.roll(row)); } catch { return '-'; } },
        get selectedBatches() {
            const groups = new Map();
            for (const row of this.rows) {
                const source = this.roll(row);
                if (!source.id) continue;
                const key = `${source.lot_id}:${source.color}:${source.dia}`;
                if (!groups.has(key)) groups.set(key, { key, lot: source.lot, color: source.color, hex: source.color_hex || '#686a74', dia: source.dia, count: 0, weightKg: new Big('0'), hasDozens: false, pieces: new Big('0') });
                const group = groups.get(key);
                group.count++;
                try { group.weightKg = group.weightKg.plus(decimal(cuttingInputWeight(row, source))); } catch {}
                group.hasDozens ||= this.isNeck || row.quantity_mode || String(row.dozens || '').trim() !== '';
                try { group.pieces = group.pieces.plus(this.isNeck || row.quantity_mode ? cuttingPieces(row) : decimal(row.dozens || '0').times('12')); } catch { /* Incomplete quantities do not contribute yet. */ }
            }
            return [...groups.values()].map(group => ({ ...group, weightKgStr: group.weightKg.toFixed(3), dozens: group.pieces.div('12').toFixed(3), quantity: quantityText(group.pieces) }));
        },
        get summary() { return cuttingSummary(this.rows.filter(row => !this.pending(row)), this.available); },
        get invalid() {
            if (!this.rows.length) return true;
            if (Object.keys(this.diaNeckErrors).length > 0 || Object.keys(this.groupNeckErrors).length > 0) return true;
            if (this.rows.some(row => !this.roll(row).id || (this.isNeck && String(row.source_body_row_id) !== String(this.roll(row).source_body_row_id)))) return true;
            if (this.isNeck && this.rows.some(row => {
                try { const quantity = cuttingPieces(row); return quantity.lte('0') || quantity.gt(availablePieces(this.roll(row))); } catch { return true; }
            })) return true;
            if (!this.isNeck && this.rows.some(row => {
                try {
                    const roll = this.roll(row);
                    const w = decimal(row.roll_weight_kg ?? roll.weight_kg);
                    return w.lte('0') || (roll.weight_kg && w.gt(decimal(roll.weight_kg)));
                } catch { return true; }
            })) return true;
            if (!this.canRecordResults) return false;
            return this.rows.some(row => {
                if (this.pending(row)) {
                    try { return decimal(row.remaining_fabric || '0').gt('0'); } catch { return true; }
                }
                try { return cuttingRow(row, this.roll(row)).invalid; } catch { return true; }
            });
        },
        pending(row) {
            return !this.isNeck && !row.quantity_mode && !String(row.dozens ?? '').trim() && !String(row.weight_per_dozen ?? '').trim();
        },
        display: format,
    }));
}
