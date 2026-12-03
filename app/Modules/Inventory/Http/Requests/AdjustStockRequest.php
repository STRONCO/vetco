<?php

namespace App\Modules\Inventory\Http\Requests;

use App\Modules\Inventory\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdjustStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Product|null $product */
        $product = $this->route('product');

        return $product !== null && ($this->user()?->can('adjustStock', $product) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'movement_type' => ['required', Rule::in(['adjustment_in', 'adjustment_out', 'expired', 'clinical_dispense', 'return'])],
            'quantity' => ['required', 'numeric', 'min:0.001', 'max:999999'],
            'batch_number' => ['nullable', 'string', 'max:80'],
            'expiration_date' => ['nullable', 'date'],
            'unit_cost' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'notes' => ['required', 'string', 'min:3', 'max:255'],
        ];
    }
}
