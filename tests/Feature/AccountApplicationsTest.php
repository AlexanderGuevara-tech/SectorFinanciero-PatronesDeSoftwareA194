<?php

namespace Tests\Feature;

use App\Infrastructure\Persistence\Cliente;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountApplicationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_application_form_has_associated_labels_and_customer_select(): void
    {
        $reviewer = $this->reviewer();

        $this->actingAs($reviewer)->get(route('accounts.index'))
            ->assertOk()
            ->assertSee('for="account-customer"', false)
            ->assertSee('id="account-customer"', false)
            ->assertDontSee('id="personal-applicant-fields"', false)
            ->assertDontSee('id="business-applicant-fields"', false)
            ->assertSee('applicantType.addEventListener', false);
    }

    public function test_account_application_validation_errors_render_for_customer(): void
    {
        $reviewer = $this->reviewer();

        $this->followingRedirects()->actingAs($reviewer)->from(route('accounts.index'))->post(route('accounts.store'), [
            'tipo' => 'savings',
            'familia' => 'personal',
            'customer_id' => 999999,
        ])->assertOk()
            ->assertSee('id="account-customer"', false)
            ->assertSee('validation.exists');

        $this->assertDatabaseCount('account_applications', 0);
        $this->assertDatabaseCount('accounts', 0);
    }

    public function test_personal_submission_creates_a_pending_application_without_an_account(): void
    {
        $reviewer = $this->reviewer();
        $customer = Cliente::factory()->create(['name' => 'Ada Lovelace']);

        $response = $this->actingAs($reviewer)->post(route('accounts.store'), [
            'tipo' => 'savings',
            'familia' => 'personal',
            'customer_id' => $customer->id,
        ]);

        $response->assertRedirect(route('account-applications.index'));
        $this->assertDatabaseHas('account_applications', [
            'applicant_type' => 'person',
            'status' => 'pending',
            'customer_id' => $customer->id,
            'applicant_data->name' => 'Ada Lovelace',
        ]);
        $this->assertDatabaseCount('accounts', 0);
    }

    public function test_submission_links_the_selected_registered_customer(): void
    {
        $reviewer = $this->reviewer();
        $customer = Cliente::factory()->create();

        $this->actingAs($reviewer)->post(route('accounts.store'), [
            'tipo' => 'savings',
            'familia' => 'personal',
            'customer_id' => $customer->id,
        ])->assertRedirect(route('account-applications.index'))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('account_applications', ['customer_id' => $customer->id, 'status' => 'pending']);
        $this->assertDatabaseCount('accounts', 0);
        $this->assertDatabaseCount('customers', 1);
    }

    public function test_approval_uses_the_stored_customer_and_does_not_create_one(): void
    {
        $reviewer = $this->reviewer();
        $storedCustomer = Cliente::factory()->create();
        Cliente::factory()->create(['name' => 'Unrelated Customer', 'doc_type' => 'CC', 'doc_number' => 'UNRELATED-100']);
        $applicationId = $this->createTestApplication($storedCustomer->id);

        $this->actingAs($reviewer)->post(route('account-applications.approve', $applicationId))
            ->assertRedirect(route('account-applications.index'));

        $this->assertDatabaseCount('customers', 2);
        $this->assertDatabaseHas('accounts', ['customer_id' => $storedCustomer->id, 'tipo' => 'savings']);
        $this->assertDatabaseHas('account_applications', ['id' => $applicationId, 'customer_id' => $storedCustomer->id]);
    }

    public function test_personal_application_requires_a_customer(): void
    {
        $reviewer = $this->reviewer();

        $this->actingAs($reviewer)->post(route('accounts.store'), [
            'tipo' => 'savings',
            'familia' => 'personal',
        ])->assertRedirect()->assertSessionHasErrors(['customer_id']);

        $this->assertDatabaseCount('account_applications', 0);
        $this->assertDatabaseCount('accounts', 0);
    }

    public function test_company_application_requires_a_customer(): void
    {
        $reviewer = $this->reviewer();

        $this->actingAs($reviewer)->post(route('accounts.store'), [
            'tipo' => 'checking',
            'familia' => 'empresarial',
        ])->assertRedirect()->assertSessionHasErrors(['customer_id']);

        $this->assertDatabaseCount('account_applications', 0);
        $this->assertDatabaseCount('accounts', 0);
    }

    public function test_company_submission_links_the_selected_company_customer(): void
    {
        $reviewer = $this->reviewer();
        $company = Cliente::factory()->empresa()->create();

        $this->actingAs($reviewer)->post(route('accounts.store'), [
            'tipo' => 'checking',
            'familia' => 'empresarial',
            'customer_id' => $company->id,
        ])->assertRedirect(route('account-applications.index'))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('account_applications', ['customer_id' => $company->id, 'applicant_type' => 'company']);
        $this->assertDatabaseCount('accounts', 0);
        $this->assertDatabaseCount('customers', 1);
    }

    public function test_company_application_snapshots_the_company_customer(): void
    {
        $reviewer = $this->reviewer();
        $company = Cliente::factory()->empresa()->create(['name' => 'Demo Company SAS', 'doc_number' => '900900900']);

        $this->actingAs($reviewer)->post(route('accounts.store'), [
            'tipo' => 'checking',
            'familia' => 'empresarial',
            'customer_id' => $company->id,
        ])->assertRedirect(route('account-applications.index'));

        $this->assertDatabaseHas('account_applications', [
            'applicant_type' => 'company',
            'applicant_data->name' => 'Demo Company SAS',
            'applicant_data->doc_type' => 'NIT',
            'applicant_data->doc_number' => '900900900',
        ]);
        $this->assertDatabaseCount('accounts', 0);
    }

    public function test_approval_creates_an_account_and_records_reviewer_decision(): void
    {
        $reviewer = $this->reviewer();
        $customer = Cliente::factory()->create();
        $applicationId = $this->createTestApplication($customer->id);

        $this->actingAs($reviewer)->post(route('account-applications.approve', $applicationId))
            ->assertRedirect(route('account-applications.index'));

        $application = \DB::table('account_applications')->find($applicationId);
        $this->assertSame('approved', $application->status);
        $this->assertSame($reviewer->id, $application->decided_by);
        $this->assertNotNull($application->decided_at);
        $this->assertDatabaseCount('customers', 1);
        $this->assertDatabaseHas('accounts', ['customer_id' => $customer->id, 'tipo' => 'savings']);
    }

    public function test_rejection_requires_reason_and_records_reviewer_decision_without_creating_account(): void
    {
        $reviewer = $this->reviewer();
        $customer = Cliente::factory()->create();
        $applicationId = $this->createTestApplication($customer->id);

        $this->actingAs($reviewer)->post(route('account-applications.reject', $applicationId), ['reason' => 'Incomplete demo details'])
            ->assertRedirect(route('account-applications.index'));

        $this->assertDatabaseHas('account_applications', [
            'id' => $applicationId,
            'status' => 'rejected',
            'decision_reason' => 'Incomplete demo details',
            'decided_by' => $reviewer->id,
        ]);
        $this->assertNotNull(\DB::table('account_applications')->where('id', $applicationId)->value('decided_at'));
        $this->assertDatabaseCount('accounts', 0);
        $this->actingAs($reviewer)->get(route('account-applications.index'))->assertOk()

            ->assertSee('Incomplete demo details')
            ->assertSee($reviewer->name);
    }

    public function test_company_approval_opens_account_only_at_decision_time_for_the_company_customer(): void
    {
        $reviewer = $this->reviewer();
        $company = Cliente::factory()->empresa()->create();

        $this->actingAs($reviewer)->post(route('accounts.store'), [
            'tipo' => 'checking',
            'familia' => 'empresarial',
            'customer_id' => $company->id,
        ])->assertRedirect(route('account-applications.index'));

        $this->assertDatabaseCount('accounts', 0);
        $applicationId = (int) \DB::table('account_applications')->value('id');

        $this->actingAs($this->reviewer())->post(route('account-applications.approve', $applicationId))
            ->assertRedirect(route('account-applications.index'));

        $this->assertDatabaseCount('customers', 1);
        $this->assertDatabaseHas('accounts', ['customer_id' => $company->id, 'familia' => 'empresarial', 'tipo' => 'checking']);
    }

    public function test_rejection_requires_a_reason(): void
    {
        $reviewer = $this->reviewer();
        $customer = Cliente::factory()->create();
        $applicationId = $this->createTestApplication($customer->id);

        $this->actingAs($reviewer)->post(route('account-applications.reject', $applicationId), ['reason' => ''])
            ->assertRedirect()
            ->assertSessionHasErrors('reason');

        $this->assertDatabaseHas('account_applications', ['id' => $applicationId, 'status' => 'pending']);
        $this->assertDatabaseCount('accounts', 0);
    }

    public function test_non_pending_application_cannot_be_decided_again(): void
    {
        $reviewer = $this->reviewer();
        $customer = Cliente::factory()->create();
        $applicationId = $this->createTestApplication($customer->id, 'rejected');

        $this->actingAs($reviewer)->post(route('account-applications.approve', $applicationId))
            ->assertRedirect()
            ->assertSessionHasErrors('application');

        $this->assertDatabaseCount('accounts', 0);
    }

    public function test_approved_application_rejects_every_repeated_decision_without_changing_audit_data(): void
    {
        $reviewer = $this->reviewer();
        $customer = Cliente::factory()->create();
        $applicationId = $this->createTestApplication($customer->id);

        $this->actingAs($reviewer)->post(route('account-applications.approve', $applicationId))
            ->assertRedirect(route('account-applications.index'));

        $originalDecision = \DB::table('account_applications')->find($applicationId);

        foreach (['approve', 'reject'] as $decision) {
            $response = $this->actingAs($reviewer)->post(
                route('account-applications.'.$decision, $applicationId),
                $decision === 'reject' ? ['reason' => 'Repeated decision'] : [],
            );

            $response->assertRedirect()->assertSessionHasErrors('application');
        }

        $application = \DB::table('account_applications')->find($applicationId);
        $this->assertSame('approved', $application->status);
        $this->assertSame($originalDecision->decided_by, $application->decided_by);
        $this->assertSame($originalDecision->decided_at, $application->decided_at);
        $this->assertSame($originalDecision->decision_reason, $application->decision_reason);
        $this->assertDatabaseCount('accounts', 1);
        $this->assertDatabaseCount('customers', 1);
    }

    public function test_rejected_application_rejects_every_repeated_decision_without_changing_audit_data(): void
    {
        $reviewer = $this->reviewer();
        $customer = Cliente::factory()->create();
        $applicationId = $this->createTestApplication($customer->id);

        $this->actingAs($reviewer)->post(route('account-applications.reject', $applicationId), ['reason' => 'Original rejection'])
            ->assertRedirect(route('account-applications.index'));

        $originalDecision = \DB::table('account_applications')->find($applicationId);

        foreach (['approve', 'reject'] as $decision) {
            $response = $this->actingAs($reviewer)->post(
                route('account-applications.'.$decision, $applicationId),
                $decision === 'reject' ? ['reason' => 'Repeated decision'] : [],
            );

            $response->assertRedirect()->assertSessionHasErrors('application');
        }

        $application = \DB::table('account_applications')->find($applicationId);
        $this->assertSame('rejected', $application->status);
        $this->assertSame($originalDecision->decided_by, $application->decided_by);
        $this->assertSame($originalDecision->decided_at, $application->decided_at);
        $this->assertSame('Original rejection', $application->decision_reason);
        $this->assertDatabaseCount('accounts', 0);
        $this->assertDatabaseCount('customers', 1);
    }

    public function test_submission_records_the_submitting_operator(): void
    {
        $submitter = $this->reviewer();

        $this->actingAs($submitter)->post(route('accounts.store'), $this->personalPayload())
            ->assertRedirect(route('account-applications.index'));

        $this->assertDatabaseHas('account_applications', ['status' => 'pending', 'submitted_by' => $submitter->id]);
    }

    public function test_submitter_cannot_approve_own_application(): void
    {
        $submitter = $this->reviewer();
        $this->actingAs($submitter)->post(route('accounts.store'), $this->personalPayload());
        $applicationId = (int) \DB::table('account_applications')->value('id');

        $this->actingAs($submitter)->post(route('account-applications.approve', $applicationId))
            ->assertRedirect()
            ->assertSessionHasErrors('application');

        $this->assertDatabaseHas('account_applications', ['id' => $applicationId, 'status' => 'pending', 'decided_by' => null]);
        $this->assertDatabaseCount('accounts', 0);
        $this->assertDatabaseCount('customers', 1);
    }

    public function test_submitter_cannot_reject_own_application(): void
    {
        $submitter = $this->reviewer();
        $this->actingAs($submitter)->post(route('accounts.store'), $this->personalPayload());
        $applicationId = (int) \DB::table('account_applications')->value('id');

        $this->actingAs($submitter)->post(route('account-applications.reject', $applicationId), ['reason' => 'Self decision'])
            ->assertRedirect()
            ->assertSessionHasErrors('application');

        $this->assertDatabaseHas('account_applications', ['id' => $applicationId, 'status' => 'pending', 'decided_by' => null]);
    }

    public function test_different_operator_can_approve_submitted_application(): void
    {
        $submitter = $this->reviewer();
        $approver = $this->reviewer();
        $this->actingAs($submitter)->post(route('accounts.store'), $this->personalPayload());
        $applicationId = (int) \DB::table('account_applications')->value('id');

        $this->actingAs($approver)->post(route('account-applications.approve', $applicationId))
            ->assertRedirect(route('account-applications.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('account_applications', [
            'id' => $applicationId,
            'status' => 'approved',
            'submitted_by' => $submitter->id,
            'decided_by' => $approver->id,
        ]);
        $this->assertDatabaseCount('accounts', 1);
    }

    public function test_application_queue_is_protected_by_account_management_permission(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer)->get(route('account-applications.index'))->assertForbidden();
    }

    private function reviewer(): User
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'application-reviewer-'.uniqid()]);
        $permission = Permission::firstOrCreate(['name' => 'manage-accounts'], ['description' => 'Manage accounts']);
        $viewPermission = Permission::firstOrCreate(['name' => 'view-accounts'], ['description' => 'View accounts']);
        $role->permissions()->attach([$permission->id, $viewPermission->id]);
        $user->roles()->attach($role);

        return $user;
    }

    /**
     * @return array{tipo: string, familia: string, customer_id: int}
     */
    private function personalPayload(): array
    {
        return [
            'tipo' => 'savings',
            'familia' => 'personal',
            'customer_id' => Cliente::factory()->create()->id,
        ];
    }

    private function createTestApplication(int $customerId, string $status = 'pending'): int
    {
        return \DB::table('account_applications')->insertGetId([
            'applicant_type' => 'person',
            'applicant_data' => json_encode(['name' => 'Taylor Example', 'doc_type' => 'CC', 'doc_number' => uniqid('DEMO-')]),
            'customer_id' => $customerId,
            'account_type' => 'savings',
            'family' => 'personal',
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
