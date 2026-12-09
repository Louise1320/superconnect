<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateNurseTriageRequest extends FormRequest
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
            'bp' => ['required', 'string', 'max:32'],
            'temp' => ['required', 'string', 'max:16'],
            'pulse' => ['required', 'string', 'max:16'],
            'resp_rate' => ['nullable', 'string', 'max:16'],
            'weight' => ['nullable', 'string', 'max:16'],
            'height' => ['nullable', 'string', 'max:16'],
            'chief_complaint' => ['required', 'string', 'max:500'],
            'assessment' => ['nullable', 'string', 'max:1000'],
            'advance' => ['nullable', 'boolean'],
        ];
    }
}
