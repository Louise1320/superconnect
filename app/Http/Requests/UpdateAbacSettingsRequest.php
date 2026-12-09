<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAbacSettingsRequest extends FormRequest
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
            'enforce_clinic_hours' => ['nullable', 'boolean'],
            'allowed_start_hour' => ['required', 'integer', 'min:0', 'max:23'],
            'allowed_end_hour' => ['required', 'integer', 'min:1', 'max:24', 'gt:allowed_start_hour'],
            'enforce_duty_status' => ['nullable', 'boolean'],
            'enforce_ip_restriction' => ['nullable', 'boolean'],
            'allowed_terminal_ips' => ['nullable', 'string', 'max:500'],
            'deny_admin_clinical_details' => ['nullable', 'boolean'],
            'allow_doctor_continuity_of_care' => ['nullable', 'boolean'],
        ];
    }
}
