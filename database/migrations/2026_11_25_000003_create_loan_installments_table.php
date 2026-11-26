<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loan_installments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loan_id')->constrained('loans')->restrictOnDelete();
            $table->unsignedInteger('number');
            $table->date('due_date');
            $table->decimal('principal', 18, 2);
            $table->decimal('interest', 18, 2);
            $table->decimal('late_interest', 18, 2)->default(0);
            $table->decimal('principal_paid', 18, 2)->default(0);
            $table->decimal('interest_paid', 18, 2)->default(0);
            $table->decimal('late_interest_paid', 18, 2)->default(0);
            $table->string('status', 20)->default('pending');
            $table->timestamps();
            $table->unique(['loan_id', 'number']);
            $table->index(['status', 'due_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loan_installments');
    }
};
