<?php

namespace Tests\Feature;

use App\Infrastructure\Persistence\Cliente;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminNavegacionTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrador_con_manage_users_ve_enlaces_en_navegacion(): void
    {
        $admin = $this->usuarioConPermiso('manage-users');

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertSee(route('admin.users.index'), false)
            ->assertSee('Usuarios')
            ->assertSee(route('admin.roles.index'), false)
            ->assertSee('Roles');
    }

    public function test_usuario_con_manage_accounts_ve_enlace_a_tokens_api(): void
    {
        $admin = $this->usuarioConPermiso('manage-accounts');

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertSee(route('admin.api-tokens'), false)
            ->assertSee('Tokens de API');
    }

    public function test_usuario_sin_manage_accounts_no_ve_enlace_a_tokens_api(): void
    {
        $usuario = User::factory()->create();

        $response = $this->actingAs($usuario)->get(route('dashboard'));

        $response->assertDontSee(route('admin.api-tokens'), false)
            ->assertDontSee('Tokens de API');
    }

    public function test_usuario_sin_manage_users_no_ve_enlaces_admin_en_navegacion(): void
    {
        $usuario = User::factory()->create();

        $response = $this->actingAs($usuario)->get(route('dashboard'));

        $response->assertDontSee(route('admin.users.index'), false)
            ->assertDontSee(route('admin.roles.index'), false);
    }

    public function test_usuario_sin_manage_users_recibe_403_en_ruta_admin_usuarios(): void
    {
        $usuario = User::factory()->create();

        $response = $this->actingAs($usuario)->get(route('admin.users.index'));

        $response->assertForbidden();
    }

    public function test_usuario_sin_manage_users_recibe_403_en_ruta_admin_roles(): void
    {
        $usuario = User::factory()->create();

        $response = $this->actingAs($usuario)->get(route('admin.roles.index'));

        $response->assertForbidden();
    }

    public function test_pista_del_dashboard_enlaza_a_admin_users_index(): void
    {
        $admin = $this->usuarioConPermiso('manage-users');

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertSee(route('admin.users.index'), false)
            ->assertSee('La administración de usuarios está disponible para vos.');
    }

    public function test_usuario_sin_manage_users_no_ve_pista_admin_en_dashboard(): void
    {
        $usuario = User::factory()->create();

        $response = $this->actingAs($usuario)->get(route('dashboard'));

        $response->assertDontSee(route('admin.users.index'), false)
            ->assertDontSee('La administración de usuarios está disponible para vos.');
    }

    public function test_administrador_con_manage_users_accede_a_usuarios_index(): void
    {
        $admin = $this->usuarioConPermiso('manage-users');

        $response = $this->actingAs($admin)->get(route('admin.users.index'));

        $response->assertOk();
    }

    public function test_administrador_con_manage_users_accede_a_roles_index(): void
    {
        $admin = $this->usuarioConPermiso('manage-users');

        $response = $this->actingAs($admin)->get(route('admin.roles.index'));

        $response->assertOk();
    }

    public function test_cliente_que_puede_solicitar_prestamos_ve_prestamos_en_el_menu(): void
    {
        $cliente = Cliente::factory()->empresa()->create();
        $usuario = $this->usuarioConPermiso('request-loans');
        $usuario->update(['customer_id' => $cliente->id]);

        $this->actingAs($usuario)->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('loans.index'));
    }

    public function test_usuario_sin_permisos_de_prestamos_no_ve_prestamos_en_el_menu(): void
    {
        $this->actingAs(User::factory()->create())->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('loans.index'));
    }

    private function usuarioConPermiso(string $nombrePermiso): User
    {
        $usuario = User::factory()->create();
        $rol = Role::create(['name' => 'admin-nav-test-'.uniqid()]);
        $permiso = Permission::firstOrCreate(['name' => $nombrePermiso], ['description' => $nombrePermiso]);
        $rol->permissions()->attach($permiso);
        $usuario->roles()->attach($rol);

        return $usuario;
    }
}
