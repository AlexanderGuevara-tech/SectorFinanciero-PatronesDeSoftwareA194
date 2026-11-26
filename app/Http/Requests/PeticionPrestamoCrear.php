<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PeticionPrestamoCrear extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('request-loans') ?? false;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'destination_account_id' => ['required', 'integer', 'min:1'],
            'product_id' => ['required', 'string', Rule::in(array_keys(config('loans.products', [])))],
            'principal' => ['required', 'numeric', 'gt:0', 'decimal:2', 'max:9999999999999999.99'],
            'request_key' => ['prohibited'],
            'borrower_id' => ['prohibited'],
        ];
    }
}
