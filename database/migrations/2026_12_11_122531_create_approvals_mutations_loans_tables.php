<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approvals', function (Blueprint $table) {
            $table->id();
            $table->morphs('approvable');
            $table->string('step', 32);
            $table->unsignedTinyInteger('sequence');
            $table->foreignId('approver_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('on_behalf_of_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->string('decision', 24)->index();
            $table->text('reason')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->date('last_reminded_on')->nullable();
            $table->timestamps();

            $table->index(['approvable_type', 'approvable_id', 'sequence']);
        });

        Schema::create('mutations', function (Blueprint $table) {
            $table->id();
            $table->string('number', 32)->unique();
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('from_room_id')->constrained('rooms')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('from_unit_id')->constrained('units')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('to_room_id')->constrained('rooms')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('to_unit_id')->constrained('units')->cascadeOnUpdate()->restrictOnDelete();
            $table->text('reason');
            $table->boolean('is_cross_unit')->default(false);
            $table->boolean('requires_management')->default(false);
            $table->string('status', 32)->index();
            $table->foreignId('requested_by')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('processed_by')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->string('previous_status', 32);
            $table->foreignId('received_by')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->timestamp('received_at')->nullable();
            $table->text('cancelled_reason')->nullable();
            $table->timestamps();

            $table->index(['asset_id', 'status']);
        });

        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->string('number', 32)->unique();
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('owner_unit_id')->constrained('units')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('borrower_unit_id')->constrained('units')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('borrower_room_id')->constrained('rooms')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('requested_by')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->text('reason');
            $table->date('starts_on');
            $table->date('due_on');
            $table->string('status', 32)->index();
            $table->foreignId('decided_by')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_reason')->nullable();
            $table->timestamp('handed_over_at')->nullable();
            $table->timestamp('returned_at')->nullable();
            $table->string('return_condition', 32)->nullable();
            $table->text('return_notes')->nullable();
            $table->date('last_overdue_reminded_on')->nullable();
            $table->timestamps();

            $table->index(['asset_id', 'status']);
            $table->index(['borrower_unit_id', 'status']);
            $table->index(['owner_unit_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loans');
        Schema::dropIfExists('mutations');
        Schema::dropIfExists('approvals');
    }
};
