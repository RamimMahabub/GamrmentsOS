<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('dyeing_jobs', function (Blueprint $table): void {
            $table->boolean('enter_roll_weight')->default(false)->after('rate_per_kg');
        });

        Schema::table('dyeing_rows', function (Blueprint $table): void {
            $table->unsignedInteger('roll_count')->nullable()->after('waste_percent');
        });

        $rows = DB::table('dyeing_rows')
            ->join('dyeing_color_blocks', 'dyeing_color_blocks.id', '=', 'dyeing_rows.color_block_id')
            ->select('dyeing_rows.id', 'dyeing_rows.rolls', 'dyeing_color_blocks.dyeing_job_id')
            ->get();

        $jobsWithManualRolls = [];
        foreach ($rows as $row) {
            $decoded = is_string($row->rolls) ? json_decode($row->rolls, true) : null;
            if (is_array($decoded) && count($decoded) > 0) {
                DB::table('dyeing_rows')->where('id', $row->id)->update(['roll_count' => count($decoded)]);
                if (count($decoded) > 1) {
                    $jobsWithManualRolls[$row->dyeing_job_id] = true;
                }
            }
        }

        if ($jobsWithManualRolls !== []) {
            DB::table('dyeing_jobs')
                ->whereIn('id', array_keys($jobsWithManualRolls))
                ->update(['enter_roll_weight' => true]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dyeing_rows', function (Blueprint $table): void {
            $table->dropColumn('roll_count');
        });

        Schema::table('dyeing_jobs', function (Blueprint $table): void {
            $table->dropColumn('enter_roll_weight');
        });
    }
};
