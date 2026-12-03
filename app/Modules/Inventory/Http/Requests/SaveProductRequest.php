<?php

namespace App\Modules\Inventory\Http\Requests;

use App\Core\Context\ClinicContext;
use App\Modules\Inventory\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Product|null $product */
        $product = $this->route('product');

        return $product === null
            ? ($this->user()?->can('create', Product::class) ?? false)
            : ($this->user()?->can('update', $product) ?? false);
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('sku') && is_string($this->input('sku'))) {
            $this->merge([
                'sku' => strtoupper(trim($this->input('sku'))),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $clinicId = app(ClinicContext::class)->clinicId();
        /** @var Product|null $product */
        $product = $this->route('product');

        return [
            'category_id' => ['nullable', 'integer', Rule::exists('product_categories', 'id')->where('clinic_id', $clinicId)->whereNull('deleted_at')],
            'sku' => [
                'required',
                'string',
                'max:60',
                Rule::unique('products', 'sku')
                    ->where('clinic_id', $clinicId)
                    ->ignore($product?->id),
            ],
            'barcode' => ['nullable', 'string', 'max:80'],
            'name' => ['required', 'string', 'min:2', 'max:180'],
            'item_type' => ['required', Rule::in(array_keys(Product::TYPES))],
            'active_ingredient' => ['nullable', 'string', 'max:180'],
            'presentation' => ['nullable', 'string', 'max:120'],
            'unit_of_measure' => ['required', 'string', 'max:30'],
            'cost_price' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'sale_price' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:50'],
            'min_stock' => ['required', 'numeric', 'min:0', 'max:999999'],
            'track_inventory' => ['nullable', 'boolean'],
            'track_batches' => ['nullable', 'boolean'],
            'requires_prescription' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            // Stock inicial opcional solo al crear
            'initial_stock' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'initial_batch_number' => ['nullable', 'string', 'max:80'],
            'initial_expiration_date' => ['nullable', 'date'],
        ];
    }
}
