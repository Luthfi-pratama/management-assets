<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('maintenance_schedules', function (Blueprint $table) {
            $table->date('last_notified_on')->nullable()->after('is_active');
        });

        Schema::create('maintenance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_id')->nullable()->constrained('maintenance_schedules')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('type', 24)->index();
            $table->date('performed_on')->index();
            $table->string('executor_type', 32);
            $table->string('executor_name');
            $table->foreignId('vendor_id')->nullable()->constrained('vendors')->cascadeOnUpdate()->nullOnDelete();
            $table->string('result', 32)->index();
            $table->string('certificate_number', 100)->nullable();
            $table->date('certificate_valid_until')->nullable();
            $table->json('checklist_answers')->nullable();
            $table->decimal('cost', 18, 2)->default(0);
            $table->text('notes')->nullable();
            $table->date('next_due_on')->nullable();
            $table->text('next_due_override_reason')->nullable();
            $table->foreignId('performed_by')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('generated_ticket_id')->nullable()->constrained('tickets')->cascadeOnUpdate()->nullOnDelete();
            $table->timestamps();

            $table->index(['asset_id', 'type', 'performed_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_records');

        Schema::table('maintenance_schedules', function (Blueprint $table) {
            $table->dropColumn('last_notified_on');
        });
    }
};
