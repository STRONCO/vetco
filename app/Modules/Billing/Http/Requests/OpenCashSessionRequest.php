<?php

namespace App\Modules\Billing\Http\Requests;

use App\Core\Context\ClinicContext;
use App\Modules\Billing\Models\CashRegisterSession;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OpenCashSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('operate', CashRegisterSession::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $branchId = app(ClinicContext::class)->branchId();

        return [
            'cash_register_id' => ['required', 'integer', Rule::exists('cash_registers', 'id')->where('branch_id', $branchId)],
            'opening_amount' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
