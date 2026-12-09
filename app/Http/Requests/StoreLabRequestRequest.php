<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLabRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'lab_service_id' => ['required', 'integer', 'exists:lab_services,id'],
            'type' => ['required', Rule::in(['onsite', 'external'])],
        ];
    }
}
