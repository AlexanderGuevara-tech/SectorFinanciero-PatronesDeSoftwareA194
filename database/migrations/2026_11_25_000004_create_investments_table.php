<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('investments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('source_account_id')->constrained('accounts')->restrictOnDelete();
            $table->foreignId('opened_by')->constrained('users')->restrictOnDelete();
            $table->string('currency', 3);
            $table->decimal('principal', 18, 2);
            $table->decimal('annual_rate', 8, 4);
            $table->unsignedSmallInteger('term_days');
            $table->date('opened_on');
            $table->date('maturity_date');
            $table->decimal('expected_interest', 18, 2);
            $table->decimal('paid_interest', 18, 2)->nullable();
            $table->string('status', 20)->default('active');
            $table->string('request_key', 191)->unique();
            $table->foreignId('open_transaction_id')->constrained('transactions')->restrictOnDelete();
            $table->foreignId('close_transaction_id')->nullable()->constrained('transactions')->restrictOnDelete();
            $table->timestamps();
            $table->index(['status', 'maturity_date']);
            $table->index('customer_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('investments');
    }
};
