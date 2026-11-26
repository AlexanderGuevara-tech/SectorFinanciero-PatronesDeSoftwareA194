<?php

namespace App\Http\Requests;

use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PeticionDepositarEfectivo extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-accounts') ?? false;
    }

    /**
     * Receipt uniqueness ignores the transaction already bound to this request_key
     * so idempotent replays keep succeeding.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'regex:/^\d+\.\d{2}$/', 'gt:0'],
            'currency' => ['required', 'in:COP,USD'],
            'receipt_number' => [
                'required', 'string', 'max:100',
                Rule::unique('transactions', 'receipt_number')->where(
                    fn (Builder $query): Builder => $query->whereNotIn(
                        'id',
                        fn (Builder $sub): Builder => $sub->select('transaction_id')
                            ->from('idempotency_keys')
                            ->where('request_key', (string) $this->input('request_key')),
                    ),
                ),
            ],
            'request_key' => ['required', 'string', 'max:191'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'receipt_number.unique' => 'El número de recibo ya fue registrado.',
        ];
    }
}
