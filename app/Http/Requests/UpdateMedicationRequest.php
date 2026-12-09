<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMedicationRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:150'],
            'unit' => ['required', 'string', 'max:32'],
            'stock_threshold' => ['required', 'integer', 'min:0', 'max:10000'],
            'disease_category_id' => ['nullable', 'integer', 'exists:disease_categories,id'],
            'batch_no' => ['required', 'string', 'max:60'],
            'quantity' => ['required', 'integer', 'min:0', 'max:100000'],
            'expiry_date' => ['nullable', 'date'],
        ];
    }
}
