<?php

namespace App\Http\Requests;

use App\Enums\Station;
use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserAccessRequest extends FormRequest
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
            'role' => ['required', Rule::enum(UserRole::class)],
            'assigned_station' => ['nullable', Rule::enum(Station::class)],
            'station' => ['nullable', 'string', 'max:100'],
            'duty_status' => ['required', Rule::in(['on_duty', 'off_duty'])],
            'is_active' => ['nullable', 'boolean'],
            'allowed_ip' => ['nullable', 'ip'],
        ];
    }
}
