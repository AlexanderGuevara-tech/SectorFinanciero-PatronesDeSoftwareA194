<?php

namespace App\Http\Requests;

use App\Domain\Account\CatalogoTiposCuenta;
use App\Domain\Account\DefinicionTipoCuenta;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PeticionSolicitudCuenta extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-accounts') ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $accountTypes = array_map(
            fn (DefinicionTipoCuenta $definition): string => $definition->identificador,
            app(CatalogoTiposCuenta::class)->listar(),
        );

        return [
            'tipo' => ['required', 'string', Rule::in($accountTypes)],
            'familia' => ['required', 'string', Rule::in(['personal', 'empresarial'])],
            'customer_id' => ['prohibited'],
            'name' => ['required_if:familia,personal', 'nullable', 'string', 'max:255'],
            'doc_type' => ['required_if:familia,personal', 'nullable', 'string', Rule::in(['DNI', 'CC', 'RIF'])],
            'doc_number' => ['required_if:familia,personal', 'nullable', 'string', 'max:100'],
            'company_name' => ['required_if:familia,empresarial', 'nullable', 'string', 'max:255'],
            'company_doc_type' => ['required_if:familia,empresarial', 'nullable', 'string', 'max:50'],
            'company_doc_number' => ['required_if:familia,empresarial', 'nullable', 'string', 'max:100'],
            'representative_name' => ['required_if:familia,empresarial', 'nullable', 'string', 'max:255'],
            'representative_doc_type' => ['required_if:familia,empresarial', 'nullable', 'string', Rule::in(['DNI', 'CC', 'RIF'])],
            'representative_doc_number' => ['required_if:familia,empresarial', 'nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
        ];
    }
}
