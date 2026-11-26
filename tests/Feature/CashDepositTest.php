<?php

namespace Tests\Feature;

use App\Infrastructure\Persistence\Cliente;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CashDepositTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function authorized_officer_can_deposit_cash_with_receipt_and_balanced_ledger(): void
    {
        $officer = $this->officer();
        $source = $this->account(null, '500.00', true);
        $destination = $this->account(Cliente::factory()->create()->id, '25.00');
        config(['loans.funding_account_id' => $source]);

        $response = $this->actingAs($officer)->post(route('accounts.deposit', $destination), [
            'amount' => '30.00', 'currency' => 'COP', 'receipt_number' => 'RCPT-100', 'request_key' => 'cash-deposit-100',
        ]);

        $response->assertRedirect(route('accounts.show', $destination));
        $this->assertSame('470.00', $this->balance($source));
        $this->assertSame('55.00', $this->balance($destination));
        $transaction = DB::table('transactions')->first();
        $this->assertSame('cash_deposit', $transaction->kind);
        $this->assertSame('RCPT-100', $transaction->receipt_number);
        $this->assertSame($officer->id, (int) $transaction->actor_id);
        $this->assertDatabaseCount('ledger_lines', 2);
        $this->assertDatabaseHas('ledger_lines', ['account_id' => $source, 'amount' => '-30.00']);
        $this->assertDatabaseHas('ledger_lines', ['account_id' => $destination, 'amount' => '30.00']);
    }

    #[Test]
    public function deposit_requires_receipt_and_is_idempotent(): void
    {
        $officer = $this->officer();
        $source = $this->account(null, '500.00', true);
        $destination = $this->account(Cliente::factory()->create()->id, '0.00');
        config(['loans.funding_account_id' => $source]);

        $this->actingAs($officer)->post(route('accounts.deposit', $destination), [
            'amount' => '30.00', 'currency' => 'COP', 'request_key' => 'cash-deposit-101',
        ])->assertSessionHasErrors('receipt_number');

        $payload = ['amount' => '30.00', 'currency' => 'COP', 'receipt_number' => 'RCPT-101', 'request_key' => 'cash-deposit-101'];
        $this->actingAs($officer)->post(route('accounts.deposit', $destination), $payload)->assertRedirect();
        $this->actingAs($officer)->post(route('accounts.deposit', $destination), $payload)->assertRedirect();
        $this->assertSame('470.00', $this->balance($source));
        $this->assertSame('30.00', $this->balance($destination));
        $this->assertDatabaseCount('transactions', 1);
    }

    #[Test]
    public function rejected_deposit_displays_a_clear_error_after_redirect(): void
    {
        $officer = $this->officer();
        $source = $this->account(null, '5.00', true);
        $destination = $this->account(Cliente::factory()->create()->id, '0.00');
        config(['loans.funding_account_id' => $source]);

        $this->actingAs($officer)->from(route('accounts.show', $destination))->post(route('accounts.deposit', $destination), [
            'amount' => '30.00', 'currency' => 'COP', 'receipt_number' => 'RCPT-UX-1', 'request_key' => 'cash-deposit-ux-1',
        ])->assertRedirect(route('accounts.show', $destination));

        $this->get(route('accounts.show', $destination))
            ->assertOk()
            ->assertSee('No hay fondos suficientes en la cuenta de origen.');
    }

    #[Test]
    public function deposit_rejects_invalid_source_and_destination_without_mutation(): void
    {
        $officer = $this->officer();
        $source = $this->account(Cliente::factory()->create()->id, '500.00', false);
        $destination = $this->account(Cliente::factory()->create()->id, '0.00');
        config(['loans.funding_account_id' => $source]);
        $payload = ['amount' => '30.00', 'currency' => 'COP', 'receipt_number' => 'RCPT-102', 'request_key' => 'cash-deposit-102'];

        $this->actingAs($officer)->post(route('accounts.deposit', $destination), $payload)->assertSessionHasErrors('operation');
        $this->assertDatabaseCount('transactions', 0);
        $this->assertSame('500.00', $this->balance($source));
        $this->assertSame('0.00', $this->balance($destination));
    }

    #[Test]
    public function deposit_rejects_insufficient_funds_currency_mismatch_and_internal_destination(): void
    {
        $officer = $this->officer();
        $source = $this->account(null, '5.00', true);
        $destination = $this->account(Cliente::factory()->create()->id, '0.00');
        config(['loans.funding_account_id' => $source]);
        $base = ['amount' => '30.00', 'currency' => 'COP', 'receipt_number' => 'RCPT-103', 'request_key' => 'cash-deposit-103'];

        $this->actingAs($officer)->post(route('accounts.deposit', $destination), $base)->assertSessionHasErrors('operation');
        $this->assertSame('5.00', $this->balance($source));
        $this->assertSame('0.00', $this->balance($destination));

        DB::table('accounts')->where('id', $source)->update(['saldo' => '500.00']);
        $this->actingAs($officer)->post(route('accounts.deposit', $destination), [...$base, 'currency' => 'USD', 'request_key' => 'cash-deposit-104'])->assertSessionHasErrors('operation');
        $internalDestination = $this->account(null, '0.00', true);
        $this->actingAs($officer)->post(route('accounts.deposit', $internalDestination), [...$base, 'request_key' => 'cash-deposit-105'])->assertSessionHasErrors('operation');
        DB::table('accounts')->where('id', $source)->update(['estado' => 'bloqueada']);
        $this->actingAs($officer)->post(route('accounts.deposit', $destination), [...$base, 'request_key' => 'cash-deposit-106'])->assertSessionHasErrors('operation');
        config(['loans.funding_account_id' => null]);
        $this->actingAs($officer)->post(route('accounts.deposit', $destination), [...$base, 'request_key' => 'cash-deposit-107'])->assertSessionHasErrors('operation');
        $this->assertDatabaseCount('transactions', 0);
    }

    #[Test]
    public function malformed_funding_account_configuration_is_rejected_before_integer_conversion(): void
    {
        $officer = $this->officer();
        for ($accountNumber = 0; $accountNumber < 11; $accountNumber++) {
            $this->account(null, '0.00', true);
        }
        $source = $this->account(null, '500.00', true);
        $destination = $this->account(Cliente::factory()->create()->id, '0.00');
        self::assertSame(12, $source);
        config(['loans.funding_account_id' => '12xyz']);

        $this->actingAs($officer)->post(route('accounts.deposit', $destination), [
            'amount' => '30.00', 'currency' => 'COP', 'receipt_number' => 'RCPT-MALFORMED', 'request_key' => 'cash-deposit-malformed-config',
        ])->assertSessionHasErrors('operation');

        $this->assertSame('500.00', $this->balance($source));
        $this->assertSame('0.00', $this->balance($destination));
        $this->assertDatabaseCount('transactions', 0);
    }

    #[Test]
    public function users_without_manage_permission_cannot_deposit(): void
    {
        $destination = $this->account(Cliente::factory()->create()->id, '0.00');
        $this->actingAs(User::factory()->create())->post(route('accounts.deposit', $destination), [])->assertForbidden();
        $this->assertDatabaseCount('transactions', 0);
    }

    private function officer(): User
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'cash-officer-'.uniqid()]);
        $permission = Permission::firstOrCreate(['name' => 'manage-accounts']);
        $view = Permission::firstOrCreate(['name' => 'view-accounts']);
        $role->permissions()->attach([$permission->id, $view->id]);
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
