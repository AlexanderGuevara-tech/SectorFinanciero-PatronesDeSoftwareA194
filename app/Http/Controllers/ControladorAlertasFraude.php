<?php

namespace App\Http\Controllers;

use App\Http\Requests\PeticionResolverAlertaFraude;
use App\Models\FraudAlert;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ControladorAlertasFraude extends Controller
{
    public function index(): View
    {
        return view('fraude.index', [
            'alerts' => FraudAlert::query()->with(['actor', 'reviewer'])->latest()->latest('id')->limit(200)->get(),
            'navegacion' => ControladorPanel::navegacion(),
            'usuario' => auth()->user()->load('roles'),
        ]);
    }

    public function resolve(int $alert, PeticionResolverAlertaFraude $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($alert, $data): void {
            $fraudAlert = FraudAlert::query()->lockForUpdate()->findOrFail($alert);
            if ($fraudAlert->status !== 'open') {
                throw ValidationException::withMessages(['alert' => 'La alerta ya fue resuelta.']);
            }
            if ((int) $fraudAlert->actor_id === (int) auth()->id()) {
                throw ValidationException::withMessages(['alert' => 'No podés revisar una alerta de una operación propia.']);
            }

            $fraudAlert->update([
                'status' => $data['resolution'],
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'review_note' => $data['note'],
            ]);
        });

        return redirect()->route('fraud-alerts.index')->with('exito', 'Alerta resuelta.');
    }
}
