<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const COLUMNS = [
        'trade_name', 'nit_check_digit', 'legal_form', 'incorporation_date', 'ciiu_code',
        'legal_rep_first_names', 'legal_rep_last_names', 'legal_rep_doc_type', 'legal_rep_doc_number',
        'legal_rep_position', 'total_assets',
    ];

    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table): void {
            $table->string('customer_type', 20)->default('person')->after('id')->index();
            $table->string('trade_name')->nullable();
            $table->string('nit_check_digit', 1)->nullable();
            $table->string('legal_form')->nullable();
            $table->date('incorporation_date')->nullable();
            $table->string('ciiu_code', 4)->nullable();
            $table->string('legal_rep_first_names')->nullable();
            $table->string('legal_rep_last_names')->nullable();
            $table->string('legal_rep_doc_type')->nullable();
            $table->string('legal_rep_doc_number')->nullable();
            $table->string('legal_rep_position')->nullable();
            $table->decimal('total_assets', 18, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table): void {
            $table->dropIndex(['customer_type']);
            $table->dropColumn(['customer_type', ...self::COLUMNS]);
        });
    }
};
