<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('number', 32)->unique();
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('reporter_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('urgency', 16)->index();
            $table->text('symptom');
            $table->string('usability', 16);
            $table->string('status', 32)->index();
            $table->string('technician_field', 32)->index();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->timestamp('response_due_at')->nullable();
            $table->timestamp('resolution_due_at')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->text('cancelled_reason')->nullable();
            $table->text('diagnosis')->nullable();
            $table->text('action_taken')->nullable();
            $table->text('spare_parts')->nullable();
            $table->decimal('cost', 18, 2)->default(0);
            $table->foreignId('vendor_id')->nullable()->constrained('vendors')->cascadeOnUpdate()->nullOnDelete();
            $table->timestamp('sent_to_vendor_at')->nullable();
            $table->timestamp('returned_from_vendor_at')->nullable();
            $table->string('function_test_result', 24)->nullable();
            $table->unsignedInteger('reopened_count')->default(0);
            $table->boolean('is_sla_breached')->default(false)->index();
            $table->timestamps();

            $table->index(['status', 'technician_field']);
            $table->index(['asset_id', 'status']);
        });

        Schema::create('ticket_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets')->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32);
            $table->text('note')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->timestamps();

            $table->index(['ticket_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_status_histories');
        Schema::dropIfExists('tickets');
    }
};
