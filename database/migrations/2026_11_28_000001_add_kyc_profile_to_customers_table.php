<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const COLUMNS = [
        'first_names', 'last_names', 'birth_date', 'nationality', 'gender', 'marital_status',
        'state', 'municipality', 'city', 'address', 'postal_code',
        'occupation', 'employment_status', 'employer', 'monthly_income', 'income_currency', 'source_of_funds',
    ];

    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table): void {
            $table->string('first_names')->nullable()->after('name');
            $table->string('last_names')->nullable()->after('first_names');
            $table->date('birth_date')->nullable()->after('doc_number');
            $table->string('nationality')->nullable()->after('birth_date');
            $table->string('gender', 1)->nullable()->after('nationality');
            $table->string('marital_status')->nullable()->after('gender');
            $table->string('state')->nullable();
            $table->string('municipality')->nullable();
            $table->string('city')->nullable();
            $table->string('address')->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->string('occupation')->nullable();
            $table->string('employment_status')->nullable();
            $table->string('employer')->nullable();
            $table->decimal('monthly_income', 18, 2)->nullable();
            $table->string('income_currency', 3)->nullable();
            $table->string('source_of_funds')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table): void {
            $table->dropColumn(self::COLUMNS);
        });
    }
};
