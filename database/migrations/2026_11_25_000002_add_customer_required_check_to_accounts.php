<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement("CREATE TRIGGER accounts_customer_required_insert BEFORE INSERT ON accounts
                WHEN NEW.customer_id IS NULL AND NEW.es_interna = 0
                BEGIN SELECT RAISE(ABORT, 'Non-internal account requires a customer'); END");
            DB::statement("CREATE TRIGGER accounts_customer_required_update BEFORE UPDATE OF customer_id, es_interna ON accounts
                WHEN NEW.customer_id IS NULL AND NEW.es_interna = 0
                BEGIN SELECT RAISE(ABORT, 'Non-internal account requires a customer'); END");
        } else {
            DB::statement('ALTER TABLE accounts ADD CONSTRAINT accounts_customer_required CHECK (customer_id IS NOT NULL OR es_interna = 1)');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('DROP TRIGGER IF EXISTS accounts_customer_required_insert');
            DB::statement('DROP TRIGGER IF EXISTS accounts_customer_required_update');
        } elseif (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE accounts DROP CHECK accounts_customer_required');
        } else {
            DB::statement('ALTER TABLE accounts DROP CONSTRAINT accounts_customer_required');
        }
    }
};
