<?php

namespace App\Modules\Billing\Http\Requests;

use App\Modules\Billing\Models\CashRegisterSession;
use Illuminate\Foundation\Http\FormRequest;

class CloseCashSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var CashRegisterSession|null $session */
        $session = $this->route('session');

        return $session !== null && ($this->user()?->can('close', $session) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'actual_closing_amount' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
