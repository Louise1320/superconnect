<?php

namespace App\Http\Requests;

use App\Enums\RecordSensitivity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVisitRequest extends FormRequest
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
            'patient_id' => ['required', 'integer', 'exists:patients,id'],
            'visit_type' => ['required', Rule::in(['outpatient', 'yakap', 'follow_up', 'emergency'])],
            'sensitivity' => ['nullable', Rule::enum(RecordSensitivity::class)],
            'advance_immediately' => ['nullable', 'boolean'],
        ];
    }
}
