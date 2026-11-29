<?php

namespace Tests\Feature;

use App\Models\Color;
use App\Models\CuttingJob;
use App\Models\CuttingJobRoll;
use App\Models\Lot;
use App\Models\PackingJob;
use App\Models\PackingJobRow;
use App\Models\ReturnedRoll;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LotDispatchWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_manually_dispatch_and_undispatch_a_lot(): void
    {
        $this->seed();
        $user = User::first();
        $this->actingAs($user);

        $lot = Lot::first();

        // Dispatch lot
        $response = $this->post(route('lots.dispatch', $lot), [
            'dispatch_notes' => 'Finished and ready for customer pickup',
        ]);
        $response->assertRedirect();

        $lot->refresh();
        $this->assertTrue($lot->is_dispatched);
        $this->assertSame('dispatched', $lot->current_stage);
        $this->assertNotNull($lot->dispatched_at);
        $this->assertSame('Finished and ready for customer pickup', $lot->dispatch_notes);

        // Undispatch lot
        $response = $this->post(route('lots.undispatch', $lot));
        $response->assertRedirect();

        $lot->refresh();
        $this->assertFalse($lot->is_dispatched);
        $this->assertNull($lot->dispatched_at);
        $this->assertNotSame('dispatched', $lot->current_stage);
    }

    public function test_lot_auto_dispatch_eligibility_logic(): void
    {
        $this->seed();
        $lot = Lot::first();

        // A lot that is not yet fully packed or still has rolls is not eligible
        $this->assertFalse($lot->is_dispatched);
    }

    public function test_lot_with_remaining_fabric_returned_from_cutting_is_not_auto_dispatched(): void
    {
        $staff = Staff::create(['name' => 'Master D', 'phone' => '+8801700000099', 'role' => 'cutting_man', 'is_active' => true]);
        $color = Color::create(['name' => 'White', 'name_key' => 'white']);

        $lot = Lot::create([
            'lot_number' => 'LOT-REM-AUTO-01',
            'lot_date' => '2026-11-01',
            'product_type' => 'sando',
            'fabric_source' => 'market_purchase',
            'current_stage' => 'packing',
        ]);

        $roll = ReturnedRoll::create([
            'lot_id' => $lot->id,
            'color_id' => $color->id,
            'dia' => 34,
            'number' => 'R-AUTO-1',
            'number_key' => 'r-auto-1',
            'weight' => '200.000',
            'unit' => 'kg',
            'weight_kg' => '200.000',
            'is_available' => true,
        ]);

        // Full roll weight entered in cutting, but 150 kg returned as remaining fabric
        $cutJob = CuttingJob::create(['cutting_type' => 'body', 'cutting_date' => '2026-11-05', 'staff_id' => $staff->id]);
        CuttingJobRoll::create([
            'cutting_job_id' => $cutJob->id,
            'roll_id' => $roll->id,
            'cutting_type' => 'body',
            'lot_id' => $lot->id,
            'color' => 'White',
            'dia' => 34,
            'roll_weight_kg' => '200.000',
            'dozens' => '25.000',
            'pieces' => 300,
            'cut_weight_kg' => '48.000',
            'cutting_scrap_kg' => '2.000',
            'remaining_fabric_kg' => '150.000',
            'remaining_fabric' => '150',
            'remaining_fabric_unit' => 'kg',
            'waste_kg' => '2.000',
            'weight_unit' => 'kg',
        ]);

        $packJob = PackingJob::create(['packing_date' => '2026-11-10', 'staff_id' => $staff->id]);
        PackingJobRow::create([
            'packing_job_id' => $packJob->id,
            'lot_id' => $lot->id,
            'group_key' => $lot->id.'|White|34|',
            'color' => 'White',
            'dia' => 34,
            'dozens' => '25.000',
            'packets' => 50,
            'pieces' => 0,
            'total_pieces' => 300,
        ]);

        $this->assertTrue($lot->hasRemainingBodyRolls());
        $this->assertFalse($lot->isEligibleForAutoDispatch());

        Lot::checkAutoDispatch($lot->id);
        $lot->refresh();
        $this->assertFalse($lot->is_dispatched);
    }
}
