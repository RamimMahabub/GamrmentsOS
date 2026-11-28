<?php

use App\Support\CuttingBatch;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['cutting_jobs', 'cutting_job_rolls', 'sewing_job_rows', 'packing_job_rows'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->string('batch_number', 150)->nullable()->index();
            });
        }

        // Give every existing cutting job a batch number (oldest first so suffixes follow cutting order).
        DB::table('cutting_jobs')->orderBy('cutting_date')->orderBy('id')->each(function (object $job): void {
            $lotIds = DB::table('cutting_job_rolls')->where('cutting_job_id', $job->id)->pluck('lot_id');
            DB::table('cutting_jobs')->where('id', $job->id)->update([
                'batch_number' => CuttingBatch::make($job->cutting_date, $lotIds, (int) $job->id),
            ]);
        });

        // Body / cutting / rib rows follow their job; neck rows follow the body row they were cut from.
        DB::statement('UPDATE cutting_job_rolls SET batch_number = (SELECT batch_number FROM cutting_jobs WHERE cutting_jobs.id = cutting_job_rolls.cutting_job_id) WHERE source_body_row_id IS NULL');
        DB::statement('UPDATE cutting_job_rolls SET batch_number = (SELECT body.batch_number FROM (SELECT id, batch_number FROM cutting_job_rolls) AS body WHERE body.id = cutting_job_rolls.source_body_row_id) WHERE source_body_row_id IS NOT NULL');
        DB::statement('UPDATE cutting_job_rolls SET batch_number = (SELECT batch_number FROM cutting_jobs WHERE cutting_jobs.id = cutting_job_rolls.cutting_job_id) WHERE batch_number IS NULL');

        // Existing sewing / packing rows keep working when the lot/color/DIA was cut in one batch only.
        foreach (['sewing_job_rows', 'packing_job_rows'] as $tableName) {
            DB::table($tableName)->whereNotNull('group_key')->orderBy('id')->each(function (object $row) use ($tableName): void {
                $normalized = CuttingBatch::normalizeKey($row->group_key);
                if ($normalized !== $row->group_key) {
                    DB::table($tableName)->where('id', $row->id)->update([
                        'group_key' => $normalized,
                        'batch_number' => CuttingBatch::parseKey($normalized)['batch'],
                    ]);
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['cutting_jobs', 'cutting_job_rolls', 'sewing_job_rows', 'packing_job_rows'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropIndex(['batch_number']);
                $table->dropColumn('batch_number');
            });
        }
    }
};
