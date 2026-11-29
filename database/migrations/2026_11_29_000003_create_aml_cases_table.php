<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aml_cases', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->string('rule_code', 50);
            $table->string('description', 500);
            $table->decimal('amount', 18, 2);
            $table->string('currency', 3);
            $table->date('period_start');
            $table->date('period_end');
            $table->string('status', 15)->default('open');
            $table->json('details');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();

            $table->unique(['customer_id', 'rule_code', 'currency', 'period_start', 'period_end'], 'aml_cases_customer_rule_period_unique');
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aml_cases');
    }
};
