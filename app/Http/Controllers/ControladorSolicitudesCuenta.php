<?php

namespace App\Http\Controllers;

use App\Application\Account\AbrirCuenta;
use App\Domain\Customer\Cliente as ClienteDominio;
use App\Http\Requests\PeticionSolicitudCuenta;
use App\Infrastructure\Persistence\Cliente;
use App\Models\AccountApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ControladorSolicitudesCuenta extends Controller
{
    public function index(): View
    {
        $applications = AccountApplication::query()
            ->with(['customer', 'reviewer', 'account'])
            ->latest()
            ->get();

        return view('account-applications.index', [
            'applications' => $applications,
            'navegacion' => ControladorPanel::navegacion(),
            'usuario' => auth()->user()->load('roles'),
        ]);
    }

    public function store(PeticionSolicitudCuenta $request): RedirectResponse
    {
        $data = $request->validated();
        $customer = Cliente::query()->findOrFail((int) $data['customer_id']);

        AccountApplication::query()->create([
            'applicant_type' => ($customer->customer_type ?? ClienteDominio::TIPO_PERSONA) === ClienteDominio::TIPO_EMPRESA ? 'company' : 'person',
            'applicant_data' => [
                'name' => $customer->name,
                'doc_type' => $customer->doc_type,
                'doc_number' => $customer->doc_number,
            ],
            'customer_id' => (int) $customer->id,
            'account_type' => $data['tipo'],
            'family' => $data['familia'],
            'status' => 'pending',
            'submitted_by' => auth()->id(),
        ]);

        return redirect()->route('account-applications.index')->with('exito', 'Solicitud enviada a revisión.');
    }

    public function approve(int $application, AbrirCuenta $abrirCuenta): RedirectResponse
    {
        $approved = DB::transaction(function () use ($application, $abrirCuenta): bool {
            $accountApplication = AccountApplication::query()->lockForUpdate()->findOrFail($application);
            $this->ensurePending($accountApplication);
            $this->ensureIndependentReviewer($accountApplication);

            $customerId = $this->registeredCustomerId($accountApplication);

            if ($customerId === null) {
                return false;
            }

            $account = $abrirCuenta->ejecutar(
                tipo: $accountApplication->account_type,
                customerId: $customerId,
                operadoPorId: (int) auth()->id(),
                familia: $accountApplication->family,
            );

            $accountApplication->update([
                'status' => 'approved',
                'account_id' => $account->id(),
                'customer_id' => $customerId,
                'decided_by' => auth()->id(),
                'decided_at' => now(),
            ]);

            return true;
        });

        if (! $approved) {
            return redirect()->route('account-applications.index')
                ->with('error', 'El solicitante no está registrado como cliente. Registralo antes de aprobar.');
        }

        return redirect()->route('account-applications.index')->with('exito', 'Solicitud aprobada y cuenta activada.');
    }

    /**
     * Resolve the registered customer of an application at decision time; legacy
     * applications without a linked customer are matched by their stored document.
     * The customer must still exist (not soft-deleted) and its type must match the
     * account family. Never creates customers.
     */
    private function registeredCustomerId(AccountApplication $application): ?int
    {
        $customer = $application->customer_id !== null
            ? Cliente::query()->find($application->customer_id)
            : $this->legacyCustomerByDocument($application);

        if ($customer === null) {
            return null;
        }

        $expectedType = $application->family === 'empresarial' ? 'company' : 'person';
        if (($customer->customer_type ?? 'person') !== $expectedType) {
            return null;
        }

        return (int) $customer->id;
    }

    private function legacyCustomerByDocument(AccountApplication $application): ?Cliente
    {
        $applicant = $application->applicant_data ?? [];
        $documentType = $applicant['doc_type'] ?? $applicant['company_doc_type'] ?? null;
        $documentNumber = $applicant['doc_number'] ?? $applicant['company_doc_number'] ?? null;

        if ($documentType === null || $documentNumber === null) {
            return null;
        }

        return Cliente::query()
            ->where('doc_type', $documentType)
            ->where('doc_number', $documentNumber)
            ->first();
    }

    public function reject(int $application): RedirectResponse
    {
        request()->validate(['reason' => ['required', 'string', 'max:2000']]);

        DB::transaction(function () use ($application): void {
            $accountApplication = AccountApplication::query()->lockForUpdate()->findOrFail($application);
            $this->ensurePending($accountApplication);
            $this->ensureIndependentReviewer($accountApplication);
            $accountApplication->update([
                'status' => 'rejected',
                'decision_reason' => request()->string('reason')->toString(),
                'decided_by' => auth()->id(),
                'decided_at' => now(),
            ]);
        });

        return redirect()->route('account-applications.index')->with('exito', 'Solicitud rechazada.');
    }

    private function ensurePending(AccountApplication $application): void
    {
        if ($application->status !== 'pending') {
            throw ValidationException::withMessages(['application' => 'Only pending applications can be decided.']);
        }
    }

    /**
     * Enforce maker-checker: the submitter of an application cannot decide it.
     */
    private function ensureIndependentReviewer(AccountApplication $application): void
    {
        if ($application->submitted_by !== null && (int) $application->submitted_by === (int) auth()->id()) {
            throw ValidationException::withMessages(['application' => 'No puede decidir una solicitud que usted mismo registró; se requiere un revisor distinto.']);
        }
    }
}
