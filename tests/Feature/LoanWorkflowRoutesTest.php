<?php

namespace Tests\Feature;

use App\Infrastructure\Persistence\Cliente;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class LoanWorkflowRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_submit_and_view_a_request_for_their_own_account(): void
    {
        config()->set('loans.products', ['academic' => ['name' => 'Academic example', 'currency' => 'COP', 'annual_rate' => '0.0500', 'term_months' => 12]]);
        [$customer, $account] = $this->customerWithAccount();
        $this->grant($customer, ['request-loans', 'view-loans']);

        $response = $this->actingAs($customer)->post(route('loans.store'), [
            'destination_account_id' => $account,
            'product_id' => 'academic',
            'principal' => '25.00',
        ]);

        $response->assertRedirect();
        $loanId = (int) DB::table('loans')->value('id');
        $this->assertDatabaseHas('loans', ['id' => $loanId, 'borrower_id' => $customer->customer_id, 'applicant_id' => $customer->id, 'status' => 'pending']);
        $this->actingAs($customer)->get(route('loans.index'))->assertOk()->assertSee('Academic example');
        $this->actingAs($customer)->get(route('loans.show', $loanId))->assertOk()->assertSee('25.00');
    }

    public function test_customer_cannot_submit_another_customers_account_or_forge_borrower_identity(): void
    {
        config()->set('loans.products', ['academic' => ['name' => 'Academic example', 'currency' => 'COP', 'annual_rate' => '0.0500', 'term_months' => 12]]);
        [$customer] = $this->customerWithAccount();
        [$otherCustomer, $foreignAccount] = $this->customerWithAccount();
        $this->grant($customer, ['request-loans']);

        $this->actingAs($customer)->post(route('loans.store'), [
            'destination_account_id' => $foreignAccount,
            'product_id' => 'academic',
            'principal' => '25.00',
            'borrower_id' => $otherCustomer->customer_id,
        ])->assertSessionHasErrors(['borrower_id']);
        $this->actingAs($customer)->post(route('loans.store'), [
            'destination_account_id' => $foreignAccount,
            'product_id' => 'academic',
            'principal' => '25.00',
        ])->assertSessionHasErrors(['loan']);
        $this->assertSame(0, DB::table('loans')->count());
    }

    public function test_analyst_can_approve_reject_and_only_approver_can_disburse(): void
    {
        config()->set('loans.products', ['academic' => ['name' => 'Academic example', 'currency' => 'COP', 'annual_rate' => '0.0500', 'term_months' => 12]]);
        [$customer, $destination] = $this->customerWithAccount();
        $applicant = User::factory()->create();
        $analyst = User::factory()->create();
        $otherAnalyst = User::factory()->create();
        $this->grant($analyst, ['view-loans', 'manage-loans']);
        $this->grant($otherAnalyst, ['view-loans', 'manage-loans']);
        $this->account($customer->customer_id, $analyst->id);
        $fundingCustomer = Cliente::factory()->create();
        $funding = $this->account($fundingCustomer->id, $analyst->id, true, '100.00');
        config()->set('loans.funding_account_id', $funding);
        $pending = $this->loan($customer->customer_id, $destination, $applicant->id);
        $rejected = $this->loan($customer->customer_id, $destination, $applicant->id, 'application-rejected');

        $this->actingAs($analyst)->get(route('loans.show', $pending))
            ->assertOk()
            ->assertDontSee('Clave de solicitud')
            ->assertDontSee('application-approved')
            ->assertSee('¿Confirmás la aprobación de este préstamo?', false)
            ->assertSee('¿Confirmás el rechazo de este préstamo?', false);
        $this->actingAs($analyst)->get(route('loans.index'))->assertOk()->assertSee('Cola de solicitudes');
        $this->actingAs($analyst)->post(route('loans.approve', $pending))->assertRedirect(route('loans.show', $pending));
        $this->actingAs($otherAnalyst)->post(route('loans.disburse', $pending))->assertSessionHasErrors('loan');
        $this->actingAs($analyst)->post(route('loans.disburse', $pending))->assertRedirect(route('loans.show', $pending));
        $this->assertDatabaseHas('loans', ['id' => $pending, 'status' => 'disbursed']);
        $this->actingAs($analyst)->post(route('loans.reject', $rejected))->assertRedirect(route('loans.show', $rejected));
        $this->assertDatabaseHas('loans', ['id' => $rejected, 'status' => 'rejected']);
    }

    public function test_loan_officer_queue_contains_loans_of_every_customer(): void
    {
        [$inScopeCustomer, $inScopeDestination] = $this->customerWithAccount();
        [$outOfScopeCustomer, $outOfScopeDestination] = $this->customerWithAccount();
        $analyst = User::factory()->create();
        $otherAnalyst = User::factory()->create();
        $this->grant($analyst, ['view-loans', 'manage-loans']);
        $this->account($inScopeCustomer->customer_id, $analyst->id);
        $this->account($outOfScopeCustomer->customer_id, $otherAnalyst->id);
        $inScopeLoan = $this->loan($inScopeCustomer->customer_id, $inScopeDestination, $inScopeCustomer->id);
        $outOfScopeLoan = $this->loan($outOfScopeCustomer->customer_id, $outOfScopeDestination, $outOfScopeCustomer->id, 'application-out-of-scope');

        $this->actingAs($analyst)->get(route('loans.index'))
            ->assertOk()
            ->assertSee('Cola de solicitudes')
            ->assertSee('#'.$inScopeLoan)
            ->assertSee('#'.$outOfScopeLoan);
    }

    public function test_reader_without_manage_loans_queue_only_contains_loans_for_customers_they_operate(): void
    {
        [$inScopeCustomer, $inScopeDestination] = $this->customerWithAccount();
        [$outOfScopeCustomer, $outOfScopeDestination] = $this->customerWithAccount();
        $reader = User::factory()->create();
        $otherAnalyst = User::factory()->create();
        $this->grant($reader, ['view-loans']);
        $this->account($inScopeCustomer->customer_id, $reader->id);
        $this->account($outOfScopeCustomer->customer_id, $otherAnalyst->id);
        $inScopeLoan = $this->loan($inScopeCustomer->customer_id, $inScopeDestination, $inScopeCustomer->id);
        $outOfScopeLoan = $this->loan($outOfScopeCustomer->customer_id, $outOfScopeDestination, $outOfScopeCustomer->id, 'application-out-of-scope');

        $this->actingAs($reader)->get(route('loans.index'))
            ->assertOk()
            ->assertSee('#'.$inScopeLoan)
            ->assertDontSee('#'.$outOfScopeLoan);
    }

    public function test_user_without_loan_permissions_cannot_operate_the_queue_or_submit(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('loans.index'))->assertForbidden();
        $this->actingAs($user)->post(route('loans.store'), [])->assertForbidden();
    }

    /** @return array{User, int} */
    private function customerWithAccount(): array
    {
        $customer = Cliente::factory()->create();
        $user = User::factory()->create(['customer_id' => $customer->id]);
        $account = $this->account($customer->id, $user->id);

        return [$user, $account];
    }

    private function grant(User $user, array $permissions): void
    {
        $role = Role::create(['name' => 'loan-role-'.$user->id]);
        foreach ($permissions as $permission) {
            $record = Permission::firstOrCreate(['name' => $permission]);
            $role->permissions()->attach($record);
        }
        $user->roles()->attach($role);
    }

    private function account(int $customerId, int $operatorId, bool $internal = false, string $balance = '0.00'): int
    {
        return DB::table('accounts')->insertGetId([
            'saldo' => $balance, 'moneda' => 'COP', 'estado' => 'activa', 'tipo' => 'savings', 'familia' => 'personal',
            'customer_id' => $customerId, 'operado_por' => $operatorId, 'es_interna' => $internal,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function loan(int $borrowerId, int $destination, int $applicantId, string $key = 'application-approved'): int
    {
        return DB::table('loans')->insertGetId([
            'borrower_id' => $borrowerId, 'destination_account_id' => $destination, 'applicant_id' => $applicantId,
            'product_id' => 'academic', 'product_name' => 'Academic example', 'currency' => 'COP',
            'annual_rate' => '0.0500', 'term_months' => 12, 'principal' => '25.00', 'request_key' => $key,
            'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
