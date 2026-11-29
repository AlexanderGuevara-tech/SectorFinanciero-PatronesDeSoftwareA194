<?php

namespace App\Http\Controllers;

use App\Domain\Customer\EstadoKyc;
use App\Http\Requests\PeticionResolverKyc;
use App\Infrastructure\Persistence\Cliente;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ControladorCumplimientoKyc extends Controller
{
    public function index(): View
    {
        return view('compliance.kyc.index', [
            'clientes' => Cliente::query()->with('creador')
                ->where('kyc_status', EstadoKyc::Pending->value)
                ->oldest()->oldest('id')->limit(200)->get(),
            'navegacion' => ControladorPanel::navegacion(),
            'usuario' => auth()->user()->load('roles'),
        ]);
    }

    public function resolve(int $customer, PeticionResolverKyc $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($customer, $data): void {
            $cliente = Cliente::query()->lockForUpdate()->findOrFail($customer);
            if ($cliente->kyc_status !== EstadoKyc::Pending->value) {
                throw ValidationException::withMessages(['customer' => 'El cliente ya no está pendiente de verificación.']);
            }
            if ($cliente->created_by !== null && (int) $cliente->created_by === (int) auth()->id()) {
                throw ValidationException::withMessages(['customer' => 'No podés verificar un cliente que registraste vos.']);
            }

            $cliente->update([
                'kyc_status' => $data['resolution'],
                'kyc_verified_by' => auth()->id(),
                'kyc_verified_at' => now(),
                'kyc_notes' => $data['note'],
            ]);
        });

        return redirect()->route('compliance.kyc.index')->with('exito', 'Verificación KYC registrada.');
    }
}
