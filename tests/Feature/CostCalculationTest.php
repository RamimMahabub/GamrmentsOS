<?php

namespace Tests\Feature;

use App\Models\Color;
use App\Models\Company;
use App\Models\CuttingJob;
use App\Models\CuttingJobRoll;
use App\Models\DyeingColorBlock;
use App\Models\DyeingJob;
use App\Models\DyeingRow;
use App\Models\FactoryExpense;
use App\Models\KnittingDiaRow;
use App\Models\KnittingDiaRowYarn;
use App\Models\KnittingJob;
use App\Models\KnittingJobYarn;
use App\Models\Lot;
use App\Models\PackingJob;
use App\Models\PackingJobRow;
use App\Models\PackingMaterial;
use App\Models\ReturnedRoll;
use App\Models\Setting;
use App\Models\SewingJob;
use App\Models\SewingJobRow;
use App\Models\Staff;
use App\Models\User;
use App\Models\Yarn;
use App\Support\Decimal;
use App\Support\LotCostCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CostCalculationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->actingAs($this->user);

        Setting::putValue('default_weight_unit', 'kg');
        Setting::putValue('currency_label', 'BDT');
        Setting::putValue('default_knitting_rate_per_kg', '25.00');
        Setting::putValue('default_dyeing_rate_per_kg', '60.00');
        Setting::putValue('cutting_rates', ['body' => '15.00', 'neck' => '5.00', 'rib' => '5.00']);
        Setting::putValue('sewing_rates', [
            'fold' => '8.00', 'lock' => '10.00', 'down' => '8.00', 'neck_join' => '12.00',
            'neck_finishing' => '10.00', 'qc_phase_1' => '5.00', 'iron' => '6.00', 'qc_phase_2' => '5.00',
        ]);
        Setting::putValue('thread_cost_per_dozen', '20.00');
        Setting::putValue('carrying_cost_per_dozen', '10.00');
    }

    public function test_lot_cost_sheet_calculates_all_components_accurately(): void
    {
        // 1. Setup Master Entities
        $yarn = Yarn::create([
            'name' => 'Carded Cotton 30s',
            'yarn_type' => 'Cotton',
            'country_of_origin' => 'India',
            'price_per_kg' => '350.000000',
            'price_unit' => 'kg',
        ]);

        $knitCompany = Company::create([
            'name' => 'Knit Master Ltd',
            'name_key' => 'knit-master',
            'address' => 'Dhaka',
            'is_knitting' => true,
            'is_dyeing' => false,
            'is_active' => true,
            'default_knitting_rate_per_kg' => '25.00',
        ]);

        $dyeCompany = Company::create([
            'name' => 'Rainbow Dyeing',
            'name_key' => 'rainbow-dyeing',
            'address' => 'Gazipur',
            'is_knitting' => false,
            'is_dyeing' => true,
            'is_active' => true,
            'default_dyeing_rate_per_kg' => '65.00',
        ]);

        $staff = Staff::create([
            'name' => 'Rahim Mia',
            'phone' => '+8801700000001',
            'role' => 'cutting_man',
            'is_active' => true,
        ]);

        $lot = Lot::create([
            'lot_number' => 'LOT-COST-001',
            'lot_date' => '2026-11-01',
            'current_stage' => 'packing',
        ]);

        // 2. Knitting: 100 kg yarn issued, 95 kg fabric produced
        $knittingJob = KnittingJob::create([
            'lot_id' => $lot->id,
            'company_id' => $knitCompany->id,
            'entry_date' => '2026-11-01',
            'input_unit' => 'kg',
            'rate_per_kg' => '25.00',
        ]);
        KnittingJobYarn::create(['knitting_job_id' => $knittingJob->id, 'yarn_id' => $yarn->id]);
        $diaRow = KnittingDiaRow::create([
            'knitting_job_id' => $knittingJob->id,
            'dia' => 34,
            'input_kg' => '100.000',
            'waste_percent' => '5.00',
            'output_fabric_kg' => '95.000',
            'sort_order' => 1,
        ]);
        KnittingDiaRowYarn::create([
            'dia_row_id' => $diaRow->id,
            'yarn_id' => $yarn->id,
            'quantity_kg' => '100.000',
        ]);

        // 3. Dyeing: 95 kg returned fabric
        $dyeingJob = DyeingJob::create([
            'lot_id' => $lot->id,
            'company_id' => $dyeCompany->id,
            'entry_date' => '2026-11-03',
            'rate_per_kg' => '65.00',
        ]);
        $color = Color::create(['name' => 'Navy', 'name_key' => 'navy']);
        $block = DyeingColorBlock::create(['dyeing_job_id' => $dyeingJob->id, 'color_id' => $color->id, 'sort_order' => 1]);
        $dRow = DyeingRow::create([
            'color_block_id' => $block->id,
            'dia' => 34,
            'given_fabric_kg' => '95.000',
            'returned_fabric_kg' => '95.000',
        ]);
        $roll = ReturnedRoll::create([
            'dyeing_job_id' => $dyeingJob->id,
            'dyeing_row_id' => $dRow->id,
            'number' => 'R-01',
            'number_key' => 'r-01',
            'weight' => '95.000',
            'unit' => 'kg',
            'weight_kg' => '95.000',
        ]);

        // 4. Cutting: 50 dozen cut
        $cuttingJob = CuttingJob::create([
            'cutting_type' => 'body',
            'cutting_date' => '2026-11-05',
            'staff_id' => $staff->id,
            'rate_per_dozen' => '15.00',
        ]);
        $cutRoll = CuttingJobRoll::create([
            'cutting_job_id' => $cuttingJob->id,
            'roll_id' => $roll->id,
            'cutting_type' => 'body',
            'lot_id' => $lot->id,
            'color' => 'Navy',
            'dia' => 34,
            'roll_weight_kg' => '95.000',
            'dozens' => '50.000',
            'pieces' => 600,
            'cut_weight_kg' => '90.000',
            'cutting_scrap_kg' => '5.000',
            'remaining_fabric_kg' => '0.000',
            'remaining_fabric' => '0',
            'remaining_fabric_unit' => 'kg',
            'waste_kg' => '5.000',
            'weight_per_dozen' => '1.800000',
            'weight_per_dozen_kg' => '1.80000000',
            'weight_unit' => 'kg',
            'waste_percent' => '5.26',
        ]);

        // 5. Sewing: 50 dozen passed QC Phase 2
        $sewingJob = SewingJob::create([
            'sewing_date' => '2026-11-08',
            'staff_id' => $staff->id,
            'current_step' => 'qc_phase_2',
            'rate_per_dozen' => '5.00',
        ]);
        SewingJobRow::create([
            'sewing_job_id' => $sewingJob->id,
            'source_body_row_id' => $cutRoll->id,
            'lot_id' => $lot->id,
            'group_key' => $lot->id.':Navy:34',
            'color' => 'Navy',
            'dia' => 34,
            'fold_dozens' => '50.000',
            'lock_dozens' => '50.000',
            'down_dozens' => '50.000',
            'neck_join_dozens' => '50.000',
            'neck_finishing_dozens' => '50.000',
            'qc_phase_1_dozens' => '50.000',
            'iron_dozens' => '50.000',
            'qc_phase_2_dozens' => '50.000',
        ]);

        // 6. Packing: 50 dozen packed (600 pieces, 100 packets)
        $poly = PackingMaterial::create([
            'name' => 'Single Poly',
            'category' => 'poly_bag',
            'unit' => 'pcs',
            'cost_per_unit' => '1.50',
            'is_active' => true,
        ]);
        $packetMat = PackingMaterial::create([
            'name' => 'Master 6pc Packet Bag',
            'category' => 'packet_material',
            'unit' => 'pcs',
            'cost_per_unit' => '3.00',
            'is_active' => true,
        ]);

        $packingJob = PackingJob::create([
            'packing_date' => '2026-11-10',
            'staff_id' => $staff->id,
        ]);
        PackingJobRow::create([
            'packing_job_id' => $packingJob->id,
            'lot_id' => $lot->id,
            'group_key' => $lot->id.':Navy:34',
            'color' => 'Navy',
            'dia' => 34,
            'dozens' => '50.000',
            'packets' => 100,
            'pieces' => 0,
            'total_pieces' => 600,
        ]);

        // 7. Factory Expenses: $5,000 monthly rent shared
        FactoryExpense::create([
            'category' => 'rent',
            'title' => 'Factory Rent November 2026',
            'amount' => '5000.00',
            'expense_date' => '2026-11-01',
            'period_month' => '2026-11',
            'allocation_method' => 'pro_rata_finished_dozens',
        ]);

        // Compute cost sheet
        $cost = LotCostCalculator::forLot($lot);

        // Verification assertions
        $this->assertSame([], $cost['missing_rates']);
        $this->assertTrue($cost['is_complete']);
        $this->assertEquals(600, $cost['finished_pieces']);
        $this->assertEquals('50.000', $cost['finished_dozens']);

        // Expected costs:
        // Yarn: 100 kg * 350 = 35,000.00
        $this->assertEquals('35000.00', $cost['components']['yarn']['cost']);
        // Knitting: 95 kg * 25 = 2,375.00
        $this->assertEquals('2375.00', $cost['components']['knitting']['cost']);
        // Dyeing: 95 kg * 65 = 6,175.00
        $this->assertEquals('6175.00', $cost['components']['dyeing']['cost']);
        // Cutting: 50 doz * 15 = 750.00
        $this->assertEquals('750.00', $cost['components']['cutting']['cost']);
        // Sewing: 50 doz * (8+10+8+12+10+5+6+5 = 64) = 3,200.00
        $this->assertEquals('3200.00', $cost['components']['sewing']['cost']);
        // Thread: 50 doz * 20 = 1,000.00
        $this->assertEquals('1000.00', $cost['components']['thread']['cost']);
        // Packing: (600 poly * 1.50) + (100 packet * 3.00) = 900 + 300 = 1,200.00
        $this->assertEquals('1200.00', $cost['components']['packing']['cost']);
        // Carrying: 50 doz * 10 = 500.00
        $this->assertEquals('500.00', $cost['components']['carrying']['cost']);
        // Overhead: $5,000
        $this->assertEquals('5000.00', $cost['components']['overhead']['cost']);

        // Grand Total: 35000 + 2375 + 6175 + 750 + 3200 + 1000 + 1200 + 500 + 5000 = 55,200.00
        $this->assertEquals('55200.00', $cost['total_cost']);

        // Cost per finished dozen: 55,200 / 50 = 1,104.00
        $this->assertEquals('1104.00', $cost['cost_per_dozen']);
        // Cost per finished piece: 1,104 / 12 = 92.00
        $this->assertEquals('92.00', $cost['cost_per_piece']);
    }

    public function test_rejects_and_waste_raise_cost_per_finished_dozen(): void
    {
        // Two lots with identical total cost of $12,000
        // Lot A produces 100 good dozen -> Cost per doz = $120.00
        // Lot B loses 20 dozen to rejects (only 80 good dozen finished) -> Cost per doz = $150.00

        $lotGood = Lot::create(['lot_number' => 'LOT-GOOD', 'lot_date' => '2026-11-01', 'current_stage' => 'packing']);
        $lotWaste = Lot::create(['lot_number' => 'LOT-WASTE', 'lot_date' => '2026-11-01', 'current_stage' => 'packing']);

        $staff = Staff::create(['name' => 'S1', 'phone' => '+8801700000002', 'role' => 'cutting_man', 'is_active' => true]);

        // Direct expense of $12,000 assigned to each lot
        FactoryExpense::create([
            'category' => 'other',
            'title' => 'Production Cost Lot Good',
            'amount' => '12000.00',
            'expense_date' => '2026-11-01',
            'period_month' => '2026-11',
            'allocation_method' => 'lot_specific',
            'lot_id' => $lotGood->id,
        ]);

        FactoryExpense::create([
            'category' => 'other',
            'title' => 'Production Cost Lot Waste',
            'amount' => '12000.00',
            'expense_date' => '2026-11-01',
            'period_month' => '2026-11',
            'allocation_method' => 'lot_specific',
            'lot_id' => $lotWaste->id,
        ]);

        // Lot Good: 100 dozen packed
        $jobA = PackingJob::create(['packing_date' => '2026-11-10', 'staff_id' => $staff->id]);
        PackingJobRow::create([
            'packing_job_id' => $jobA->id,
            'lot_id' => $lotGood->id,
            'group_key' => $lotGood->id.':White:34',
            'color' => 'White',
            'dia' => 34,
            'dozens' => '100.000',
            'packets' => 200,
            'pieces' => 0,
            'total_pieces' => 1200,
        ]);

        // Lot Waste: only 80 dozen packed
        $jobB = PackingJob::create(['packing_date' => '2026-11-10', 'staff_id' => $staff->id]);
        PackingJobRow::create([
            'packing_job_id' => $jobB->id,
            'lot_id' => $lotWaste->id,
            'group_key' => $lotWaste->id.':White:34',
            'color' => 'White',
            'dia' => 34,
            'dozens' => '80.000',
            'packets' => 160,
            'pieces' => 0,
            'total_pieces' => 960,
            'rejected_pieces' => 240, // 20 dozen ruined
        ]);

        // Turn off carrying and thread defaults for pure overhead comparison
        Setting::putValue('thread_cost_per_dozen', '0');
        Setting::putValue('carrying_cost_per_dozen', '0');

        $costGood = LotCostCalculator::forLot($lotGood);
        $costWaste = LotCostCalculator::forLot($lotWaste);

        $this->assertEquals('120.00', $costGood['cost_per_dozen']);
        $this->assertEquals('150.00', $costWaste['cost_per_dozen']);
        $this->assertTrue(Decimal::of($costWaste['cost_per_dozen'])->isGreaterThan($costGood['cost_per_dozen']));
    }

    public function test_missing_rates_flagged_as_incomplete(): void
    {
        $lot = Lot::create(['lot_number' => 'LOT-MISSING', 'lot_date' => '2026-11-01', 'current_stage' => 'knitting']);
        $company = Company::create([
            'name' => 'Zero Rate Knitters',
            'name_key' => 'zero-rate',
            'address' => 'Dhaka',
            'is_knitting' => true,
            'is_active' => true,
            'default_knitting_rate_per_kg' => '0',
        ]);
        $knittingJob = KnittingJob::create([
            'lot_id' => $lot->id,
            'company_id' => $company->id,
            'entry_date' => '2026-11-01',
            'input_unit' => 'kg',
            'rate_per_kg' => null,
        ]);
        KnittingDiaRow::create([
            'knitting_job_id' => $knittingJob->id,
            'dia' => 36,
            'input_kg' => '50.000',
            'waste_percent' => '5.00',
            'output_fabric_kg' => '47.500',
            'sort_order' => 1,
        ]);

        Setting::putValue('default_knitting_rate_per_kg', '0');

        $cost = LotCostCalculator::forLot($lot);

        $this->assertFalse($cost['is_complete']);
        $this->assertNotEmpty($cost['missing_rates']);
        $this->assertContains('Knitting rate per kg (Zero Rate Knitters)', $cost['missing_rates']);
    }

    public function test_factory_expense_crud_and_lot_cost_views_render(): void
    {
        $company = Company::create([
            'name' => 'Knit One',
            'name_key' => 'knit-one',
            'address' => 'Dhaka',
            'is_knitting' => true,
            'is_active' => true,
        ]);
        $lot = Lot::create(['lot_number' => 'LOT-VIEW-01', 'lot_date' => '2026-11-01', 'current_stage' => 'knitting']);
        $knittingJob = KnittingJob::create([
            'lot_id' => $lot->id,
            'company_id' => $company->id,
            'entry_date' => '2026-11-01',
            'input_unit' => 'kg',
        ]);
        KnittingDiaRow::create([
            'knitting_job_id' => $knittingJob->id,
            'dia' => 36,
            'input_kg' => '50.000',
            'waste_percent' => '5.00',
            'output_fabric_kg' => '47.500',
            'sort_order' => 1,
        ]);

        // Create expense via HTTP POST
        $response = $this->post(route('expenses.store'), [
            'category' => 'electric_bill',
            'title' => 'November Power Bill',
            'amount' => '12500.50',
            'expense_date' => '2026-11-05',
            'allocation_method' => 'pro_rata_finished_dozens',
            'notes' => 'Voucher #9910',
        ]);

        $response->assertRedirect(route('expenses.index', ['month' => '2026-11']));
        $this->assertDatabaseHas('factory_expenses', [
            'title' => 'November Power Bill',
            'period_month' => '2026-11',
            'category' => 'electric_bill',
        ]);

        // Expenses Index Page
        $this->get(route('expenses.index', ['month' => '2026-11']))
            ->assertOk()
            ->assertSee('November Power Bill')
            ->assertSee('12,500.50');

        // Lot Cost Sheet Page
        $this->get(route('lots.cost-sheet', $lot))
            ->assertOk()
            ->assertSee('LOT-VIEW-01')
            ->assertSee('Component Cost Breakdown');

        // Lot Journey Page includes Cost Summary
        $this->get(route('lots.show', $lot))
            ->assertOk()
            ->assertSee('Cost Per Finished Dozen')
            ->assertSee('View Full Cost Sheet');
    }

    public function test_multi_lot_sando_and_underpants_mid_month_per_piece_expense_allocation_and_pre_cutting_exclusion(): void
    {
        Setting::putValue('thread_cost_per_dozen', '0');
        Setting::putValue('carrying_cost_per_dozen', '0');
        Setting::putValue('cutting_rates', ['body' => '0', 'cutting' => '0', 'neck' => '0', 'rib' => '0']);

        $staff = Staff::create(['name' => 'Master A', 'phone' => '+8801700000010', 'role' => 'cutting_man', 'is_active' => true]);
        $color = Color::create(['name' => 'Black', 'name_key' => 'black']);

        // Lot 1: Sando — cut & packed 1,000 pcs in Nov 2026
        $sandoLot = Lot::create(['lot_number' => 'SANDO-NOV-01', 'lot_date' => '2026-11-01', 'product_type' => 'sando', 'current_stage' => 'packing']);
        $sandoRoll = ReturnedRoll::create(['lot_id' => $sandoLot->id, 'color_id' => $color->id, 'dia' => 34, 'number' => 'SR-1', 'number_key' => 'sr-1', 'weight' => '150', 'unit' => 'kg', 'weight_kg' => '150']);
        $cutJob1 = CuttingJob::create(['cutting_type' => 'body', 'cutting_date' => '2026-11-02', 'staff_id' => $staff->id, 'rate_per_dozen' => '0']);
        CuttingJobRoll::create([
            'cutting_job_id' => $cutJob1->id, 'roll_id' => $sandoRoll->id, 'cutting_type' => 'body', 'lot_id' => $sandoLot->id,
            'color' => 'Black', 'dia' => 34, 'roll_weight_kg' => '150.000', 'dozens' => '83.333', 'pieces' => 1000, 'cut_weight_kg' => '145.000',
            'cutting_scrap_kg' => '5.000', 'remaining_fabric_kg' => '0.000', 'remaining_fabric' => '0', 'remaining_fabric_unit' => 'kg', 'waste_kg' => '5.000', 'weight_unit' => 'kg',
        ]);
        $packJob1 = PackingJob::create(['packing_date' => '2026-11-12', 'staff_id' => $staff->id]);
        PackingJobRow::create([
            'packing_job_id' => $packJob1->id, 'lot_id' => $sandoLot->id, 'group_key' => $sandoLot->id.'|Black|34|',
            'color' => 'Black', 'dia' => 34, 'dozens' => '83.333', 'packets' => 166, 'pieces' => 4, 'total_pieces' => 1000,
        ]);

        // Lot 2: Underpants (Boxer) — added mid-month Nov 16, cut & packed 500 pcs in Nov 2026
        $boxerLot = Lot::create(['lot_number' => 'BOXER-NOV-02', 'lot_date' => '2026-11-16', 'product_type' => 'boxer', 'current_stage' => 'packing']);
        $boxerRoll = ReturnedRoll::create(['lot_id' => $boxerLot->id, 'color_id' => $color->id, 'dia' => 32, 'number' => 'BR-1', 'number_key' => 'br-1', 'weight' => '80', 'unit' => 'kg', 'weight_kg' => '80']);
        $cutJob2 = CuttingJob::create(['cutting_type' => 'cutting', 'cutting_date' => '2026-11-18', 'staff_id' => $staff->id, 'rate_per_dozen' => '0']);
        CuttingJobRoll::create([
            'cutting_job_id' => $cutJob2->id, 'roll_id' => $boxerRoll->id, 'cutting_type' => 'cutting', 'lot_id' => $boxerLot->id,
            'color' => 'Black', 'dia' => 32, 'roll_weight_kg' => '80.000', 'dozens' => '41.667', 'pieces' => 500, 'cut_weight_kg' => '76.000',
            'cutting_scrap_kg' => '4.000', 'remaining_fabric_kg' => '0.000', 'remaining_fabric' => '0', 'remaining_fabric_unit' => 'kg', 'waste_kg' => '4.000', 'weight_unit' => 'kg',
        ]);
        $packJob2 = PackingJob::create(['packing_date' => '2026-11-26', 'staff_id' => $staff->id]);
        PackingJobRow::create([
            'packing_job_id' => $packJob2->id, 'lot_id' => $boxerLot->id, 'group_key' => $boxerLot->id.'|Black|32|',
            'color' => 'Black', 'dia' => 32, 'dozens' => '41.667', 'packets' => 83, 'pieces' => 2, 'total_pieces' => 500,
        ]);

        // Lot 3: Still at Knitting/Dyeing (NOT cut yet in Nov) -> must receive 0 shared factory expense
        $preCutLot = Lot::create(['lot_number' => 'KNIT-ONLY-03', 'lot_date' => '2026-11-20', 'product_type' => 'sando', 'current_stage' => 'dyeing']);

        // Shared Nov Expense: 30,000 across (1,000 + 500 = 1,500 pcs) = 20.00/pc
        FactoryExpense::create([
            'category' => 'rent',
            'title' => 'Nov Rent & Power',
            'amount' => '30000.00',
            'expense_date' => '2026-11-01',
            'period_month' => '2026-11',
            'allocation_method' => 'pro_rata_finished_dozens',
        ]);

        // Lot-specific expense of 2,000 only on Boxer Lot
        FactoryExpense::create([
            'category' => 'other',
            'title' => 'Boxer Special Print',
            'amount' => '2000.00',
            'expense_date' => '2026-11-20',
            'period_month' => '2026-11',
            'allocation_method' => 'lot_specific',
            'lot_id' => $boxerLot->id,
        ]);

        // Unallocated expense of 5,000 -> never added to lots
        FactoryExpense::create([
            'category' => 'other',
            'title' => 'Owner Donation',
            'amount' => '5000.00',
            'expense_date' => '2026-11-25',
            'period_month' => '2026-11',
            'allocation_method' => 'unallocated',
        ]);

        $sandoCost = LotCostCalculator::forLot($sandoLot);
        $boxerCost = LotCostCalculator::forLot($boxerLot);
        $preCutCost = LotCostCalculator::forLot($preCutLot);

        $this->assertEquals('20000.00', $sandoCost['components']['overhead']['allocated']);
        $this->assertEquals('20000.00', $sandoCost['components']['overhead']['cost']);

        $this->assertEquals('10000.00', $boxerCost['components']['overhead']['allocated']);
        $this->assertEquals('2000.00', $boxerCost['components']['overhead']['direct']);
        $this->assertEquals('12000.00', $boxerCost['components']['overhead']['cost']);

        $this->assertEquals('0.00', $preCutCost['components']['overhead']['cost']);
    }

    public function test_partial_shipment_excludes_remaining_market_and_knitted_dyed_fabric_and_active_wip(): void
    {
        Setting::putValue('thread_cost_per_dozen', '0');
        Setting::putValue('carrying_cost_per_dozen', '0');
        Setting::putValue('cutting_rates', ['body' => '10.00', 'cutting' => '10.00', 'neck' => '0', 'rib' => '0']);

        $staff = Staff::create(['name' => 'Master B', 'phone' => '+8801700000011', 'role' => 'cutting_man', 'is_active' => true]);
        $color = Color::create(['name' => 'White', 'name_key' => 'white']);

        // Part A: Market Roll Lot with remaining uncut roll weight AND active sewing WIP
        $marketLot = Lot::create([
            'lot_number' => 'MKT-PARTIAL-01',
            'lot_date' => '2026-11-01',
            'product_type' => 'boxer',
            'fabric_source' => 'market_purchase',
            'current_stage' => 'packing',
        ]);
        // 100 kg @ 500/kg = 50,000 gross
        $mRoll = ReturnedRoll::create([
            'lot_id' => $marketLot->id, 'color_id' => $color->id, 'dia' => 32, 'number' => 'MR-1', 'number_key' => 'mr-1',
            'weight' => '100.000', 'unit' => 'kg', 'weight_kg' => '100.000', 'purchase_price_per_kg' => '500.00',
        ]);
        // Cut 50 kg input with 10 kg returned remaining fabric -> 40 kg net consumed (20,000), 60 kg remaining in stock (30,000) -> 20 doz (240 pcs)
        $mCutJob = CuttingJob::create(['cutting_type' => 'cutting', 'cutting_date' => '2026-11-05', 'staff_id' => $staff->id, 'rate_per_dozen' => '10.00']);
        CuttingJobRoll::create([
            'cutting_job_id' => $mCutJob->id, 'roll_id' => $mRoll->id, 'cutting_type' => 'cutting', 'lot_id' => $marketLot->id,
            'color' => 'White', 'dia' => 32, 'roll_weight_kg' => '50.000', 'dozens' => '20.000', 'pieces' => 240,
            'cut_weight_kg' => '38.000', 'cutting_scrap_kg' => '2.000', 'remaining_fabric_kg' => '10.000',
            'remaining_fabric' => '10', 'remaining_fabric_unit' => 'kg', 'waste_kg' => '12.000', 'weight_unit' => 'kg',
        ]);
        // Partial shipment: only 10 doz (120 pcs) packed so far, 0 rejected -> 120 pcs still in active WIP (cohortRatio = 0.50)
        $mPackJob = PackingJob::create(['packing_date' => '2026-11-10', 'staff_id' => $staff->id]);
        PackingJobRow::create([
            'packing_job_id' => $mPackJob->id, 'lot_id' => $marketLot->id, 'group_key' => $marketLot->id.'|White|32|',
            'color' => 'White', 'dia' => 32, 'dozens' => '10.000', 'packets' => 20, 'pieces' => 0, 'total_pieces' => 120,
        ]);

        $mCost = LotCostCalculator::forLot($marketLot);
        // 60 kg uncut market fabric = 30,000.00
        $this->assertEquals('30000.00', $mCost['remaining_fabric_value']);
        // 50% of 20,000 consumed fabric + 50% of (20 doz * 10 = 200) cutting = 10,000 + 100 = 10,100 in completed cost, 10,100 in WIP
        $this->assertEquals('10000.00', $mCost['components']['market_fabric']['cost']);
        $this->assertEquals('100.00', $mCost['components']['cutting']['cost']);
        $this->assertEquals('10100.00', $mCost['wip_value']);
        $this->assertEquals('10100.00', $mCost['total_cost']);
        $this->assertEquals('1010.00', $mCost['cost_per_dozen']);

        // Part B: Internal Knitting + Dyeing lot with remaining knitted grey fabric AND remaining dyed fabric
        $yarn = Yarn::create(['name' => 'Cotton 34s', 'yarn_type' => 'Cotton', 'country_of_origin' => 'IND', 'price_per_kg' => '300.000000', 'price_unit' => 'kg']);
        $knitCo = Company::create(['name' => 'KCo', 'name_key' => 'kco', 'address' => 'Dhaka', 'is_knitting' => true, 'is_active' => true, 'default_knitting_rate_per_kg' => '25.00']);
        $dyeCo = Company::create(['name' => 'DCo', 'name_key' => 'dco', 'address' => 'Dhaka', 'is_dyeing' => true, 'is_active' => true, 'default_dyeing_rate_per_kg' => '60.00']);

        $intLot = Lot::create(['lot_number' => 'INT-PARTIAL-02', 'lot_date' => '2026-11-01', 'product_type' => 'sando', 'current_stage' => 'packing']);
        // Knit 200 kg output (Yarn 200 * 300 = 60,000; Knitting 200 * 25 = 5,000 -> 65,000 gross)
        $kJob = KnittingJob::create(['lot_id' => $intLot->id, 'company_id' => $knitCo->id, 'entry_date' => '2026-11-01', 'input_unit' => 'kg', 'rate_per_kg' => '25.00']);
        $kDia = KnittingDiaRow::create(['knitting_job_id' => $kJob->id, 'dia' => 34, 'input_kg' => '200.000', 'waste_percent' => '0', 'output_fabric_kg' => '200.000', 'sort_order' => 1]);
        KnittingDiaRowYarn::create(['dia_row_id' => $kDia->id, 'yarn_id' => $yarn->id, 'quantity_kg' => '200.000']);

        // Send only 100 kg to Dyeing (100 kg remains in knitting grey stock = 32,500); Dyeing returns 100 kg @ 60 = 6,000 (dyed pool = 38,500)
        $dJob = DyeingJob::create(['lot_id' => $intLot->id, 'company_id' => $dyeCo->id, 'entry_date' => '2026-11-02', 'rate_per_kg' => '60.00']);
        $dBlock = DyeingColorBlock::create(['dyeing_job_id' => $dJob->id, 'color_id' => $color->id, 'sort_order' => 1]);
        $dRow = DyeingRow::create(['color_block_id' => $dBlock->id, 'dia' => 34, 'given_fabric_kg' => '100.000', 'returned_fabric_kg' => '100.000']);
        $iRoll = ReturnedRoll::create(['dyeing_job_id' => $dJob->id, 'dyeing_row_id' => $dRow->id, 'number' => 'IR-1', 'number_key' => 'ir-1', 'weight' => '100.000', 'unit' => 'kg', 'weight_kg' => '100.000']);

        // Cut only 50 kg of the 100 kg dyed roll (50 kg dyed fabric remains in stock = 19,250) -> 25 doz (300 pcs), all 300 pcs packed
        $iCutJob = CuttingJob::create(['cutting_type' => 'body', 'cutting_date' => '2026-11-05', 'staff_id' => $staff->id, 'rate_per_dozen' => '10.00']);
        CuttingJobRoll::create([
            'cutting_job_id' => $iCutJob->id, 'roll_id' => $iRoll->id, 'cutting_type' => 'body', 'lot_id' => $intLot->id,
            'color' => 'White', 'dia' => 34, 'roll_weight_kg' => '50.000', 'dozens' => '25.000', 'pieces' => 300,
            'cut_weight_kg' => '48.000', 'cutting_scrap_kg' => '2.000', 'remaining_fabric_kg' => '0.000',
            'remaining_fabric' => '0', 'remaining_fabric_unit' => 'kg', 'waste_kg' => '2.000', 'weight_unit' => 'kg',
        ]);
        $iPackJob = PackingJob::create(['packing_date' => '2026-11-10', 'staff_id' => $staff->id]);
        PackingJobRow::create([
            'packing_job_id' => $iPackJob->id, 'lot_id' => $intLot->id, 'group_key' => $intLot->id.'|White|34|',
            'color' => 'White', 'dia' => 34, 'dozens' => '25.000', 'packets' => 50, 'pieces' => 0, 'total_pieces' => 300,
        ]);

        $iCost = LotCostCalculator::forLot($intLot);
        // Remaining fabric = 32,500 (knitted grey) + 19,250 (dyed uncut) = 51,750.00
        $this->assertEquals('51750.00', $iCost['remaining_fabric_value']);
        // Consumed = 25% of Yarn (15,000) + 25% of Knitting (1,250) + 50% of Dyeing (3,000) = 19,250 + Cutting (250) = 19,500.00
        $this->assertEquals('15000.00', $iCost['components']['yarn']['cost']);
        $this->assertEquals('1250.00', $iCost['components']['knitting']['cost']);
        $this->assertEquals('3000.00', $iCost['components']['dyeing']['cost']);
        $this->assertEquals('19500.00', $iCost['total_cost']);
    }

    public function test_dispatched_lot_still_excludes_remaining_uncut_fabric_from_cost_per_dozen(): void
    {
        Setting::putValue('thread_cost_per_dozen', '0');
        Setting::putValue('carrying_cost_per_dozen', '0');
        Setting::putValue('cutting_rates', ['body' => '0', 'cutting' => '0', 'neck' => '0', 'rib' => '0']);

        $staff = Staff::create(['name' => 'Master C', 'phone' => '+8801700000012', 'role' => 'cutting_man', 'is_active' => true]);
        $color = Color::create(['name' => 'White', 'name_key' => 'white']);
        $yarn = Yarn::create(['name' => 'Cotton 30s', 'yarn_type' => 'Cotton', 'country_of_origin' => 'IND', 'price_per_kg' => '300.000000', 'price_unit' => 'kg']);
        $knitCo = Company::create(['name' => 'KnitCo', 'name_key' => 'knitco', 'address' => 'Dhaka', 'is_knitting' => true, 'is_active' => true, 'default_knitting_rate_per_kg' => '25.00']);
        $dyeCo = Company::create(['name' => 'DyeCo', 'name_key' => 'dyeco', 'address' => 'Dhaka', 'is_dyeing' => true, 'is_active' => true, 'default_dyeing_rate_per_kg' => '50.00']);

        // Internal lot marked as dispatched even though 80% of dyed fabric remains uncut
        $lot = Lot::create([
            'lot_number' => 'DISPATCHED-REM-01',
            'lot_date' => '2026-11-01',
            'product_type' => 'sando',
            'current_stage' => 'dispatched',
            'is_dispatched' => true,
            'dispatched_at' => now(),
        ]);

        // 200 kg yarn @ 300 = 60,000; 200 kg knitted @ 25 = 5,000; 200 kg dyed @ 50 = 10,000 => 75,000 gross fabric cost
        $kJob = KnittingJob::create(['lot_id' => $lot->id, 'company_id' => $knitCo->id, 'entry_date' => '2026-11-01', 'input_unit' => 'kg', 'rate_per_kg' => '25.00']);
        $kDia = KnittingDiaRow::create(['knitting_job_id' => $kJob->id, 'dia' => 34, 'input_kg' => '200.000', 'waste_percent' => '0', 'output_fabric_kg' => '200.000', 'sort_order' => 1]);
        KnittingDiaRowYarn::create(['dia_row_id' => $kDia->id, 'yarn_id' => $yarn->id, 'quantity_kg' => '200.000']);

        $dJob = DyeingJob::create(['lot_id' => $lot->id, 'company_id' => $dyeCo->id, 'entry_date' => '2026-11-02', 'rate_per_kg' => '50.00']);
        $dBlock = DyeingColorBlock::create(['dyeing_job_id' => $dJob->id, 'color_id' => $color->id, 'sort_order' => 1]);
        $dRow = DyeingRow::create(['color_block_id' => $dBlock->id, 'dia' => 34, 'given_fabric_kg' => '200.000', 'returned_fabric_kg' => '200.000']);
        $roll = ReturnedRoll::create(['dyeing_job_id' => $dJob->id, 'dyeing_row_id' => $dRow->id, 'number' => 'DR-1', 'number_key' => 'dr-1', 'weight' => '200.000', 'unit' => 'kg', 'weight_kg' => '200.000']);

        // Only 40 kg net cut (200 kg roll - 160 kg remaining fabric) -> 20% of fabric used, 80% remaining
        $cutJob = CuttingJob::create(['cutting_type' => 'body', 'cutting_date' => '2026-11-05', 'staff_id' => $staff->id, 'rate_per_dozen' => '0']);
        CuttingJobRoll::create([
            'cutting_job_id' => $cutJob->id, 'roll_id' => $roll->id, 'cutting_type' => 'body', 'lot_id' => $lot->id,
            'color' => 'White', 'dia' => 34, 'roll_weight_kg' => '200.000', 'dozens' => '20.000', 'pieces' => 240,
            'cut_weight_kg' => '38.000', 'cutting_scrap_kg' => '2.000', 'remaining_fabric_kg' => '160.000',
            'remaining_fabric' => '160', 'remaining_fabric_unit' => 'kg', 'waste_kg' => '2.000', 'weight_unit' => 'kg',
        ]);

        // 20 dozen (240 pcs) packed
        $packJob = PackingJob::create(['packing_date' => '2026-11-10', 'staff_id' => $staff->id]);
        PackingJobRow::create([
            'packing_job_id' => $packJob->id, 'lot_id' => $lot->id, 'group_key' => $lot->id.'|White|34|',
            'color' => 'White', 'dia' => 34, 'dozens' => '20.000', 'packets' => 40, 'pieces' => 0, 'total_pieces' => 240,
        ]);

        $cost = LotCostCalculator::forLot($lot);

        // 20% of 75,000 = 15,000 consumed; 80% = 60,000 remaining uncut fabric
        $this->assertEquals('60000.00', $cost['remaining_fabric_value']);
        $this->assertEquals('12000.00', $cost['components']['yarn']['cost']);
        $this->assertEquals('1000.00', $cost['components']['knitting']['cost']);
        $this->assertEquals('2000.00', $cost['components']['dyeing']['cost']);
        $this->assertEquals('15000.00', $cost['total_cost']);
        $this->assertEquals('750.00', $cost['cost_per_dozen']);

        // Market roll lot marked as dispatched with remaining uncut fabric
        $marketLot = Lot::create([
            'lot_number' => 'MKT-DISPATCHED-01',
            'lot_date' => '2026-11-01',
            'product_type' => 'boxer',
            'fabric_source' => 'market_purchase',
            'current_stage' => 'dispatched',
            'is_dispatched' => true,
            'dispatched_at' => now(),
        ]);
        $mRoll = ReturnedRoll::create([
            'lot_id' => $marketLot->id, 'color_id' => $color->id, 'dia' => 32, 'number' => 'MDR-1', 'number_key' => 'mdr-1',
            'weight' => '100.000', 'unit' => 'kg', 'weight_kg' => '100.000', 'purchase_price_per_kg' => '500.00',
        ]);
        $mCutJob = CuttingJob::create(['cutting_type' => 'cutting', 'cutting_date' => '2026-11-05', 'staff_id' => $staff->id, 'rate_per_dozen' => '0']);
        CuttingJobRoll::create([
            'cutting_job_id' => $mCutJob->id, 'roll_id' => $mRoll->id, 'cutting_type' => 'cutting', 'lot_id' => $marketLot->id,
            'color' => 'White', 'dia' => 32, 'roll_weight_kg' => '100.000', 'dozens' => '10.000', 'pieces' => 120,
            'cut_weight_kg' => '19.000', 'cutting_scrap_kg' => '1.000', 'remaining_fabric_kg' => '80.000',
            'remaining_fabric' => '80', 'remaining_fabric_unit' => 'kg', 'waste_kg' => '1.000', 'weight_unit' => 'kg',
        ]);
        $mPackJob = PackingJob::create(['packing_date' => '2026-11-10', 'staff_id' => $staff->id]);
        PackingJobRow::create([
            'packing_job_id' => $mPackJob->id, 'lot_id' => $marketLot->id, 'group_key' => $marketLot->id.'|White|32|',
            'color' => 'White', 'dia' => 32, 'dozens' => '10.000', 'packets' => 20, 'pieces' => 0, 'total_pieces' => 120,
        ]);

        $mCost = LotCostCalculator::forLot($marketLot);
        $this->assertEquals('40000.00', $mCost['remaining_fabric_value']);
        $this->assertEquals('10000.00', $mCost['components']['market_fabric']['cost']);
        $this->assertEquals('1000.00', $mCost['cost_per_dozen']);
    }

    public function test_additional_costs_and_per_step_rates_across_all_production_stages(): void
    {
        Setting::putValue('thread_cost_per_dozen', '0');
        Setting::putValue('carrying_cost_per_dozen', '0');
        Setting::putValue('cutting_rates', ['body' => '0', 'cutting' => '0', 'neck' => '0', 'rib' => '0']);
        Setting::putValue('sewing_rates', [
            'fold' => '0', 'lock' => '0', 'down' => '0', 'neck_join' => '0',
            'neck_finishing' => '0', 'qc_phase_1' => '0', 'iron' => '0', 'qc_phase_2' => '0',
        ]);

        // 1. Create Yarn via HTTP with carrying + labour + broker additional costs (200 kg purchased, 2,000 additional => 10/kg extra)
        $response = $this->post(route('yarns.store'), [
            'movement_date' => '2026-11-01',
            'name' => 'Combed 30s',
            'yarn_type' => 'Cotton',
            'country_of_origin' => 'India',
            'price_per_kg' => '300.000000',
            'price_unit' => 'kg',
            'initial_kg' => '200.000',
            'additional_costs' => [
                ['label' => 'Carrying Cost', 'amount' => '1000.00'],
                ['label' => 'Labour Cost', 'amount' => '400.00'],
                ['label' => 'Broker Cost', 'amount' => '600.00'],
            ],
        ]);
        $response->assertRedirect();

        $yarn = Yarn::where('name', 'Combed 30s')->firstOrFail();
        $this->assertCount(3, $yarn->additional_costs);

        $knitCo = Company::create(['name' => 'KnitCo2', 'name_key' => 'knitco2', 'address' => 'Dhaka', 'is_knitting' => true, 'is_active' => true, 'default_knitting_rate_per_kg' => '25.00']);
        $dyeCo = Company::create(['name' => 'DyeCo2', 'name_key' => 'dyeco2', 'address' => 'Dhaka', 'is_dyeing' => true, 'is_active' => true, 'default_dyeing_rate_per_kg' => '50.00']);
        $staff = Staff::create(['name' => 'Master E', 'phone' => '+8801700000013', 'role' => 'cutting_man', 'is_active' => true]);
        $color = Color::create(['name' => 'Blue', 'name_key' => 'blue']);

        $lot = Lot::create(['lot_number' => 'LOT-ADD-001', 'lot_date' => '2026-11-01', 'product_type' => 'sando', 'current_stage' => 'packing']);

        // 2. Knitting uses 100 kg (50% of yarn => 1,000.00 prorated yarn additional cost) + 500 knitting additional cost
        $kJob = KnittingJob::create([
            'lot_id' => $lot->id, 'company_id' => $knitCo->id, 'entry_date' => '2026-11-01',
            'input_unit' => 'kg', 'rate_per_kg' => '25.00',
            'additional_costs' => [
                ['label' => 'Carrying Cost', 'amount' => '300.00'],
                ['label' => 'Labour Cost', 'amount' => '200.00'],
            ],
        ]);
        $kDia = KnittingDiaRow::create(['knitting_job_id' => $kJob->id, 'dia' => 34, 'input_kg' => '100.000', 'waste_percent' => '0', 'output_fabric_kg' => '100.000', 'sort_order' => 1]);
        KnittingDiaRowYarn::create(['dia_row_id' => $kDia->id, 'yarn_id' => $yarn->id, 'quantity_kg' => '100.000']);

        // 3. Dyeing: 100 kg @ 50 = 5,000 + 400 dyeing additional cost
        $dJob = DyeingJob::create([
            'lot_id' => $lot->id, 'company_id' => $dyeCo->id, 'entry_date' => '2026-11-02', 'rate_per_kg' => '50.00',
            'additional_costs' => [
                ['label' => 'Carrying Cost', 'amount' => '250.00'],
                ['label' => 'Labour Cost', 'amount' => '150.00'],
            ],
        ]);
        $dBlock = DyeingColorBlock::create(['dyeing_job_id' => $dJob->id, 'color_id' => $color->id, 'sort_order' => 1]);
        $dRow = DyeingRow::create(['color_block_id' => $dBlock->id, 'dia' => 34, 'given_fabric_kg' => '100.000', 'returned_fabric_kg' => '100.000']);
        $roll = ReturnedRoll::create(['dyeing_job_id' => $dJob->id, 'dyeing_row_id' => $dRow->id, 'number' => 'AR-1', 'number_key' => 'ar-1', 'weight' => '100.000', 'unit' => 'kg', 'weight_kg' => '100.000']);

        // 4. Cutting: 50 doz with step rate 20/doz entered directly on the job (= 1,000) + 300 additional cost
        $cutJob = CuttingJob::create([
            'cutting_type' => 'body', 'cutting_date' => '2026-11-05', 'staff_id' => $staff->id,
            'rate_per_dozen' => '20.00',
            'additional_costs' => [['label' => 'Carrying Cost', 'amount' => '300.00']],
        ]);
        $cutRoll = CuttingJobRoll::create([
            'cutting_job_id' => $cutJob->id, 'roll_id' => $roll->id, 'cutting_type' => 'body', 'lot_id' => $lot->id,
            'color' => 'Blue', 'dia' => 34, 'roll_weight_kg' => '100.000', 'dozens' => '50.000', 'pieces' => 600,
            'cut_weight_kg' => '95.000', 'cutting_scrap_kg' => '5.000', 'remaining_fabric_kg' => '0.000',
            'remaining_fabric' => '0', 'remaining_fabric_unit' => 'kg', 'waste_kg' => '5.000', 'weight_unit' => 'kg',
        ]);

        // 5. Sewing & Iron: Fold job (12/doz = 600 + 100 add) and Iron job (8/doz = 400 + 150 add)
        $foldJob = SewingJob::create([
            'sewing_date' => '2026-11-07', 'staff_id' => $staff->id, 'current_step' => 'fold',
            'rate_per_dozen' => '12.00',
            'additional_costs' => [['label' => 'Labour Cost', 'amount' => '100.00']],
        ]);
        SewingJobRow::create([
            'sewing_job_id' => $foldJob->id, 'source_body_row_id' => $cutRoll->id, 'lot_id' => $lot->id,
            'group_key' => $lot->id.':Blue:34', 'color' => 'Blue', 'dia' => 34, 'fold_dozens' => '50.000',
        ]);

        $ironJob = SewingJob::create([
            'sewing_date' => '2026-11-08', 'staff_id' => $staff->id, 'current_step' => 'iron',
            'rate_per_dozen' => '8.00',
            'additional_costs' => [['label' => 'Steam / Helper', 'amount' => '150.00']],
        ]);
        SewingJobRow::create([
            'sewing_job_id' => $ironJob->id, 'source_body_row_id' => $cutRoll->id, 'lot_id' => $lot->id,
            'group_key' => $lot->id.':Blue:34', 'color' => 'Blue', 'dia' => 34, 'iron_dozens' => '50.000',
        ]);

        // 6. Packing: 50 doz with packing labor rate 10/doz (= 500) + 200 additional cost
        $packJob = PackingJob::create([
            'packing_date' => '2026-11-10', 'staff_id' => $staff->id,
            'rate_per_dozen' => '10.00',
            'additional_costs' => [['label' => 'Carton / Carrying', 'amount' => '200.00']],
        ]);
        PackingJobRow::create([
            'packing_job_id' => $packJob->id, 'lot_id' => $lot->id, 'group_key' => $lot->id.':Blue:34',
            'color' => 'Blue', 'dia' => 34, 'dozens' => '50.000', 'packets' => 100, 'pieces' => 0, 'total_pieces' => 600,
        ]);

        $cost = LotCostCalculator::forLot($lot);

        // Yarn: 30,000 + 1,000 (50% of 2,000) = 31,000.00
        $this->assertEquals('31000.00', $cost['components']['yarn']['cost']);
        // Knitting: 2,500 + 500 = 3,000.00
        $this->assertEquals('3000.00', $cost['components']['knitting']['cost']);
        // Dyeing: 5,000 + 400 = 5,400.00
        $this->assertEquals('5400.00', $cost['components']['dyeing']['cost']);
        // Cutting: 1,000 + 300 = 1,300.00
        $this->assertEquals('1300.00', $cost['components']['cutting']['cost']);
        // Sewing: (600 + 400) + (100 + 150) = 1,250.00
        $this->assertEquals('1250.00', $cost['components']['sewing']['cost']);
        // Packing: 0 materials + 500 labor + 200 additional = 700.00
        $this->assertEquals('500.00', $cost['components']['packing']['labor_cost']);
        $this->assertEquals('200.00', $cost['components']['packing']['additional_cost']);
        $this->assertEquals('700.00', $cost['components']['packing']['cost']);
        // Total: 31,000 + 3,000 + 5,400 + 1,300 + 1,250 + 700 = 42,650.00 => 853.00/doz
        $this->assertEquals('42650.00', $cost['total_cost']);
        $this->assertEquals('853.00', $cost['cost_per_dozen']);

        // Cost sheet renders additional cost items cleanly
        $this->get(route('lots.cost-sheet', $lot))
            ->assertOk()
            ->assertSee('Broker Cost')
            ->assertSee('Packing Labor')
            ->assertSee('Carton / Carrying');
    }

    public function test_shared_monthly_overhead_only_applies_to_packing_months_not_cutting_months(): void
    {
        Setting::putValue('thread_cost_per_dozen', '0');
        Setting::putValue('carrying_cost_per_dozen', '0');
        Setting::putValue('cutting_rates', ['body' => '0', 'cutting' => '0', 'neck' => '0', 'rib' => '0']);

        $staff = Staff::create(['name' => 'Master F', 'phone' => '+8801700000014', 'role' => 'cutting_man', 'is_active' => true]);
        $color = Color::create(['name' => 'White', 'name_key' => 'white']);

        $lot = Lot::create(['lot_number' => 'LOT-CROSS-MONTH-01', 'lot_date' => '2026-10-25', 'product_type' => 'sando', 'current_stage' => 'packing']);
        $roll = ReturnedRoll::create(['lot_id' => $lot->id, 'color_id' => $color->id, 'dia' => 34, 'number' => 'CM-1', 'number_key' => 'cm-1', 'weight' => '100', 'unit' => 'kg', 'weight_kg' => '100']);

        // Cut in October 2026
        $cutJob = CuttingJob::create(['cutting_type' => 'body', 'cutting_date' => '2026-10-29', 'staff_id' => $staff->id, 'rate_per_dozen' => '0']);
        CuttingJobRoll::create([
            'cutting_job_id' => $cutJob->id, 'roll_id' => $roll->id, 'cutting_type' => 'body', 'lot_id' => $lot->id,
            'color' => 'White', 'dia' => 34, 'roll_weight_kg' => '100.000', 'dozens' => '72.000', 'pieces' => 864,
            'cut_weight_kg' => '95.000', 'cutting_scrap_kg' => '5.000', 'remaining_fabric_kg' => '0.000',
            'remaining_fabric' => '0', 'remaining_fabric_unit' => 'kg', 'waste_kg' => '5.000', 'weight_unit' => 'kg',
        ]);

        // Packed in November 2026
        $packJob = PackingJob::create(['packing_date' => '2026-11-03', 'staff_id' => $staff->id]);
        PackingJobRow::create([
            'packing_job_id' => $packJob->id, 'lot_id' => $lot->id, 'group_key' => $lot->id.'|White|34|',
            'color' => 'White', 'dia' => 34, 'dozens' => '71.000', 'packets' => 142, 'pieces' => 0, 'total_pieces' => 852,
        ]);

        // Both October and November have 20,000 factory rent
        FactoryExpense::create([
            'category' => 'rent', 'title' => 'October Rent', 'amount' => '20000.00',
            'expense_date' => '2026-10-01', 'period_month' => '2026-10', 'allocation_method' => 'pro_rata_finished_dozens',
        ]);
        FactoryExpense::create([
            'category' => 'rent', 'title' => 'November Rent', 'amount' => '20000.00',
            'expense_date' => '2026-11-01', 'period_month' => '2026-11', 'allocation_method' => 'pro_rata_finished_dozens',
        ]);

        $cost = LotCostCalculator::forLot($lot);

        // Must ONLY charge November rent (20,000), NOT October + November (40,000)
        $this->assertEquals('20000.00', $cost['components']['overhead']['allocated']);
        $this->assertEquals('2026-11', $cost['components']['overhead']['period_month']);
        $this->assertCount(1, $cost['components']['overhead']['details']);
        $this->assertSame('2026-11', $cost['components']['overhead']['details'][0]['month']);
    }
}
