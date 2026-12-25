<?php

namespace App\Http\Requests\Sale;

use Illuminate\Foundation\Http\FormRequest;

class StoreSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // À affiner avec les rôles/permissions (ex: admin / commercial)
    }

    public function rules(): array
    {
        return [
            'sale_date' => ['required', 'date'],
            'salesperson_id' => ['required', 'integer', 'exists:salespeople,id'],
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'client_name' => ['required', 'string', 'max:255'],
            'invoice_ref' => ['nullable', 'string', 'max:100'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'unit_price_ht' => ['required', 'numeric', 'gte:0'],
            'unit_cost_ht' => ['nullable', 'numeric', 'gte:0'],
        ];
    }
}