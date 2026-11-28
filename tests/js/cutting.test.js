import test from 'node:test';
import assert from 'node:assert/strict';
import { cuttingInputWeight, cuttingRow, cuttingSummary, registerCutting, cuttingPieces, quantityText } from '../../resources/js/cutting.js';
const roll = {id: 1, weight_kg: '10.000', color: 'Navy', dia: 32};
test('cutting kg components reconcile and decimals remain exact', () => {
 const row = cuttingRow({dozens: '2.5',weight_per_dozen: '2',weight_unit:'kg',remaining_fabric:'1'},roll);
 assert.equal(row.cut_weight_kg,'5.000'); assert.equal(row.cutting_scrap_kg,'4.000'); assert.equal(row.waste_kg,'5.000'); assert.equal(row.pieces,'30.000'); assert.equal(row.invalid,false);
});
test('lb conversion, empty remaining and overweight preview', () => {
 const row = {roll_id: 1,dozens:'2',weight_per_dozen:'2',weight_unit:'lb',remaining_fabric:''};
 assert.equal(cuttingRow(row,roll).cut_weight_kg,'1.814'); assert.equal(cuttingRow(row,roll).remaining_fabric_kg,'0.000');
 assert.equal(cuttingRow({...row,weight_unit:'kg',dozens:'5',remaining_fabric:'0.001'},roll).invalid,true);
 const totals=cuttingSummary([row],[roll]); assert.equal(totals[0].label,'Navy / DIA 32'); assert.equal(totals[1].label,'Grand total'); assert.equal(totals[1].waste_kg,'8.186');
});

const cuttingFactories = {};
registerCutting({data(name, factory) { cuttingFactories[name] = factory; }});

test('lot picker groups colors and numeric DIAs and preserves existing input through group selection', () => {
 const available = [
  {id: 1, lot_id: 10, lot: 'LOT-A', color: 'Navy', dia: 40, number: 'R-10', weight_kg: '1.100'},
  {id: 2, lot_id: 10, lot: 'LOT-A', color: 'Navy', dia: 8, number: 'R-2', weight_kg: '2.200'},
  {id: 3, lot_id: 10, lot: 'LOT-A', color: 'Navy', dia: 8, number: 'R-1', weight_kg: '3.300'},
  {id: 4, lot_id: 10, lot: 'LOT-A', color: 'Black', dia: 32, number: 'R-4', weight_kg: '4.400'},
  {id: 5, lot_id: 20, lot: 'LOT-B', color: 'Golden', dia: 50, number: 'R-5', weight_kg: '5.500'},
 ];
 const existing = {roll_id: 2, dozens: '2.5', weight_per_dozen: '0.5', weight_unit: 'kg', remaining_fabric: '0'};
 const form = cuttingFactories.cuttingForm({available, rows: [existing]});
 form.init();
 assert.equal(form.lot, '10');
 assert.deepEqual(form.colorGroups.map(group => group.color), ['Black', 'Navy']);
 const navy = form.colorGroups[1];
 assert.deepEqual(navy.dias.map(group => group.dia), ['8', '40']);
 assert.deepEqual(navy.dias[0].rolls.map(roll => roll.number), ['R-1', 'R-2']);
 assert.equal(form.weight(navy.rolls), '6.600');
 assert.equal(form.partiallySelected(navy.rolls), true);
 form.selectRolls(navy.rolls, true);
 form.selectRolls(navy.rolls, true);
 assert.equal(form.rows.length, 3);
 assert.equal(form.rows.find(row => row.roll_id === 2), existing);
 assert.equal(form.allSelected(navy.rolls), true);
 form.lot = '20'; form.changeLot();
 assert.deepEqual(form.colors, ['Golden']);
 form.selectRolls(form.filtered, true);
 form.lot = '10'; form.changeLot();
 form.selectRolls(navy.dias[0].rolls, false);
 assert.deepEqual(form.rows.map(row => row.roll_id).sort(), [1, 5]);
 form.search = 'R-10';
 assert.equal(form.filtered.length, 1);
 assert.equal(form.colorGroups[0].dias[0].dia, '40');
});

test('rolls can be reserved before results; quantities default to automatic weight and measured results override it', () => {
 const available = [{...roll, lot_id: 1, lot: 'LOT-1', number: 'R-1'}];
 const form = cuttingFactories.cuttingForm({available, rows: [], canRecordResults: false});
 assert.equal(form.invalid, true);
 form.toggle(available[0]);
 assert.equal(form.invalid, false);
 form.canRecordResults = true;
 assert.equal(form.invalid, false);
 assert.deepEqual(form.summary, []);
 form.rows[0].dozens = '2';
 assert.equal(form.invalid, false);
 assert.equal(form.values(form.rows[0]).cut_weight_kg, '10.000');
 assert.equal(form.values(form.rows[0]).waste_percent, '0.00');
 form.rows[0].weight_per_dozen = '2';
 assert.equal(form.invalid, false);
 assert.equal(form.summary[0].cut_weight_kg, '4.000');
 form.rows[0].dozens = ''; form.rows[0].weight_per_dozen = '';
 form.rows[0].remaining_fabric = '1';
 assert.equal(form.invalid, true);
});

test('body rolls default to whole roll and support partial roll selection', () => {
 const available = [{id: 1, lot_id: 10, lot: 'LOT-A', color: 'Black', dia: 32, number: '32ROLL01', weight_kg: '22.452'}];
 const form = cuttingFactories.cuttingForm({available, rows: [], isNeck: false, canRecordResults: false});
 form.toggle(available[0]);
 assert.equal(form.rows.length, 1);
 assert.equal(form.rows[0].roll_weight_kg, '22.452');
 assert.equal(form.isPartial(form.rows[0], available[0]), false);
 assert.equal(form.inputWeight(form.rows[0]), '22.452');
 form.rows[0].roll_weight_kg = '10.000';
 assert.equal(form.isPartial(form.rows[0], available[0]), true);
 assert.equal(form.remainingRollWeight(form.rows[0], available[0]), '12.452');
 assert.equal(form.inputWeight(form.rows[0]), '10.000');
 assert.equal(form.invalid, false);
 form.rows[0].roll_weight_kg = '25.000';
 assert.equal(form.invalid, true);
 form.syncRollWeight(form.rows[0], available[0]);
 assert.equal(form.rows[0].roll_weight_kg, '22.452');
 assert.equal(form.invalid, false);
});

test('neck batches reserve partial dozens and preview proportional body weight', () => {
 const source = {id: 9, source_body_row_id: 25, lot_id: 6, lot: 'GR-091026', color: 'Black', color_hex: '#111111', dia: 28, number: 'R-9', dozens: '12.000', weight_kg: '1.680'};
 const form = cuttingFactories.cuttingForm({isNeck: true, available: [source], rows: [], canRecordResults: false});
 form.toggle(source);
 assert.equal(form.rows[0].source_body_row_id, 25);
 assert.equal(form.rows[0].dozens, '12.000');
 assert.equal(form.invalid, false);
 assert.equal(form.pending(form.rows[0]), false);
 assert.equal(form.summary[0].waste_percent, '0.00');
 assert.equal(form.selectedBatches[0].dozens, '12.000');
 form.canRecordResults = true;
 form.rows[0].weight_per_dozen = '0.13';
 form.rows[0].quantity_dozens = '999';
 assert.equal(form.invalid, true);
 form.rows[0].quantity_dozens = '5';
 assert.equal(form.invalid, false);
 assert.equal(form.values(form.rows[0]).roll_weight_kg, '0.700');
 assert.equal(form.values(form.rows[0]).cut_weight_kg, '0.650');
 assert.equal(form.values(form.rows[0]).cutting_scrap_kg, '0.050');
 assert.equal(form.selectedBatches[0].dozens, '5.000');
 assert.equal(form.remainingDozens(source), '7.000');
 form.rows[0].quantity_dozens = '12';
 assert.equal(form.values(form.rows[0]).cut_weight_kg, '1.560');
 assert.equal(form.values(form.rows[0]).cutting_scrap_kg, '0.120');
 assert.equal(form.summary[0].label, 'GR-091026 / Black / DIA 28');
 assert.equal(form.summary[0].dozens, '12.000');
 form.rows[0].weight_per_dozen = '0.141';
 assert.equal(form.invalid, true);
 form.rows[0].source_body_row_id = 999;
 assert.equal(form.invalid, true);
});

test('partial neck reservations validate quantities before results and preserve them through group selection', () => {
 const source = {id: 1, source_body_row_id: 10, lot_id: 2, lot: 'LOT', color: 'Black', dia: 28, number: 'R-1', dozens: '15.000', weight_kg: '0.900'};
 const second = {...source, id: 2, source_body_row_id: 11, number: 'R-2'};
 const form = cuttingFactories.cuttingForm({isNeck: true, available: [source, second], rows: [], canRecordResults: false});
 form.toggle(source);
 for (const dozens of ['', '0', '-1', '15.001']) {
  form.rows[0].quantity_dozens = dozens;
  assert.equal(form.invalid, true);
 }
 form.rows[0].quantity_dozens = '5';
 form.selectRolls([source, second], true);
 assert.equal(form.rows[0].quantity_dozens, '5');
 assert.equal(form.inputWeight(form.rows[0]), '0.300');
 assert.equal(form.remainingDozens(source), '10.000');
 assert.equal(form.invalid, false);
 assert.equal(form.pending(form.rows[0]), false);
});

test('partial neck input preserves the final weight remainder and supports tiny allocations', () => {
 const final = {id: 1, source_body_row_id: 5, dozens: '1.000', weight_kg: '0.334', body_dozens: '3.000', body_weight_kg: '1.000'};
 const row = {roll_id: 1, source_body_row_id: 5, dozens: '1', weight_per_dozen: '0.2', weight_unit: 'kg', remaining_fabric: '0'};
 assert.equal(cuttingInputWeight(row, final), '0.334');
 assert.equal(cuttingRow(row, final).cutting_scrap_kg, '0.134');
 assert.equal(cuttingInputWeight({...row, dozens: '0.5'}, final), '0.167');
 const tiny = {...final, weight_kg: '0.000', body_weight_kg: '0.001'};
 const result = cuttingRow({...row, weight_per_dozen: '0.000001'}, tiny);
 assert.equal(result.waste_percent, '0.00');
 assert.equal(result.invalid, false);
});

test('summary and origin cards keep identical colors and DIAs in different lots separate', () => {
 const available = [{...roll, lot_id: 10, lot: 'LOT-A', number: 'A'}, {...roll, id: 2, lot_id: 20, lot: 'LOT-B', number: 'B'}];
 const rows = available.map(source => ({roll_id: source.id, dozens: '2', weight_per_dozen: '2', weight_unit: 'kg', remaining_fabric: '0'}));
 const form = cuttingFactories.cuttingForm({available, rows});
 assert.equal(form.selectedBatches.length, 2);
 assert.equal(form.summary.length, 3);
 assert.equal(form.summary[0].label, 'LOT-A / Navy / DIA 32');
 assert.equal(form.summary[1].label, 'LOT-B / Navy / DIA 32');
 assert.equal(form.summary[2].dozens, '4.000');
});


test('combined dozen and pieces reserve 124 exact pieces and leave 4 dozen 8 pc', () => {
 const source = {id: 1, source_body_row_id: 10, pieces: '180.000', body_pieces: '180.000', dozens: '15.000', body_dozens: '15.000', weight_kg: '0.900', body_weight_kg: '0.900', lot_id: 2, lot: 'LOT', color: 'Black', dia: 28, number: 'R-1'};
 const form = cuttingFactories.cuttingForm({isNeck: true, available: [source], rows: [], canRecordResults: true});
 form.toggle(source);
 const row = form.rows[0];
 row.quantity_mode = 'dozen_pieces'; form.changeQuantityMode(row);
 row.quantity_dozens = '10'; row.quantity_pieces = '4'; form.syncQuantity(row);
 assert.equal(cuttingPieces(row).toString(), '124');
 assert.equal(form.quantity(row), '10 dozen 4 pc');
 assert.equal(form.remainingQuantity(source), '4 dozen 8 pc remain for later');
 assert.equal(form.remainingForRow(row), '4 dozen 8 pc remain for later');
 assert.equal(form.inputWeight(row), '0.620');
 assert.equal(form.invalid, false);
 row.weight_per_dozen = '0.05';
 assert.equal(form.values(row).cut_weight_kg, '0.517');
 assert.equal(form.values(row).pieces, '124.000');
 assert.equal(form.selectedBatches[0].quantity, '10 dozen 4 pc');
 row.quantity_mode = 'pieces'; form.changeQuantityMode(row);
 assert.equal(row.quantity_pieces, '124');
 assert.equal(form.quantity(row), '10 dozen 4 pc');
 row.quantity_mode = 'dozen_pieces'; form.changeQuantityMode(row);
 assert.equal(row.quantity_dozens, '10'); assert.equal(row.quantity_pieces, '4');
 for (const bad of ['12', '-1', '0.5', '', '999']) {
  row.quantity_pieces = bad; assert.equal(form.invalid, true);
 }
 row.quantity_pieces = '4'; form.syncQuantity(row);
 row.quantity_mode = 'dozen'; form.changeQuantityMode(row);
 assert.equal(row.quantity_dozens, ''); assert.equal(form.invalid, true);
 row.quantity_dozens = '10'; form.syncQuantity(row);
 assert.equal(form.quantity(row), '10 dozen'); assert.equal(form.invalid, false);
});

test('piece totals round only after summing and exact quantities survive editing', () => {
 const source = {id: 1, source_body_row_id: 10, pieces: '12.000', dozens: '1.000', weight_kg: '1.000', lot_id: 2, lot: 'LOT', color: 'Black', dia: 28, number: 'R-1'};
 const saved = {roll_id: 1, source_body_row_id: 10, pieces: '1.000', dozens: '0.083', weight_per_dozen: '0.12', weight_unit: 'kg', remaining_fabric: '0'};
 const form = cuttingFactories.cuttingForm({isNeck: true, available: [source], rows: [saved]});
 form.init();
 assert.equal(saved.quantity_dozens, '0'); assert.equal(saved.quantity_pieces, '1');
 assert.equal(form.quantity(saved), '1 pc'); assert.equal(form.remainingQuantity(source), '11 pc remain for later');
 const available = Array.from({length: 12}, (_, i) => ({...source, id: i + 1}));
 const rows = available.map(roll => ({...saved, roll_id: roll.id}));
 const total = cuttingSummary(rows, available).at(-1);
 assert.equal(total.pieces, '12.000'); assert.equal(total.dozens, '1.000');
 assert.equal(quantityText('56'), '4 dozen 8 pc');
 assert.equal(quantityText('0'), '0 pc');
 const legacy = {...saved, pieces: null, dozens: '0.001', quantity_mode: ''};
 assert.equal(cuttingPieces(legacy).toString(), '0.012');
});


test('automatic weight uses exact input with zero waste and responds to quantity, unit, and manual changes', () => {
 const source = {...roll, weight_kg: '1.814', lot_id: 1, number: 'R-1'};
 const row = {roll_id: 1, dozens: '16', weight_per_dozen: '', weight_unit: 'kg', remaining_fabric: '0'};
 const form = cuttingFactories.cuttingForm({available: [source], rows: [row]});
 assert.equal(form.autoWeight(row), 'Auto: 0.113375');
 assert.equal(form.values(row).cut_weight_kg, '1.814');
 assert.equal(form.values(row).cutting_scrap_kg, '0.000');
 assert.equal(form.values(row).waste_percent, '0.00');
 row.dozens = '700000';
 assert.equal(form.values(row).cut_weight_kg, '1.814');
 assert.equal(form.values(row).waste_kg, '0.000');
 row.dozens = '16'; row.weight_unit = 'lb';
 assert.equal(form.values(row).cut_weight_kg, '1.814');
 row.weight_unit = 'kg'; row.remaining_fabric = '0.314';
 assert.equal(form.values(row).cut_weight_kg, '1.500');
 assert.equal(form.values(row).cutting_scrap_kg, '0.000');
 assert.equal(form.values(row).waste_kg, '0.314');
 row.remaining_fabric = '2'; assert.equal(form.invalid, true);
 row.remaining_fabric = '0'; row.weight_per_dozen = '0.1';
 assert.equal(form.values(row).automatic, false);
 assert.equal(form.values(row).cut_weight_kg, '1.600');
 assert.equal(form.values(row).waste_kg, '0.214');
 row.weight_per_dozen = ''; assert.equal(form.values(row).automatic, true);
 row.dozens = '0'; assert.equal(form.invalid, true);
});

test('automatic neck weight follows exact mixed pieces and zero-weight allocations', () => {
 const source = {id: 1, source_body_row_id: 10, pieces: '180.000', body_pieces: '180.000', dozens: '15.000', weight_kg: '0.900', body_weight_kg: '0.900'};
 const row = {roll_id: 1, source_body_row_id: 10, quantity_mode: 'dozen_pieces', quantity_dozens: '10', quantity_pieces: '4', weight_per_dozen: '', weight_unit: 'kg', remaining_fabric: '0'};
 const result = cuttingRow(row, source);
 assert.equal(result.cut_weight_kg, '0.620'); assert.equal(result.weight_per_dozen, '0.060000');
 assert.equal(result.waste_percent, '0.00'); assert.equal(result.invalid, false);
 const tiny = {...source, pieces: '12', body_pieces: '12', weight_kg: '0.000', body_weight_kg: '0.001'};
 const zero = cuttingRow({...row, quantity_mode: 'pieces', quantity_pieces: '1'}, tiny);
 assert.equal(zero.cut_weight_kg, '0.000'); assert.equal(zero.weight_per_dozen, '0.000000');
 assert.equal(zero.waste_percent, '0.00'); assert.equal(zero.invalid, false);
});

test('body rows support combined dozen and piece quantities', () => {
 const source = {...roll, weight_kg: '10.000', lot_id: 1, number: 'R-1'};
 const row = {roll_id: 1, quantity_mode: 'dozen_pieces', quantity_dozens: '2', quantity_pieces: '4', weight_per_dozen: '', weight_unit: 'kg', remaining_fabric: '0'};
 const form = cuttingFactories.cuttingForm({available: [source], rows: [row]});
 assert.equal(form.quantity(row), '2 dozen 4 pc');
 assert.equal(form.values(row).pieces, '28.000');
 assert.equal(form.invalid, false);
});

test('entering 26 pieces automatically balances to 2 dozen and 2 pieces', () => {
 const source = {id: 1, source_body_row_id: 10, pieces: '180.000', dozens: '15.000', weight_kg: '0.900', lot_id: 2, lot: 'LOT', color: 'Black', dia: 28, number: 'R-1'};
 const form = cuttingFactories.cuttingForm({isNeck: true, available: [source], rows: [], canRecordResults: true});
 form.toggle(source);
 const row = form.rows[0];
 row.quantity_dozens = '';
 row.quantity_pieces = '26';
 form.normalizePieces(row);
 assert.equal(row.quantity_dozens, '2');
 assert.equal(row.quantity_pieces, '2');
 assert.equal(form.quantity(row), '2 dozen 2 pc');

 // Also test when there are existing dozens (e.g. 5 dozen + 26 pc -> 7 dozen 2 pc)
 row.quantity_dozens = '5';
 row.quantity_pieces = '26';
 form.normalizePieces(row);
 assert.equal(row.quantity_dozens, '7');
 assert.equal(row.quantity_pieces, '2');
 assert.equal(form.quantity(row), '7 dozen 2 pc');
});

test('automatic rate outside storage precision is invalid before submit', () => {
 const result = cuttingRow({dozens: '0.001', weight_per_dozen: '', weight_unit: 'kg', remaining_fabric: '0'}, {...roll, weight_kg: '100000000000'});
 assert.equal(result.invalid, true);
});

test('neck cutting defaults to DIA-level selection and distributes quantity across body batches without roll-wise mode', () => {
 const available = [
  {id: 1, source_body_row_id: 101, lot_id: 5, lot: 'SU-261126', color: 'black', color_hex: '#111111', dia: 32, number: '32BLACK01', pieces: '80.000', body_pieces: '80.000', dozens: '6.667', body_dozens: '6.667', weight_kg: '3.326', body_weight_kg: '3.326'},
  {id: 2, source_body_row_id: 102, lot_id: 5, lot: 'SU-261126', color: 'black', color_hex: '#111111', dia: 32, number: '32BLACK02', pieces: '80.000', body_pieces: '80.000', dozens: '6.667', body_dozens: '6.667', weight_kg: '3.326', body_weight_kg: '3.326'},
 ];
 const form = cuttingFactories.cuttingForm({isNeck: true, available, rows: [], canRecordResults: false});
 form.init();
 assert.equal(form.selectByRoll, false);
 form.lot = '5';
 form.changeLot();
 const diaRolls = form.colorGroups[0].dias[0].rolls;

 // Enter 10 dozen (= 120 pieces) across two 80-piece batches -> 80 + 40
 const input = form.diaNeckInput('black', '32');
 input.dozens = '10';
 input.pieces = '0';
 form.setDiaNeckQuantity('black', '32', diaRolls);
 assert.equal(form.invalid, false);
 assert.equal(form.rows.length, 2);
 assert.equal(form.rows[0].pieces, '80.000');
 assert.equal(form.rows[1].pieces, '40.000');
 assert.equal(form.selectedQuantityForDia(diaRolls), '10 dozen');
 assert.equal(form.selectedBatches[0].quantity, '10 dozen');

 // Exceeding available (14 dozen = 168 > 160) marks form invalid with error
 input.dozens = '14';
 input.pieces = '0';
 form.setDiaNeckQuantity('black', '32', diaRolls);
 assert.equal(form.invalid, true);
 assert.ok(form.diaNeckErrors[form.diaWeightKey('black', '32')]);

 // Full fills exact available (13 dozen 4 pc = 160 pieces)
 form.fillFullDiaNeck('black', '32', diaRolls);
 assert.equal(form.invalid, false);
 assert.equal(input.dozens, '13');
 assert.equal(input.pieces, '4');
 assert.equal(form.selectedQuantityForDia(diaRolls), '13 dozen 4 pc');

 // Edit mode groupedRows + applyGroupResult updates batches cleanly
 form.canRecordResults = true;
 form.initGroupInputs();
 const key = '5:black:32';
 form.groupInputs[key].dozens = '5';
 form.groupInputs[key].pieces = '0';
 form.applyGroupResult(key);
 assert.equal(form.rows.length, 1);
 assert.equal(form.rows[0].pieces, '60.000');
 assert.equal(form.invalid, false);

 // Clear removes DIA selection
 form.clearDiaNeck('black', '32', diaRolls);
 assert.equal(form.rows.length, 0);
});

test('lots without enter_roll_weight disable roll-wise mode across cutting', () => {
 const available = [
  {id: 1, lot_id: 9, lot: 'SP-261126', color: 'black', dia: 32, number: '32BLACK', weight_kg: '183.708', tracks_roll_weights: false},
 ];
 const form = cuttingFactories.cuttingForm({isNeck: false, available, rows: [], canRecordResults: false});
 form.init();
 form.lot = '9';
 form.changeLot();
 assert.equal(form.lotTracksRolls, false);
 assert.equal(form.showRollMode, false);
 form.selectByRoll = true;
 assert.equal(form.showRollMode, false);
});
