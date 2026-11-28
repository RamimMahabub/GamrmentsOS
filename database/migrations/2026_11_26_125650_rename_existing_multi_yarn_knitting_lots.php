<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $jobs = DB::table('knitting_jobs')
            ->join('lots', 'lots.id', '=', 'knitting_jobs.lot_id')
            ->select('knitting_jobs.id as job_id', 'lots.id as lot_id', 'lots.lot_number')
            ->get();

        foreach ($jobs as $job) {
            $prefix = '';

            foreach (DB::table('knitting_job_yarns')
                ->join('yarns', 'yarns.id', '=', 'knitting_job_yarns.yarn_id')
                ->where('knitting_job_yarns.knitting_job_id', $job->job_id)
                ->orderBy('knitting_job_yarns.id')
                ->pluck('yarns.name') as $name) {
                $letters = preg_replace('/[^\p{L}]/u', '', (string) $name);
                $prefix .= mb_strtoupper(mb_substr($letters, 0, 2));
            }

            if ($prefix === '' || preg_match('/^.*-(\d{6}(?:-\d+)?)$/', $job->lot_number, $matches) !== 1) {
                continue;
            }

            $lotNumber = $prefix.'-'.$matches[1];

            if ($lotNumber !== $job->lot_number) {
                DB::table('lots')->where('id', $job->lot_id)->update([
                    'lot_number' => $lotNumber,
                    'updated_at' => now(),
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
