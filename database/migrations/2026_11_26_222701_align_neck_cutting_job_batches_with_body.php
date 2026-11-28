<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Ensure neck cutting rows inherit the body batch number from their source body row.
        DB::statement("UPDATE cutting_job_rolls SET batch_number = (SELECT body.batch_number FROM (SELECT id, batch_number FROM cutting_job_rolls) AS body WHERE body.id = cutting_job_rolls.source_body_row_id) WHERE cutting_type = 'neck' AND source_body_row_id IS NOT NULL");

        // Align neck cutting jobs to the body cutting batch instead of a neck-date batch.
        DB::table('cutting_jobs')->where('cutting_type', 'neck')->orderBy('id')->each(function (object $job): void {
            $batches = DB::table('cutting_job_rolls')
                ->where('cutting_job_id', $job->id)
                ->whereNotNull('batch_number')
                ->distinct()
                ->pluck('batch_number');

            DB::table('cutting_jobs')->where('id', $job->id)->update([
                'batch_number' => $batches->count() === 1 ? $batches->first() : null,
            ]);
        });
    }

    public function down(): void {}
};
