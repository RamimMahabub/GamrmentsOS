<?php

namespace Tests\Feature;

use App\Models\Color;
use App\Models\Company;
use App\Models\CuttingJobRoll;
use App\Models\Lot;
use App\Models\ReturnedRoll;
use App\Models\SewingJob;
use App\Models\SewingJobRow;
use App\Models\Staff;
use App\Models\User;
use App\Modules\Yarn\YarnService;
use App\Support\CuttingService;
use App\Support\LotCostCalculator;
use App\Support\PackingService;
use App\Support\SewingService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnderpantsWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Color $color;

    protected Staff $staff;

    protected Company $company;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->user = User::first() ?? User::factory()->create();
        $this->color = Color::firstOrCreate(['name' => 'Black']);
        $this->staff = Staff::firstOrCreate([
            'name' => 'Test Staff',
        ], [
            'phone' => '01700000000',
            'role' => 'cutter',
            'is_active' => true,
        ]);
        $this->company = Company::first() ?? Company::create([
            'name' => 'Test Partner',
            'name_key' => 'test-partner',
            'company_type' => 'knitting',
        ]);
    }

    public function test_can_render_market_roll_lot_creation_page(): void
    {
        $response = $this->actingAs($this->user)->get(route('fabric.market-lot.create'));

        $response->assertOk()
            ->assertSee('New Lot from Market Rolls')
            ->assertSee('Sando (Undershirt)')
            ->assertSee('Boxer')
            ->assertSee('Underwear')
            ->assertSee('Fabric Supplier / Market Source');
    }

    public function test_can_create_underpants_lot_from_market_rolls(): void
    {
        $response = $this->actingAs($this->user)->post(route('fabric.market-lot.store'), [
            'product_type' => 'boxer',
            'lot_date' => now()->toDateString(),
            'supplier_name' => 'Alam Ready Fabrics Ltd',
            'default_purchase_price_per_kg' => '420.50',
            'has_rib' => '1',
            'rolls' => [
                [
                    'number' => 'R-01',
                    'color' => 'Black',
                    'dia' => 32,
                    'weight' => '25.500',
                    'unit' => 'kg',
                    'purchase_price_per_kg' => '420.50',
                ],
                [
                    'number' => 'R-02',
                    'color' => 'Black',
                    'dia' => 34,
                    'weight' => '24.500',
                    'unit' => 'kg',
                    'purchase_price_per_kg' => '420.50',
                ],
            ],
        ]);

        $lot = Lot::where('product_type', 'boxer')->latest('id')->firstOrFail();
        $response->assertRedirect(route('fabric.show', $lot));

        $this->assertEquals('market_purchase', $lot->fabric_source);
        $this->assertTrue((bool) $lot->has_rib);
        $this->assertEquals('cutting', $lot->current_stage);
        $this->assertCount(2, $lot->returnedRolls);

        $roll1 = $lot->returnedRolls->first();
        $this->assertEquals('25.500', $roll1->weight_kg);
        $this->assertEquals('Alam Ready Fabrics Ltd', $roll1->supplier_name);
        $this->assertEquals('420.50', $roll1->purchase_price_per_kg);
        $this->assertTrue((bool) $roll1->is_available);
    }

    public function test_can_create_underpants_lot_from_dyeing_style_blocks(): void
    {
        $response = $this->actingAs($this->user)->post(route('fabric.market-lot.store'), [
            'product_type' => 'underwear',
            'lot_date' => now()->toDateString(),
            'supplier_name' => 'City Fabric Market',
            'default_purchase_price_per_kg' => '450.00',
            'has_rib' => '0',
            'blocks' => [
                [
                    'color' => 'Navy',
                    'rows' => [
                        [
                            'dia' => 32,
                            'rolls' => [
                                ['number' => '32NVY-01', 'weight' => '20.000', 'unit' => 'kg', 'purchase_price_per_kg' => '450.00'],
                                ['number' => '32NVY-02', 'weight' => '21.500', 'unit' => 'kg', 'purchase_price_per_kg' => ''],
                            ],
                        ],
                        [
                            'dia' => 34,
                            'rolls' => [
                                ['number' => '34NVY-01', 'weight' => '22.000', 'unit' => 'kg', 'purchase_price_per_kg' => '460.00'],
                            ],
                        ],
                    ],
                ],
                [
                    'color' => 'White',
                    'rows' => [
                        [
                            'dia' => 32,
                            'rolls' => [
                                ['number' => '32WHT-01', 'weight' => '19.500', 'unit' => 'kg', 'purchase_price_per_kg' => ''],
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $lot = Lot::where('product_type', 'underwear')->latest('id')->firstOrFail();
        $response->assertRedirect(route('fabric.show', $lot));

        $this->assertEquals('market_purchase', $lot->fabric_source);
        $this->assertCount(4, $lot->returnedRolls);
        $this->assertEquals(
            ['32NVY-01', '32NVY-02', '34NVY-01', '32WHT-01'],
            $lot->returnedRolls->pluck('number')->all()
        );

        $roll2 = $lot->returnedRolls->firstWhere('number', '32NVY-02');
        $this->assertEquals('450.00', $roll2->purchase_price_per_kg); // Inherited default price
        $roll3 = $lot->returnedRolls->firstWhere('number', '34NVY-01');
        $this->assertEquals('460.00', $roll3->purchase_price_per_kg); // Explicit price
    }

    public function test_underpants_rolls_appear_in_fabric_inventory(): void
    {
        $lot = Lot::create([
            'lot_number' => 'BX-121126',
            'product_type' => 'boxer',
            'fabric_source' => 'market_purchase',
            'lot_date' => now()->toDateString(),
            'current_stage' => 'cutting',
        ]);

        ReturnedRoll::create([
            'lot_id' => $lot->id,
            'number' => '1',
            'number_key' => '1',
            'weight' => '30.000',
            'unit' => 'kg',
            'color_id' => $this->color->id,
            'dia' => 32,
            'weight_kg' => '30.000',
            'supplier_name' => 'Market Vendor',
            'purchase_price_per_kg' => '450.00',
            'is_available' => true,
        ]);

        $response = $this->actingAs($this->user)->get(route('fabric.index'));
        $response->assertOk()
            ->assertSee('BX-121126')
            ->assertSee('Boxer')
            ->assertSee('Cut (Boxer)');

        $showResponse = $this->actingAs($this->user)->get(route('fabric.show', $lot));
        $showResponse->assertOk()
            ->assertSee('BX-121126')
            ->assertSee('Itemized Rolls');
    }

    public function test_underpants_cutting_and_sewing_workflow(): void
    {
        $lot = Lot::create([
            'lot_number' => 'UW-121126',
            'product_type' => 'underwear',
            'fabric_source' => 'market_purchase',
            'lot_date' => now()->toDateString(),
            'current_stage' => 'cutting',
        ]);

        $roll = ReturnedRoll::create([
            'lot_id' => $lot->id,
            'number' => '1',
            'number_key' => '1',
            'weight' => '20.000',
            'unit' => 'kg',
            'color_id' => $this->color->id,
            'dia' => 32,
            'weight_kg' => '20.000',
            'supplier_name' => 'Market Vendor',
            'purchase_price_per_kg' => '450.00',
            'is_available' => true,
        ]);

        // 1. Cut the roll using underpants cutting ('cutting' type) via controller
        $cuttingResponse = $this->actingAs($this->user)->post(route('cutting.cutting.store'), [
            'cutting_date' => now()->toDateString(),
            'staff_id' => $this->staff->id,
            'rate_per_dozen' => '25.00',
            'rows' => [
                [
                    'roll_id' => $roll->id,
                    'dozens' => '10',
                    'weight_per_dozen' => '1.8',
                    'weight_unit' => 'kg',
                    'remaining_fabric' => '1',
                    'cutting_scrap' => '1',
                ],
            ],
        ]);
        $cuttingResponse->assertSessionHasNoErrors();

        $this->assertEquals('cutting', $lot->fresh()->current_stage);
        $this->assertDatabaseHas('cutting_job_rolls', [
            'roll_id' => $roll->id,
            'lot_id' => $lot->id,
            'cutting_type' => 'cutting',
        ]);

        // 2. Perform underpants sewing sub-step 1: ol_crotch (Crotch Overlock)
        $groupKey = "{$lot->id}:{$this->color->name}:32:".CuttingJobRoll::where('lot_id', $lot->id)->where('cutting_type', 'cutting')->value('batch_number');
        $sewingService = app(SewingService::class);

        $sewingJob1 = $sewingService->save([
            'sewing_date' => now()->toDateString(),
            'staff_id' => $this->staff->id,
            'current_step' => 'ol_crotch',
            'rate_per_dozen' => '15.00',
            'rows' => [
                [
                    'group_key' => $groupKey,
                    'ol_crotch_dozens' => 10,
                    'ol_crotch_pieces' => 0,
                    'dozens' => 10,
                    'pieces' => 0,
                ],
            ],
        ]);

        $this->assertEquals('ol_crotch', $sewingJob1->current_step);
        $this->assertCount(1, $sewingJob1->rows);
        $this->assertEquals(120, $sewingJob1->rows->first()->stage_data['total_pieces']);

        // 3. Perform underpants sewing sub-step 2: ol_side (Side Overlock)
        $sewingJob2 = $sewingService->save([
            'sewing_date' => now()->toDateString(),
            'staff_id' => $this->staff->id,
            'current_step' => 'ol_side',
            'rate_per_dozen' => '15.00',
            'rows' => [
                [
                    'group_key' => $groupKey,
                    'ol_side_dozens' => 10,
                    'ol_side_pieces' => 0,
                    'dozens' => 10,
                    'pieces' => 0,
                ],
            ],
        ]);
        $this->assertEquals('ol_side', $sewingJob2->current_step);

        // 4. Perform underpants sewing sub-step 3: lk_front
        $sewingJob3 = $sewingService->save([
            'sewing_date' => now()->toDateString(),
            'staff_id' => $this->staff->id,
            'current_step' => 'lk_front',
            'rate_per_dozen' => '12.00',
            'rows' => [
                [
                    'group_key' => $groupKey,
                    'lk_front_dozens' => 10,
                    'lk_front_pieces' => 0,
                    'dozens' => 10,
                    'pieces' => 0,
                ],
            ],
        ]);
        $this->assertEquals('lk_front', $sewingJob3->current_step);

        // 5. Perform underpants sewing sub-step 4: lk_hem
        $sewingJob4 = $sewingService->save([
            'sewing_date' => now()->toDateString(),
            'staff_id' => $this->staff->id,
            'current_step' => 'lk_hem',
            'rate_per_dozen' => '12.00',
            'rows' => [
                [
                    'group_key' => $groupKey,
                    'lk_hem_dozens' => 10,
                    'lk_hem_pieces' => 0,
                    'dozens' => 10,
                    'pieces' => 0,
                ],
            ],
        ]);
        $this->assertEquals('lk_hem', $sewingJob4->current_step);

        // 6. Perform underpants sewing sub-step 5: el_waist (Waist Elastic Join)
        $sewingJob5 = $sewingService->save([
            'sewing_date' => now()->toDateString(),
            'staff_id' => $this->staff->id,
            'current_step' => 'el_waist',
            'rate_per_dozen' => '18.00',
            'rows' => [
                [
                    'group_key' => $groupKey,
                    'el_waist_dozens' => 10,
                    'el_waist_pieces' => 0,
                    'dozens' => 10,
                    'pieces' => 0,
                ],
            ],
        ]);
        $this->assertEquals('el_waist', $sewingJob5->current_step);

        // 7. Perform QC Phase 1 (118 passed, 2 rejected)
        $sewingQc1 = $sewingService->save([
            'sewing_date' => now()->toDateString(),
            'staff_id' => $this->staff->id,
            'current_step' => 'qc_phase_1',
            'rate_per_dozen' => '8.00',
            'rows' => [
                [
                    'group_key' => $groupKey,
                    'qc_phase_1_dozens' => 9,
                    'qc_phase_1_pieces' => 10, // 9 * 12 + 10 = 118
                    'qc_phase_1_altered_pieces' => 0,
                    'qc_phase_1_rejected_pieces' => 2,
                ],
            ],
        ]);
        $this->assertEquals('qc_phase_1', $sewingQc1->current_step);

        // 8. Perform Iron (118 pieces)
        $sewingIron = $sewingService->save([
            'sewing_date' => now()->toDateString(),
            'staff_id' => $this->staff->id,
            'current_step' => 'iron',
            'rate_per_dozen' => '6.00',
            'rows' => [
                [
                    'group_key' => $groupKey,
                    'iron_dozens' => 9,
                    'iron_pieces' => 10, // 118
                ],
            ],
        ]);
        $this->assertEquals('iron', $sewingIron->current_step);

        // 9. Perform QC Phase 2 (118 passed)
        $sewingQc2 = $sewingService->save([
            'sewing_date' => now()->toDateString(),
            'staff_id' => $this->staff->id,
            'current_step' => 'qc_phase_2',
            'rate_per_dozen' => '8.00',
            'rows' => [
                [
                    'group_key' => $groupKey,
                    'qc_phase_2_dozens' => 9,
                    'qc_phase_2_pieces' => 10,
                    'qc_phase_2_altered_pieces' => 0,
                    'qc_phase_2_rejected_pieces' => 0,
                ],
            ],
        ]);
        $this->assertEquals('qc_phase_2', $sewingQc2->current_step);

        // 10. Packing Service available batches check
        $packingService = app(PackingService::class);
        $availableBatches = $packingService->getAvailableBatches();
        $this->assertTrue($availableBatches->contains('group_key', $groupKey));
        $batch = $availableBatches->firstWhere('group_key', $groupKey);
        $this->assertEquals(118, $batch['total_pieces']);

        // 11. Cost Calculation check
        $cost = LotCostCalculator::forLot($lot);
        $this->assertArrayHasKey('market_fabric', $cost['components']);
        // 20 kg * 450 = 9000 gross; 1 kg remaining fabric returned to stock (450), so 19 kg net consumed = 8550.00
        $this->assertEquals('9000.00', $cost['components']['market_fabric']['gross_cost']);
        $this->assertEquals('8550.00', $cost['components']['market_fabric']['cost']);
        $this->assertEquals('450.00', $cost['remaining_fabric_value']);
        $this->assertArrayHasKey('cutting', $cost['components']);
        $this->assertArrayHasKey('sewing', $cost['components']);
        $this->assertGreaterThan(0, (float) $cost['total_cost']);
        $this->assertNotEmpty($cost['color_dia_breakdown']);
        $this->assertEquals('Black', $cost['color_dia_breakdown'][0]['color']);
        $this->assertEquals(32, $cost['color_dia_breakdown'][0]['dia']);

        // 12. Check lots.show and lots.cost-sheet views render cleanly
        $showResponse = $this->actingAs($this->user)->get(route('lots.show', $lot));
        $showResponse->assertOk()
            ->assertSee('Market Ready Rolls')
            ->assertSee('Cost Per Finished Dozen')
            ->assertSee('View Full Cost Sheet')
            ->assertSee('Underpants cutting step');

        $costSheetResponse = $this->actingAs($this->user)->get(route('lots.cost-sheet', $lot));
        $costSheetResponse->assertOk()
            ->assertSee('Market Fabric · Ready Rolls')
            ->assertSee('Color &amp; DIA Yield &middot; Cost Matrix', false);
    }

    public function test_underpants_rib_cutting_is_strictly_separated_from_sando_rib_cutting(): void
    {
        // 1. Create Sando Lot with rib roll
        $sandoLot = Lot::create([
            'lot_number' => 'SU-RIB-TEST',
            'lot_date' => now()->toDateString(),
            'current_stage' => 'cutting',
            'product_type' => 'sando',
            'fabric_source' => 'market_purchase',
        ]);
        $sandoRoll = ReturnedRoll::create([
            'lot_id' => $sandoLot->id,
            'color_id' => $this->color->id,
            'dia' => 32,
            'number' => 'SANDO-RIB-01',
            'number_key' => 'sando-rib-01',
            'weight' => '15.000',
            'unit' => 'kg',
            'weight_kg' => '15.000',
            'is_available' => true,
        ]);

        // 2. Create Underpants Lot with rib roll
        $underpantsLot = Lot::create([
            'lot_number' => 'UW-RIB-TEST',
            'lot_date' => now()->toDateString(),
            'current_stage' => 'cutting',
            'product_type' => 'underwear',
            'fabric_source' => 'market_purchase',
            'has_rib' => true,
        ]);
        $underpantsRoll = ReturnedRoll::create([
            'lot_id' => $underpantsLot->id,
            'color_id' => $this->color->id,
            'dia' => 34,
            'number' => 'UNDER-RIB-01',
            'number_key' => 'under-rib-01',
            'weight' => '12.000',
            'unit' => 'kg',
            'weight_kg' => '12.000',
            'is_available' => true,
        ]);
        $underpantsRoll2 = ReturnedRoll::create([
            'lot_id' => $underpantsLot->id,
            'color_id' => $this->color->id,
            'dia' => 34,
            'number' => 'UNDER-RIB-02',
            'number_key' => 'under-rib-02',
            'weight' => '10.000',
            'unit' => 'kg',
            'weight_kg' => '10.000',
            'is_available' => true,
        ]);

        // 3. Cut Sando Rib
        $cuttingService = app(CuttingService::class);
        $sandoRibJob = $cuttingService->save([
            'cutting_date' => now()->toDateString(),
            'staff_id' => $this->staff->id,
            'rows' => [
                [
                    'roll_id' => $sandoRoll->id,
                    'roll_weight_kg' => '15.000',
                    'dozens' => '10.000',
                    'weight_per_dozen' => '1.500000',
                    'weight_unit' => 'kg',
                ],
            ],
        ], 'rib');

        // 4. Cut Underpants Rib
        $underpantsRibJob = $cuttingService->save([
            'cutting_date' => now()->toDateString(),
            'staff_id' => $this->staff->id,
            'rows' => [
                [
                    'roll_id' => $underpantsRoll->id,
                    'roll_weight_kg' => '12.000',
                    'dozens' => '8.000',
                    'weight_per_dozen' => '1.500000',
                    'weight_unit' => 'kg',
                ],
            ],
        ], 'rib');

        // 5. Test Rib index with product=underpants
        $underResponse = $this->actingAs($this->user)->get(route('cutting.rib.index', ['product' => 'underpants']));
        $underResponse->assertOk()
            ->assertSee('Underpants Rib Cutting')
            ->assertSee('UW-RIB-TEST')
            ->assertDontSee('SU-RIB-TEST');

        // 6. Test Rib index with product=sando (or default)
        $sandoResponse = $this->actingAs($this->user)->get(route('cutting.rib.index', ['product' => 'sando']));
        $sandoResponse->assertOk()
            ->assertSee('Sando Rib Cutting')
            ->assertSee('SU-RIB-TEST')
            ->assertDontSee('UW-RIB-TEST');

        // 7. Test Rib create form with product=underpants
        $underForm = $this->actingAs($this->user)->get(route('cutting.rib.create', ['product' => 'underpants']));
        $underForm->assertOk()
            ->assertSee('Underpants Rib Cutting')
            ->assertViewHas('form', fn (array $form): bool => $form['available']->contains('number', 'UNDER-RIB-02') && ! $form['available']->contains('number', 'SANDO-RIB-01'));
    }

    public function test_underpants_mode_is_preserved_across_cutting_and_sewing_stages(): void
    {
        $lot = Lot::create([
            'lot_number' => 'UW-MODE-01',
            'lot_date' => '2026-11-12',
            'product_type' => 'boxer',
            'current_stage' => 'cutting',
            'total_weight_kg' => '20.000',
        ]);

        // 1. Underpants cutting index shows Bangla mode tabs and links Sewing stage tab with workflow=underpants
        $this->actingAs($this->user)
            ->get(route('cutting.cutting.index'))
            ->assertOk()
            ->assertSee('স্যান্ডো (গেঞ্জি)')
            ->assertSee('Sando (Undershirt)')
            ->assertSee('আন্ডারপ্যান্টস (বক্সার)')
            ->assertSee('Underpants (Boxer / Underwear)')
            ->assertSee(route('sewing-jobs.index', ['workflow' => 'underpants']), false);

        // 2. Sewing index with workflow=underpants links Cutting stage tab to cutting.cutting.index
        $this->actingAs($this->user)
            ->get(route('sewing-jobs.index', ['workflow' => 'underpants']))
            ->assertOk()
            ->assertSee('স্যান্ডো (গেঞ্জি)')
            ->assertSee('আন্ডারপ্যান্টস (বক্সার)')
            ->assertSee(route('cutting.cutting.index'), false);

        // 3. Sewing index with underpants lot_id (no explicit workflow) stays in underpants mode
        $this->actingAs($this->user)
            ->get(route('sewing-jobs.index', ['lot_id' => $lot->id]))
            ->assertOk()
            ->assertViewHas('workflow', 'underpants');

        // 4. Sewing create form for shared step with workflow=underpants keeps workflow=underpants in Back, hidden input, and step links
        $this->actingAs($this->user)
            ->get(route('sewing-jobs.create', ['step' => 'qc_phase_1', 'workflow' => 'underpants']))
            ->assertOk()
            ->assertSee('name="workflow" value="underpants"', false)
            ->assertSee(route('sewing-jobs.index', ['workflow' => 'underpants']), false)
            ->assertSee(route('sewing-jobs.create', ['step' => 'iron', 'workflow' => 'underpants']));

        // 5. Deleting an underpants sewing job redirects back to workflow=underpants
        $sewingJob = SewingJob::create([
            'staff_id' => $this->staff->id,
            'sewing_date' => '2026-11-12',
            'current_step' => 'ol_crotch',
        ]);
        SewingJobRow::create([
            'sewing_job_id' => $sewingJob->id,
            'lot_id' => $lot->id,
            'color' => 'Navy',
            'dia' => 32,
            'group_key' => $lot->id.'|Navy|32|',
            'stage_data' => ['step' => 'ol_crotch', 'dozens' => 1, 'pieces' => 0, 'total_pieces' => 12],
        ]);

        $this->actingAs($this->user)
            ->delete(route('sewing-jobs.destroy', $sewingJob))
            ->assertRedirect(route('sewing-jobs.index', ['workflow' => 'underpants']));
    }

    public function test_underpants_can_start_from_yarn_through_knitting_dyeing_cutting_sewing_and_cost_sheet(): void
    {
        $yarn = app(YarnService::class)->save([
            'name' => 'Combed 28s Boxer Yarn',
            'yarn_type' => 'Cotton',
            'country_of_origin' => 'Bangladesh',
            'price_per_kg' => '360.00',
            'price_unit' => 'kg',
            'bag_size_kg' => '50.000',
            'bag_size_unit' => 'kg',
            'initial_kg' => '100.000',
            'movement_date' => '2026-11-10',
        ]);

        $knitCompany = Company::create([
            'name' => 'Boxer Knit Mills',
            'name_key' => 'boxer-knit-mills',
            'address' => 'Narayanganj',
            'is_knitting' => true,
            'is_dyeing' => false,
            'is_active' => true,
            'default_knitting_rate_per_kg' => '25.00',
        ]);

        $dyeCompany = Company::create([
            'name' => 'Boxer Dye Works',
            'name_key' => 'boxer-dye-works',
            'address' => 'Gazipur',
            'is_knitting' => false,
            'is_dyeing' => true,
            'is_active' => true,
            'default_dyeing_rate_per_kg' => '65.00',
        ]);

        // 1. Create Knitting Job with product_type = 'boxer'
        $knitResponse = $this->actingAs($this->user)->post(route('knitting-jobs.store'), [
            'product_type' => 'boxer',
            'company_id' => $knitCompany->id,
            'yarn_ids' => [$yarn->id],
            'entry_date' => '2026-11-11',
            'input_unit' => 'kg',
            'rate_per_kg' => '25.00',
            'rows' => [
                [
                    'dia' => 34,
                    'waste_percent' => '4.00',
                    'output_fabric_kg' => '48.000',
                    'quantities' => [
                        $yarn->id => '50.000',
                    ],
                ],
            ],
        ]);
        $knitResponse->assertSessionHasNoErrors();

        $lot = Lot::latest('id')->firstOrFail();
        $this->assertSame('boxer', $lot->product_type);
        $this->assertNotSame('market_purchase', $lot->fabric_source);

        // 2. Send knitted fabric to Dyeing and return itemized roll
        $dyeResponse = $this->actingAs($this->user)->post(route('dyeing-jobs.store'), [
            'company_id' => $dyeCompany->id,
            'lot_id' => $lot->id,
            'entry_date' => '2026-11-12',
            'return_date' => '2026-11-13',
            'rate_per_kg' => '65.00',
            'enter_roll_weight' => true,
            'blocks' => [
                [
                    'color' => 'Black',
                    'rows' => [
                        [
                            'lot_id' => $lot->id,
                            'dia' => 34,
                            'given_fabric_kg' => '48.000',
                            'returned_fabric_kg' => '45.000',
                            'rolls' => [
                                [
                                    'number' => 'BX-DYE-01',
                                    'weight' => '45.000',
                                    'unit' => 'kg',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ]);
        $dyeResponse->assertSessionHasNoErrors();

        $roll = ReturnedRoll::where('number', 'BX-DYE-01')->firstOrFail();
        $this->assertSame($lot->id, $roll->getEffectiveLot()?->id);

        // 3. Verify roll appears in Underpants Cutting (not Sando Body Cutting)
        $this->actingAs($this->user)
            ->get(route('cutting.cutting.create'))
            ->assertOk()
            ->assertViewHas('form', fn (array $form): bool => $form['available']->contains('id', $roll->id));

        $this->actingAs($this->user)
            ->get(route('cutting.body.create'))
            ->assertOk()
            ->assertViewHas('form', fn (array $form): bool => ! $form['available']->contains('id', $roll->id));

        // 4. Cut the roll via Underpants Cutting
        $cutResponse = $this->actingAs($this->user)->post(route('cutting.cutting.store'), [
            'cutting_date' => '2026-11-14',
            'staff_id' => $this->staff->id,
            'rate_per_dozen' => '24.00',
            'rows' => [
                [
                    'roll_id' => $roll->id,
                    'dozens' => '20',
                    'weight_per_dozen' => '2.100',
                    'weight_unit' => 'kg',
                    'remaining_fabric' => '0',
                    'cutting_scrap' => '3.000',
                ],
            ],
        ]);
        $cutResponse->assertSessionHasNoErrors();

        $batchNumber = CuttingJobRoll::where('lot_id', $lot->id)->where('cutting_type', 'cutting')->value('batch_number');
        $groupKey = "{$lot->id}:Black:34:{$batchNumber}";

        // 5. Run Underpants Sewing steps through QC Phase 2
        $sewingService = app(SewingService::class);
        foreach (['ol_crotch', 'ol_side', 'lk_front', 'lk_hem', 'el_waist'] as $step) {
            $sewingService->save([
                'sewing_date' => '2026-11-15',
                'staff_id' => $this->staff->id,
                'current_step' => $step,
                'rate_per_dozen' => '12.00',
                'rows' => [
                    [
                        'group_key' => $groupKey,
                        "{$step}_dozens" => 20,
                        "{$step}_pieces" => 0,
                        'dozens' => 20,
                        'pieces' => 0,
                    ],
                ],
            ]);
        }

        $sewingService->save([
            'sewing_date' => '2026-11-15',
            'staff_id' => $this->staff->id,
            'current_step' => 'qc_phase_1',
            'rate_per_dozen' => '6.00',
            'rows' => [[
                'group_key' => $groupKey,
                'qc_phase_1_dozens' => 20,
                'qc_phase_1_pieces' => 0,
                'qc_phase_1_altered_pieces' => 0,
                'qc_phase_1_rejected_pieces' => 0,
            ]],
        ]);

        $sewingService->save([
            'sewing_date' => '2026-11-15',
            'staff_id' => $this->staff->id,
            'current_step' => 'iron',
            'rate_per_dozen' => '5.00',
            'rows' => [[
                'group_key' => $groupKey,
                'iron_dozens' => 20,
                'iron_pieces' => 0,
            ]],
        ]);

        $sewingService->save([
            'sewing_date' => '2026-11-15',
            'staff_id' => $this->staff->id,
            'current_step' => 'qc_phase_2',
            'rate_per_dozen' => '6.00',
            'rows' => [[
                'group_key' => $groupKey,
                'qc_phase_2_dozens' => 20,
                'qc_phase_2_pieces' => 0,
                'qc_phase_2_altered_pieces' => 0,
                'qc_phase_2_rejected_pieces' => 0,
            ]],
        ]);

        // 6. Verify Packing & Cost Sheet (Yarn + Knitting + Dyeing + Cutting + Sewing)
        $availableBatches = app(PackingService::class)->getAvailableBatches();
        $this->assertTrue($availableBatches->contains('group_key', $groupKey));

        $cost = LotCostCalculator::forLot($lot->fresh());
        $this->assertArrayHasKey('yarn', $cost['components']);
        $this->assertArrayHasKey('knitting', $cost['components']);
        $this->assertArrayHasKey('dyeing', $cost['components']);
        $this->assertEquals('18000.00', $cost['components']['yarn']['cost']); // 50 kg * 360
        $this->assertEquals('1200.00', $cost['components']['knitting']['cost']); // 48 kg * 25
        $this->assertEquals('2925.00', $cost['components']['dyeing']['cost']); // 45 kg * 65
        $this->assertGreaterThan(0, (float) $cost['components']['cutting']['cost']);
        $this->assertGreaterThan(0, (float) $cost['components']['sewing']['cost']);
        $this->assertSame(240, $cost['finished_pieces']);

        $this->actingAs($this->user)->get(route('lots.show', $lot))
            ->assertOk()
            ->assertSee('Boxer Knit Mills')
            ->assertSee('Boxer Dye Works')
            ->assertSee('Underpants cutting step');

        $this->actingAs($this->user)->get(route('lots.cost-sheet', $lot))
            ->assertOk()
            ->assertSee('Raw Material · Yarn')
            ->assertSee('Underpants Cutting steps');
    }

    public function test_sando_can_start_from_market_rolls_through_body_neck_cutting_sewing_and_cost_sheet(): void
    {
        // 1. Create Sando Lot from Market Rolls
        $storeResponse = $this->actingAs($this->user)->post(route('fabric.market-lot.store'), [
            'product_type' => 'sando',
            'lot_date' => '2026-11-16',
            'supplier_name' => 'Narayanganj Sando Fabrics',
            'default_purchase_price_per_kg' => '410.00',
            'enter_roll_weight' => '1',
            'blocks' => [
                [
                    'color' => 'White',
                    'rows' => [
                        [
                            'dia' => 32,
                            'rolls' => [
                                ['number' => 'SN-MKT-01', 'weight' => '30.000', 'unit' => 'kg', 'purchase_price_per_kg' => '410.00'],
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $lot = Lot::where('product_type', 'sando')->where('fabric_source', 'market_purchase')->latest('id')->firstOrFail();
        $storeResponse->assertRedirect(route('fabric.show', $lot));
        $this->assertStringStartsWith('SN-', $lot->lot_number);

        $roll = $lot->returnedRolls->firstOrFail();

        // 2. Verify fabric.show links to Sando Body Cutting, and Body Cutting lists the market roll
        $this->actingAs($this->user)
            ->get(route('fabric.show', $lot))
            ->assertOk()
            ->assertSee(route('cutting.body.create'), false);

        $this->actingAs($this->user)
            ->get(route('cutting.body.create'))
            ->assertOk()
            ->assertViewHas('form', fn (array $form): bool => $form['available']->contains('id', $roll->id));

        $this->actingAs($this->user)
            ->get(route('cutting.cutting.create'))
            ->assertOk()
            ->assertViewHas('form', fn (array $form): bool => ! $form['available']->contains('id', $roll->id));

        // 3. Body Cutting
        $bodyResponse = $this->actingAs($this->user)->post(route('cutting.body.store'), [
            'cutting_date' => '2026-11-16',
            'staff_id' => $this->staff->id,
            'rate_per_dozen' => '16.00',
            'rows' => [
                [
                    'roll_id' => $roll->id,
                    'dozens' => '15',
                    'weight_per_dozen' => '1.800',
                    'weight_unit' => 'kg',
                    'remaining_fabric' => '0',
                ],
            ],
        ]);
        $bodyResponse->assertSessionHasNoErrors();

        $bodyRow = CuttingJobRoll::where('lot_id', $lot->id)->where('cutting_type', 'body')->firstOrFail();

        // 4. Verify Neck Cutting form lists the market-roll body batch without crashing on null dyeingRow
        $this->actingAs($this->user)
            ->get(route('cutting.neck.create'))
            ->assertOk()
            ->assertViewHas('form', fn (array $form): bool => $form['available']->contains('source_body_row_id', $bodyRow->id));

        // 5. Neck Cutting
        $neckResponse = $this->actingAs($this->user)->post(route('cutting.neck.store'), [
            'cutting_date' => '2026-11-17',
            'staff_id' => $this->staff->id,
            'rate_per_dozen' => '6.00',
            'rows' => [
                [
                    'source_body_row_id' => $bodyRow->id,
                    'dozens' => '15',
                    'weight_per_dozen' => '1.700',
                ],
            ],
        ]);
        $neckResponse->assertSessionHasNoErrors();

        $neckRow = CuttingJobRoll::where('lot_id', $lot->id)->where('cutting_type', 'neck')->firstOrFail();
        $this->actingAs($this->user)->get(route('cutting.neck.show', $neckRow->cutting_job_id))->assertOk();

        // 6. Sando Sewing steps through QC Phase 2
        $batchNumber = $neckRow->batch_number;
        $groupKey = "{$lot->id}:White:32:{$batchNumber}";
        $sewingService = app(SewingService::class);

        foreach (['fold', 'lock', 'down', 'neck_join', 'neck_finishing'] as $step) {
            $sewingService->save([
                'sewing_date' => '2026-11-18',
                'staff_id' => $this->staff->id,
                'current_step' => $step,
                'rate_per_dozen' => '10.00',
                'rows' => [[
                    'group_key' => $groupKey,
                    "{$step}_dozens" => 15,
                    "{$step}_pieces" => 0,
                    'dozens' => 15,
                    'pieces' => 0,
                ]],
            ]);
        }

        $sewingService->save([
            'sewing_date' => '2026-11-18',
            'staff_id' => $this->staff->id,
            'current_step' => 'qc_phase_1',
            'rate_per_dozen' => '5.00',
            'rows' => [[
                'group_key' => $groupKey,
                'qc_phase_1_dozens' => 15,
                'qc_phase_1_pieces' => 0,
                'qc_phase_1_altered_pieces' => 0,
                'qc_phase_1_rejected_pieces' => 0,
            ]],
        ]);

        $sewingService->save([
            'sewing_date' => '2026-11-18',
            'staff_id' => $this->staff->id,
            'current_step' => 'iron',
            'rate_per_dozen' => '5.00',
            'rows' => [[
                'group_key' => $groupKey,
                'iron_dozens' => 15,
                'iron_pieces' => 0,
            ]],
        ]);

        $sewingService->save([
            'sewing_date' => '2026-11-18',
            'staff_id' => $this->staff->id,
            'current_step' => 'qc_phase_2',
            'rate_per_dozen' => '5.00',
            'rows' => [[
                'group_key' => $groupKey,
                'qc_phase_2_dozens' => 15,
                'qc_phase_2_pieces' => 0,
                'qc_phase_2_altered_pieces' => 0,
                'qc_phase_2_rejected_pieces' => 0,
            ]],
        ]);

        // 7. Verify Packing & Cost Sheet (Market Fabric + Body/Neck Cutting + Sando Sewing)
        $availableBatches = app(PackingService::class)->getAvailableBatches();
        $this->assertTrue($availableBatches->contains('group_key', $groupKey));

        $cost = LotCostCalculator::forLot($lot->fresh());
        $this->assertArrayHasKey('market_fabric', $cost['components']);
        $this->assertEquals('12300.00', $cost['components']['market_fabric']['cost']); // 30 kg * 410
        $this->assertEquals('330.00', $cost['components']['cutting']['cost']); // 15 * 16 + 15 * 6 = 240 + 90
        $this->assertGreaterThan(0, (float) $cost['components']['sewing']['cost']);
        $this->assertSame(180, $cost['finished_pieces']);

        $this->actingAs($this->user)->get(route('lots.show', $lot))
            ->assertOk()
            ->assertSee('Narayanganj Sando Fabrics')
            ->assertSee('Body pieces flow into neck cutting');

        $this->actingAs($this->user)->get(route('lots.cost-sheet', $lot))
            ->assertOk()
            ->assertSee('Market Fabric · Ready Rolls')
            ->assertSee('Body &amp; Neck cutting steps', false);
    }
}
