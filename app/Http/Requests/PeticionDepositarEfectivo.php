<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PeticionDepositarEfectivo extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-accounts') ?? false;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'regex:/^\d+\.\d{2}$/', 'gt:0'],
            'currency' => ['required', 'in:COP,USD'],
            'receipt_number' => ['required', 'string', 'max:100'],
            'request_key' => ['required', 'string', 'max:191'],
        ];
    }
}
