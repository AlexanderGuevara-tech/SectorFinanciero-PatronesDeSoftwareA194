<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PeticionResolverAlertaFraude extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-fraud') ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'resolution' => ['required', 'string', 'in:confirmed,dismissed'],
            'note' => ['required', 'string', 'max:2000'],
        ];
    }
}
