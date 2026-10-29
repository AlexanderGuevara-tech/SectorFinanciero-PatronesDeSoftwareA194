<?php

namespace Tests\Feature\Api;

use App\Infrastructure\Persistence\Cliente;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TransferTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function token_issuance_returns_401_without_an_authenticated_session(): void
    {
        $this->postJson('/api/tokens')->assertUnauthorized();
    }

    #[Test]
    public function token_issuance_returns_403_without_manage_accounts_permission(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/api/tokens')->assertForbidden();
    }

    #[Test]
    public function an_authorized_session_can_issue_a_bearer_token_once(): void
    {
        $officer = $this->officer();

        $response = $this->actingAs($officer)->postJson('/api/tokens');

        $response->assertCreated()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonStructure(['token']);
        $this->assertStringContainsString('|', $response->json('token'));
        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $officer->id,
            'name' => 'student-api-client',
        ]);
    }

    #[Test]
    public function an_authorized_bearer_token_can_transfer_and_replay_idempotently(): void
    {
        $officer = $this->officer();
        [$source, $destination] = $this->accountsOperatedBy($officer);
        $token = $officer->createToken('test-client', ['transfer:execute'])->plainTextToken;
        $payload = [
            'source_account_id' => $source,
            'destination_account_id' => $destination,
            'currency' => 'COP',
            'amount' => '25.00',
            'request_key' => 'api-transfer-1',
        ];

        $response = $this->withToken($token)->postJson('/api/accounts/transfer', $payload);
        $replay = $this->withToken($token)->postJson('/api/accounts/transfer', $payload);

        $response->assertCreated()->assertJsonStructure(['transaction_id']);
        $replay->assertCreated()->assertJsonPath('transaction_id', $response->json('transaction_id'));
        $this->assertSame('75.00', $this->balance($source));
        $this->assertSame('25.00', $this->balance($destination));
        $this->assertDatabaseCount('transactions', 1);
        $this->assertDatabaseCount('ledger_lines', 2);
    }

    #[Test]
    public function transfer_returns_401_without_a_bearer_token(): void
    {
        $this->postJson('/api/accounts/transfer')->assertUnauthorized();
    }

    #[Test]
    public function transfer_returns_401_for_an_invalid_bearer_token(): void
    {
        $this->withToken('invalid-token')->postJson('/api/accounts/transfer')->assertUnauthorized();
    }

    #[Test]
    public function transfer_returns_403_for_a_token_user_without_manage_accounts(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test-client', ['transfer:execute'])->plainTextToken;

        $this->withToken($token)->postJson('/api/accounts/transfer')->assertForbidden();
    }

    #[Test]
    public function transfer_returns_validation_errors_for_an_invalid_payload(): void
    {
        $officer = $this->officer();
        $token = $officer->createToken('test-client', ['transfer:execute'])->plainTextToken;

        $this->withToken($token)->postJson('/api/accounts/transfer', [
            'source_account_id' => 'not-an-account',
            'amount' => '25',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors([
                'source_account_id',
                'destination_account_id',
                'currency',
                'amount',
                'request_key',
            ]);
    }

    #[Test]
    public function a_bearer_token_can_revoke_itself(): void
    {
        $officer = $this->officer();
        $newToken = $officer->createToken('test-client', ['transfer:execute']);

        $this->withToken($newToken->plainTextToken)->deleteJson('/api/tokens/current')->assertOk();
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $newToken->accessToken->id]);

        Auth::forgetGuards();

        $this->withToken($newToken->plainTextToken)->postJson('/api/accounts/transfer')->assertUnauthorized();
    }

    private function officer(): User
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'api-officer-'.uniqid()]);
        $permission = Permission::firstOrCreate(['name' => 'manage-accounts']);
        $role->permissions()->attach($permission);
        $user->roles()->attach($role);

        return $user;
    }

    /** @return array{int, int} */
    private function accountsOperatedBy(User $officer): array
    {
        $customer = Cliente::factory()->create();
        $otherCustomer = Cliente::factory()->create();
        $create = static fn (int $customerId, string $balance): int => DB::table('accounts')->insertGetId([
            'saldo' => $balance,
            'moneda' => 'COP',
            'estado' => 'activa',
            'tipo' => 'savings',
            'familia' => 'personal',
            'customer_id' => $customerId,
            'operado_por' => $officer->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$create($customer->id, '100.00'), $create($otherCustomer->id, '0.00')];
    }

    private function balance(int $accountId): string
    {
        return bcadd((string) DB::table('accounts')->where('id', $accountId)->value('saldo'), '0', 2);
    }
}
