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
        Schema::create('asset_subcategories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('asset_categories')->restrictOnDelete();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->unsignedSmallInteger('default_useful_life_months');
            $table->unsignedSmallInteger('pm_interval_months')->nullable();
            $table->boolean('requires_calibration')->default(false);
            $table->unsignedSmallInteger('calibration_interval_months')->nullable();
            $table->string('technician_field', 20);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('asset_subcategories');
    }
};
