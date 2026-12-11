<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_opnames', function (Blueprint $table) {
            $table->id();
            $table->string('number', 32)->unique();
            $table->string('name');
            $table->date('period_start');
            $table->date('period_end');
            $table->json('scope')->nullable();
            $table->string('status', 24)->index();
            $table->foreignId('created_by')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('closed_by')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('signed_by')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->timestamp('signed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_opname_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_opname_id')->constrained('stock_opnames')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('expected_room_id')->constrained('rooms')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('found_room_id')->nullable()->constrained('rooms')->cascadeOnUpdate()->nullOnDelete();
            $table->string('result', 24)->index();
            $table->string('condition_found', 24)->nullable();
            $table->boolean('label_ok')->default(true);
            $table->foreignId('checked_by')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->timestamp('checked_at')->nullable();
            $table->string('follow_up', 32)->default('TIDAK_ADA');
            $table->string('follow_up_ref')->nullable();
            $table->timestamps();

            $table->unique(['stock_opname_id', 'asset_id']);
        });

        Schema::create('stock_opname_findings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_opname_id')->constrained('stock_opnames')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnUpdate()->restrictOnDelete();
            $table->text('description');
            $table->string('photo_path')->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_opname_findings');
        Schema::dropIfExists('stock_opname_items');
        Schema::dropIfExists('stock_opnames');
    }
};
