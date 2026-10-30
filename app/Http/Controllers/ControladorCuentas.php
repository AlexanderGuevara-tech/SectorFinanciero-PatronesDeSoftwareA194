<?php

namespace App\Http\Controllers;

use App\Application\Account\AbrirCuenta;
use App\Application\Account\BloquearCuenta;
use App\Application\Account\ConsultarSaldo;
use App\Application\Account\DepositarEfectivo;
use App\Application\Account\DepositarEfectivoDTO;
use App\Application\Account\DesbloquearCuenta;
use App\Application\Account\ListarCuentas;
use App\Application\Account\ReversarTransferencia;
use App\Application\Account\ReversarTransferenciaDTO;
use App\Application\Account\TipoFalloOperacion;
use App\Application\Account\TransferenciaWebFacade;
use App\Domain\Account\CatalogoTiposCuenta;
use App\Domain\Account\DefinicionTipoCuenta;
use App\Domain\Account\RepositorioCuentas;
use App\Domain\Customer\RepositorioClientes;
use App\Http\Requests\PeticionAbrirCuenta;
use App\Http\Requests\PeticionDepositarEfectivo;
use App\Http\Requests\PeticionReversarTransferencia;
use App\Http\Requests\PeticionTransferirFondos;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ControladorCuentas extends Controller
{
    public function __construct(
        private ListarCuentas $listarCuentas,
        private AbrirCuenta $abrirCuenta,
        private ConsultarSaldo $consultarSaldo,
        private BloquearCuenta $bloquearCuenta,
        private DesbloquearCuenta $desbloquearCuenta,
        private TransferenciaWebFacade $transferenciaWebFacade,
        private ReversarTransferencia $reversarTransferencia,
        private RepositorioCuentas $repositorioCuentas,
        private RepositorioClientes $repositorioClientes,
    ) {}

    public function index(CatalogoTiposCuenta $catalogo): View
    {
        /** @var User $usuario */
        $usuario = auth()->user();
        $esAdministrador = $usuario->hasRole('administrator');
        $customerId = $esAdministrador ? (int) request()->query('cliente', 0) : (int) $usuario->customer_id;
        $cuentas = $esAdministrador && $customerId <= 0
            ? $this->listarCuentas->ejecutarTodas()
            : ($customerId > 0 ? $this->listarCuentas->ejecutar($customerId) : []);

        /** @var list<array{identificador: string, etiqueta: string, monedasElegibles: list<string>, politicaSobregiro: string}> $tiposCuenta */
        $tiposCuenta = array_map(
            fn (DefinicionTipoCuenta $definicion): array => [
                'identificador' => $definicion->identificador,
                'etiqueta' => match ($definicion->identificador) {
                    'savings' => 'Cuenta de ahorros',
                    'checking' => 'Cuenta corriente',
                    default => $definicion->nombreVisible,
                },
                'monedasElegibles' => $definicion->monedasElegibles,
                'politicaSobregiro' => match ($definicion->politicaSobregiro) {
                    'not_allowed' => 'Sobregiro no permitido',
                    'allowed' => 'Sobregiro permitido',
                    default => $definicion->politicaSobregiro,
                },
            ],
            $catalogo->listar(),
        );

        $primeraResolucion = app(CatalogoTiposCuenta::class);
        $segundaResolucion = app(CatalogoTiposCuenta::class);

        /** @var array{contrato: string, implementacion: string, mismaInstancia: bool} $evidenciaSingleton */
        $evidenciaSingleton = [
            'contrato' => CatalogoTiposCuenta::class,
            'implementacion' => $primeraResolucion::class,
            'mismaInstancia' => $primeraResolucion === $segundaResolucion,
        ];

        /** @var list<array{identificador: string, etiqueta: string, descripcion: string, estado: 'activo'|'planificado', nombreRuta: ?string, permiso: ?string}> $navegacion */
        $navegacion = [
            [
                'identificador' => 'panel',
                'etiqueta' => 'Panel',
                'descripcion' => 'Resumen de CORE',
                'estado' => 'activo',
                'nombreRuta' => 'dashboard',
                'permiso' => null,
            ],
            [
                'identificador' => 'cuentas',
                'etiqueta' => 'Cuentas',
                'descripcion' => 'Gestión de cuentas bancarias',
                'estado' => 'activo',
                'nombreRuta' => 'accounts.index',
                'permiso' => 'view-accounts',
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
        ];

        return view('accounts.index', [
            'navegacion' => $navegacion,
            'cuentas' => $cuentas,
            'clientes' => $usuario->can('manage-accounts') ? $this->repositorioClientes->todos() : [],
            'clienteSeleccionado' => $customerId,
            'tiposCuenta' => $tiposCuenta,
            'evidenciaSingleton' => $evidenciaSingleton,
            'usuario' => $usuario->load('roles'),
            'puedeCrearCuenta' => $usuario->can('manage-accounts'),
        ]);
    }

    public function store(PeticionAbrirCuenta $request): RedirectResponse
    {
        $cuenta = $this->abrirCuenta->ejecutar(
            tipo: $request->validated('tipo'),
            customerId: $request->validated('customer_id'),
            operadoPorId: auth()->id(),
            familia: $request->validated('familia'),
        );

        return redirect()->route('accounts.show', $cuenta->id())->with('exito', 'Cuenta abierta correctamente.');
    }

    public function show(int $account): View
    {
        /** @var User $usuario */
        $usuario = auth()->user();
        $cuenta = $this->repositorioCuentas->porId($account);

        if ($cuenta === null) {
            abort(404);
        }

        $familia = $cuenta->familia();
        $cuenta = $this->consultarSaldo->ejecutar(
            cuentaId: $account,
            customerId: $cuenta->customerId(),
        );

        return view('accounts.show', [
            'cuentaId' => $account,
            'saldo' => $cuenta['saldo'],
            'moneda' => $cuenta['moneda'],
            'familia' => $familia,
            'clienteNombre' => $this->repositorioCuentas->porId($account)?->cliente()?->nombre() ?? 'Sin cliente',
            'usuario' => $usuario->load('roles'),
            'navegacion' => $this->navegacionBasica(),
        ]);
    }

    public function block(int $account): RedirectResponse
    {
        $this->bloquearCuenta->ejecutar(
            cuentaId: $account,
            customerId: $this->customerIdFor($account),
        );

        return redirect()->route('accounts.show', $account)->with('exito', 'Cuenta bloqueada correctamente.');
    }

    public function unblock(int $account): RedirectResponse
    {
        $this->desbloquearCuenta->ejecutar(
            cuentaId: $account,
            customerId: $this->customerIdFor($account),
        );

        return redirect()->route('accounts.show', $account)->with('exito', 'Cuenta desbloqueada correctamente.');
    }

    public function transfer(PeticionTransferirFondos $request): RedirectResponse
    {
        $result = $this->transferenciaWebFacade->transferir(
            actorId: (int) auth()->id(),
            sourceAccountId: (int) $request->validated('source_account_id'),
            destinationAccountId: (int) $request->validated('destination_account_id'),
            currency: $request->validated('currency'),
            amount: $request->validated('amount'),
            requestKey: $request->validated('request_key'),
        );

        if (! $result->isCommitted()) {
            return back()->withErrors(['operation' => $this->failureMessage($result->failure)]);
        }

        return redirect()->route('accounts.show', $request->validated('source_account_id'))
            ->with('exito', 'Transfer completed successfully.');
    }

    public function depositCash(PeticionDepositarEfectivo $request, int $account, DepositarEfectivo $depositar): RedirectResponse
    {
        $result = $depositar->ejecutar(new DepositarEfectivoDTO(
            actorId: (int) auth()->id(),
            destinationAccountId: $account,
            currency: $request->validated('currency'),
            amount: $request->validated('amount'),
            receiptNumber: $request->validated('receipt_number'),
            requestKey: $request->validated('request_key'),
        ));

        if (! $result->isCommitted()) {
            $failureMessage = match ($result->failure) {
                TipoFalloOperacion::InsufficientBalance => 'No hay fondos suficientes en la cuenta de origen.',
                TipoFalloOperacion::InvalidFundingAccount => 'La cuenta de origen configurada no es válida para este depósito.',
                TipoFalloOperacion::CurrencyMismatch => 'La moneda del depósito no coincide con la de la cuenta.',
                TipoFalloOperacion::AccountNotFound => 'No se encontró la cuenta para realizar el depósito.',
                default => 'No se pudo registrar el depósito. Verificá los datos y el estado de las cuentas.',
            };

            return back()->withErrors(['operation' => $failureMessage]);
        }

        return redirect()->route('accounts.show', $account)->with('exito', 'Cash deposit recorded successfully.');
    }

    public function reverse(PeticionReversarTransferencia $request, int $transaction): RedirectResponse
    {
        $result = $this->reversarTransferencia->ejecutar(new ReversarTransferenciaDTO(
            actorId: (int) auth()->id(),
            transactionId: $transaction,
            reason: $request->validated('reason'),
            requestKey: $request->validated('request_key'),
        ));

        if (! $result->isCommitted()) {
            return back()->withErrors(['operation' => $this->failureMessage($result->failure)]);
        }

        return back()->with('exito', 'Transfer reversed successfully.');
    }

    private function failureMessage(?TipoFalloOperacion $failure): string
    {
        return $failure?->value ?? 'The operation was rejected.';
    }

    /**
     * @return list<array{identificador: string, etiqueta: string, descripcion: string, estado: 'activo'|'planificado', nombreRuta: ?string, permiso: ?string}>
     */
    private function navegacionBasica(): array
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
                'identificador' => 'cuentas',
                'etiqueta' => 'Cuentas',
                'descripcion' => 'Gestión de cuentas bancarias',
                'estado' => 'activo',
                'nombreRuta' => 'accounts.index',
                'permiso' => 'view-accounts',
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
        ];
    }

    private function customerIdFor(int $account): int
    {
        $cuenta = $this->repositorioCuentas->porId($account);

        return $cuenta?->customerId() ?? abort(404);
    }
}
