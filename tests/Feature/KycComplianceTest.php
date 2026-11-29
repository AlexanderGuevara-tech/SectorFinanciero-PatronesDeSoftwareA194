<?php

namespace Tests\Feature;

use App\Application\Account\PuertoKycTransferencia;
use App\Application\Account\TransferirFondosDTO;
use App\Domain\Customer\EstadoKyc;
use App\Infrastructure\Persistence\Cliente;
use App\Infrastructure\Persistence\RepositorioClientesEloquent;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class KycComplianceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'compliance.lists.pep' => ['70000001'],
            'compliance.lists.sanctions' => ['90000009', '900123456'],
            'fraud.rules.high_amount.thresholds.COP' => '5000000.00',
            'fraud.rules.new_beneficiary.thresholds.COP' => '1000000.00',
            'fraud.thresholds.alert' => 30,
            'fraud.thresholds.block' => 70,
        ]);
    }

    #[Test]
    public function factory_customers_are_verified_and_pending_state_is_available(): void
    {
        $this->assertSame('verified', Cliente::factory()->create()->fresh()->kyc_status);
        $this->assertSame('pending', Cliente::factory()->pending()->create()->fresh()->kyc_status);
    }

    #[Test]
    public function onboarding_a_person_starts_pending_with_low_risk_and_records_the_creator(): void
    {
        $officer = $this->userWith(['manage-customers']);

        $this->actingAs($officer)->post(route('admin.clientes.store'), $this->personData())
            ->assertRedirect(route('admin.clientes.index'));

        $customer = DB::table('customers')->where('doc_number', '18456789')->first();
        $this->assertSame('pending', $customer->kyc_status);
        $this->assertSame('low', $customer->kyc_risk_level);
        $this->assertSame($officer->id, (int) $customer->created_by);
        $this->assertNull($customer->kyc_verified_by);
    }

    #[Test]
    public function onboarding_a_sanctioned_document_rejects_the_customer_automatically(): void
    {
        $this->actingAs($this->userWith(['manage-customers']))
            ->post(route('admin.clientes.store'), $this->personData(['doc_number' => '90000009']))
            ->assertRedirect(route('admin.clientes.index'));

        $customer = DB::table('customers')->where('doc_number', '90000009')->first();
        $this->assertSame('rejected', $customer->kyc_status);
        $this->assertSame('high', $customer->kyc_risk_level);
        $this->assertSame('Coincidencia en lista de sanciones (simulación).', $customer->kyc_notes);
    }

    #[Test]
    public function onboarding_a_pep_document_sets_high_risk_and_stays_pending(): void
    {
        $this->actingAs($this->userWith(['manage-customers']))
            ->post(route('admin.clientes.store'), $this->personData(['doc_number' => '70000001']));

        $customer = DB::table('customers')->where('doc_number', '70000001')->first();
        $this->assertSame('pending', $customer->kyc_status);
        $this->assertSame('high', $customer->kyc_risk_level);
        $this->assertSame('Persona expuesta políticamente (PEP) según lista simulada.', $customer->kyc_notes);
    }

    #[Test]
    public function onboarding_a_sanctioned_company_rejects_it(): void
    {
        $this->actingAs($this->userWith(['manage-customers']))
            ->post(route('admin.clientes.empresa.store'), $this->companyData())
            ->assertRedirect(route('admin.clientes.index'));

        $customer = DB::table('customers')->where('doc_number', '900123456')->first();
        $this->assertSame('company', $customer->customer_type);
        $this->assertSame('rejected', $customer->kyc_status);
    }

    #[Test]
    public function users_without_manage_compliance_get_403(): void
    {
        $customer = Cliente::factory()->pending()->create();
        $user = $this->userWith(['manage-customers']);

        $this->actingAs($user)->get(route('compliance.kyc.index'))->assertForbidden();
        $this->actingAs($user)->post(route('compliance.kyc.resolve', $customer->id), ['resolution' => 'verified', 'note' => 'ok'])
            ->assertForbidden();
        $this->assertSame('pending', $customer->fresh()->kyc_status);
    }

    #[Test]
    public function compliance_user_sees_pending_customers_only(): void
    {
        $pending = Cliente::factory()->pending()->create(['name' => 'Pendiente Uno']);
        Cliente::factory()->create(['name' => 'Verificado Dos']);

        $this->actingAs($this->userWith(['manage-compliance']))->get(route('compliance.kyc.index'))
            ->assertOk()
            ->assertSee('Verificación de identidad (KYC)')
            ->assertSee('simulación')
            ->assertSee('Pendiente Uno')
            ->assertSee(route('compliance.kyc.resolve', $pending->id), false)
            ->assertDontSee('Verificado Dos');
    }

    #[Test]
    public function compliance_user_verifies_a_customer_and_the_review_is_recorded(): void
    {
        $reviewer = $this->userWith(['manage-compliance']);
        $customer = Cliente::factory()->pending()->create();

        $this->actingAs($reviewer)->post(route('compliance.kyc.resolve', $customer->id), ['resolution' => 'verified', 'note' => 'Documentos validados'])
            ->assertRedirect(route('compliance.kyc.index'))
            ->assertSessionHas('exito', 'Verificación KYC registrada.');

        $record = DB::table('customers')->find($customer->id);
        $this->assertSame('verified', $record->kyc_status);
        $this->assertSame($reviewer->id, (int) $record->kyc_verified_by);
        $this->assertNotNull($record->kyc_verified_at);
        $this->assertSame('Documentos validados', $record->kyc_notes);
    }

    #[Test]
    public function compliance_user_rejects_a_customer_with_a_note(): void
    {
        $reviewer = $this->userWith(['manage-compliance']);
        $customer = Cliente::factory()->pending()->create();

        $this->actingAs($reviewer)->post(route('compliance.kyc.resolve', $customer->id), ['resolution' => 'rejected', 'note' => 'Documento ilegible']);

        $record = DB::table('customers')->find($customer->id);
        $this->assertSame('rejected', $record->kyc_status);
        $this->assertSame($reviewer->id, (int) $record->kyc_verified_by);
        $this->assertSame('Documento ilegible', $record->kyc_notes);
    }

    #[Test]
    public function resolution_requires_valid_outcome_and_note_and_cannot_repeat(): void
    {
        $reviewer = $this->userWith(['manage-compliance']);
        $customer = Cliente::factory()->pending()->create();

        $this->actingAs($reviewer)->post(route('compliance.kyc.resolve', $customer->id), ['resolution' => 'approved', 'note' => ''])
            ->assertSessionHasErrors(['resolution', 'note']);
        $this->assertSame('pending', $customer->fresh()->kyc_status);

        $this->actingAs($reviewer)->post(route('compliance.kyc.resolve', $customer->id), ['resolution' => 'verified', 'note' => 'ok']);
        $this->actingAs($reviewer)->post(route('compliance.kyc.resolve', $customer->id), ['resolution' => 'rejected', 'note' => 'cambio'])
            ->assertSessionHasErrors(['customer' => 'El cliente ya no está pendiente de verificación.']);
        $this->assertSame('verified', $customer->fresh()->kyc_status);
    }

    #[Test]
    public function the_creator_of_a_customer_cannot_verify_it(): void
    {
        $reviewer = $this->userWith(['manage-compliance']);
        $customer = Cliente::factory()->pending()->create(['created_by' => $reviewer->id]);

        $this->actingAs($reviewer)->post(route('compliance.kyc.resolve', $customer->id), ['resolution' => 'verified', 'note' => 'Mío'])
            ->assertSessionHasErrors(['customer' => 'No podés verificar un cliente que registraste vos.']);
        $this->assertSame('pending', $customer->fresh()->kyc_status);
    }

    #[Test]
    public function transfer_from_a_pending_customer_is_rejected_without_state_change(): void
    {
        [$user, $source] = $this->customerWithAccount('100.00', pending: true);
        $destination = $this->account(Cliente::factory()->create()->id, '10.00');

        $this->actingAs($user)->post(route('accounts.transfer'), $this->transferPayload($source, $destination))
            ->assertSessionHasErrors(['operation' => 'La operación fue rechazada por la verificación de identidad (KYC).']);

        $this->assertSame('100.00', $this->balance($source));
        $this->assertSame('10.00', $this->balance($destination));
        $this->assertNothingStored();
    }

    #[Test]
    public function transfer_to_a_pending_customer_is_rejected_without_state_change(): void
    {
        [$user, $source] = $this->customerWithAccount('100.00');
        $destination = $this->account(Cliente::factory()->pending()->create()->id, '10.00');

        $this->actingAs($user)->post(route('accounts.transfer'), $this->transferPayload($source, $destination))
            ->assertSessionHasErrors(['operation' => 'La operación fue rechazada por la verificación de identidad (KYC).']);

        $this->assertSame('100.00', $this->balance($source));
        $this->assertSame('10.00', $this->balance($destination));
        $this->assertNothingStored();
    }

    #[Test]
    public function transfer_between_verified_customers_still_works(): void
    {
        [$user, $source] = $this->customerWithAccount('100.00');
        $destination = $this->account(Cliente::factory()->create()->id, '10.00');

        $this->actingAs($user)->post(route('accounts.transfer'), $this->transferPayload($source, $destination))
            ->assertSessionHas('exito', 'Transferencia realizada correctamente.');

        $this->assertSame('75.00', $this->balance($source));
        $this->assertSame('35.00', $this->balance($destination));
    }

    #[Test]
    public function deposit_into_a_pending_customer_account_is_rejected(): void
    {
        $source = $this->account(null, '500.00', internal: true);
        $destination = $this->account(Cliente::factory()->pending()->create()->id, '0.00');
        config(['loans.funding_account_id' => $source]);

        $this->actingAs($this->userWith(['manage-accounts', 'view-accounts']))
            ->post(route('accounts.deposit', $destination), $this->depositPayload())
            ->assertSessionHasErrors(['operation' => 'El cliente titular no tiene la identidad verificada (KYC). No se registró el depósito.']);

        $this->assertSame('500.00', $this->balance($source));
        $this->assertSame('0.00', $this->balance($destination));
        $this->assertNothingStored();
    }

    #[Test]
    public function deposit_into_a_verified_customer_from_internal_account_works(): void
    {
        $source = $this->account(null, '500.00', internal: true);
        $destination = $this->account(Cliente::factory()->create()->id, '0.00');
        config(['loans.funding_account_id' => $source]);

        $this->actingAs($this->userWith(['manage-accounts', 'view-accounts']))
            ->post(route('accounts.deposit', $destination), $this->depositPayload())
            ->assertRedirect(route('accounts.show', $destination));

        $this->assertSame('470.00', $this->balance($source));
        $this->assertSame('30.00', $this->balance($destination));
    }

    #[Test]
    public function the_kyc_adapter_exempts_internal_accounts_without_customer(): void
    {
        $internal = $this->account(null, '500.00', internal: true);
        $verified = $this->account(Cliente::factory()->create()->id, '0.00');
        $pending = $this->account(Cliente::factory()->pending()->create()->id, '0.00');
        $port = app(PuertoKycTransferencia::class);
        $dto = static fn (int $from, int $to): TransferirFondosDTO => new TransferirFondosDTO(1, $from, $to, 'COP', '1.00', 'k-'.uniqid());

        $this->assertTrue($port->aprobado($dto($internal, $verified)));
        $this->assertFalse($port->aprobado($dto($internal, $pending)));
    }

    #[Test]
    public function unknown_or_empty_kyc_status_maps_to_pending_fail_closed(): void
    {
        $repository = app(RepositorioClientesEloquent::class);
        foreach (['', 'bogus'] as $status) {
            $customer = Cliente::factory()->create();
            DB::table('customers')->where('id', $customer->id)->update(['kyc_status' => $status]);

            $this->assertSame(EstadoKyc::Pending, $repository->porId($customer->id)?->estadoKyc());
        }
    }

    #[Test]
    public function api_transfer_from_a_pending_customer_returns_kyc_rejected(): void
    {
        $officer = $this->userWith(['manage-accounts']);
        $create = static fn (int $customerId, string $balance): int => DB::table('accounts')->insertGetId([
            'saldo' => $balance, 'moneda' => 'COP', 'estado' => 'activa', 'tipo' => 'savings', 'familia' => 'personal',
            'customer_id' => $customerId, 'operado_por' => $officer->id, 'created_at' => now()->subMonth(), 'updated_at' => now(),
        ]);
        $source = $create(Cliente::factory()->pending()->create()->id, '100.00');
        $destination = $create(Cliente::factory()->create()->id, '10.00');
        $token = $officer->createToken('kyc-client', ['transfer:execute'])->plainTextToken;

        $this->withToken($token)->postJson(route('api.accounts.transfer'), $this->transferPayload($source, $destination))
            ->assertStatus(422)
            ->assertJsonPath('error', 'kyc_rejected');

        $this->assertSame('100.00', $this->balance($source));
        $this->assertSame('10.00', $this->balance($destination));
        $this->assertSame(0, DB::table('transactions')->count());
    }

    #[Test]
    public function navigation_links_compliance_kyc_for_compliance_users(): void
    {
        $this->actingAs($this->userWith(['manage-compliance']))->get(route('compliance.kyc.index'))
            ->assertSee('Cumplimiento KYC');
    }

    /** @return array{User, int} */
    private function customerWithAccount(string $balance, bool $pending = false): array
    {
        $factory = Cliente::factory();
        $customer = ($pending ? $factory->pending() : $factory)->create();
        $user = $this->userWith(['view-accounts']);
        $user->customer()->associate($customer);
        $user->save();

        return [$user, $this->account($customer->id, $balance)];
    }

    private function account(?int $customerId, string $balance, bool $internal = false): int
    {
        return DB::table('accounts')->insertGetId([
            'saldo' => $balance, 'moneda' => 'COP', 'estado' => 'activa', 'tipo' => 'savings', 'familia' => 'personal',
            'customer_id' => $customerId, 'es_interna' => $internal, 'operado_por' => User::factory()->create()->id,
            'created_at' => now()->subMonth(), 'updated_at' => now(),
        ]);
    }

    /** @param list<string> $permissions */
    private function userWith(array $permissions): User
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'kyc-role-'.uniqid()]);
        foreach ($permissions as $name) {
            $role->permissions()->attach(Permission::firstOrCreate(['name' => $name], ['description' => $name]));
        }
        $user->roles()->attach($role);

        return $user;
    }

    /** @return array<string, string|int> */
    private function transferPayload(int $source, int $destination): array
    {
        return ['source_account_id' => $source, 'destination_account_id' => $destination,
            'currency' => 'COP', 'amount' => '25.00', 'request_key' => 'key-'.uniqid()];
    }

    /** @return array<string, string> */
    private function depositPayload(): array
    {
        return ['amount' => '30.00', 'currency' => 'COP', 'receipt_number' => 'RCPT-1', 'request_key' => 'dep-'.uniqid()];
    }

    private function balance(int $accountId): string
    {
        return bcadd((string) DB::table('accounts')->where('id', $accountId)->value('saldo'), '0', 2);
    }

    private function assertNothingStored(): void
    {
        $this->assertSame(0, DB::table('transactions')->count());
        $this->assertSame(0, DB::table('ledger_lines')->count());
        $this->assertSame(0, DB::table('idempotency_keys')->count());
    }

    /** @return array<string, string> */
    private function personData(array $changes = []): array
    {
        return array_merge([
            'first_names' => 'María José', 'last_names' => 'Gómez Pérez', 'doc_type' => 'CC', 'doc_number' => '18456789',
            'birth_date' => '1990-05-14', 'nationality' => 'Venezolana', 'gender' => 'F', 'marital_status' => 'casado',
            'email' => 'maria@example.com', 'phone' => '+57 300 123 4567', 'state' => 'Antioquia', 'city' => 'Medellín',
            'address' => 'Calle 10 # 43-25, Apto 402, barrio El Poblado', 'postal_code' => '050021',
            'occupation' => 'Contadora', 'employment_status' => 'dependiente', 'employer' => 'Servicios Contables CA',
            'monthly_income' => '1500', 'income_currency' => 'USD', 'source_of_funds' => 'salario',
        ], $changes);
    }

    /** @return array<string, string> */
    private function companyData(): array
    {
        return [
            'company_name' => 'Comercializadora Andina S.A.S.', 'trade_name' => 'Andina Market', 'doc_number' => '900.123.456',
            'nit_check_digit' => '8', 'legal_form' => 'sas', 'incorporation_date' => '2015-03-20', 'ciiu_code' => '4711',
            'email' => 'finanzas@andina.com.co', 'phone' => '601 456 7890', 'state' => 'Bogotá D.C.', 'city' => 'Bogotá',
            'address' => 'Carrera 7 # 71-21, Oficina 902', 'postal_code' => '110231', 'legal_rep_first_names' => 'Carlos Andrés',
            'legal_rep_last_names' => 'Rojas Mejía', 'legal_rep_doc_type' => 'CC', 'legal_rep_doc_number' => '79456123',
            'legal_rep_position' => 'Gerente general', 'monthly_income' => '250000000', 'total_assets' => '1800000000',
            'income_currency' => 'COP', 'source_of_funds' => 'negocio',
        ];
    }
}
