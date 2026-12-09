<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLaboratoryRequest extends FormRequest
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
            'result' => ['required', 'string', 'max:2000'],
            'status' => ['nullable', Rule::in(['pending', 'in_progress', 'completed'])],
            'advance' => ['nullable', 'boolean'],
            'return_to' => ['nullable', Rule::in(['pharmacy', 'doctor'])],
        ];
    }
}
