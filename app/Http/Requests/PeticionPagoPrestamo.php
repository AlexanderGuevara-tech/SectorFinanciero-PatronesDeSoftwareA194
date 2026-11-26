<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PeticionPagoPrestamo extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('request-loans') ?? false;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'source_account_id' => ['required', 'integer', 'min:1'],
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:2', 'max:9999999999999999.99'],
            'idempotency_key' => ['required', 'string', 'max:150'],
        ];
    }
}
