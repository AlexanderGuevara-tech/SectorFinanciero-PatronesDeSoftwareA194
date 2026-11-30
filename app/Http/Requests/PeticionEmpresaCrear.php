<?php

namespace App\Http\Requests;

use App\Domain\Customer\CatalogoKyc;
use App\Domain\Customer\Nit;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PeticionEmpresaCrear extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'phone' => preg_replace('/^57(?=\d{10}$)/', '', preg_replace('/\D/', '', (string) $this->input('phone'))),
            'doc_number' => preg_replace('/[\s.\-]/', '', (string) $this->input('doc_number')),
            'legal_rep_doc_number' => strtoupper(preg_replace('/[\s.\-]/', '', (string) $this->input('legal_rep_doc_number'))),
        ]);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $representanteFormato = $this->input('legal_rep_doc_type') === 'PA' ? 'regex:/^[A-Z0-9]{6,15}$/' : 'regex:/^\d{6,10}$/';

        return [
            'company_name' => ['required', 'string', 'max:160'],
            'trade_name' => ['nullable', 'string', 'max:160'],
            'doc_number' => [
                'required', 'string', 'regex:/^\d{9,10}$/',
                Rule::unique('customers', 'doc_number')->where('doc_type', 'NIT'),
            ],
            'nit_check_digit' => ['required', 'regex:/^\d$/', $this->reglaDigitoVerificacion()],
            'legal_form' => ['required', Rule::in(array_keys(CatalogoKyc::TIPOS_SOCIEDAD))],
            'incorporation_date' => ['required', 'date', 'before_or_equal:today', 'after:1900-01-01'],
            'ciiu_code' => ['required', 'regex:/^\d{4}$/'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'regex:/^(3\d{9}|60[1-8]\d{7})$/'],
            'state' => ['required', Rule::in(array_keys(CatalogoKyc::DEPARTAMENTOS))],
            'city' => ['required', 'string', Rule::in(CatalogoKyc::DEPARTAMENTOS[$this->input('state')] ?? [])],
            'address' => ['required', 'string', 'max:255'],
            'postal_code' => ['required', 'regex:/^\d{6}$/'],
            'legal_rep_first_names' => ['required', 'string', 'max:120'],
            'legal_rep_last_names' => ['required', 'string', 'max:120'],
            'legal_rep_doc_type' => ['required', Rule::in(array_keys(CatalogoKyc::TIPOS_DOCUMENTO))],
            'legal_rep_doc_number' => ['required', 'string', $representanteFormato],
            'legal_rep_position' => ['required', 'string', 'max:120'],
            'monthly_income' => ['required', 'numeric', 'min:0', 'max:9999999999999999'],
            'total_assets' => ['required', 'numeric', 'min:0', 'max:9999999999999999'],
            'income_currency' => ['required', Rule::in(array_keys(CatalogoKyc::MONEDAS))],
            'source_of_funds' => ['required', Rule::in(array_keys(CatalogoKyc::ORIGENES_FONDOS))],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => 'Este campo es obligatorio.',
            'in' => 'Seleccioná una opción válida.',
            'email' => 'Ingresá un correo electrónico válido.',
            'max' => 'El valor es demasiado largo.',
            'numeric' => 'Ingresá un monto numérico.',
            'min' => 'El monto no puede ser negativo.',
            'date' => 'Ingresá una fecha válida.',
            'doc_number.regex' => 'El NIT tiene 9 o 10 dígitos, sin dígito de verificación.',
            'doc_number.unique' => 'Ya existe un cliente con ese NIT.',
            'nit_check_digit.regex' => 'El dígito de verificación es un único dígito.',
            'incorporation_date.before_or_equal' => 'La fecha de constitución no puede ser futura.',
            'incorporation_date.after' => 'Ingresá una fecha de constitución válida.',
            'ciiu_code.regex' => 'El código CIIU tiene 4 dígitos.',
            'phone.regex' => 'Teléfono colombiano de 10 dígitos: celular 300 123 4567 o fijo 601 234 5678.',
            'postal_code.regex' => 'El código postal colombiano tiene 6 dígitos.',
            'city.in' => 'La ciudad no pertenece al departamento seleccionado.',
            'legal_rep_doc_number.regex' => 'CC, CE y PPT: de 6 a 10 dígitos. Pasaporte: de 6 a 15 letras o números.',
        ];
    }

    /**
     * Checks the DIAN check digit against the normalised NIT.
     */
    private function reglaDigitoVerificacion(): Closure
    {
        return function (string $atributo, mixed $valor, Closure $fallar): void {
            // Verifica que el NIT tenga 9 o 10 dígitos antes de calcular el dígito de verificación
            $nit = (string) $this->input('doc_number');
            // Si el NIT no tiene 9 o 10 dígitos, no se realiza la validación del dígito de verificación
            if (preg_match('/^\d{9,10}$/', $nit) !== 1) {
                return;
            }
            // Calcula el dígito de verificación esperado y lo compara con el valor proporcionado
            if ((string) Nit::digitoVerificacion($nit) !== (string) $valor) {
                $fallar('El dígito de verificación no corresponde al NIT.');
            }
        };
    }
}
