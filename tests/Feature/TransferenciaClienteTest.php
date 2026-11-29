<?php

namespace Tests\Feature;

use App\Infrastructure\Persistence\Cliente;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TransferenciaClienteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'fraud.rules.high_amount.thresholds.COP' => '5000000.00',
            'fraud.rules.new_beneficiary.thresholds.COP' => '1000000.00',
            'fraud.thresholds.alert' => 30,
            'fraud.thresholds.block' => 70,
        ]);
    }

    public function test_customer_sees_transfer_form_only_on_own_active_account(): void
    {
        [$customerUser, $ownAccount] = $this->customerWithAccount('100.00');
        $foreignAccount = $this->account(Cliente::factory()->create()->id, '50.00');

        $this->actingAs($customerUser)->get(route('accounts.show', $ownAccount))
            ->assertOk()
            ->assertSee('Transferir fondos')
            ->assertSee('name="destination_account_id"', false)
            ->assertSee('name="source_account_id" value="'.$ownAccount.'"', false)
            ->assertSee('name="currency" value="COP"', false)
            ->assertSee('type="hidden" name="request_key"', false)
            ->assertSee('pattern="[0-9]+\.[0-9]{2}"', false);

        $this->actingAs($customerUser)->get(route('accounts.show', $foreignAccount))
            ->assertOk()
            ->assertDontSee('Transferir fondos');
    }

    public function test_customer_transfers_to_another_customers_account(): void
    {
        [$customerUser, $ownAccount] = $this->customerWithAccount('100.00');
        $destination = $this->account(Cliente::factory()->create()->id, '10.00');

        $this->actingAs($customerUser)
            ->from(route('accounts.show', $ownAccount))
            ->post(route('accounts.transfer'), $this->payload($ownAccount, $destination, '25.00'))
            ->assertRedirect(route('accounts.show', $ownAccount))
            ->assertSessionHas('exito', 'Transferencia realizada correctamente.');

        $this->assertSame('75.00', $this->balance($ownAccount));
        $this->assertSame('35.00', $this->balance($destination));
        $transactionId = DB::table('transactions')->sole()->id;
        $this->assertSame(2, DB::table('ledger_lines')->where('transaction_id', $transactionId)->count());
        $this->assertSame(1, DB::table('idempotency_keys')->count());
    }

    public function test_customer_cannot_use_a_foreign_source_account(): void
    {
        [$customerUser, $ownAccount] = $this->customerWithAccount('100.00');
        $foreignSource = $this->account(Cliente::factory()->create()->id, '100.00');

        $this->actingAs($customerUser)
            ->from(route('accounts.show', $ownAccount))
            ->post(route('accounts.transfer'), $this->payload($foreignSource, $ownAccount, '25.00'))
            ->assertRedirect(route('accounts.show', $ownAccount))
            ->assertSessionHasErrors(['operation' => 'La cuenta de origen o destino no está dentro de tu alcance.']);

        $this->assertNothingStored();
        $this->assertSame('100.00', $this->balance($foreignSource));
        $this->assertSame('100.00', $this->balance($ownAccount));
    }

    public function test_customer_sees_insufficient_balance_message(): void
    {
        [$customerUser, $ownAccount] = $this->customerWithAccount('10.00');
        $destination = $this->account(Cliente::factory()->create()->id, '0.00');

        $this->actingAs($customerUser)
            ->from(route('accounts.show', $ownAccount))
            ->post(route('accounts.transfer'), $this->payload($ownAccount, $destination, '25.00'))
            ->assertRedirect(route('accounts.show', $ownAccount))
            ->assertSessionHasErrors(['operation' => 'No hay fondos suficientes en la cuenta de origen.']);

        $this->assertNothingStored();
        $this->followingRedirects()->actingAs($customerUser)
            ->from(route('accounts.show', $ownAccount))
            ->post(route('accounts.transfer'), $this->payload($ownAccount, $destination, '25.00'))
            ->assertSee('No hay fondos suficientes en la cuenta de origen.');
    }

    public function test_customer_transfer_blocked_by_fraud_engine_shows_message(): void
    {
        config(['fraud.rules.high_amount.thresholds.COP' => '50.00', 'fraud.rules.new_beneficiary.thresholds.COP' => '50.00', 'fraud.thresholds.block' => 60]);
        [$customerUser, $ownAccount] = $this->customerWithAccount('100.00');
        $destination = $this->account(Cliente::factory()->create()->id, '0.00');

        $this->actingAs($customerUser)
            ->from(route('accounts.show', $ownAccount))
            ->post(route('accounts.transfer'), $this->payload($ownAccount, $destination, '60.00'))
            ->assertSessionHasErrors(['operation' => 'La transferencia fue bloqueada por sospecha de fraude.']);

        $this->assertNothingStored();
        $this->assertSame('100.00', $this->balance($ownAccount));
        $this->assertSame(1, DB::table('fraud_alerts')->count());
    }

    public function test_customer_cannot_transfer_to_blocked_account(): void
    {
        [$customerUser, $ownAccount] = $this->customerWithAccount('100.00');
        $destination = $this->account(Cliente::factory()->create()->id, '0.00', 'bloqueada');

        $this->actingAs($customerUser)
            ->from(route('accounts.show', $ownAccount))
            ->post(route('accounts.transfer'), $this->payload($ownAccount, $destination, '10.00'))
            ->assertSessionHasErrors(['operation' => 'La cuenta de origen o destino no está activa.']);

        $this->assertNothingStored();
    }

    public function test_officer_behavior_is_unchanged(): void
    {
        $officer = $this->user(['manage-accounts', 'view-accounts']);
        $source = $this->account(Cliente::factory()->create()->id, '100.00', 'activa', $officer->id);
        $inScope = $this->account(Cliente::factory()->create()->id, '0.00', 'activa', $officer->id);
        $outOfScope = $this->account(Cliente::factory()->create()->id, '0.00');

        $this->actingAs($officer)->from(route('accounts.show', $source))
            ->post(route('accounts.transfer'), $this->payload($source, $outOfScope, '10.00'))
            ->assertSessionHasErrors(['operation' => 'La cuenta de origen o destino no está dentro de tu alcance.']);
        $this->assertNothingStored();

        $this->actingAs($officer)->from(route('accounts.show', $source))
            ->post(route('accounts.transfer'), $this->payload($source, $inScope, '10.00'))
            ->assertRedirect(route('accounts.show', $source));
        $this->assertSame('90.00', $this->balance($source));
        $this->assertSame('10.00', $this->balance($inScope));

        $this->actingAs($officer)->get(route('accounts.show', $source))->assertSee('Transferir fondos');
    }

    public function test_users_without_customer_or_view_accounts_get_forbidden(): void
    {
        $source = $this->account(Cliente::factory()->create()->id, '100.00');
        $destination = $this->account(Cliente::factory()->create()->id, '0.00');

        foreach ([User::factory()->create(), $this->user(['view-accounts'])] as $user) {
            $this->actingAs($user)->post(route('accounts.transfer'), $this->payload($source, $destination, '10.00'))
                ->assertForbidden();
        }

        $this->assertNothingStored();
    }

    /** @return array{User, int} */
    private function customerWithAccount(string $balance): array
    {
        $customer = Cliente::factory()->create();
        $user = $this->user(['view-accounts']);
        $user->customer()->associate($customer);
        $user->save();

        return [$user, $this->account($customer->id, $balance)];
    }

    private function account(int $customerId, string $balance, string $state = 'activa', ?int $operatorId = null): int
    {
        return DB::table('accounts')->insertGetId([
            'saldo' => $balance, 'moneda' => 'COP', 'estado' => $state, 'tipo' => 'savings', 'familia' => 'personal',
            'customer_id' => $customerId, 'operado_por' => $operatorId ?? User::factory()->create()->id,
            'created_at' => now()->subMonth(), 'updated_at' => now(),
        ]);
    }

    /** @param list<string> $permissions */
    private function user(array $permissions): User
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'transfer-role-'.uniqid()]);
        foreach ($permissions as $name) {
            $role->permissions()->attach(Permission::firstOrCreate(['name' => $name], ['description' => $name]));
        }
        $user->roles()->attach($role);

        return $user;
    }

    /** @return array<string, string|int> */
    private function payload(int $source, int $destination, string $amount): array
    {
        return [
            'source_account_id' => $source, 'destination_account_id' => $destination,
            'currency' => 'COP', 'amount' => $amount, 'request_key' => 'key-'.uniqid(),
        ];
    }

    private function balance(int $accountId): string
    {
        return bcadd((string) DB::table('accounts')->where('id', $accountId)->value('saldo'), '0', 2);
    }

    private function assertNothingStored(): void
    {
        $this->assertSame(0, DB::table('transactions')->count());
        $this->assertSame(0, DB::table('ledger_lines')->count());
        $this->assertSame(0, DB::table('idempotency_keys')->count());
    }
}
