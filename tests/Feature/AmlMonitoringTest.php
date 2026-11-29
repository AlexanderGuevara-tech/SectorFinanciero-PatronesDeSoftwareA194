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

final class AmlMonitoringTest extends TestCase
{
    use RefreshDatabase;

    private User $actor;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'compliance.aml.structuring.thresholds' => ['COP' => '10000000.00'],
            'compliance.aml.structuring.margin_percent' => '10',
            'compliance.aml.structuring.min_count' => 3,
            'compliance.aml.structuring.window_days' => 7,
            'compliance.aml.income_mismatch.multiplier' => '3',
            'compliance.aml.income_mismatch.window_days' => 30,
            'compliance.aml.high_risk_large_movement.thresholds' => ['COP' => '20000000.00'],
            'compliance.aml.high_risk_large_movement.window_days' => 30,
        ]);
        $this->actor = User::factory()->create();
    }

    #[Test]
    public function the_command_creates_open_cases_from_ledger_activity_and_is_idempotent(): void
    {
        $structured = $this->customerAccount();
        foreach (['9500000.00', '9600000.00', '9900000.00'] as $amount) {
            $this->movement('cash_deposit', $structured, $amount, '2026-11-27 10:00:00');
        }
        $earner = $this->customerAccount(income: '1000000.00');
        $this->movement('transfer', $earner, '3000000.01', '2026-11-20 10:00:00');
        $highRisk = $this->customerAccount(risk: 'high');
        $this->movement('transfer', $highRisk, '-20000000.00', '2026-11-28 10:00:00');
        $quiet = $this->customerAccount(income: '1000000.00');
        $this->movement('cash_deposit', $quiet, '3000000.00', '2026-11-20 10:00:00');

        $this->artisan('aml:monitor', ['--date' => '2026-11-29'])
            ->expectsOutput('Casos AML creados: 3')
            ->assertSuccessful();

        $cases = DB::table('aml_cases')->orderBy('id')->get();
        $this->assertSame(['structuring', 'income_mismatch', 'high_risk_large_movement'], $cases->pluck('rule_code')->all());
        $this->assertSame([$this->customerOf($structured), $this->customerOf($earner), $this->customerOf($highRisk)], $cases->pluck('customer_id')->map(fn ($id): int => (int) $id)->all());
        $first = $cases->first();
        $this->assertSame('open', $first->status);
        $this->assertSame('29000000.00', bcadd((string) $first->amount, '0', 2));
        $this->assertSame('COP', $first->currency);
        $this->assertSame('2026-11-23', substr((string) $first->period_start, 0, 10));
        $this->assertSame('2026-11-29', substr((string) $first->period_end, 0, 10));
        $this->assertSame(3, json_decode((string) $first->details, true)['count']);

        $this->artisan('aml:monitor', ['--date' => '2026-11-29'])
            ->expectsOutput('Casos AML creados: 0')
            ->assertSuccessful();
        $this->assertSame(3, DB::table('aml_cases')->count());
    }

    #[Test]
    public function consecutive_daily_runs_do_not_duplicate_an_open_case_for_the_same_cluster(): void
    {
        $structured = $this->customerAccount();
        foreach (['9500000.00', '9600000.00', '9900000.00'] as $amount) {
            $this->movement('cash_deposit', $structured, $amount, '2026-11-27 10:00:00');
        }

        $this->artisan('aml:monitor', ['--date' => '2026-11-29'])->expectsOutput('Casos AML creados: 1')->assertSuccessful();
        $this->artisan('aml:monitor', ['--date' => '2026-11-30'])->expectsOutput('Casos AML creados: 0')->assertSuccessful();
        $this->assertSame(1, DB::table('aml_cases')->count());

        DB::table('aml_cases')->update(['status' => 'dismissed']);
        foreach (['9500000.00', '9600000.00', '9900000.00'] as $amount) {
            $this->movement('cash_deposit', $structured, $amount, '2026-12-01 10:00:00');
        }

        $this->artisan('aml:monitor', ['--date' => '2026-12-01'])->expectsOutput('Casos AML creados: 1')->assertSuccessful();
        $this->assertSame(1, DB::table('aml_cases')->where('status', 'open')->count());
        $this->assertSame(2, DB::table('aml_cases')->count());
    }

    #[Test]
    public function internal_accounts_and_movements_outside_the_window_are_ignored(): void
    {
        $internal = DB::table('accounts')->insertGetId([
            'saldo' => '0', 'moneda' => 'COP', 'estado' => 'activa', 'tipo' => 'cash', 'familia' => 'personal', 'es_interna' => true,
            'customer_id' => null, 'created_at' => now(), 'updated_at' => now(),
        ]);
        foreach (['9500000.00', '9600000.00', '9900000.00'] as $amount) {
            $this->movement('cash_deposit', $internal, $amount, '2026-11-27 10:00:00');
        }
        $old = $this->customerAccount();
        foreach (['9500000.00', '9600000.00', '9900000.00'] as $amount) {
            $this->movement('cash_deposit', $old, $amount, '2026-11-01 10:00:00');
        }

        $this->artisan('aml:monitor', ['--date' => '2026-11-29'])
            ->expectsOutput('Casos AML creados: 0')
            ->assertSuccessful();
        $this->assertSame(0, DB::table('aml_cases')->count());
    }

    #[Test]
    public function the_monitor_is_scheduled_daily(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('aml:monitor')->assertSuccessful();
    }

    #[Test]
    public function compliance_users_see_cases_with_simulation_copy(): void
    {
        $caseId = $this->openCase();

        $this->actingAs($this->userWith(['manage-compliance']))->get(route('compliance.aml.index'))
            ->assertOk()
            ->assertSee('Monitoreo AML')
            ->assertSee('simulación')
            ->assertSee('structuring')
            ->assertSee(route('compliance.aml.resolve', $caseId), false);
    }

    #[Test]
    public function users_without_permission_get_403_on_index_and_resolve(): void
    {
        $caseId = $this->openCase();
        $user = $this->userWith([]);

        $this->actingAs($user)->get(route('compliance.aml.index'))->assertForbidden();
        $this->actingAs($user)->post(route('compliance.aml.resolve', $caseId), ['resolution' => 'reported', 'note' => 'x'])->assertForbidden();
        $this->assertSame('open', DB::table('aml_cases')->where('id', $caseId)->value('status'));
    }

    #[Test]
    public function a_compliance_user_resolves_a_case_once(): void
    {
        $caseId = $this->openCase();
        $reviewer = $this->userWith(['manage-compliance']);

        $this->actingAs($reviewer)->post(route('compliance.aml.resolve', $caseId), ['resolution' => 'reported', 'note' => 'Enviado a UIAF (simulado)'])
            ->assertRedirect(route('compliance.aml.index'))
            ->assertSessionHas('exito', 'Caso AML resuelto.');

        $case = DB::table('aml_cases')->find($caseId);
        $this->assertSame('reported', $case->status);
        $this->assertSame($reviewer->id, (int) $case->reviewed_by);
        $this->assertNotNull($case->reviewed_at);
        $this->assertSame('Enviado a UIAF (simulado)', $case->review_note);

        $this->actingAs($reviewer)->post(route('compliance.aml.resolve', $caseId), ['resolution' => 'dismissed', 'note' => 'otra'])
            ->assertSessionHasErrors(['case' => 'El caso ya fue resuelto.']);
        $this->assertSame('reported', DB::table('aml_cases')->where('id', $caseId)->value('status'));
    }

    #[Test]
    public function resolving_requires_a_valid_resolution_and_a_note(): void
    {
        $caseId = $this->openCase();
        $reviewer = $this->userWith(['manage-compliance']);

        $this->actingAs($reviewer)->post(route('compliance.aml.resolve', $caseId), ['resolution' => 'open', 'note' => ''])
            ->assertSessionHasErrors(['resolution', 'note']);
        $this->assertSame('open', DB::table('aml_cases')->where('id', $caseId)->value('status'));
        $this->assertNull(DB::table('aml_cases')->where('id', $caseId)->value('reviewed_by'));
    }

    #[Test]
    public function the_dashboard_compliance_card_is_active_and_links_for_compliance_users(): void
    {
        $this->actingAs($this->userWith(['manage-compliance']))->get(route('dashboard'))
            ->assertSee('Cumplimiento / KYC-AML')
            ->assertSee('href="'.route('compliance.kyc.index').'"', false)
            ->assertSee('href="'.route('compliance.aml.index').'"', false)
            ->assertSee('Cumplimiento AML');

        $this->actingAs($this->userWith([]))->get(route('dashboard'))
            ->assertDontSee('href="'.route('compliance.aml.index').'"', false);
    }

    private function openCase(): int
    {
        return (int) DB::table('aml_cases')->insertGetId([
            'customer_id' => Cliente::factory()->create()->id, 'rule_code' => 'structuring', 'description' => 'Prueba',
            'amount' => '29000000.00', 'currency' => 'COP', 'period_start' => '2026-11-23', 'period_end' => '2026-11-29',
            'status' => 'open', 'details' => '{}', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function customerAccount(string $risk = 'low', ?string $income = null): int
    {
        $customer = Cliente::factory()->create(['kyc_risk_level' => $risk]);
        DB::table('customers')->where('id', $customer->id)->update(['monthly_income' => $income, 'income_currency' => $income === null ? null : 'COP']);

        return $this->account($customer->id);
    }

    private function account(int $customerId): int
    {
        return (int) DB::table('accounts')->insertGetId([
            'saldo' => '0.00', 'moneda' => 'COP', 'estado' => 'activa', 'tipo' => 'savings', 'familia' => 'personal',
            'customer_id' => $customerId, 'operado_por' => $this->actor->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function customerOf(int $accountId): int
    {
        return (int) DB::table('accounts')->where('id', $accountId)->value('customer_id');
    }

    private function movement(string $kind, int $accountId, string $amount, string $at): void
    {
        $counterpart = $this->account(Cliente::factory()->create()->id);
        $transactionId = DB::table('transactions')->insertGetId([
            'kind' => $kind, 'currency' => 'COP', 'actor_id' => $this->actor->id,
            'source_account_id' => $counterpart, 'destination_account_id' => $accountId, 'created_at' => $at, 'updated_at' => $at,
        ]);
        DB::table('ledger_lines')->insert([
            'transaction_id' => $transactionId, 'account_id' => $accountId, 'amount' => $amount, 'currency' => 'COP',
            'actor_id' => $this->actor->id, 'created_at' => $at, 'updated_at' => $at,
        ]);
    }

    /** @param list<string> $permissions */
    private function userWith(array $permissions): User
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'aml-role-'.uniqid()]);
        foreach ($permissions as $name) {
            $role->permissions()->attach(Permission::firstOrCreate(['name' => $name], ['description' => $name]));
        }
        $user->roles()->attach($role);

        return $user;
    }
}
