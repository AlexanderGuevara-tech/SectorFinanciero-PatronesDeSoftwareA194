<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PeticionResolverKyc extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-compliance') ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'resolution' => ['required', 'string', 'in:verified,rejected'],
            'note' => ['required', 'string', 'max:2000'],
        ];
    }
}
