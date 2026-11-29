<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $administrator = Role::firstOrCreate(
            ['name' => 'administrator'],
            ['description' => 'Administra el sistema.']
        );
        $customer = Role::firstOrCreate(
            ['name' => 'customer'],
            ['description' => 'Cliente bancario.']
        );

        $manageUsers = Permission::firstOrCreate(
            ['name' => 'manage-users'],
            ['description' => 'Gestionar usuarios y roles.']
        );
        $viewAccounts = Permission::firstOrCreate(
            ['name' => 'view-accounts'],
            ['description' => 'Consultar cuentas y movimientos.']
        );
        $requestLoans = Permission::firstOrCreate(
            ['name' => 'request-loans'],
            ['description' => 'Solicitar préstamos para el cliente asociado.']
        );
        $viewLoans = Permission::firstOrCreate(
            ['name' => 'view-loans'],
            ['description' => 'Consultar préstamos autorizados.']
        );
        $manageLoans = Permission::firstOrCreate(
            ['name' => 'manage-loans'],
            ['description' => 'Evaluar y desembolsar préstamos.']
        );
        $manageInvestments = Permission::firstOrCreate(
            ['name' => 'manage-investments'],
            ['description' => 'Abrir y cancelar plazos fijos (CDT) propios.']
        );
        $analyst = Role::firstOrCreate(
            ['name' => 'analyst'],
            ['description' => 'Analista de solicitudes de préstamo.']
        );

        $manageAccounts = Permission::firstOrCreate(
            ['name' => 'manage-accounts'],
            ['description' => 'Crear, bloquear y desbloquear cuentas.']
        );
        $manageCustomers = Permission::firstOrCreate(
            ['name' => 'manage-customers'],
            ['description' => 'Crear y consultar clientes bancarios.']
        );

        $manageFraud = Permission::firstOrCreate(
            ['name' => 'manage-fraud'],
            ['description' => 'Revisar y resolver alertas de fraude.']
        );

        $manageCompliance = Permission::firstOrCreate(
            ['name' => 'manage-compliance'],
            ['description' => 'Revisar verificaciones KYC y casos AML (simulación).']
        );

        $administrator->permissions()->sync([$manageUsers->id, $viewAccounts->id, $manageAccounts->id, $manageCustomers->id, $manageFraud->id, $manageCompliance->id]);
        $customer->permissions()->sync([$viewAccounts->id, $requestLoans->id, $manageInvestments->id]);
        $analyst->permissions()->sync([$viewLoans->id, $manageLoans->id, $manageFraud->id, $manageCompliance->id]);

        $testUser = User::firstOrCreate(
            ['email' => 'test@example.com'],
            ['name' => 'Test User', 'password' => 'password']
        );

        $testUser->roles()->syncWithoutDetaching([$administrator->id]);
    }
}
