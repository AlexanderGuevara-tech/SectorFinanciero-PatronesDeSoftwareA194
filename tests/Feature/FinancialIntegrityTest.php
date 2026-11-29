<?php

namespace Tests\Feature;

use App\Infrastructure\Persistence\Cliente;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class FinancialIntegrityTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function duplicate_receipt_number_is_rejected_without_side_effects(): void
    {
        $officer = $this->officer();
        $source = $this->account(null, '500.00', true);
        $destination = $this->account(Cliente::factory()->create()->id, '0.00');
        config(['loans.funding_account_id' => $source]);
        $payload = ['amount' => '30.00', 'currency' => 'COP', 'receipt_number' => 'RCPT-DUP', 'request_key' => 'dup-1'];

        $this->actingAs($officer)->post(route('accounts.deposit', $destination), $payload)->assertSessionHasNoErrors();

        $this->actingAs($officer)->post(route('accounts.deposit', $destination), [...$payload, 'request_key' => 'dup-2'])
            ->assertSessionHasErrors(['receipt_number' => 'El número de recibo ya fue registrado.']);
        $this->assertDatabaseCount('transactions', 1);
        $this->assertDatabaseCount('ledger_lines', 2);
        $this->assertSame('470.00', $this->balance($source));
        $this->assertSame('30.00', $this->balance($destination));
    }

    #[Test]
    public function database_rejects_duplicate_receipt_numbers_but_allows_nulls(): void
    {
        $source = $this->account(null, '0.00', true);
        $actorId = User::factory()->create()->id;
        $row = fn (?string $receipt): array => [
            'actor_id' => $actorId, 'kind' => 'cash_deposit', 'currency' => 'COP', 'source_account_id' => $source,
            'destination_account_id' => $source, 'receipt_number' => $receipt, 'created_at' => now(), 'updated_at' => now(),
        ];
        DB::table('transactions')->insert($row(null));
        DB::table('transactions')->insert($row(null));
        DB::table('transactions')->insert($row('RCPT-X'));

        $this->expectException(QueryException::class);
        DB::table('transactions')->insert($row('RCPT-X'));
    }

    #[Test]
    public function non_internal_account_requires_customer_at_database_level(): void
    {
        $this->account(null, '0.00', true);
        $this->assertDatabaseCount('accounts', 1);

        $this->expectException(QueryException::class);
        $this->account(null, '0.00', false);
    }

    #[Test]
    public function zero_amount_deposit_is_rejected_without_side_effects(): void
    {
        $officer = $this->officer();
        $source = $this->account(null, '500.00', true);
        $destination = $this->account(Cliente::factory()->create()->id, '0.00');
        config(['loans.funding_account_id' => $source]);

        $this->actingAs($officer)->post(route('accounts.deposit', $destination), [
            'amount' => '0.00', 'currency' => 'COP', 'receipt_number' => 'RCPT-ZERO', 'request_key' => 'zero-1',
        ])->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('ledger_lines', 0);
        $this->assertSame('500.00', $this->balance($source));
        $this->assertSame('0.00', $this->balance($destination));
    }

    #[Test]
    public function loan_disbursement_from_internal_funding_account_keeps_it_without_customer(): void
    {
        $officer = $this->officer();
        $officer->roles()->first()->permissions()->attach(Permission::firstOrCreate(['name' => 'manage-loans'])->id);
        $funding = $this->account(null, '5000.00', true);
        $borrower = Cliente::factory()->create();
        $destination = $this->account($borrower->id, '0.00');
        config(['loans.funding_account_id' => $funding]);
        $loanId = DB::table('loans')->insertGetId([
            'borrower_id' => $borrower->id, 'destination_account_id' => $destination, 'applicant_id' => User::factory()->create()->id,
            'product_id' => 'academic', 'product_name' => 'Academic example', 'currency' => 'COP',
            'annual_rate' => '0.0500', 'term_months' => 12, 'principal' => '1000.00',
            'request_key' => 'disburse-internal', 'status' => 'approved', 'approved_by' => $officer->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($officer)->post(route('loans.disburse', $loanId))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('loans.show', $loanId));

        $this->assertDatabaseHas('loans', ['id' => $loanId, 'status' => 'disbursed']);
        $this->assertDatabaseHas('accounts', ['id' => $funding, 'customer_id' => null]);
        $this->assertSame('4000.00', $this->balance($funding));
        $this->assertSame('1000.00', $this->balance($destination));
    }

    #[Test]
    public function rejected_disbursement_shows_the_reason_on_the_loan_page(): void
    {
        $officer = $this->officer();
        $officer->roles()->first()->permissions()->attach(Permission::firstOrCreate(['name' => 'manage-loans'])->id);
        config(['loans.funding_account_id' => $this->account(null, '5000.00', true)]);
        $borrower = Cliente::factory()->create();
        $loanId = DB::table('loans')->insertGetId([
            'borrower_id' => $borrower->id, 'destination_account_id' => $this->account($borrower->id, '0.00'),
            'applicant_id' => User::factory()->create()->id, 'product_id' => 'academic', 'product_name' => 'Academic example',
            'currency' => 'COP', 'annual_rate' => '0.0500', 'term_months' => 12, 'principal' => '1000.00',
            'request_key' => 'disburse-pending', 'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($officer)->from(route('loans.show', $loanId))->followingRedirects()
            ->post(route('loans.disburse', $loanId))
            ->assertOk()
            ->assertSee('role="alert"', false);

        $this->assertDatabaseHas('loans', ['id' => $loanId, 'status' => 'pending', 'transaction_id' => null]);
    }

    private function officer(): User
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'integrity-officer-'.uniqid()]);
        $role->permissions()->attach([
            Permission::firstOrCreate(['name' => 'manage-accounts'])->id,
            Permission::firstOrCreate(['name' => 'view-accounts'])->id,
        ]);
        $user->roles()->attach($role);

        return $user;
    }

    private function account(?int $customerId, string $balance, bool $internal = false): int
    {
        return DB::table('accounts')->insertGetId([
            'saldo' => $balance, 'moneda' => 'COP', 'estado' => 'activa', 'tipo' => 'savings', 'familia' => 'personal',
            'customer_id' => $customerId, 'es_interna' => $internal, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function balance(int $accountId): string
    {
        return bcadd((string) DB::table('accounts')->where('id', $accountId)->value('saldo'), '0', 2);
    }
}
