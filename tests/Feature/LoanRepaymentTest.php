<?php

namespace Tests\Feature;

use App\Infrastructure\Persistence\Cliente;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class LoanRepaymentTest extends TestCase
{
    use RefreshDatabase;

    private User $borrower;

    private int $account;

    private int $funding;

    private int $loan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-01-15 10:00:00');
        config()->set('loans.products', ['academic' => ['name' => 'Academic example', 'currency' => 'COP', 'annual_rate' => '0.1200', 'term_months' => 12]]);
        $customer = Cliente::factory()->create();
        $this->borrower = User::factory()->create(['customer_id' => $customer->id]);
        $this->grant($this->borrower, ['request-loans', 'view-loans']);
        $analyst = User::factory()->create();
        $this->grant($analyst, ['view-loans', 'manage-loans']);
        $this->account = $this->account($customer->id, $analyst->id, false, '500000.00');
        $this->funding = $this->account(Cliente::factory()->create()->id, $analyst->id, true, '2000000.00');
        config()->set('loans.funding_account_id', $this->funding);
        $this->loan = DB::table('loans')->insertGetId([
            'borrower_id' => $customer->id, 'destination_account_id' => $this->account, 'applicant_id' => $this->borrower->id,
            'product_id' => 'academic', 'product_name' => 'Academic example', 'currency' => 'COP',
            'annual_rate' => '0.1200', 'term_months' => 12, 'principal' => '1000000.00', 'request_key' => 'application-1',
            'status' => 'approved', 'approved_by' => $analyst->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->actingAs($analyst)->post(route('loans.disburse', $this->loan))->assertRedirect(route('loans.show', $this->loan));
    }

    public function test_disbursement_generates_french_schedule(): void
    {
        $cuotas = DB::table('loan_installments')->where('loan_id', $this->loan)->orderBy('number')->get();

        $this->assertCount(12, $cuotas);
        $this->assertSame('2026-02-15', (string) $cuotas[0]->due_date);
        $this->assertSame('2027-01-15', (string) $cuotas[11]->due_date);
        $this->assertEquals('78848.79', $cuotas[0]->principal);
        $this->assertEquals('10000.00', $cuotas[0]->interest);
        $this->assertSame('1000000.00', $cuotas->reduce(fn (string $s, object $c): string => bcadd($s, (string) $c->principal, 2), '0.00'));
        $this->assertSame(['pending'], $cuotas->pluck('status')->unique()->values()->all());
        $this->actingAs($this->borrower)->get(route('loans.show', $this->loan))
            ->assertOk()->assertSee('Cronograma de pagos')->assertSee('88848.79')->assertSee('Registrar pago');
    }

    public function test_borrower_payment_posts_balanced_ledger_and_is_idempotent(): void
    {
        $payload = ['source_account_id' => $this->account, 'amount' => '88848.79', 'idempotency_key' => 'pay-1'];

        $this->actingAs($this->borrower)->post(route('loans.pay', $this->loan), $payload)->assertRedirect(route('loans.show', $this->loan));
        $this->actingAs($this->borrower)->post(route('loans.pay', $this->loan), $payload)->assertRedirect(route('loans.show', $this->loan));

        $transaction = DB::table('transactions')->where('kind', 'loan_payment')->sole();
        $lines = DB::table('ledger_lines')->where('transaction_id', $transaction->id)->get();
        $this->assertCount(2, $lines);
        $this->assertSame('0.00', bcadd((string) $lines[0]->amount, (string) $lines[1]->amount, 2));
        $this->assertDatabaseHas('accounts', ['id' => $this->account, 'saldo' => '1411151.21']);
        $this->assertDatabaseHas('accounts', ['id' => $this->funding, 'saldo' => '1088848.79']);
        $this->assertDatabaseHas('loan_installments', ['loan_id' => $this->loan, 'number' => 1, 'status' => 'paid']);
        $this->assertDatabaseHas('loan_installments', ['loan_id' => $this->loan, 'number' => 2, 'status' => 'pending']);
    }

    public function test_overpayment_is_rejected_without_side_effects(): void
    {
        $total = DB::table('loan_installments')->where('loan_id', $this->loan)->get()
            ->reduce(fn (string $s, object $c): string => bcadd($s, bcadd((string) $c->principal, (string) $c->interest, 2), 2), '0.00');

        $this->actingAs($this->borrower)->post(route('loans.pay', $this->loan), [
            'source_account_id' => $this->account, 'amount' => bcadd($total, '0.01', 2), 'idempotency_key' => 'pay-over',
        ])->assertSessionHasErrors('loan');

        $this->assertSame(0, DB::table('transactions')->where('kind', 'loan_payment')->count());
        $this->assertDatabaseHas('accounts', ['id' => $this->account, 'saldo' => '1500000.00']);
        $this->assertSame(0, DB::table('loan_installments')->where('status', 'paid')->count());
    }

    public function test_paying_full_outstanding_marks_loan_paid(): void
    {
        $total = DB::table('loan_installments')->where('loan_id', $this->loan)->get()
            ->reduce(fn (string $s, object $c): string => bcadd($s, bcadd((string) $c->principal, (string) $c->interest, 2), 2), '0.00');

        $this->actingAs($this->borrower)->post(route('loans.pay', $this->loan), [
            'source_account_id' => $this->account, 'amount' => $total, 'idempotency_key' => 'pay-all',
        ])->assertRedirect(route('loans.show', $this->loan));

        $this->assertDatabaseHas('loans', ['id' => $this->loan, 'status' => 'paid']);
        $this->assertSame(12, DB::table('loan_installments')->where('status', 'paid')->count());
    }

    public function test_paying_from_another_customers_account_is_rejected_without_side_effects(): void
    {
        $other = $this->account(Cliente::factory()->create()->id, $this->borrower->id, false, '900000.00');

        $this->actingAs($this->borrower)->post(route('loans.pay', $this->loan), [
            'source_account_id' => $other, 'amount' => '100.00', 'idempotency_key' => 'pay-foreign',
        ])->assertSessionHasErrors('loan');

        $this->assertSame(0, DB::table('transactions')->where('kind', 'loan_payment')->count());
        $this->assertDatabaseHas('accounts', ['id' => $other, 'saldo' => '900000.00']);
        $this->assertSame(0, DB::table('idempotency_keys')->where('request_key', 'like', 'loan-payment:%')->count());
    }

    public function test_overdue_command_accrues_late_interest_and_payment_covers_it_first(): void
    {
        $this->travelTo('2026-02-25 08:00:00');
        $this->artisan('loans:mark-overdue')->assertSuccessful();

        $this->assertDatabaseHas('loan_installments', ['loan_id' => $this->loan, 'number' => 1, 'status' => 'overdue', 'late_interest' => '444.24']);
        $this->assertDatabaseHas('loan_installments', ['loan_id' => $this->loan, 'number' => 2, 'status' => 'pending']);
        $this->assertDatabaseHas('loans', ['id' => $this->loan, 'status' => 'overdue']);

        $this->actingAs($this->borrower)->post(route('loans.pay', $this->loan), [
            'source_account_id' => $this->account, 'amount' => '500.00', 'idempotency_key' => 'pay-late-1',
        ])->assertRedirect(route('loans.show', $this->loan));
        $this->assertDatabaseHas('loan_installments', ['loan_id' => $this->loan, 'number' => 1, 'late_interest_paid' => '444.24', 'interest_paid' => '55.76', 'principal_paid' => '0.00', 'status' => 'overdue']);

        $this->actingAs($this->borrower)->post(route('loans.pay', $this->loan), [
            'source_account_id' => $this->account, 'amount' => '88793.03', 'idempotency_key' => 'pay-late-2',
        ])->assertRedirect(route('loans.show', $this->loan));
        $this->assertDatabaseHas('loan_installments', ['loan_id' => $this->loan, 'number' => 1, 'status' => 'paid']);
        $this->assertDatabaseHas('loans', ['id' => $this->loan, 'status' => 'disbursed']);
    }

    public function test_mark_overdue_is_scheduled_daily(): void
    {
        $event = collect(app(Schedule::class)->events())->first(fn ($e): bool => str_contains((string) $e->command, 'loans:mark-overdue'));

        $this->assertNotNull($event);
        $this->assertSame('0 0 * * *', $event->expression);
    }

    private function grant(User $user, array $permissions): void
    {
        $role = Role::create(['name' => 'loan-role-'.$user->id]);
        foreach ($permissions as $permission) {
            $role->permissions()->attach(Permission::firstOrCreate(['name' => $permission]));
        }
        $user->roles()->attach($role);
    }

    private function account(int $customerId, int $operatorId, bool $internal, string $balance): int
    {
        return DB::table('accounts')->insertGetId([
            'saldo' => $balance, 'moneda' => 'COP', 'estado' => 'activa', 'tipo' => 'savings', 'familia' => 'personal',
            'customer_id' => $customerId, 'operado_por' => $operatorId, 'es_interna' => $internal,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
