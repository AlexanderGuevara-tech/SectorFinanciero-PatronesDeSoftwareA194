<?php

namespace App\Http\Controllers;

use App\Application\Investment\ServicioInversiones;
use App\Domain\Investment\RepositorioInversiones;
use App\Http\Requests\PeticionAbrirInversion;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ControladorInversiones extends Controller
{
    public function index(RepositorioInversiones $inversiones): View
    {
        $usuario = $this->cliente();

        return view('inversiones.index', [
            'inversiones' => $inversiones->listarPorCliente((int) $usuario->customer_id),
            'cuentas' => DB::table('accounts')->where('customer_id', $usuario->customer_id)->where('estado', 'activa')
                ->where('es_interna', false)->orderBy('id')->get(),
            'tasas' => config('inversiones.rates', []),
            'montoMinimo' => config('inversiones.min_amount'),
            'usuario' => $usuario->load('roles'),
            'navegacion' => ControladorPanel::navegacion(),
        ]);
    }

    public function show(int $investment, RepositorioInversiones $inversiones): View
    {
        $usuario = $this->cliente();
        $inversion = $inversiones->porId($investment);
        if ($inversion === null || $inversion->customerId !== (int) $usuario->customer_id) {
            abort(404);
        }

        return view('inversiones.show', [
            'inversion' => $inversion,
            'usuario' => $usuario->load('roles'),
            'navegacion' => ControladorPanel::navegacion(),
        ]);
    }

    public function store(PeticionAbrirInversion $request, ServicioInversiones $servicio): RedirectResponse
    {
        $usuario = $this->cliente();
        $datos = $request->validated();

        try {
            $inversion = $servicio->abrir(
                (int) $usuario->id,
                (int) $usuario->customer_id,
                (int) $datos['source_account_id'],
                bcadd((string) $datos['amount'], '0', 2),
                (int) $datos['term_days'],
                (string) $datos['idempotency_key'],
            );
        } catch (\RuntimeException|\InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['investment' => $exception->getMessage()]);
        }

        return redirect()->route('investments.show', $inversion->id)->with('exito', 'Plazo fijo abierto.');
    }

    public function cancel(int $investment, ServicioInversiones $servicio): RedirectResponse
    {
        $usuario = $this->cliente();

        try {
            $inversion = $servicio->cancelar($investment, (int) $usuario->id, (int) $usuario->customer_id);
        } catch (\RuntimeException $exception) {
            throw ValidationException::withMessages(['investment' => $exception->getMessage()]);
        }

        return redirect()->route('investments.show', $inversion->id)->with('exito', 'Plazo fijo cancelado anticipadamente.');
    }

    private function cliente(): User
    {
        /** @var User $usuario */
        $usuario = auth()->user();
        if ($usuario->customer_id === null) {
            abort(403);
        }

        return $usuario;
    }
}
