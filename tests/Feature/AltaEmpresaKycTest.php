<?php

namespace Tests\Feature;

use App\Infrastructure\Persistence\Cliente;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AltaEmpresaKycTest extends TestCase
{
    use RefreshDatabase;

    public function test_formulario_de_alta_de_empresa_muestra_los_pasos(): void
    {
        $this->actingAs($this->usuarioConPermiso('manage-customers'))
            ->get(route('admin.clientes.empresa.create'))
            ->assertOk()
            ->assertSee('Datos de la empresa')
            ->assertSee('Representante legal')
            ->assertSee('Perfil financiero')
            ->assertSee('Sociedad por Acciones Simplificada (S.A.S.)')
            ->assertSee('Bogotá D.C.');
    }

    public function test_formulario_de_alta_de_empresa_requiere_permiso(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.clientes.empresa.create'))
            ->assertForbidden();
    }

    public function test_indice_ofrece_alta_de_persona_y_de_empresa(): void
    {
        $this->actingAs($this->usuarioConPermiso('manage-customers'))
            ->get(route('admin.clientes.index'))
            ->assertOk()
            ->assertSee(route('admin.clientes.create'))
            ->assertSee(route('admin.clientes.empresa.create'));
    }

    public function test_alta_de_empresa_guarda_empresa_representante_y_perfil_financiero(): void
    {
        $this->actingAs($this->usuarioConPermiso('manage-customers'))
            ->post(route('admin.clientes.empresa.store'), $this->datosValidos())
            ->assertRedirect(route('admin.clientes.index'))
            ->assertSessionHas('exito', 'Empresa registrada correctamente.');

        $this->assertDatabaseHas('customers', [
            'customer_type' => 'company',
            'name' => 'Comercializadora Andina S.A.S.',
            'trade_name' => 'Andina Market',
            'doc_type' => 'NIT',
            'doc_number' => '900123456',
            'nit_check_digit' => '8',
            'legal_form' => 'sas',
            'incorporation_date' => '2015-03-20',
            'ciiu_code' => '4711',
            'email' => 'finanzas@andina.com.co',
            'phone' => '6014567890',
            'state' => 'Bogotá D.C.',
            'city' => 'Bogotá',
            'address' => 'Carrera 7 # 71-21, Oficina 902',
            'postal_code' => '110231',
            'legal_rep_first_names' => 'Carlos Andrés',
            'legal_rep_last_names' => 'Rojas Mejía',
            'legal_rep_doc_type' => 'CC',
            'legal_rep_doc_number' => '79456123',
            'legal_rep_position' => 'Gerente general',
            'monthly_income' => '250000000.00',
            'total_assets' => '1800000000.00',
            'income_currency' => 'COP',
            'source_of_funds' => 'negocio',
        ]);
    }

    public function test_alta_de_persona_queda_registrada_como_persona(): void
    {
        $cliente = Cliente::factory()->create();

        $this->assertSame('person', $cliente->fresh()->customer_type);
    }

    public function test_alta_de_empresa_rechaza_digito_de_verificacion_incorrecto(): void
    {
        $this->actingAs($this->usuarioConPermiso('manage-customers'))
            ->post(route('admin.clientes.empresa.store'), $this->datosValidos(['nit_check_digit' => '3']))
            ->assertSessionHasErrors(['nit_check_digit' => 'El dígito de verificación no corresponde al NIT.']);

        $this->assertDatabaseCount('customers', 0);
    }

    public function test_alta_de_empresa_rechaza_fecha_de_constitucion_futura_y_ciiu_invalido(): void
    {
        $datos = $this->datosValidos([
            'incorporation_date' => now()->addDay()->toDateString(),
            'ciiu_code' => '47A',
        ]);

        $this->actingAs($this->usuarioConPermiso('manage-customers'))
            ->post(route('admin.clientes.empresa.store'), $datos)
            ->assertSessionHasErrors([
                'incorporation_date' => 'La fecha de constitución no puede ser futura.',
                'ciiu_code' => 'El código CIIU tiene 4 dígitos.',
            ]);

        $this->assertDatabaseCount('customers', 0);
    }

    public function test_alta_de_empresa_exige_representante_legal(): void
    {
        $datos = $this->datosValidos(['legal_rep_first_names' => '', 'legal_rep_doc_number' => '']);

        $this->actingAs($this->usuarioConPermiso('manage-customers'))
            ->post(route('admin.clientes.empresa.store'), $datos)
            ->assertSessionHasErrors(['legal_rep_first_names', 'legal_rep_doc_number']);

        $this->assertDatabaseCount('customers', 0);
    }

    public function test_alta_de_empresa_rechaza_nit_duplicado(): void
    {
        Cliente::factory()->create(['doc_type' => 'NIT', 'doc_number' => '900123456']);

        $this->actingAs($this->usuarioConPermiso('manage-customers'))
            ->post(route('admin.clientes.empresa.store'), $this->datosValidos())
            ->assertSessionHasErrors(['doc_number' => 'Ya existe un cliente con ese NIT.']);

        $this->assertDatabaseCount('customers', 1);
    }

    /** @return array<string, string> */
    private function datosValidos(array $cambios = []): array
    {
        return array_merge([
            'company_name' => 'Comercializadora Andina S.A.S.',
            'trade_name' => 'Andina Market',
            'doc_number' => '900.123.456',
            'nit_check_digit' => '8',
            'legal_form' => 'sas',
            'incorporation_date' => '2015-03-20',
            'ciiu_code' => '4711',
            'email' => 'finanzas@andina.com.co',
            'phone' => '601 456 7890',
            'state' => 'Bogotá D.C.',
            'city' => 'Bogotá',
            'address' => 'Carrera 7 # 71-21, Oficina 902',
            'postal_code' => '110231',
            'legal_rep_first_names' => 'Carlos Andrés',
            'legal_rep_last_names' => 'Rojas Mejía',
            'legal_rep_doc_type' => 'CC',
            'legal_rep_doc_number' => '79456123',
            'legal_rep_position' => 'Gerente general',
            'monthly_income' => '250000000',
            'total_assets' => '1800000000',
            'income_currency' => 'COP',
            'source_of_funds' => 'negocio',
        ], $cambios);
    }

    private function usuarioConPermiso(string $nombrePermiso): User
    {
        $usuario = User::factory()->create();
        $rol = Role::create(['name' => 'company-kyc-'.uniqid()]);
        $permiso = Permission::firstOrCreate(['name' => $nombrePermiso], ['description' => $nombrePermiso]);
        $rol->permissions()->attach($permiso);
        $usuario->roles()->attach($rol);

        return $usuario;
    }
}
