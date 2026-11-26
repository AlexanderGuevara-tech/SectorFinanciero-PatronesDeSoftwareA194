<?php

namespace Tests\Feature;

use App\Infrastructure\Persistence\Cliente;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class InvestmentTest extends TestCase
{
    use RefreshDatabase;

    private User $investor;

    private int $customer;

    private int $account;

    private int $internal;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-01-01 10:00:00');
        $this->customer = Cliente::factory()->create()->id;
        $this->investor = User::factory()->create(['customer_id' => $this->customer]);
        $this->grant($this->investor, ['manage-investments']);
        $this->account = $this->account($this->customer, false, '2000000.00');
        $this->internal = $this->account(Cliente::factory()->create()->id, true, '5000000.00');
        config()->set('inversiones.account_id', $this->internal);
    }

    public function test_opening_posts_balanced_ledger_and_is_idempotent(): void
    {
        $payload = $this->payload();

        $this->actingAs($this->investor)->post(route('investments.store'), $payload)->assertRedirect();
        $this->actingAs($this->investor)->post(route('investments.store'), $payload)->assertRedirect();

        $investment = DB::table('investments')->sole();
        $this->assertSame('active', $investment->status);
        $this->assertEquals('0.1000', $investment->annual_rate);
        $this->assertEquals('50000.00', $investment->expected_interest);
        $this->assertSame('2026-06-30', substr((string) $investment->maturity_date, 0, 10));
        $transaction = DB::table('transactions')->where('kind', 'investment_open')->sole();
        $lines = DB::table('ledger_lines')->where('transaction_id', $transaction->id)->get();
        $this->assertCount(2, $lines);
        $this->assertSame('0.00', bcadd((string) $lines[0]->amount, (string) $lines[1]->amount, 2));
        $this->assertDatabaseHas('accounts', ['id' => $this->account, 'saldo' => '1000000.00']);
        $this->assertDatabaseHas('accounts', ['id' => $this->internal, 'saldo' => '6000000.00']);
        $this->actingAs($this->investor)->get(route('investments.show', $investment->id))
            ->assertOk()->assertSee('Plazo fijo (CDT)')->assertSee('50000.00')->assertSee('Cancelar anticipadamente');
    }

    public function test_amount_below_minimum_is_rejected_without_side_effects(): void
    {
        $this->actingAs($this->investor)->post(route('investments.store'), $this->payload(['amount' => '99999.99']))
            ->assertSessionHasErrors('amount');

        $this->assertNoSideEffects();
    }

    public function test_invalid_term_is_rejected_without_side_effects(): void
    {
        $this->actingAs($this->investor)->post(route('investments.store'), $this->payload(['term_days' => 120]))
            ->assertSessionHasErrors('term_days');

        $this->assertNoSideEffects();
    }

    public function test_foreign_internal_and_underfunded_accounts_are_rejected_without_side_effects(): void
    {
        $foreign = $this->account(Cliente::factory()->create()->id, false, '9000000.00');
        $ownInternal = $this->account($this->customer, true, '9000000.00');

        foreach ([['source_account_id' => $foreign], ['source_account_id' => $ownInternal], ['amount' => '2000000.01']] as $i => $override) {
            $this->actingAs($this->investor)->post(route('investments.store'), $this->payload([...$override, 'idempotency_key' => 'bad-'.$i]))
                ->assertSessionHasErrors('investment');
        }

        $this->assertNoSideEffects();
        $this->assertDatabaseHas('accounts', ['id' => $foreign, 'saldo' => '9000000.00']);
    }

    public function test_settlement_command_pays_principal_plus_interest_and_is_idempotent(): void
    {
        $this->actingAs($this->investor)->post(route('investments.store'), $this->payload())->assertRedirect();
        $id = DB::table('investments')->value('id');

        $this->travelTo('2026-06-29 09:00:00');
        $this->artisan('investments:settle-matured')->assertSuccessful();
        $this->assertDatabaseHas('investments', ['id' => $id, 'status' => 'active']);

        $this->travelTo('2026-06-30 09:00:00');
        $this->artisan('investments:settle-matured')->assertSuccessful();
        $this->artisan('investments:settle-matured')->assertSuccessful();

        $this->assertDatabaseHas('investments', ['id' => $id, 'status' => 'matured', 'paid_interest' => '50000.00']);
        $this->assertSame(1, DB::table('transactions')->where('kind', 'investment_settle')->count());
        $this->assertDatabaseHas('accounts', ['id' => $this->account, 'saldo' => '2050000.00']);
        $this->assertDatabaseHas('accounts', ['id' => $this->internal, 'saldo' => '4950000.00']);
    }

    public function test_settlement_is_scheduled_daily_without_overlapping(): void
    {
        $event = collect(app(Schedule::class)->events())->first(fn ($e): bool => str_contains((string) $e->command, 'investments:settle-matured'));

        $this->assertNotNull($event);
        $this->assertSame('0 0 * * *', $event->expression);
        $this->assertTrue($event->withoutOverlapping);
    }

    public function test_early_cancellation_pays_principal_and_half_of_accrued_interest(): void
    {
        $this->actingAs($this->investor)->post(route('investments.store'), $this->payload())->assertRedirect();
        $id = DB::table('investments')->value('id');

        $this->travelTo('2026-04-01 09:00:00');
        $this->actingAs($this->investor)->post(route('investments.cancel', $id))->assertRedirect(route('investments.show', $id));
        $this->actingAs($this->investor)->post(route('investments.cancel', $id))->assertSessionHasErrors('investment');

        // 90 days accrued: 1,000,000 x 10% x 90/360 = 25,000.00; half forfeited.
        $this->assertDatabaseHas('investments', ['id' => $id, 'status' => 'cancelled', 'paid_interest' => '12500.00']);
        $this->assertSame(1, DB::table('transactions')->where('kind', 'investment_cancel')->count());
        $this->assertDatabaseHas('accounts', ['id' => $this->account, 'saldo' => '2012500.00']);
    }

    public function test_other_customer_cannot_cancel(): void
    {
        $this->actingAs($this->investor)->post(route('investments.store'), $this->payload())->assertRedirect();
        $id = DB::table('investments')->value('id');
        $intruder = User::factory()->create(['customer_id' => Cliente::factory()->create()->id]);
        $this->grant($intruder, ['manage-investments']);

        $this->actingAs($intruder)->post(route('investments.cancel', $id))->assertSessionHasErrors('investment');
        $this->actingAs($intruder)->get(route('investments.show', $id))->assertNotFound();

        $this->assertDatabaseHas('investments', ['id' => $id, 'status' => 'active']);
        $this->assertSame(0, DB::table('transactions')->where('kind', 'investment_cancel')->count());
    }

    public function test_matured_investment_cannot_be_cancelled(): void
    {
        $this->actingAs($this->investor)->post(route('investments.store'), $this->payload())->assertRedirect();
        $id = DB::table('investments')->value('id');
        $this->travelTo('2026-07-01 09:00:00');
        $this->artisan('investments:settle-matured')->assertSuccessful();

        $this->actingAs($this->investor)->post(route('investments.cancel', $id))->assertSessionHasErrors('investment');

        $this->assertDatabaseHas('investments', ['id' => $id, 'status' => 'matured']);
        $this->assertSame(0, DB::table('transactions')->where('kind', 'investment_cancel')->count());
    }

    public function test_user_without_permission_cannot_open(): void
    {
        $user = User::factory()->create(['customer_id' => $this->customer]);

        $this->actingAs($user)->post(route('investments.store'), $this->payload())->assertForbidden();
        $this->assertNoSideEffects();
    }

    public function test_dashboard_entry_is_active_and_permission_is_seeded_for_customer_role(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $customerRole = Role::where('name', 'customer')->firstOrFail();
        $this->assertContains('manage-investments', $customerRole->permissions->pluck('name')->all());
        $this->assertSame(1, Permission::where('name', 'manage-investments')->count());
        $this->actingAs($this->investor)->get(route('dashboard'))->assertSee('href="'.route('investments.index').'"', false);
        $this->actingAs($this->investor)->get(route('investments.index'))->assertOk()->assertSee('Abrir plazo fijo');
    }

    /** @param array<string, mixed> $override */
    private function payload(array $override = []): array
    {
        return [...['source_account_id' => $this->account, 'amount' => '1000000.00', 'term_days' => 180, 'idempotency_key' => 'open-1'], ...$override];
    }

    private function assertNoSideEffects(): void
    {
        $this->assertSame(0, DB::table('investments')->count());
        $this->assertSame(0, DB::table('transactions')->count());
        $this->assertSame(0, DB::table('idempotency_keys')->count());
        $this->assertDatabaseHas('accounts', ['id' => $this->account, 'saldo' => '2000000.00']);
        $this->assertDatabaseHas('accounts', ['id' => $this->internal, 'saldo' => '5000000.00']);
    }

    private function grant(User $user, array $permissions): void
    {
        $role = Role::create(['name' => 'investment-role-'.$user->id]);
        foreach ($permissions as $permission) {
            $role->permissions()->attach(Permission::firstOrCreate(['name' => $permission]));
        }
        $user->roles()->attach($role);
    }

    private function account(int $customerId, bool $internal, string $balance): int
    {
        return DB::table('accounts')->insertGetId([
            'saldo' => $balance, 'moneda' => 'COP', 'estado' => 'activa', 'tipo' => 'savings', 'familia' => 'personal',
            'customer_id' => $customerId, 'operado_por' => $this->investor->id, 'es_interna' => $internal,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
