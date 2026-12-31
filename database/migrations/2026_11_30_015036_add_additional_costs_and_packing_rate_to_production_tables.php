<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('yarns', function (Blueprint $table): void {
            $table->json('additional_costs')->nullable()->after('bag_size_unit');
        });

        Schema::table('knitting_jobs', function (Blueprint $table): void {
            $table->json('additional_costs')->nullable()->after('rate_per_kg');
        });

        Schema::table('dyeing_jobs', function (Blueprint $table): void {
            $table->json('additional_costs')->nullable()->after('rate_per_kg');
        });

        Schema::table('cutting_jobs', function (Blueprint $table): void {
            $table->json('additional_costs')->nullable()->after('rate_per_dozen');
        });

        Schema::table('sewing_jobs', function (Blueprint $table): void {
            $table->json('additional_costs')->nullable()->after('rate_per_dozen');
        });

        Schema::table('packing_jobs', function (Blueprint $table): void {
            $table->decimal('rate_per_dozen', 18, 6)->nullable()->after('notes');
            $table->json('additional_costs')->nullable()->after('rate_per_dozen');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('packing_jobs', function (Blueprint $table): void {
            $table->dropColumn(['rate_per_dozen', 'additional_costs']);
        });

        Schema::table('sewing_jobs', function (Blueprint $table): void {
            $table->dropColumn('additional_costs');
        });

        Schema::table('cutting_jobs', function (Blueprint $table): void {
            $table->dropColumn('additional_costs');
        });

        Schema::table('dyeing_jobs', function (Blueprint $table): void {
            $table->dropColumn('additional_costs');
        });

        Schema::table('knitting_jobs', function (Blueprint $table): void {
            $table->dropColumn('additional_costs');
        });

        Schema::table('yarns', function (Blueprint $table): void {
            $table->dropColumn('additional_costs');
        });
    }
};
