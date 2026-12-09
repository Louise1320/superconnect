<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePhilhealthRequest extends FormRequest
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
            'verification_outcome' => ['required', Rule::in(['not_verified', 'registered_other_facility', 'newly_registered_yakap'])],
            'registration_slip_no' => ['nullable', 'string', 'max:80'],
            'authorization_code' => ['nullable', 'string', 'max:80'],
            'photo_file' => ['nullable', 'image', 'max:4096'],
            'photo_data' => ['nullable', 'string', 'max:5242880'],
            'transaction_amount' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'transaction_description' => ['nullable', 'string', 'max:200'],
            'advance' => ['nullable', 'boolean'],
        ];
    }
}
