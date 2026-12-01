<?php

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assets', function (Blueprint $table): void {
            $table->id();
            $table->string('inventory_code')->unique();
            $table->string('name');
            $table->foreignId('subcategory_id')->constrained('asset_subcategories')->restrictOnDelete();
            $table->foreignId('bmd_code_id')->constrained('bmd_codes')->restrictOnDelete();
            $table->foreignId('brand_id')->constrained('brands')->restrictOnDelete();
            $table->string('model');
            $table->string('serial_number')->nullable();
            $table->foreignId('room_id')->constrained('rooms')->restrictOnDelete();
            $table->foreignId('unit_id')->constrained('units')->restrictOnDelete();
            $table->date('acquisition_date');
            $table->decimal('acquisition_value', 18, 2);
            $table->decimal('residual_value', 18, 2)->default(0);
            $table->unsignedSmallInteger('useful_life_months');
            $table->foreignId('funding_source_id')->constrained('funding_sources')->restrictOnDelete();
            $table->string('contract_number', 100)->nullable();
            $table->foreignId('vendor_id')->nullable()->constrained('vendors')->restrictOnDelete();
            $table->date('warranty_starts_on')->nullable();
            $table->date('warranty_ends_on')->nullable();
            $table->string('permit_number', 100)->nullable();
            $table->string('risk_class', 50)->nullable();
            $table->boolean('requires_calibration')->default(false);
            $table->unsignedSmallInteger('manufacture_year')->nullable();
            $table->foreignId('parent_asset_id')->nullable()->constrained('assets')->nullOnDelete();
            $table->string('status', 32)->default(AssetStatus::TERDAFTAR_DRAFT->value)->index();
            $table->string('condition', 32)->default(AssetCondition::BAIK->value)->index();
            $table->boolean('is_extracomptable')->default(false);
            $table->string('photo_path')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancelled_reason')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['brand_id', 'serial_number']);
            $table->index('name');
            $table->index('serial_number');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assets');
    }
};
