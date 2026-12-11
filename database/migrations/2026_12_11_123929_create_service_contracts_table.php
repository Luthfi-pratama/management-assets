<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_contracts', function (Blueprint $table) {
            $table->id();
            $table->string('number', 64)->unique();
            $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnUpdate()->restrictOnDelete();
            $table->date('starts_on');
            $table->date('ends_on')->index();
            $table->text('scope');
            $table->decimal('value', 18, 2)->default(0);
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->date('last_warned_on')->nullable();
            $table->timestamps();
        });

        Schema::create('asset_service_contract', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('service_contract_id')->constrained('service_contracts')->cascadeOnUpdate()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['asset_id', 'service_contract_id']);
        });

        Schema::table('assets', function (Blueprint $table) {
            $table->date('last_warranty_warned_on')->nullable()->after('warranty_ends_on');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->json('notification_preferences')->nullable()->after('is_ticket_coordinator');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('notification_preferences');
        });

        Schema::table('assets', function (Blueprint $table) {
            $table->dropColumn('last_warranty_warned_on');
        });

        Schema::dropIfExists('asset_service_contract');
        Schema::dropIfExists('service_contracts');
    }
};
