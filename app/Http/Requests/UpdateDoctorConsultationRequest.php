<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDoctorConsultationRequest extends FormRequest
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
            'diagnosis' => ['required', 'string', 'max:1000'],
            'disease_category_id' => ['nullable', 'integer', 'exists:disease_categories,id'],
            'treatment_notes' => ['required', 'string', 'max:2000'],
            'needs_laboratory' => ['nullable', 'boolean'],
            'lab_service_id' => ['nullable', 'integer', 'exists:lab_services,id'],
            'lab_type' => ['nullable', Rule::in(['onsite', 'external'])],
            'medicine_id' => ['nullable', 'integer', 'exists:medicines,id'],
            'prescription_quantity' => ['nullable', 'integer', 'min:1', 'max:500'],
            'prescription_instructions' => ['nullable', 'string', 'max:500'],
            'advance' => ['nullable', 'boolean'],
        ];
    }
}
