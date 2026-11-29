<?php

namespace App\Http\Controllers;

use App\Application\Loan\ConsultaPrestamo;
use App\Application\Loan\ServicioPagosPrestamo;
use App\Application\Loan\ServicioPrestamos;
use App\Domain\Loan\RepositorioCuotas;
use App\Domain\Loan\RepositorioPrestamos;
use App\Http\Requests\PeticionPagoPrestamo;
use App\Http\Requests\PeticionPrestamoCrear;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ControladorPrestamos extends Controller
{
    public function __construct(private ConsultaPrestamo $consultaPrestamo) {}

    public function index(RepositorioPrestamos $prestamos): View
    {
        /** @var User $usuario */
        $usuario = auth()->user();
        $propios = $usuario->customer_id !== null;
        $lista = $propios
            ? $prestamos->listarPorCliente((int) $usuario->customer_id)
            : ($usuario->can('manage-loans')
                ? $prestamos->listarTodos()
                : ($usuario->can('view-loans')
                    ? $prestamos->listarPorOperador((int) $usuario->id)
                    : abort(403)));
        $cuentas = $propios
            ? DB::table('accounts')->where('customer_id', $usuario->customer_id)->where('estado', 'activa')->orderBy('id')->get()
            : collect();

        return view('prestamos.index', [
            'prestamos' => $lista,
            'productos' => config('loans.products', []),
            'cuentas' => $cuentas,
            'puedeSolicitar' => $usuario->can('request-loans') && $propios,
            'puedeGestionar' => $usuario->can('manage-loans'),
            'usuario' => $usuario->load('roles'),
            'navegacion' => ControladorPanel::navegacion(),
        ]);
    }

    public function store(PeticionPrestamoCrear $request, ServicioPrestamos $servicio): RedirectResponse
    {
        /** @var User $usuario */
        $usuario = $request->user();
        if ($usuario->customer_id === null) {
            abort(403);
        }
        $datos = $request->validated();

        try {
            $prestamo = $servicio->solicitar(
                (int) $usuario->id,
                (int) $usuario->customer_id,
                (int) $datos['destination_account_id'],
                $datos['product_id'],
                bcadd((string) $datos['principal'], '0', 2),
                (string) Str::uuid(),
            );
        } catch (\InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['loan' => $exception->getMessage()]);
        }

        return redirect()->route('loans.show', $prestamo->id)->with('exito', 'Solicitud de préstamo enviada.');
    }

    public function show(int $loan, RepositorioCuotas $cuotas): View
    {
        /** @var User $usuario */
        $usuario = auth()->user();
        $prestamo = $this->consultaPrestamo->porId($usuario, $loan);

        if ($prestamo === null) {
            abort(404);
        }

        return view('prestamos.show', [
            'prestamo' => $prestamo,
            'usuario' => $usuario->load('roles'),
            'navegacion' => ControladorPanel::navegacion(),
            'puedeGestionar' => $usuario->can('manage-loans'),
            'cuotas' => $cuotas->porPrestamo($prestamo->id),
            'puedePagar' => $usuario->can('request-loans') && (int) $usuario->customer_id === $prestamo->borrowerId
                && in_array($prestamo->status, ['disbursed', 'overdue'], true),
            'cuentasPago' => DB::table('accounts')->where('customer_id', $prestamo->borrowerId)->where('estado', 'activa')
                ->where('es_interna', false)->orderBy('id')->get(),
        ]);
    }

    public function pay(int $loan, PeticionPagoPrestamo $request, ServicioPagosPrestamo $servicio): RedirectResponse
    {
        /** @var User $usuario */
        $usuario = $request->user();
        if ($usuario->customer_id === null) {
            abort(403);
        }
        $datos = $request->validated();

        try {
            $prestamo = $servicio->pagar(
                $loan,
                (int) $usuario->id,
                (int) $usuario->customer_id,
                (int) $datos['source_account_id'],
                bcadd((string) $datos['amount'], '0', 2),
                (string) $datos['idempotency_key'],
            );
        } catch (\RuntimeException|\InvalidArgumentException $exception) {
            $this->relanzarErroresDeInfraestructura($exception);
            throw ValidationException::withMessages(['loan' => $exception->getMessage()]);
        }

        return redirect()->route('loans.show', $prestamo->id)->with('exito', 'Pago registrado.');
    }

    public function approve(int $loan, ServicioPrestamos $servicio): RedirectResponse
    {
        return $this->evaluar($loan, true, $servicio);
    }

    public function reject(int $loan, ServicioPrestamos $servicio): RedirectResponse
    {
        return $this->evaluar($loan, false, $servicio);
    }

    public function disburse(int $loan, ServicioPrestamos $servicio): RedirectResponse
    {
        try {
            $prestamo = $servicio->desembolsar($loan, (int) auth()->id());
        } catch (\RuntimeException $exception) {
            $this->relanzarErroresDeInfraestructura($exception);
            throw ValidationException::withMessages(['loan' => $exception->getMessage()]);
        }

        return redirect()->route('loans.show', $prestamo->id)->with('exito', 'Préstamo desembolsado.');
    }

    private function evaluar(int $loan, bool $aprobar, ServicioPrestamos $servicio): RedirectResponse
    {
        try {
            $prestamo = $servicio->evaluar($loan, (int) auth()->id(), $aprobar);
        } catch (\RuntimeException $exception) {
            $this->relanzarErroresDeInfraestructura($exception);
            throw ValidationException::withMessages(['loan' => $exception->getMessage()]);
        }

        $mensaje = $aprobar ? 'Solicitud aprobada.' : 'Solicitud rechazada.';

        return redirect()->route('loans.show', $prestamo->id)->with('exito', $mensaje);
    }

    /**
     * Database failures are not business rule violations: let them surface and be logged
     * instead of showing raw SQL to the user as a validation message.
     */
    private function relanzarErroresDeInfraestructura(\Throwable $exception): void
    {
        if ($exception instanceof \PDOException || $exception instanceof QueryException) {
            throw $exception;
        }
    }
}
