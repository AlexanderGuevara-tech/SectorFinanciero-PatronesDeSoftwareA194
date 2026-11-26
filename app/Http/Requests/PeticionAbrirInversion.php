<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PeticionAbrirInversion extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-investments') ?? false;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'source_account_id' => ['required', 'integer', 'min:1'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'gte:'.config('inversiones.min_amount'), 'max:9999999999999999.99'],
            'term_days' => ['required', 'integer', Rule::in(array_keys(config('inversiones.rates', [])))],
            'idempotency_key' => ['required', 'string', 'max:150'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'amount.gte' => 'El monto mínimo de apertura es '.config('inversiones.min_amount').'.',
            'term_days.in' => 'El plazo debe ser de 90, 180 o 360 días.',
        ];
    }
}
