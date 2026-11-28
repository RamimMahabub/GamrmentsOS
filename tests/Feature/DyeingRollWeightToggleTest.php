<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CuttingJob;
use App\Models\DyeingJob;
use App\Models\Lot;
use App\Models\ReturnedRoll;
use App\Models\Staff;
use App\Models\User;
use App\Models\Yarn;
use App\Modules\Dyeing\FabricAvailability;
use App\Modules\Knitting\KnittingService;
use App\Support\LotCostCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\ManufacturingFixtures;
use Tests\TestCase;

class DyeingRollWeightToggleTest extends TestCase
{
    use ManufacturingFixtures, RefreshDatabase;

    private Company $company;

    private Staff $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
        $this->company = Company::factory()->create();
        $this->staff = Staff::factory()->create();
    }

    public function test_when_enter_roll_weight_is_off_roll_wise_calculations_are_omitted_throughout_workflow(): void
    {
        $yarn = Yarn::factory()->withStock('1000.000')->create(['name' => 'Spanx']);
        $knitting = app(KnittingService::class)->save($this->knittingData($yarn, $this->company, '200.000', [32, 34]));
        $lot = $knitting->lot;

        $payload = [
            'company_id' => $this->company->id,
            'lot_id' => $lot->id,
            'entry_date' => '2026-11-26',
            'return_date' => '2026-11-26',
            'enter_roll_weight' => '0',
            'blocks' => [
                [
                    'color' => 'black',
                    'rows' => [
                        [
                            'dia' => 32,
                            'given_fabric_kg' => '100.000',
                            'returned_fabric_kg' => '95.000',
                            'roll_count' => 48,
                            'rolls_json' => json_encode([
                                ['number' => 'STALE-01', 'weight' => '50', 'unit' => 'kg'],
                            ]),
                        ],
                        [
                            'dia' => 34,
                            'given_fabric_kg' => '100.000',
                            'returned_fabric_kg' => '92.000',
                            'roll_count' => 38,
                        ],
                    ],
                ],
                [
                    'color' => 'white',
                    'rows' => [
                        [
                            'dia' => 32,
                            'given_fabric_kg' => '100.000',
                            'returned_fabric_kg' => '96.000',
                            'roll_count' => 50,
                        ],
                        [
                            'dia' => 34,
                            'given_fabric_kg' => '100.000',
                            'returned_fabric_kg' => '94.000',
                            'roll_count' => 43,
                        ],
                    ],
                ],
            ],
        ];

        $this->post(route('dyeing-jobs.store'), $payload)->assertSessionHasNoErrors();

        $dyeingJob = DyeingJob::firstOrFail();
        $this->assertFalse($dyeingJob->enter_roll_weight);
        $this->assertFalse($lot->fresh()->tracksRollWeights());

        // Stale roll JSON was ignored; returned weight and roll_count are stored cleanly
        $blackRow32 = $dyeingJob->colorBlocks->firstWhere('color.name', 'black')->rows->firstWhere('dia', 32);
        $this->assertSame('95.000', $blackRow32->returned_fabric_kg);
        $this->assertSame(48, $blackRow32->roll_count);
        $this->assertDatabaseMissing('returned_rolls', ['number' => 'STALE-01']);

        // Dyeing show, Lot trace, and Fabric detail omit roll-by-roll breakdowns
        $this->get(route('dyeing-jobs.show', $dyeingJob))
            ->assertOk()
            ->assertDontSee('রোল ওজন · WEIGHTS')
            ->assertSee('48');

        $this->get(route('fabric.show', $lot))
            ->assertOk()
            ->assertSee('377.000')
            ->assertDontSee('Itemized Rolls');

        $this->get(route('lots.show', $lot))
            ->assertOk()
            ->assertDontSee('Recorded roll weight');

        // Body cutting receives tracks_roll_weights = false and saves cleanly by DIA
        $this->get(route('cutting.body.create'))
            ->assertOk()
            ->assertViewHas('form', fn (array $form): bool => $form['available']->every(fn (array $item): bool => $item['tracks_roll_weights'] === false));

        $batch32Black = ReturnedRoll::where('dyeing_row_id', $blackRow32->id)->firstOrFail();
        $this->post(route('cutting.body.store'), [
            'cutting_date' => '2026-11-26',
            'staff_id' => $this->staff->id,
            'rows' => [
                [
                    'roll_id' => $batch32Black->id,
                    'roll_weight_kg' => '95.000',
                    'quantity_mode' => 'dozen_pieces',
                    'quantity_dozens' => '40',
                    'quantity_pieces' => '0',
                    'weight_per_dozen' => '',
                    'weight_unit' => 'kg',
                    'remaining_fabric' => '0',
                ],
            ],
        ])->assertSessionHasNoErrors();

        $bodyJob = CuttingJob::where('cutting_type', 'body')->firstOrFail();
        $this->get(route('cutting.body.show', $bodyJob))
            ->assertOk()
            ->assertDontSee('Roll-by-roll details');

        // Neck cutting also inherits tracks_roll_weights = false and omits Roll-by-roll details
        $this->get(route('cutting.neck.create'))
            ->assertOk()
            ->assertViewHas('form', fn (array $form): bool => $form['available']->every(fn (array $item): bool => $item['tracks_roll_weights'] === false));

        $bodyRow = $bodyJob->rows->firstOrFail();
        $this->post(route('cutting.neck.store'), [
            'cutting_date' => '2026-11-26',
            'staff_id' => $this->staff->id,
            'rows' => [
                [
                    'source_body_row_id' => $bodyRow->id,
                    'quantity_mode' => 'dozen_pieces',
                    'quantity_dozens' => '40',
                    'quantity_pieces' => '0',
                    'weight_per_dozen' => '',
                    'weight_unit' => 'kg',
                    'remaining_fabric' => '0',
                ],
            ],
        ])->assertSessionHasNoErrors();

        $neckJob = CuttingJob::where('cutting_type', 'neck')->firstOrFail();
        $this->get(route('cutting.neck.show', $neckJob))
            ->assertOk()
            ->assertSee('40 dozen')
            ->assertDontSee('Roll-by-roll details');
    }

    public function test_when_enter_roll_weight_is_on_manual_roll_weights_are_stored_and_shown_downstream(): void
    {
        $yarn = Yarn::factory()->withStock('1000.000')->create(['name' => 'Combed']);
        $knitting = app(KnittingService::class)->save($this->knittingData($yarn, $this->company, '100.000', [32]));
        $lot = $knitting->lot;

        $payload = [
            'company_id' => $this->company->id,
            'lot_id' => $lot->id,
            'entry_date' => '2026-11-26',
            'return_date' => '2026-11-26',
            'enter_roll_weight' => '1',
            'blocks' => [
                [
                    'color' => 'navy',
                    'rows' => [
                        [
                            'dia' => 32,
                            'given_fabric_kg' => '100.000',
                            'returned_fabric_kg' => '0',
                            'rolls_json' => json_encode([
                                ['number' => '32NAVY01', 'weight' => '45.500', 'unit' => 'kg'],
                                ['number' => '32NAVY02', 'weight' => '49.250', 'unit' => 'kg'],
                            ]),
                        ],
                    ],
                ],
            ],
        ];

        $this->post(route('dyeing-jobs.store'), $payload)->assertSessionHasNoErrors();

        $dyeingJob = DyeingJob::firstOrFail();
        $this->assertTrue($dyeingJob->enter_roll_weight);
        $this->assertTrue($lot->fresh()->tracksRollWeights());

        $navyRow = $dyeingJob->colorBlocks->first()->rows->first();
        $this->assertSame('94.750', $navyRow->returned_fabric_kg);
        $this->assertSame(2, $navyRow->roll_count);

        $this->get(route('dyeing-jobs.show', $dyeingJob))
            ->assertOk()
            ->assertSee('32NAVY01')
            ->assertSee('32NAVY02')
            ->assertSee('রোল ওজন · WEIGHTS');

        $this->get(route('fabric.show', $lot))
            ->assertOk()
            ->assertSee('Itemized Rolls')
            ->assertSee('32NAVY01');

        $this->get(route('lots.show', $lot))
            ->assertOk()
            ->assertSee('Recorded roll weight');

        $this->get(route('cutting.body.create'))
            ->assertOk()
            ->assertViewHas('form', fn (array $form): bool => $form['available']->count() === 2 && $form['available']->every(fn (array $item): bool => $item['tracks_roll_weights'] === true));
    }

    public function test_market_roll_underpants_lot_respects_enter_roll_weight_toggle_through_cutting(): void
    {
        // 1. enter_roll_weight = 0 (total weight only, no roll-wise downstream)
        $this->post(route('fabric.market-lot.store'), [
            'product_type' => 'boxer',
            'lot_date' => '2026-11-26',
            'supplier_name' => 'Market Fabrics',
            'default_purchase_price_per_kg' => '450.00',
            'enter_roll_weight' => '0',
            'blocks' => [
                [
                    'color' => 'Black',
                    'rows' => [
                        ['dia' => 32, 'weight' => '80.000', 'unit' => 'kg', 'purchase_price_per_kg' => '450.00'],
                        ['dia' => 34, 'weight' => '60.000', 'unit' => 'kg', 'purchase_price_per_kg' => ''],
                    ],
                ],
            ],
        ])->assertSessionHasNoErrors();

        $lot = Lot::where('product_type', 'boxer')->latest('id')->firstOrFail();
        $this->assertFalse($lot->enter_roll_weight);
        $this->assertFalse($lot->tracksRollWeights());

        $this->get(route('fabric.show', $lot))
            ->assertOk()
            ->assertSee('140.000')
            ->assertDontSee('Itemized Rolls');

        $this->get(route('lots.show', $lot))
            ->assertOk()
            ->assertDontSee('Roll #');

        $this->get(route('cutting.cutting.create'))
            ->assertOk()
            ->assertViewHas('form', fn (array $form): bool => $form['available']->where('lot_id', $lot->id)->every(fn (array $item): bool => $item['tracks_roll_weights'] === false));

        $batch = ReturnedRoll::where('lot_id', $lot->id)->where('dia', 32)->firstOrFail();
        $this->post(route('cutting.cutting.store'), [
            'cutting_date' => '2026-11-26',
            'staff_id' => $this->staff->id,
            'rows' => [
                [
                    'roll_id' => $batch->id,
                    'roll_weight_kg' => '80.000',
                    'quantity_mode' => 'dozen_pieces',
                    'quantity_dozens' => '30',
                    'quantity_pieces' => '0',
                    'weight_per_dozen' => '',
                    'weight_unit' => 'kg',
                    'remaining_fabric' => '0',
                ],
            ],
        ])->assertSessionHasNoErrors();

        $cuttingJob = CuttingJob::where('cutting_type', 'cutting')->firstOrFail();
        $this->get(route('cutting.cutting.show', $cuttingJob))
            ->assertOk()
            ->assertDontSee('Roll-by-roll details');

        // 2. enter_roll_weight = 1 (manual roll weights enabled downstream)
        $this->post(route('fabric.market-lot.store'), [
            'product_type' => 'underwear',
            'lot_date' => '2026-11-26',
            'supplier_name' => 'Market Fabrics',
            'default_purchase_price_per_kg' => '450.00',
            'enter_roll_weight' => '1',
            'blocks' => [
                [
                    'color' => 'Navy',
                    'rows' => [
                        [
                            'dia' => 32,
                            'rolls' => [
                                ['number' => '32NVY-01', 'weight' => '25.000', 'unit' => 'kg', 'purchase_price_per_kg' => '450.00'],
                                ['number' => '32NVY-02', 'weight' => '27.000', 'unit' => 'kg', 'purchase_price_per_kg' => '450.00'],
                            ],
                        ],
                    ],
                ],
            ],
        ])->assertSessionHasNoErrors();

        $rollLot = Lot::where('product_type', 'underwear')->latest('id')->firstOrFail();
        $this->assertTrue($rollLot->enter_roll_weight);
        $this->assertTrue($rollLot->tracksRollWeights());

        $this->get(route('fabric.show', $rollLot))
            ->assertOk()
            ->assertSee('Itemized Rolls')
            ->assertSee('32NVY-01');

        $this->get(route('lots.show', $rollLot))
            ->assertOk()
            ->assertSee('Roll #')
            ->assertSee('32NVY-01');

        $this->get(route('cutting.cutting.create'))
            ->assertOk()
            ->assertViewHas('form', fn (array $form): bool => $form['available']->where('lot_id', $rollLot->id)->every(fn (array $item): bool => $item['tracks_roll_weights'] === true));
    }

    public function test_multiple_knitting_lots_can_be_dyed_together_as_one_merged_job_and_fabric_lot(): void
    {
        $yarn = Yarn::factory()->withStock('2000.000')->create(['name' => 'Sudan']);
        $knitting1 = app(KnittingService::class)->save($this->knittingData($yarn, $this->company, '100.000', [32]));
        $knitting2 = app(KnittingService::class)->save($this->knittingData($yarn, $this->company, '120.000', [32, 34]));
        $lot1 = $knitting1->lot;
        $lot2 = $knitting2->lot;

        $response = $this->post(route('dyeing-jobs.store'), [
            'company_id' => $this->company->id,
            'lot_ids' => [$lot1->id, $lot2->id],
            'entry_date' => '2026-11-26',
            'return_date' => '2026-11-26',
            'enter_roll_weight' => '0',
            'blocks' => [
                [
                    'color' => 'black',
                    'rows' => [
                        ['dia' => 32, 'given_fabric_kg' => '130.000', 'returned_fabric_kg' => '125.000', 'roll_count' => 22],
                        ['dia' => 34, 'given_fabric_kg' => '50.000', 'returned_fabric_kg' => '48.000', 'roll_count' => 8],
                    ],
                ],
                [
                    'color' => 'white',
                    'rows' => [
                        ['dia' => 32, 'given_fabric_kg' => '90.000', 'returned_fabric_kg' => '86.000', 'roll_count' => 15],
                        ['dia' => 34, 'given_fabric_kg' => '70.000', 'returned_fabric_kg' => '66.000', 'roll_count' => 11],
                    ],
                ],
            ],
        ]);

        // Creates ONE single DyeingJob and ONE single merged Lot
        $this->assertDatabaseCount('dyeing_jobs', 1);
        $job = DyeingJob::firstOrFail();
        $mergedLot = $job->lot;
        $response->assertSessionHasNoErrors()->assertRedirect(route('dyeing-jobs.show', $job));
        $this->assertTrue($mergedLot->isMergedDyeing());
        $this->assertFalse($job->enter_roll_weight);

        // Source knitting lots have 0 kg remaining and cannot be deleted while in merged dyeing
        $fabricAvail = app(FabricAvailability::class);
        $this->assertSame('0.000', $fabricAvail->forLot($lot1->fresh())[0]['available_kg']);
        $this->assertSame('0.000', $fabricAvail->forLot($lot2->fresh())[0]['available_kg']);
        $this->delete(route('knitting-jobs.destroy', $knitting1))->assertSessionHasErrors('job');

        // Single merged lot appears in Fabric Inventory with full combined returned weight (325.000 kg)
        $this->get(route('fabric.index'))->assertOk()->assertSee($mergedLot->lot_number);
        $this->get(route('fabric.show', $mergedLot))->assertOk()->assertSee('325.000');

        // Single merged lot appears in Body Cutting and flows cleanly into Neck Cutting & Lot Trace
        $batch = ReturnedRoll::where('dyeing_job_id', $job->id)->firstOrFail();
        $this->post(route('cutting.body.store'), [
            'cutting_date' => '2026-11-26',
            'staff_id' => $this->staff->id,
            'rows' => [
                ['roll_id' => $batch->id, 'roll_weight_kg' => $batch->weight_kg, 'quantity_mode' => 'dozen_pieces', 'quantity_dozens' => '45', 'quantity_pieces' => '0', 'weight_per_dozen' => '', 'weight_unit' => 'kg', 'remaining_fabric' => '0'],
            ],
        ])->assertSessionHasNoErrors();

        $this->get(route('lots.show', $mergedLot))
            ->assertOk()
            ->assertSee($lot1->lot_number)
            ->assertSee($lot2->lot_number)
            ->assertSee('45.000 dozen');

        $this->get(route('lots.show', $lot1))
            ->assertOk()
            ->assertSee($mergedLot->lot_number);
    }

    public function test_merged_same_dia_multi_lot_dyeing_calculates_exact_combined_yarn_and_knitting_costs(): void
    {
        // Two different yarns with different purchasing prices
        $spanx = Yarn::factory()->withStock('1000.000')->create([
            'name' => 'Spanx',
            'yarn_type' => 'Lycra',
            'price_per_kg' => '500.000000',
            'price_unit' => 'kg',
        ]);
        $sudan = Yarn::factory()->withStock('1000.000')->create([
            'name' => 'Sudan',
            'yarn_type' => '34 Single',
            'price_per_kg' => '300.000000',
            'price_unit' => 'kg',
        ]);

        // Lot 1 uses Spanx (500/kg): DIA 32 = 100 kg, DIA 36 = 100 kg -> Yarn cost = 200 * 500 = 100,000.00
        $knitting1 = app(KnittingService::class)->save($this->knittingData($spanx, $this->company, '100.000', [32, 36]));
        // Lot 2 uses Sudan (300/kg): DIA 32 = 300 kg, DIA 34 = 100 kg -> Yarn cost = 400 * 300 = 120,000.00
        $knitting2 = app(KnittingService::class)->save([
            'company_id' => $this->company->id,
            'yarn_ids' => [$sudan->id],
            'entry_date' => '2026-11-26',
            'input_unit' => 'kg',
            'rows' => [
                ['dia' => 32, 'waste_percent' => '0', 'quantities' => [$sudan->id => '300.000']],
                ['dia' => 34, 'waste_percent' => '0', 'quantities' => [$sudan->id => '100.000']],
            ],
        ]);
        $lot1 = $knitting1->lot;
        $lot2 = $knitting2->lot;

        // Submit ONE merged DIA dyeing form: DIA 32 merged = 100 + 300 = 400 kg
        $this->post(route('dyeing-jobs.store'), [
            'company_id' => $this->company->id,
            'lot_ids' => [$lot1->id, $lot2->id],
            'entry_date' => '2026-11-26',
            'return_date' => '2026-11-26',
            'enter_roll_weight' => '0',
            'blocks' => [
                [
                    'color' => 'black',
                    'rows' => [
                        ['dia' => 32, 'given_fabric_kg' => '200.000', 'returned_fabric_kg' => '190.000', 'roll_count' => 20],
                        ['dia' => 34, 'given_fabric_kg' => '50.000', 'returned_fabric_kg' => '48.000', 'roll_count' => 5],
                        ['dia' => 36, 'given_fabric_kg' => '50.000', 'returned_fabric_kg' => '48.000', 'roll_count' => 5],
                    ],
                ],
                [
                    'color' => 'white',
                    'rows' => [
                        ['dia' => 32, 'given_fabric_kg' => '200.000', 'returned_fabric_kg' => '190.000', 'roll_count' => 20],
                        ['dia' => 34, 'given_fabric_kg' => '50.000', 'returned_fabric_kg' => '48.000', 'roll_count' => 5],
                        ['dia' => 36, 'given_fabric_kg' => '50.000', 'returned_fabric_kg' => '48.000', 'roll_count' => 5],
                    ],
                ],
            ],
        ])->assertSessionHasNoErrors();

        $job = DyeingJob::firstOrFail();
        $mergedLot = $job->lot;

        // Combined yarn cost on the merged lot's Cost Sheet = 100,000 (Spanx) + 120,000 (Sudan) = 220,000.00
        $cost = LotCostCalculator::forLot($mergedLot->fresh());
        $this->assertSame('220000.00', $cost['components']['yarn']['cost']);
        $yarnNames = collect($cost['components']['yarn']['details'])->pluck('yarn_name')->unique()->sort()->values()->all();
        $this->assertSame(['Spanx', 'Sudan'], $yarnNames);

        // Cost sheet page renders cleanly for merged lot
        $this->get(route('lots.cost-sheet', $mergedLot))->assertOk();

        // Deleting the merged dyeing job releases both source knitting lots back to full availability
        $this->delete(route('dyeing-jobs.destroy', $job))->assertSessionHasNoErrors();
        $fabricAvail = app(FabricAvailability::class);
        $this->assertSame('100.000', $fabricAvail->forLot($lot1->fresh())[0]['available_kg']);
        $this->assertSame('300.000', $fabricAvail->forLot($lot2->fresh())[0]['available_kg']);
    }
}
