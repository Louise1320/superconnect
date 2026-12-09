<?php

namespace App\Http\Requests;

use App\Enums\RecordSensitivity;
use App\Support\DigosBarangays;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePatientRequest extends FormRequest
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
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'birthdate' => ['required', 'date', 'before_or_equal:today'],
            'sex' => ['required', Rule::in(['male', 'female', 'other'])],
            'contact_no' => ['required', 'string', 'max:40'],
            'barangay' => ['required', 'string', Rule::in(DigosBarangays::list())],
            'address' => ['required', 'string', 'max:255'],
            'philhealth_pin' => ['nullable', 'string', 'max:50'],
            'sensitivity' => ['nullable', Rule::enum(RecordSensitivity::class)],
            'visit_type' => ['nullable', Rule::in(['outpatient', 'yakap', 'follow_up', 'emergency'])],
            'create_visit' => ['nullable', 'boolean'],
        ];
    }
}
