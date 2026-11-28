<?php

namespace Tests\Feature;

use App\Infrastructure\Persistence\Cliente;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PeticionAbrirCuentaTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_pending_person_application_for_existing_customer_without_account(): void
    {
        $usuario = $this->usuarioConPermiso('manage-accounts');
        $cliente = Cliente::factory()->create([
            'name' => 'Existing Demo Customer',
            'doc_type' => 'CC',
            'doc_number' => 'DEMO-4001',
        ]);

        $response = $this->actingAs($usuario)->post(route('accounts.store'), [
            'tipo' => 'savings',
            'familia' => 'personal',
            'customer_id' => $cliente->id,
        ]);

        $response->assertRedirect(route('account-applications.index'));
        $application = \DB::table('account_applications')->first();
        $this->assertSame('pending', $application->status);
        $this->assertSame($cliente->id, (int) $application->customer_id);
        $this->assertDatabaseCount('customers', 1);
        $this->assertDatabaseCount('accounts', 0);

        $revisor = $this->usuarioConPermiso('manage-accounts');
        $this->actingAs($revisor)->post(route('account-applications.approve', $application->id))
            ->assertRedirect(route('account-applications.index'));

        $this->assertDatabaseHas('account_applications', [
            'id' => $application->id,
            'customer_id' => $cliente->id,
            'status' => 'approved',
        ]);
        $this->assertDatabaseCount('customers', 1);
        $this->assertDatabaseHas('accounts', ['customer_id' => $cliente->id, 'tipo' => 'savings']);
    }

    public function test_creates_pending_company_application_for_existing_customer(): void
    {
        $usuario = $this->usuarioConPermiso('manage-accounts');
        $cliente = Cliente::factory()->empresa()->create([
            'name' => 'Existing Demo Company',
        ]);

        $response = $this->actingAs($usuario)->post(route('accounts.store'), [
            'tipo' => 'checking',
            'familia' => 'empresarial',
            'customer_id' => $cliente->id,
        ]);

        $response->assertRedirect(route('account-applications.index'));
        $application = \DB::table('account_applications')->first();
        $this->assertSame('pending', $application->status);
        $this->assertSame($cliente->id, (int) $application->customer_id);
        $this->assertDatabaseCount('customers', 1);
        $this->assertDatabaseCount('accounts', 0);

        $revisor = $this->usuarioConPermiso('manage-accounts');
        $this->actingAs($revisor)->post(route('account-applications.approve', $application->id))
            ->assertRedirect(route('account-applications.index'));

        $this->assertDatabaseHas('account_applications', [
            'id' => $application->id,
            'customer_id' => $cliente->id,
            'status' => 'approved',
        ]);
        $this->assertDatabaseCount('customers', 1);
        $this->assertDatabaseHas('accounts', ['customer_id' => $cliente->id, 'tipo' => 'checking']);
    }

    public function test_rejects_unknown_family_without_writing_an_account(): void
    {
        $usuario = $this->usuarioConPermiso('manage-accounts');

        $response = $this->actingAs($usuario)->post(route('accounts.store'), [
            'tipo' => 'savings',
            'familia' => 'unknown',
        ]);

        $response->assertSessionHasErrors('familia');
        $this->assertDatabaseCount('accounts', 0);
    }

    public function test_rejects_new_person_data_without_creating_application_customer_or_account(): void
    {
        $usuario = $this->usuarioConPermiso('manage-accounts');

        $response = $this->actingAs($usuario)->post(route('accounts.store'), [
            'tipo' => 'checking',
            'familia' => 'personal',
            'customer_id' => '',
            'name' => 'Ana Torres',
            'doc_type' => 'CC',
            'doc_number' => '9001',
            'email' => 'ana@example.com',
            'phone' => '3005550101',
        ]);

        $response->assertRedirect()->assertSessionHasErrors(['customer_id', 'name', 'doc_type', 'doc_number', 'email', 'phone']);
        $this->assertDatabaseCount('account_applications', 0);
        $this->assertDatabaseCount('customers', 0);
        $this->assertDatabaseCount('accounts', 0);
    }

    private function usuarioConPermiso(string $nombrePermiso): User
    {
        $usuario = User::factory()->create();
        $rol = Role::create(['name' => 'inline-account-'.uniqid()]);
        $permiso = Permission::firstOrCreate(['name' => $nombrePermiso], ['description' => $nombrePermiso]);
        $rol->permissions()->attach($permiso);
        $usuario->roles()->attach($rol);

        return $usuario;
    }
}
