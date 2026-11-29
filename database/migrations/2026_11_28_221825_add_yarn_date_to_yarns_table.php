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
        Schema::table('yarns', function (Blueprint $table): void {
            $table->date('yarn_date')->nullable()->after('id');
        });

        DB::table('yarns')->orderBy('id')->each(function (object $yarn): void {
            $movementDate = DB::table('yarn_stock_movements')
                ->where('yarn_id', $yarn->id)
                ->where('type', 'purchase')
                ->orderBy('id')
                ->value('movement_date');

            $date = $movementDate ?: ($yarn->created_at ? substr((string) $yarn->created_at, 0, 10) : null);
            if ($date) {
                DB::table('yarns')->where('id', $yarn->id)->update(['yarn_date' => $date]);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('yarns', function (Blueprint $table): void {
            $table->dropColumn('yarn_date');
        });
    }
};
