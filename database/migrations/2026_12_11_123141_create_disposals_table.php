<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('disposals', function (Blueprint $table) {
            $table->id();
            $table->string('number', 32)->unique();
            $table->string('reason_type', 32);
            $table->text('description');
            $table->string('status', 32)->index();
            $table->boolean('requires_management')->default(false);
            $table->foreignId('proposed_by')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('sk_number', 100)->nullable();
            $table->date('sk_date')->nullable();
            $table->string('follow_up_type', 32)->nullable();
            $table->text('follow_up_notes')->nullable();
            $table->timestamp('finalized_at')->nullable();
            $table->timestamps();
        });

        Schema::create('disposal_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('disposal_id')->constrained('disposals')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('previous_status', 32);
            $table->decimal('book_value_at_proposal', 18, 2)->default(0);
            $table->text('technical_recommendation')->nullable();
            $table->foreignId('recommended_by')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->timestamp('recommended_at')->nullable();
            $table->timestamps();

            $table->unique(['disposal_id', 'asset_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('disposal_items');
        Schema::dropIfExists('disposals');
    }
};
