<?php

namespace App\Http\Requests;

use App\Domain\Customer\CatalogoKyc;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PeticionClienteCrear extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'phone' => preg_replace('/^57(?=\d{10}$)/', '', preg_replace('/\D/', '', (string) $this->input('phone'))),
            'doc_number' => strtoupper(preg_replace('/[\s.\-]/', '', (string) $this->input('doc_number'))),
        ]);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $documentoFormato = $this->input('doc_type') === 'PA' ? 'regex:/^[A-Z0-9]{6,15}$/' : 'regex:/^\d{6,10}$/';

        return [
            'first_names' => ['required', 'string', 'max:120'],
            'last_names' => ['required', 'string', 'max:120'],
            'doc_type' => ['required', 'string', Rule::in(array_keys(CatalogoKyc::TIPOS_DOCUMENTO))],
            'doc_number' => [
                'required', 'string', $documentoFormato,
                Rule::unique('customers', 'doc_number')->where('doc_type', $this->input('doc_type')),
            ],
            'birth_date' => ['required', 'date', 'before_or_equal:'.now()->subYears(18)->toDateString(), 'after:1900-01-01'],
            'nationality' => ['required', 'string', 'max:80'],
            'gender' => ['required', Rule::in(array_keys(CatalogoKyc::SEXOS))],
            'marital_status' => ['required', Rule::in(array_keys(CatalogoKyc::ESTADOS_CIVILES))],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'regex:/^(3\d{9}|60[1-8]\d{7})$/'],
            'state' => ['required', Rule::in(array_keys(CatalogoKyc::DEPARTAMENTOS))],
            'city' => ['required', 'string', Rule::in(CatalogoKyc::DEPARTAMENTOS[$this->input('state')] ?? [])],
            'address' => ['required', 'string', 'max:255'],
            'postal_code' => ['required', 'regex:/^\d{6}$/'],
            'occupation' => ['required', 'string', 'max:120'],
            'employment_status' => ['required', Rule::in(array_keys(CatalogoKyc::SITUACIONES_LABORALES))],
            'employer' => ['nullable', 'required_if:employment_status,dependiente', 'string', 'max:160'],
            'monthly_income' => ['required', 'numeric', 'min:0', 'max:9999999999999999'],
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
            'doc_number.regex' => 'CC, CE y PPT: de 6 a 10 dígitos. Pasaporte: de 6 a 15 letras o números.',
            'doc_number.unique' => 'Ya existe un cliente con ese documento.',
            'birth_date.before_or_equal' => 'El cliente debe ser mayor de edad (18 años).',
            'birth_date.after' => 'Ingresá una fecha de nacimiento válida.',
            'phone.regex' => 'Teléfono colombiano de 10 dígitos: celular 300 123 4567 o fijo 601 234 5678.',
            'postal_code.regex' => 'El código postal colombiano tiene 6 dígitos.',
            'city.in' => 'La ciudad no pertenece al departamento seleccionado.',
            'employer.required_if' => 'Indicá el empleador cuando el cliente trabaja en relación de dependencia.',
        ];
    }
}
