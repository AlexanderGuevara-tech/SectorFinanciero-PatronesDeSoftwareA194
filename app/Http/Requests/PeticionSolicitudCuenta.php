<?php

namespace App\Http\Requests;

use App\Domain\Account\CatalogoTiposCuenta;
use App\Domain\Account\DefinicionTipoCuenta;
use App\Domain\Customer\Cliente as ClienteDominio;
use App\Infrastructure\Persistence\Cliente;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PeticionSolicitudCuenta extends FormRequest
{
    /**
     * Customer data must come from the registered customer, never from the form.
     *
     * @var list<string>
     */
    private const CAMPOS_CLIENTE_EN_LINEA = [
        'name', 'doc_type', 'doc_number',
        'company_name', 'company_doc_type', 'company_doc_number',
        'representative_name', 'representative_doc_type', 'representative_doc_number',
        'email', 'phone',
    ];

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

        $rules = [
            'tipo' => ['required', 'string', Rule::in($accountTypes)],
            'familia' => ['required', 'string', Rule::in(['personal', 'empresarial'])],
            'customer_id' => [
                'bail',
                'required',
                'integer',
                Rule::exists('customers', 'id')->whereNull('deleted_at'),
                $this->familiaCorrespondeAlTipoDeCliente(...),
            ],
        ];

        foreach (self::CAMPOS_CLIENTE_EN_LINEA as $campo) {
            $rules[$campo] = ['prohibited'];
        }

        return $rules;
    }

    private function familiaCorrespondeAlTipoDeCliente(string $attribute, mixed $value, Closure $fail): void
    {
        $familia = $this->input('familia');

        if (! in_array($familia, ['personal', 'empresarial'], true)) {
            return;
        }

        $tipoEsperado = $familia === 'empresarial' ? ClienteDominio::TIPO_EMPRESA : ClienteDominio::TIPO_PERSONA;
        $tipoCliente = Cliente::query()->whereKey((int) $value)->value('customer_type') ?? ClienteDominio::TIPO_PERSONA;

        if ($tipoCliente !== $tipoEsperado) {
            $fail('La familia de la cuenta no corresponde al tipo de cliente.');
        }
    }
}
