<?php

namespace App\Modules\Billing\Http\Requests;

use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInvoicePaymentRequest extends FormRequest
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
        return [
            'payment_method' => ['required', Rule::in(array_keys(Payment::METHODS))],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999'],
            'tendered_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'reference_number' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount.required' => 'Indica el monto del abono.',
            'amount.numeric' => 'El monto del abono debe ser numérico.',
            'amount.min' => 'El monto del abono debe ser mayor a $0.00.',
            'tendered_amount.numeric' => 'El monto recibido debe ser numérico.',
        ];
    }
}
