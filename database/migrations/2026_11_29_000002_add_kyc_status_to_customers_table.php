<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Existing customers are backfilled as verified (column default) so current data keeps operating;
     * onboarding explicitly stores new customers as pending.
     */
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table): void {
            $table->string('kyc_status', 10)->default('verified')->index();
            $table->string('kyc_risk_level', 10)->default('low');
            $table->foreignId('kyc_verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('kyc_verified_at')->nullable();
            $table->text('kyc_notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('created_by');
            $table->dropConstrainedForeignId('kyc_verified_by');
            $table->dropIndex(['kyc_status']);
            $table->dropColumn(['kyc_status', 'kyc_risk_level', 'kyc_verified_at', 'kyc_notes']);
        });
    }
};
