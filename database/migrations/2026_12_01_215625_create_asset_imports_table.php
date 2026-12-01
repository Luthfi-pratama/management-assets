<?php

use App\Enums\AssetImportStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_imports', function (Blueprint $table): void {
            $table->id();
            $table->string('file_path');
            $table->string('original_name')->nullable();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('success_rows')->default(0);
            $table->unsignedInteger('failed_rows')->default(0);
            $table->json('errors')->nullable();
            $table->string('status', 32)->default(AssetImportStatus::PREVIEW->value);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_imports');
    }
};
