<?php

namespace Tests\Feature;

use App\Infrastructure\Persistence\Cliente;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SolicitudCuentaClienteExistenteTest extends TestCase
{
    use RefreshDatabase;

    public function test_inline_customer_fields_are_rejected_and_nothing_is_stored(): void
    {
        $operador = $this->operador();
        $cliente = Cliente::factory()->create();
        $camposEnLinea = [
            'name' => 'Ada Lovelace',
            'doc_type' => 'CC',
            'doc_number' => '1001',
            'company_name' => 'Demo SAS',
            'company_doc_type' => 'NIT',
            'company_doc_number' => '900123456',
            'representative_name' => 'Grace Hopper',
            'representative_doc_type' => 'CC',
            'representative_doc_number' => '2001',
            'email' => 'ada@example.test',
            'phone' => '3001234567',
        ];

        $this->actingAs($operador)->post(route('accounts.store'), [
            'tipo' => 'savings',
            'familia' => 'personal',
            'customer_id' => $cliente->id,
            ...$camposEnLinea,
        ])->assertRedirect()->assertSessionHasErrors(array_keys($camposEnLinea));

        $this->assertDatabaseCount('account_applications', 0);
        $this->assertDatabaseCount('accounts', 0);
        $this->assertDatabaseCount('customers', 1);
    }

    public function test_personal_family_with_company_customer_is_rejected(): void
    {
        $operador = $this->operador();
        $empresa = Cliente::factory()->empresa()->create();

        $this->actingAs($operador)->post(route('accounts.store'), [
            'tipo' => 'savings',
            'familia' => 'personal',
            'customer_id' => $empresa->id,
        ])->assertRedirect()->assertSessionHasErrors([
            'customer_id' => 'La familia de la cuenta no corresponde al tipo de cliente.',
        ]);

        $this->assertDatabaseCount('account_applications', 0);
        $this->assertDatabaseCount('accounts', 0);
    }

    public function test_empresarial_family_with_person_customer_is_rejected(): void
    {
        $operador = $this->operador();
        $persona = Cliente::factory()->create();

        $this->actingAs($operador)->post(route('accounts.store'), [
            'tipo' => 'checking',
            'familia' => 'empresarial',
            'customer_id' => $persona->id,
        ])->assertRedirect()->assertSessionHasErrors([
            'customer_id' => 'La familia de la cuenta no corresponde al tipo de cliente.',
        ]);

        $this->assertDatabaseCount('account_applications', 0);
        $this->assertDatabaseCount('accounts', 0);
    }

    public function test_non_existent_or_deleted_customer_is_rejected(): void
    {
        $operador = $this->operador();
        $eliminado = Cliente::factory()->create();
        $eliminado->delete();

        foreach ([999999, $eliminado->id, 'abc'] as $customerId) {
            $this->actingAs($operador)->post(route('accounts.store'), [
                'tipo' => 'savings',
                'familia' => 'personal',
                'customer_id' => $customerId,
            ])->assertRedirect()->assertSessionHasErrors('customer_id');
        }

        $this->assertDatabaseCount('account_applications', 0);
        $this->assertDatabaseCount('accounts', 0);
        $this->assertDatabaseCount('customers', 1);
    }

    public function test_successful_submission_stores_customer_type_and_snapshot(): void
    {
        $operador = $this->operador();
        $persona = Cliente::factory()->create(['name' => 'Ana Torres', 'doc_type' => 'CC', 'doc_number' => '1020304050']);
        $empresa = Cliente::factory()->empresa()->create(['name' => 'Demo SAS', 'doc_number' => '900123456']);

        $this->actingAs($operador)->post(route('accounts.store'), [
            'tipo' => 'savings', 'familia' => 'personal', 'customer_id' => $persona->id,
        ])->assertRedirect(route('account-applications.index'))->assertSessionHasNoErrors();
        $this->actingAs($operador)->post(route('accounts.store'), [
            'tipo' => 'checking', 'familia' => 'empresarial', 'customer_id' => $empresa->id,
        ])->assertRedirect(route('account-applications.index'))->assertSessionHasNoErrors();

        $solicitudes = DB::table('account_applications')->orderBy('id')->get();
        $this->assertCount(2, $solicitudes);
        $this->assertSame($persona->id, (int) $solicitudes[0]->customer_id);
        $this->assertSame('person', $solicitudes[0]->applicant_type);
        $this->assertSame('pending', $solicitudes[0]->status);
        $this->assertSame(['name' => 'Ana Torres', 'doc_type' => 'CC', 'doc_number' => '1020304050'], json_decode($solicitudes[0]->applicant_data, true));
        $this->assertSame($empresa->id, (int) $solicitudes[1]->customer_id);
        $this->assertSame('company', $solicitudes[1]->applicant_type);
        $this->assertSame(['name' => 'Demo SAS', 'doc_type' => 'NIT', 'doc_number' => '900123456'], json_decode($solicitudes[1]->applicant_data, true));
        $this->assertDatabaseCount('customers', 2);
        $this->assertDatabaseCount('accounts', 0);
    }

    public function test_approval_opens_account_for_stored_customer_without_creating_customers(): void
    {
        $empresa = Cliente::factory()->empresa()->create();
        $this->actingAs($this->operador())->post(route('accounts.store'), [
            'tipo' => 'checking', 'familia' => 'empresarial', 'customer_id' => $empresa->id,
        ]);
        $solicitudId = (int) DB::table('account_applications')->value('id');

        $this->actingAs($this->operador())->post(route('account-applications.approve', $solicitudId))
            ->assertRedirect(route('account-applications.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('customers', 1);
        $this->assertDatabaseHas('accounts', ['customer_id' => $empresa->id, 'familia' => 'empresarial', 'tipo' => 'checking']);
        $this->assertDatabaseHas('account_applications', ['id' => $solicitudId, 'status' => 'approved', 'customer_id' => $empresa->id]);
    }

    public function test_legacy_application_without_registered_customer_is_not_approved(): void
    {
        $solicitudId = DB::table('account_applications')->insertGetId([
            'applicant_type' => 'person',
            'applicant_data' => json_encode(['name' => 'Legacy Applicant', 'doc_type' => 'CC', 'doc_number' => 'LEGACY-1']),
            'customer_id' => null,
            'account_type' => 'savings',
            'family' => 'personal',
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($this->operador())->post(route('account-applications.approve', $solicitudId))
            ->assertRedirect(route('account-applications.index'))
            ->assertSessionHas('error', 'El solicitante no está registrado como cliente. Registralo antes de aprobar.');

        $this->assertDatabaseHas('account_applications', ['id' => $solicitudId, 'status' => 'pending', 'customer_id' => null, 'decided_by' => null]);
        $this->assertDatabaseCount('customers', 0);
        $this->assertDatabaseCount('accounts', 0);
    }

    public function test_legacy_application_with_registered_customer_by_document_is_approved(): void
    {
        $cliente = Cliente::factory()->create(['doc_type' => 'CC', 'doc_number' => 'LEGACY-2']);
        $solicitudId = DB::table('account_applications')->insertGetId([
            'applicant_type' => 'person',
            'applicant_data' => json_encode(['name' => 'Legacy Applicant', 'doc_type' => 'CC', 'doc_number' => 'LEGACY-2']),
            'customer_id' => null,
            'account_type' => 'savings',
            'family' => 'personal',
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($this->operador())->post(route('account-applications.approve', $solicitudId))
            ->assertRedirect(route('account-applications.index'));

        $this->assertDatabaseHas('account_applications', ['id' => $solicitudId, 'status' => 'approved', 'customer_id' => $cliente->id]);
        $this->assertDatabaseCount('customers', 1);
        $this->assertDatabaseHas('accounts', ['customer_id' => $cliente->id]);
    }

    public function test_approval_is_refused_when_the_customer_was_deleted_after_submission(): void
    {
        $cliente = Cliente::factory()->create();
        $this->actingAs($this->operador())->post(route('accounts.store'), [
            'tipo' => 'savings', 'familia' => 'personal', 'customer_id' => $cliente->id,
        ]);
        $solicitudId = (int) DB::table('account_applications')->value('id');
        $cliente->delete();

        $this->actingAs($this->operador())->post(route('account-applications.approve', $solicitudId))
            ->assertRedirect(route('account-applications.index'))
            ->assertSessionHas('error', 'El solicitante no está registrado como cliente. Registralo antes de aprobar.');

        $this->assertDatabaseHas('account_applications', ['id' => $solicitudId, 'status' => 'pending', 'decided_by' => null]);
        $this->assertDatabaseCount('accounts', 0);
    }

    public function test_legacy_company_application_matching_a_person_customer_is_not_approved(): void
    {
        Cliente::factory()->create(['doc_type' => 'NIT demo', 'doc_number' => 'LEGACY-3']);
        $solicitudId = DB::table('account_applications')->insertGetId([
            'applicant_type' => 'company',
            'applicant_data' => json_encode(['company_name' => 'Legacy SAS', 'company_doc_type' => 'NIT demo', 'company_doc_number' => 'LEGACY-3']),
            'customer_id' => null,
            'account_type' => 'checking',
            'family' => 'empresarial',
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($this->operador())->post(route('account-applications.approve', $solicitudId))
            ->assertSessionHas('error', 'El solicitante no está registrado como cliente. Registralo antes de aprobar.');

        $this->assertDatabaseHas('account_applications', ['id' => $solicitudId, 'status' => 'pending', 'customer_id' => null]);
        $this->assertDatabaseCount('customers', 1);
        $this->assertDatabaseCount('accounts', 0);
    }

    public function test_accounts_form_renders_customer_select_and_onboarding_links(): void
    {
        $operador = $this->operador(['manage-accounts', 'view-accounts', 'manage-customers']);
        Cliente::factory()->create(['name' => 'Ana Torres', 'doc_type' => 'CC', 'doc_number' => '1020304050']);
        Cliente::factory()->empresa()->create(['name' => 'Demo SAS', 'doc_number' => '900123456']);

        $this->actingAs($operador)->get(route('accounts.index'))
            ->assertOk()
            ->assertSee('<select id="account-customer" name="customer_id"', false)
            ->assertSee('for="account-customer"', false)
            ->assertSee('<optgroup label="Personas"', false)
            ->assertSee('<optgroup label="Empresas"', false)
            ->assertSee('Ana Torres — CC 1020304050')
            ->assertSee('Demo SAS — NIT 900123456')
            ->assertSee('href="'.route('admin.clientes.create').'"', false)
            ->assertSee('Nuevo cliente')
            ->assertSee('href="'.route('admin.clientes.empresa.create').'"', false)
            ->assertSee('Nueva empresa')
            ->assertDontSee('name="company_name"', false)
            ->assertDontSee('name="doc_number"', false);
    }

    public function test_onboarding_links_are_hidden_without_manage_customers(): void
    {
        $this->actingAs($this->operador())->get(route('accounts.index'))
            ->assertOk()
            ->assertSee('name="customer_id"', false)
            ->assertDontSee('Nuevo cliente')
            ->assertDontSee('Nueva empresa');
    }

    /**
     * @param  list<string>  $permisos
     */
    private function operador(array $permisos = ['manage-accounts', 'view-accounts']): User
    {
        $usuario = User::factory()->create();
        $rol = Role::create(['name' => 'operador-solicitud-'.uniqid()]);
        foreach ($permisos as $nombre) {
            $rol->permissions()->attach(Permission::firstOrCreate(['name' => $nombre], ['description' => $nombre]));
        }
        $usuario->roles()->attach($rol);

        return $usuario;
    }
}
