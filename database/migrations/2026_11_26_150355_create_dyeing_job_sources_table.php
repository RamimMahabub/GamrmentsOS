<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dyeing_job_sources', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('dyeing_job_id')->constrained('dyeing_jobs')->cascadeOnDelete();
            $table->foreignId('source_lot_id')->constrained('lots');
            $table->unsignedSmallInteger('dia');
            $table->decimal('given_fabric_kg', 14, 3);
            $table->timestamps();

            $table->unique(['dyeing_job_id', 'source_lot_id', 'dia']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dyeing_job_sources');
    }
};
