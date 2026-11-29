<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\View\View;

class ControladorPanel extends Controller
{
    public function __invoke(): View
    {
        /** @var User $usuario */
        $usuario = auth()->user();

        $navegacion = self::navegacion();

        /** @var list<array{identificador: string, etiqueta: string, descripcion: string, estado: 'activo'|'planificado', nombreRuta: ?string, permiso: string|list<string>|null}> $modulos */
        $modulos = [
            [
                'identificador' => 'cliente',
                'etiqueta' => 'Cliente',
                'descripcion' => 'Las capacidades de clientes están planificadas para un módulo futuro.',
                'estado' => 'planificado',
                'nombreRuta' => null,
                'permiso' => null,
            ],
            [
                'identificador' => 'cuentas',
                'etiqueta' => 'Cuentas',
                'descripcion' => 'Vista de cuentas de solo lectura disponible. Las operaciones y la persistencia siguen fuera de alcance.',
                'estado' => 'activo',
                'nombreRuta' => 'accounts.index',
                'permiso' => 'view-accounts',
            ],
            [
                'identificador' => 'transacciones',
                'etiqueta' => 'Transacciones',
                'descripcion' => 'Los flujos de transacciones están planificados para un módulo futuro.',
                'estado' => 'planificado',
                'nombreRuta' => null,
                'permiso' => null,
            ],
            [
                'identificador' => 'prestamos',
                'etiqueta' => 'Préstamos',
                'descripcion' => 'Solicitudes y operaciones de préstamos.',
                'estado' => 'activo',
                'nombreRuta' => 'loans.index',
                'permiso' => ['view-loans', 'request-loans'],
            ],
            [
                'identificador' => 'inversiones',
                'etiqueta' => 'Inversiones',
                'descripcion' => 'Plazos fijos (CDT): apertura, liquidación al vencimiento y cancelación anticipada.',
                'estado' => 'activo',
                'nombreRuta' => 'investments.index',
                'permiso' => 'manage-investments',
            ],
            [
                'identificador' => 'fraude',
                'etiqueta' => 'Fraude',
                'descripcion' => 'Detección en tiempo real de transferencias sospechosas y revisión de alertas.',
                'estado' => 'activo',
                'nombreRuta' => 'fraud-alerts.index',
                'permiso' => 'manage-fraud',
            ],
            [
                'identificador' => 'cumplimiento',
                'etiqueta' => 'Cumplimiento / KYC-AML',
                'descripcion' => 'Verificación KYC y monitoreo AML de clientes (simulación, sin cumplimiento regulatorio real).',
                'estado' => 'activo',
                'nombreRuta' => 'compliance.kyc.index',
                'permiso' => 'manage-compliance',
            ],
        ];

        return view('dashboard', [
            'navegacion' => $navegacion,
            'modulos' => $modulos,
            'usuario' => $usuario->load('roles'),
        ]);
    }

    /** @return list<array{identificador: string, etiqueta: string, descripcion: string, estado: 'activo'|'planificado', nombreRuta: ?string, permiso: string|list<string>|null}> */
    public static function navegacion(): array
    {
        return [
            [
                'identificador' => 'panel',
                'etiqueta' => 'Panel',
                'descripcion' => 'Resumen de CORE',
                'estado' => 'activo',
                'nombreRuta' => 'dashboard',
                'permiso' => null,
            ],
            [
                'identificador' => 'prestamos',
                'etiqueta' => 'Préstamos',
                'descripcion' => 'Solicitudes y operaciones de préstamos',
                'estado' => 'activo',
                'nombreRuta' => 'loans.index',
                'permiso' => ['view-loans', 'request-loans'],
            ],
            [
                'identificador' => 'inversiones',
                'etiqueta' => 'Inversiones',
                'descripcion' => 'Plazos fijos (CDT)',
                'estado' => 'activo',
                'nombreRuta' => 'investments.index',
                'permiso' => 'manage-investments',
            ],
            [
                'identificador' => 'cuentas',
                'etiqueta' => 'Cuentas',
                'descripcion' => 'Vista de cuentas de solo lectura',
                'estado' => 'activo',
                'nombreRuta' => 'accounts.index',
                'permiso' => 'view-accounts',
            ],
            [
                'identificador' => 'solicitudes',
                'etiqueta' => 'Solicitudes de cuenta',
                'descripcion' => 'Aprobación de solicitudes de apertura',
                'estado' => 'activo',
                'nombreRuta' => 'account-applications.index',
                'permiso' => 'manage-accounts',
            ],
            [
                'identificador' => 'fraude',
                'etiqueta' => 'Alertas de fraude',
                'descripcion' => 'Revisión de transferencias sospechosas',
                'estado' => 'activo',
                'nombreRuta' => 'fraud-alerts.index',
                'permiso' => 'manage-fraud',
            ],
            [
                'identificador' => 'cumplimiento-kyc',
                'etiqueta' => 'Cumplimiento KYC',
                'descripcion' => 'Verificación de identidad de clientes (simulación)',
                'estado' => 'activo',
                'nombreRuta' => 'compliance.kyc.index',
                'permiso' => 'manage-compliance',
            ],
            [
                'identificador' => 'cumplimiento-aml',
                'etiqueta' => 'Cumplimiento AML',
                'descripcion' => 'Casos de monitoreo AML (simulación)',
                'estado' => 'activo',
                'nombreRuta' => 'compliance.aml.index',
                'permiso' => 'manage-compliance',
            ],
            [
                'identificador' => 'usuarios',
                'etiqueta' => 'Usuarios',
                'descripcion' => 'Gestión de usuarios del sistema',
                'estado' => 'activo',
                'nombreRuta' => 'admin.users.index',
                'permiso' => 'manage-users',
            ],
            [
                'identificador' => 'roles',
                'etiqueta' => 'Roles',
                'descripcion' => 'Gestión de roles y permisos',
                'estado' => 'activo',
                'nombreRuta' => 'admin.roles.index',
                'permiso' => 'manage-users',
            ],
            [
                'identificador' => 'clientes',
                'etiqueta' => 'Clientes',
                'descripcion' => 'Gestión de clientes bancarios',
                'estado' => 'activo',
                'nombreRuta' => 'admin.clientes.index',
                'permiso' => 'manage-customers',
            ],
            [
                'identificador' => 'adapters',
                'etiqueta' => 'Adapter demo',
                'descripcion' => 'Validaciones simuladas de transferencias',
                'estado' => 'activo',
                'nombreRuta' => 'admin.adapters.demo',
                'permiso' => 'manage-accounts',
            ],
            [
                'identificador' => 'api-tokens',
                'etiqueta' => 'Tokens de API',
                'descripcion' => 'Emití un token para integrar transferencias por API',
                'estado' => 'activo',
                'nombreRuta' => 'admin.api-tokens',
                'permiso' => 'manage-accounts',
            ],
        ];
    }
}
