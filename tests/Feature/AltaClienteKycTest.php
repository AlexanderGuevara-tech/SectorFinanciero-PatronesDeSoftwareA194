<?php

namespace Tests\Feature;

use App\Infrastructure\Persistence\Cliente;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AltaClienteKycTest extends TestCase
{
    use RefreshDatabase;

    public function test_formulario_de_alta_muestra_los_pasos_del_asistente(): void
    {
        $response = $this->actingAs($this->usuarioConPermiso('manage-customers'))
            ->get(route('admin.clientes.create'));

        $response->assertOk()
            ->assertSee('Identidad')
            ->assertSee('Domicilio')
            ->assertSee('Perfil económico')
            ->assertSee('Bogotá D.C.')
            ->assertSee('Cundinamarca')
            ->assertSee('Barranquilla')
            ->assertSee('Cédula de ciudadanía (CC)')
            ->assertSee('Permiso por Protección Temporal (PPT)')
            ->assertSee('Pesos colombianos (COP)')
            ->assertSee('value="Colombiana"', false);
    }

    public function test_pantallas_de_administracion_muestran_el_menu_de_todos_los_modulos(): void
    {
        $usuario = $this->usuarioConPermiso('manage-customers');
        $usuario->update(['customer_id' => Cliente::factory()->create()->id]);
        foreach (['view-loans', 'manage-investments', 'view-accounts', 'manage-accounts', 'manage-users'] as $permiso) {
            $usuario->roles()->first()->permissions()->attach(
                Permission::firstOrCreate(['name' => $permiso], ['description' => $permiso])
            );
        }

        foreach (['admin.clientes.index', 'admin.clientes.create', 'admin.users.index', 'admin.roles.index', 'accounts.index', 'admin.adapters.demo'] as $ruta) {
            $this->actingAs($usuario)->get(route($ruta))
                ->assertOk()
                ->assertSee(route('loans.index'))
                ->assertSee(route('investments.index'))
                ->assertSee(route('account-applications.index'))
                ->assertSee(route('admin.api-tokens'));
        }
    }

    public function test_formulario_de_alta_requiere_permiso(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.clientes.create'))
            ->assertForbidden();
    }

    public function test_alta_guarda_identidad_domicilio_y_perfil_economico(): void
    {
        $response = $this->actingAs($this->usuarioConPermiso('manage-customers'))
            ->post(route('admin.clientes.store'), $this->datosValidos());

        $response->assertRedirect(route('admin.clientes.index'))->assertSessionHas('exito', 'Cliente creado correctamente.');
        $this->assertDatabaseHas('customers', [
            'name' => 'María José Gómez Pérez',
            'first_names' => 'María José',
            'last_names' => 'Gómez Pérez',
            'doc_type' => 'CC',
            'doc_number' => '18456789',
            'birth_date' => '1990-05-14',
            'nationality' => 'Venezolana',
            'gender' => 'F',
            'marital_status' => 'casado',
            'email' => 'maria@example.com',
            'phone' => '3001234567',
            'state' => 'Antioquia',
            'city' => 'Medellín',
            'address' => 'Calle 10 # 43-25, Apto 402, barrio El Poblado',
            'postal_code' => '050021',
            'occupation' => 'Contadora',
            'employment_status' => 'dependiente',
            'employer' => 'Servicios Contables CA',
            'monthly_income' => '1500.00',
            'income_currency' => 'USD',
            'source_of_funds' => 'salario',
        ]);
    }

    public function test_alta_rechaza_menores_de_edad_sin_guardar(): void
    {
        $datos = $this->datosValidos(['birth_date' => now()->subYears(17)->toDateString()]);

        $this->actingAs($this->usuarioConPermiso('manage-customers'))
            ->from(route('admin.clientes.create'))
            ->post(route('admin.clientes.store'), $datos)
            ->assertRedirect(route('admin.clientes.create'))
            ->assertSessionHasErrors(['birth_date' => 'El cliente debe ser mayor de edad (18 años).']);

        $this->assertDatabaseCount('customers', 0);
    }

    public function test_alta_rechaza_telefono_y_cedula_con_formato_invalido(): void
    {
        $datos = $this->datosValidos(['phone' => '12345', 'doc_number' => 'ABC']);

        $this->actingAs($this->usuarioConPermiso('manage-customers'))
            ->post(route('admin.clientes.store'), $datos)
            ->assertSessionHasErrors(['phone', 'doc_number']);

        $this->assertDatabaseCount('customers', 0);
    }

    public function test_alta_rechaza_ciudad_que_no_pertenece_al_departamento(): void
    {
        $datos = $this->datosValidos(['state' => 'Antioquia', 'city' => 'Cali']);

        $this->actingAs($this->usuarioConPermiso('manage-customers'))
            ->post(route('admin.clientes.store'), $datos)
            ->assertSessionHasErrors(['city' => 'La ciudad no pertenece al departamento seleccionado.']);

        $this->assertDatabaseCount('customers', 0);
    }

    public function test_alta_rechaza_codigo_postal_que_no_tiene_seis_digitos(): void
    {
        $this->actingAs($this->usuarioConPermiso('manage-customers'))
            ->post(route('admin.clientes.store'), $this->datosValidos(['postal_code' => '1060']))
            ->assertSessionHasErrors(['postal_code' => 'El código postal colombiano tiene 6 dígitos.']);

        $this->assertDatabaseCount('customers', 0);
    }

    public function test_alta_rechaza_tipos_de_documento_y_monedas_venezolanos(): void
    {
        $this->actingAs($this->usuarioConPermiso('manage-customers'))
            ->post(route('admin.clientes.store'), $this->datosValidos(['doc_type' => 'V', 'income_currency' => 'VES']))
            ->assertSessionHasErrors(['doc_type', 'income_currency']);

        $this->assertDatabaseCount('customers', 0);
    }

    public function test_alta_exige_empleador_si_el_cliente_trabaja_en_relacion_de_dependencia(): void
    {
        $datos = $this->datosValidos(['employer' => '']);

        $this->actingAs($this->usuarioConPermiso('manage-customers'))
            ->post(route('admin.clientes.store'), $datos)
            ->assertSessionHasErrors('employer');

        $this->assertDatabaseCount('customers', 0);
    }

    public function test_alta_rechaza_documento_duplicado(): void
    {
        Cliente::factory()->create(['doc_type' => 'CC', 'doc_number' => '18456789']);

        $this->actingAs($this->usuarioConPermiso('manage-customers'))
            ->post(route('admin.clientes.store'), $this->datosValidos())
            ->assertSessionHasErrors(['doc_number' => 'Ya existe un cliente con ese documento.']);

        $this->assertDatabaseCount('customers', 1);
    }

    /** @return array<string, string> */
    private function datosValidos(array $cambios = []): array
    {
        return array_merge([
            'first_names' => 'María José',
            'last_names' => 'Gómez Pérez',
            'doc_type' => 'CC',
            'doc_number' => '18456789',
            'birth_date' => '1990-05-14',
            'nationality' => 'Venezolana',
            'gender' => 'F',
            'marital_status' => 'casado',
            'email' => 'maria@example.com',
            'phone' => '+57 300 123 4567',
            'state' => 'Antioquia',
            'city' => 'Medellín',
            'address' => 'Calle 10 # 43-25, Apto 402, barrio El Poblado',
            'postal_code' => '050021',
            'occupation' => 'Contadora',
            'employment_status' => 'dependiente',
            'employer' => 'Servicios Contables CA',
            'monthly_income' => '1500',
            'income_currency' => 'USD',
            'source_of_funds' => 'salario',
        ], $cambios);
    }

    private function usuarioConPermiso(string $nombrePermiso): User
    {
        $usuario = User::factory()->create();
        $rol = Role::create(['name' => 'customer-kyc-'.uniqid()]);
        $permiso = Permission::firstOrCreate(['name' => $nombrePermiso], ['description' => $nombrePermiso]);
        $rol->permissions()->attach($permiso);
        $usuario->roles()->attach($rol);

        return $usuario;
    }
}
