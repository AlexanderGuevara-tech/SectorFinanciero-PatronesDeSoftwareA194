<?php

namespace App\Http\Controllers;

use App\Application\Account\AbrirCuenta;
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
        $company = $data['familia'] === 'empresarial';
        $applicantData = $company
            ? [
                'company_name' => $data['company_name'],
                'company_doc_type' => $data['company_doc_type'],
                'company_doc_number' => $data['company_doc_number'],
                'representative_name' => $data['representative_name'],
                'representative_doc_type' => $data['representative_doc_type'],
                'representative_doc_number' => $data['representative_doc_number'],
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
            ]
            : [
                'name' => $data['name'],
                'doc_type' => $data['doc_type'],
                'doc_number' => $data['doc_number'],
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
            ];

        AccountApplication::query()->create([
            'applicant_type' => $company ? 'company' : 'person',
            'applicant_data' => $applicantData,
            'customer_id' => null,
            'account_type' => $data['tipo'],
            'family' => $data['familia'],
            'status' => 'pending',
            'submitted_by' => auth()->id(),
        ]);

        return redirect()->route('account-applications.index')->with('exito', 'Solicitud enviada a revisión.');
    }

    public function approve(int $application, AbrirCuenta $abrirCuenta): RedirectResponse
    {
        DB::transaction(function () use ($application, $abrirCuenta): void {
            $accountApplication = AccountApplication::query()->lockForUpdate()->findOrFail($application);
            $this->ensurePending($accountApplication);
            $this->ensureIndependentReviewer($accountApplication);

            $applicant = $accountApplication->applicant_data;
            $documentType = $accountApplication->applicant_type === 'company' ? $applicant['company_doc_type'] : $applicant['doc_type'];
            $documentNumber = $accountApplication->applicant_type === 'company' ? $applicant['company_doc_number'] : $applicant['doc_number'];
            $customer = Cliente::query()
                ->where('doc_type', $documentType)
                ->where('doc_number', $documentNumber)
                ->first();

            if ($customer === null) {
                $customer = Cliente::query()->create([
                    'name' => $accountApplication->applicant_type === 'company' ? $applicant['company_name'] : $applicant['name'],
                    'doc_type' => $documentType,
                    'doc_number' => $documentNumber,
                    'email' => $applicant['email'] ?? null,
                    'phone' => $applicant['phone'] ?? null,
                ]);
            }
            $customerId = (int) $customer->id;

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
        });

        return redirect()->route('account-applications.index')->with('exito', 'Solicitud aprobada y cuenta activada.');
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
