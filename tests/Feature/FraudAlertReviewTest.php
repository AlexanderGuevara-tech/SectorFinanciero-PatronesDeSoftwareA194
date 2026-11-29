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

final class FraudAlertReviewTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function users_without_manage_fraud_cannot_list_or_resolve_alerts(): void
    {
        $user = User::factory()->create();
        $alert = $this->alert(User::factory()->create()->id);

        $this->actingAs($user)->get(route('fraud-alerts.index'))->assertForbidden();
        $this->actingAs($user)->post(route('fraud-alerts.resolve', $alert), ['resolution' => 'dismissed', 'note' => 'ok'])->assertForbidden();
        $this->assertSame('open', DB::table('fraud_alerts')->where('id', $alert)->value('status'));
    }

    #[Test]
    public function an_analyst_sees_alerts_with_their_findings(): void
    {
        $alert = $this->alert(User::factory()->create()->id);

        $this->actingAs($this->analyst())->get(route('fraud-alerts.index'))
            ->assertOk()
            ->assertSee('Alertas de fraude')
            ->assertSee('Alerta #'.$alert)
            ->assertSee('Monto igual o superior a 50.00 COP.')
            ->assertSee('Puntaje 50');
    }

    #[Test]
    public function an_analyst_resolves_an_open_alert_and_the_review_is_recorded(): void
    {
        $analyst = $this->analyst();
        $alert = $this->alert(User::factory()->create()->id);

        $this->actingAs($analyst)->post(route('fraud-alerts.resolve', $alert), ['resolution' => 'confirmed', 'note' => 'Cliente no reconoce la operación'])
            ->assertRedirect(route('fraud-alerts.index'))
            ->assertSessionHas('exito', 'Alerta resuelta.');

        $record = DB::table('fraud_alerts')->find($alert);
        $this->assertSame('confirmed', $record->status);
        $this->assertSame($analyst->id, (int) $record->reviewed_by);
        $this->assertNotNull($record->reviewed_at);
        $this->assertSame('Cliente no reconoce la operación', $record->review_note);
    }

    #[Test]
    public function resolution_requires_a_valid_outcome_and_a_note(): void
    {
        $alert = $this->alert(User::factory()->create()->id);

        $this->actingAs($this->analyst())->post(route('fraud-alerts.resolve', $alert), ['resolution' => 'approved', 'note' => ''])
            ->assertSessionHasErrors(['resolution', 'note']);
        $this->assertSame('open', DB::table('fraud_alerts')->where('id', $alert)->value('status'));
    }

    #[Test]
    public function an_already_resolved_alert_cannot_be_resolved_again(): void
    {
        $analyst = $this->analyst();
        $alert = $this->alert(User::factory()->create()->id);
        $this->actingAs($analyst)->post(route('fraud-alerts.resolve', $alert), ['resolution' => 'dismissed', 'note' => 'Falso positivo']);

        $this->actingAs($analyst)->post(route('fraud-alerts.resolve', $alert), ['resolution' => 'confirmed', 'note' => 'Cambio'])
            ->assertSessionHasErrors('alert');
        $this->assertSame('dismissed', DB::table('fraud_alerts')->where('id', $alert)->value('status'));
    }

    #[Test]
    public function the_actor_of_the_flagged_transfer_cannot_review_their_own_alert(): void
    {
        $analyst = $this->analyst();
        $alert = $this->alert($analyst->id);

        $this->actingAs($analyst)->post(route('fraud-alerts.resolve', $alert), ['resolution' => 'dismissed', 'note' => 'Mío'])
            ->assertSessionHasErrors('alert');
        $this->assertSame('open', DB::table('fraud_alerts')->where('id', $alert)->value('status'));
    }

    #[Test]
    public function the_dashboard_links_the_fraud_module_for_analysts(): void
    {
        $this->actingAs($this->analyst())->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('fraud-alerts.index'), false);
    }

    private function analyst(): User
    {
        $permission = Permission::firstOrCreate(['name' => 'manage-fraud'], ['description' => 'Revisar alertas de fraude.']);
        $role = Role::create(['name' => 'fraud-analyst-'.uniqid(), 'description' => 'Analista de fraude']);
        $role->permissions()->sync([$permission->id]);
        $user = User::factory()->create();
        $user->roles()->sync([$role->id]);

        return $user;
    }

    private function alert(int $actorId): int
    {
        $account = static fn (): int => DB::table('accounts')->insertGetId([
            'saldo' => '100.00', 'moneda' => 'COP', 'estado' => 'activa', 'tipo' => 'savings', 'familia' => 'personal',
            'customer_id' => Cliente::factory()->create()->id, 'operado_por' => $actorId, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return DB::table('fraud_alerts')->insertGetId([
            'actor_id' => $actorId, 'source_account_id' => $account(), 'destination_account_id' => $account(),
            'currency' => 'COP', 'amount' => '60.00', 'request_key' => 'k-'.uniqid(), 'score' => 50, 'decision' => 'alert',
            'findings' => json_encode([['code' => 'high_amount', 'points' => 40, 'description' => 'Monto igual o superior a 50.00 COP.']]),
            'status' => 'open', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
