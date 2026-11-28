<?php

use App\Support\CuttingBatch;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('cutting_jobs')
            ->where('cutting_type', '!=', 'neck')
            ->orderBy('cutting_date')
            ->orderBy('id')
            ->each(function (object $job): void {
                $lotIds = DB::table('cutting_job_rolls')->where('cutting_job_id', $job->id)->pluck('lot_id');
                $newBatch = CuttingBatch::make($job->cutting_date, $lotIds, (int) $job->id);
                $oldBatch = $job->batch_number;

                if ($newBatch === $oldBatch) {
                    return;
                }

                DB::table('cutting_jobs')->where('id', $job->id)->update(['batch_number' => $newBatch]);

                if ($oldBatch !== null && $oldBatch !== '') {
                    DB::table('cutting_jobs')->where('cutting_type', 'neck')->where('batch_number', $oldBatch)->update(['batch_number' => $newBatch]);
                    DB::table('cutting_job_rolls')->where('batch_number', $oldBatch)->update(['batch_number' => $newBatch]);

                    foreach (['sewing_job_rows', 'packing_job_rows'] as $tableName) {
                        DB::table($tableName)->where('batch_number', $oldBatch)->orderBy('id')->each(function (object $row) use ($tableName, $newBatch): void {
                            $parsed = CuttingBatch::parseKey((string) $row->group_key);
                            DB::table($tableName)->where('id', $row->id)->update([
                                'batch_number' => $newBatch,
                                'group_key' => CuttingBatch::key($parsed['lot_id'], $parsed['color'], $parsed['dia'], $newBatch),
                            ]);
                        });
                    }
                } else {
                    DB::table('cutting_job_rolls')->where('cutting_job_id', $job->id)->update(['batch_number' => $newBatch]);
                }
            });
    }

    public function down(): void {}
};
