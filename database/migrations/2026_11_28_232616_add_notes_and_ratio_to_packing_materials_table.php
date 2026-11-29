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
        Schema::table('packing_materials', function (Blueprint $table): void {
            $table->text('notes')->nullable()->after('size_code');
            $table->decimal('material_qty', 12, 4)->default('1.0000')->after('notes');
            $table->unsignedInteger('per_pieces')->default(1)->after('material_qty');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('packing_materials', function (Blueprint $table): void {
            $table->dropColumn(['notes', 'material_qty', 'per_pieces']);
        });
    }
};
