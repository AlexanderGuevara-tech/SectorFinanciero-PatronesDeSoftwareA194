<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiTokenScreenTest extends TestCase
{
    use RefreshDatabase;

    public function test_token_screen_requires_an_authenticated_session(): void
    {
        $this->get(route('admin.api-tokens'))->assertRedirect(route('login'));
    }

    public function test_token_screen_requires_manage_accounts_permission(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('admin.api-tokens'))->assertForbidden();
    }

    public function test_authorized_user_can_open_screen_and_issue_token_once(): void
    {
        $user = $this->userWithPermission('manage-accounts');

        $screen = $this->actingAs($user)->get(route('admin.api-tokens'));

        $screen->assertOk()
            ->assertSee('name="_token"', false)
            ->assertSee(route('api.tokens.store'), false)
            ->assertSee('El token completo se muestra una sola vez.');

        $csrfToken = csrf_token();
        $response = $this->post(route('api.tokens.store'), ['_token' => $csrfToken]);

        $response->assertCreated()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonStructure(['token']);
        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'name' => 'student-api-client',
        ]);
        $response->assertSessionMissing('token');
    }

    private function userWithPermission(string $permissionName): User
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'api-token-screen-'.uniqid()]);
        $permission = Permission::firstOrCreate(['name' => $permissionName], ['description' => $permissionName]);
        $role->permissions()->attach($permission);
        $user->roles()->attach($role);

        return $user;
    }
}
