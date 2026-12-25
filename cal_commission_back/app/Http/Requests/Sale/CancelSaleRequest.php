<?php

namespace App\Http\Requests\Sale;

use Illuminate\Foundation\Http\FormRequest;

class CancelSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // À restreindre à l'admin/direction via Policy ou middleware
    }

    public function rules(): array
    {
        return [
            'cancel_reason' => ['required', 'string', 'min:3', 'max:1000'],
            'adjustment_period_id' => ['nullable', 'integer', 'exists:sales_periods,id'],
        ];
    }
}