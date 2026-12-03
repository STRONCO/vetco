<?php

namespace App\Modules\Inventory\Http\Requests;

use App\Core\Context\ClinicContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePurchaseOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isStaff() && $this->user()?->can('inventory.purchases.manage');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $clinicId = app(ClinicContext::class)->clinicId();

        return [
            'supplier_id' => ['required', 'integer', Rule::exists('suppliers', 'id')->where('clinic_id', $clinicId)->whereNull('deleted_at')],
            'supplier_invoice_ref' => ['nullable', 'string', 'max:80'],
            'ordered_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', Rule::exists('products', 'id')->where('clinic_id', $clinicId)->whereNull('deleted_at')],
            'items.*.batch_number' => ['nullable', 'string', 'max:80'],
            'items.*.expiration_date' => ['nullable', 'date'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.001', 'max:9999'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0', 'max:999999'],
        ];
    }
}
