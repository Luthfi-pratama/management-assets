<?php

use App\Enums\AssetReceiptStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_receipts', function (Blueprint $table): void {
            $table->id();
            $table->string('number', 32)->unique();
            $table->string('bast_number', 100);
            $table->date('received_on');
            $table->foreignId('vendor_id')->constrained('vendors')->restrictOnDelete();
            $table->foreignId('funding_source_id')->constrained('funding_sources')->restrictOnDelete();
            $table->string('contract_number', 100)->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 32)->default(AssetReceiptStatus::DRAF->value)->index();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_receipts');
    }
};
