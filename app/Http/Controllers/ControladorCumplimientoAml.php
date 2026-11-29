<?php

namespace App\Http\Controllers;

use App\Http\Requests\PeticionResolverCasoAml;
use App\Models\AmlCase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ControladorCumplimientoAml extends Controller
{
    public function index(): View
    {
        return view('compliance.aml.index', [
            'casos' => AmlCase::query()->with(['customer', 'reviewer'])->latest()->latest('id')->limit(200)->get(),
            'navegacion' => ControladorPanel::navegacion(),
            'usuario' => auth()->user()->load('roles'),
        ]);
    }

    public function resolve(int $case, PeticionResolverCasoAml $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($case, $data): void {
            $amlCase = AmlCase::query()->lockForUpdate()->findOrFail($case);
            if ($amlCase->status !== 'open') {
                throw ValidationException::withMessages(['case' => 'El caso ya fue resuelto.']);
            }

            $amlCase->update([
                'status' => $data['resolution'],
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'review_note' => $data['note'],
            ]);
        });

        return redirect()->route('compliance.aml.index')->with('exito', 'Caso AML resuelto.');
    }
}
