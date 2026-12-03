<?php

namespace App\Modules\Billing\Http\Requests;

use App\Core\Context\ClinicContext;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PosCheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Invoice::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $clinicId = app(ClinicContext::class)->clinicId();

        return [
            'document_type' => ['required', Rule::in(['ticket', 'invoice'])],
            'owner_id' => ['nullable', 'integer', Rule::exists('owners', 'id')->where('clinic_id', $clinicId)->whereNull('deleted_at')],
            'patient_id' => ['nullable', 'integer', Rule::exists('patients', 'id')->where('clinic_id', $clinicId)->whereNull('deleted_at')],
            'appointment_id' => ['nullable', 'integer', Rule::exists('appointments', 'id')->where('clinic_id', $clinicId)->whereNull('deleted_at')],
            'cfdi_use' => ['nullable', 'string', 'max:10'],
            'payment_form_code' => ['nullable', 'string', 'max:10'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'allow_partial' => ['nullable', 'boolean'],
            'is_shared_with_owner' => ['nullable', 'boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['nullable', 'integer', Rule::exists('products', 'id')->where('clinic_id', $clinicId)->whereNull('deleted_at')],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.001', 'max:9999'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:999999'],
            'items.*.price_override_reason' => ['nullable', 'string', 'max:255'],
            'items.*.discount_type' => ['nullable', Rule::in(['amount', 'percent'])],
            'items.*.discount_value' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'items.*.discount_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'items.*.tax_rate' => ['required', 'numeric', 'min:0', 'max:50'],
            'payments' => ['nullable', 'array'],
            'payments.*.payment_method' => ['required_with:payments.*.amount', Rule::in(array_keys(Payment::METHODS))],
            'payments.*.amount' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'payments.*.tendered_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'payments.*.reference_number' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.required' => 'Agrega al menos un producto o servicio al carrito para cobrar.',
            'items.min' => 'El carrito no puede estar vacío.',
            'items.*.quantity.numeric' => 'La cantidad debe ser un valor numérico válido.',
            'items.*.quantity.min' => 'La cantidad debe ser mayor a cero.',
            'items.*.unit_price.numeric' => 'El precio unitario debe ser un número válido.',
            'items.*.discount_value.numeric' => 'El descuento debe ser un número válido.',
            'payments.*.amount.numeric' => 'El importe del pago debe ser un número válido.',
            'payments.*.tendered_amount.numeric' => 'El monto recibido debe ser un número válido.',
        ];
    }
}
