<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreStockInRequest extends FormRequest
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
            'medicine_id' => ['required', 'integer', 'exists:medicines,id'],
            'batch_no' => ['required', 'string', 'max:60'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'expiry_date' => ['nullable', 'date'],
        ];
    }
}
