<?php

namespace Tests\Feature;

use App\Models\Color;
use App\Models\Company;
use App\Models\CuttingJob;
use App\Models\Lot;
use App\Models\ReturnedRoll;
use App\Models\Staff;
use App\Models\User;
use App\Models\Yarn;
use App\Modules\Knitting\KnittingService;
use App\Support\CuttingBatch;
use App\Support\CuttingService;
use App\Support\SewingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Support\ManufacturingFixtures;
use Tests\TestCase;

class CuttingBatchTrackingTest extends TestCase
{
    use ManufacturingFixtures, RefreshDatabase;

    private Staff $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
        $this->staff = Staff::factory()->create();
    }

    private function cut(string $type, string $date, array $row): CuttingJob
    {
        return app(CuttingService::class)->save([
            'cutting_date' => $date,
            'staff_id' => $this->staff->id,
            'rows' => [$row + ['dozens' => '20', 'weight_per_dozen' => '2', 'weight_unit' => 'kg', 'remaining_fabric' => '0']],
        ], $type);
    }

    public function test_each_cutting_day_is_tracked_as_its_own_batch_through_sewing_and_packing(): void
    {
        $company = Company::factory()->create();
        $yarn = Yarn::factory()->withStock()->create(['name' => 'Cotton 30s']);
        $lot = app(KnittingService::class)->save($this->knittingData($yarn, $company, '100', [32]))->lot->fresh();

        $dyeing = $this->dyeingData($lot->id, $company, '100', 1, null, [32]);
        $dyeing['blocks'][0]['rows'][0]['rolls'] = [
            ['number' => 'R1', 'weight' => '50', 'unit' => 'kg'],
            ['number' => 'R2', 'weight' => '50', 'unit' => 'kg'],
        ];
        $this->post(route('dyeing-jobs.store'), $dyeing)->assertSessionHasNoErrors();

        $bodyA = $this->cut('body', '2026-10-18', ['roll_id' => ReturnedRoll::where('number', 'R1')->value('id')]);
        $bodyB = $this->cut('body', '2026-10-20', ['roll_id' => ReturnedRoll::where('number', 'R2')->value('id')]);

        $this->assertSame('Cotton 30s-181026', $bodyA->batch_number);
        $this->assertSame('Cotton 30s-201026', $bodyB->batch_number);

        // Neck cutting uses the body cutting batch (never generating a new batch from the neck cutting date).
        foreach ([$bodyA, $bodyB] as $body) {
            $neck = $this->cut('neck', '2026-10-22', ['source_body_row_id' => $body->rows()->value('id'), 'weight_per_dozen' => '0.5']);
            $this->assertSame($body->batch_number, $neck->batch_number);
            $this->assertSame($body->batch_number, $neck->rows()->value('batch_number'));
        }

        $row = $bodyA->rows()->first();
        $keyA = CuttingBatch::key($lot->id, $row->color, $row->dia, $bodyA->batch_number);
        $keyB = CuttingBatch::key($lot->id, $row->color, $row->dia, $bodyB->batch_number);

        // The lot/color/DIA was cut on two days, so a legacy key can no longer say which one.
        try {
            app(SewingService::class)->save([
                'sewing_date' => '2026-11-01', 'staff_id' => $this->staff->id, 'current_step' => 'fold',
                'rows' => [['group_key' => $lot->id.':'.$row->color.':'.$row->dia, 'fold_dozens' => '1', 'fold_pieces' => '0']],
            ]);
            $this->fail('A legacy key must be rejected when several batches exist.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('several batches', $exception->errors()['rows'][0]);
        }

        app(SewingService::class)->save([
            'sewing_date' => '2026-11-01', 'staff_id' => $this->staff->id, 'current_step' => 'fold',
            'rows' => [['group_key' => $keyA, 'fold_dozens' => '10', 'fold_pieces' => '0']],
        ]);

        $this->assertDatabaseHas('sewing_job_rows', ['group_key' => $keyA, 'batch_number' => $bodyA->batch_number]);
        $this->assertSame('120.000', (string) SewingService::getAvailableForStep($lot, $keyA, 'fold'));
        $this->assertSame('240.000', (string) SewingService::getAvailableForStep($lot, $keyB, 'fold'));

        $this->get(route('cutting-batches.index'))->assertOk()->assertSee($bodyA->batch_number)->assertSee($bodyB->batch_number);
        $this->get(route('cutting-batches.show', ['batch' => $bodyA->batch_number]))->assertOk()->assertSee('NECK CUTTING')->assertSee('22/10/26')->assertSee('FOLD')->assertSee('01/11/26');
    }

    public function test_batch_number_gets_a_suffix_when_the_same_fabric_is_cut_twice_on_one_day(): void
    {
        $company = Company::factory()->create();
        $yarn = Yarn::factory()->withStock()->create(['name' => 'Lycra']);
        $lot = app(KnittingService::class)->save($this->knittingData($yarn, $company, '100', [32]))->lot->fresh();
        $dyeing = $this->dyeingData($lot->id, $company, '100', 1, null, [32]);
        $dyeing['blocks'][0]['rows'][0]['rolls'] = [
            ['number' => 'R1', 'weight' => '50', 'unit' => 'kg'],
            ['number' => 'R2', 'weight' => '50', 'unit' => 'kg'],
        ];
        $this->post(route('dyeing-jobs.store'), $dyeing)->assertSessionHasNoErrors();

        $first = $this->cut('body', '2026-10-18', ['roll_id' => ReturnedRoll::where('number', 'R1')->value('id')]);
        $second = $this->cut('body', '2026-10-18', ['roll_id' => ReturnedRoll::where('number', 'R2')->value('id')]);

        $this->assertSame('Lycra-181026', $first->batch_number);
        $this->assertSame('Lycra-181026-2', $second->batch_number);
    }

    public function test_market_purchase_lot_batch_number_has_only_the_cutting_date(): void
    {
        $lot = Lot::create([
            'lot_number' => 'bx-11262026',
            'product_type' => 'boxer',
            'fabric_source' => 'market_purchase',
            'lot_date' => '2026-11-26',
            'current_stage' => 'cutting',
        ]);
        $color = Color::firstOrCreate(['name_key' => 'black'], ['name' => 'Black', 'hex' => '#111111']);
        $roll = ReturnedRoll::create([
            'lot_id' => $lot->id,
            'color_id' => $color->id,
            'dia' => 32,
            'number' => 'M1',
            'number_key' => 'm1',
            'weight' => '50.000',
            'unit' => 'kg',
            'weight_kg' => '50.000',
            'is_available' => true,
        ]);

        $job = $this->cut('cutting', '2026-11-26', ['roll_id' => $roll->id]);

        $this->assertSame('bx-261126', $job->batch_number);
        $this->assertSame('bx-261126', $job->rows()->value('batch_number'));
    }
}
