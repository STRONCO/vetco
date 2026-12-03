<?php

namespace App\Modules\Billing\Services;

use App\Core\Context\ClinicContext;
use App\Core\Services\AuditLogger;
use App\Core\Support\FolioGenerator;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\InvoiceItem;
use App\Modules\Billing\Models\Payment;
use App\Modules\Inventory\Models\Product;
use App\Modules\Inventory\Services\StockLedgerService;
use App\Modules\Patients\Models\Patient;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PosCheckoutService
{
    public function __construct(
        private readonly ClinicContext $context,
        private readonly FolioGenerator $folioGenerator,
        private readonly StockLedgerService $stockLedger,
        private readonly CashRegisterService $cashRegisterService,
        private readonly AuditLogger $auditLogger
    ) {}

    /**
     * Procesa una venta completa de POS de manera atómica:
     * valida caja abierta, cambios de precio auditados, descuentos por producto,
     * descuenta inventario FEFO, emite ticket/factura y registra pagos (contado o abono).
     *
     * @param  array<string, mixed>  $data
     */
    public function checkout(array $data): Invoice
    {
        $clinicId = (int) $this->context->clinicId();
        $branchId = (int) $this->context->branchId();
        $activeSession = $this->cashRegisterService->activeSessionForBranch($branchId);

        $paymentsInput = array_values(array_filter(
            (array) ($data['payments'] ?? []),
            static fn ($row): bool => is_array($row) && isset($row['amount']) && (float) $row['amount'] > 0
        ));

        $hasCashPayment = collect($paymentsInput)->contains(fn ($p): bool => ($p['payment_method'] ?? '') === 'cash');
        if ($hasCashPayment && $activeSession === null) {
            throw ValidationException::withMessages([
                'payments' => 'Debes abrir un turno de caja antes de registrar cobros en efectivo.',
            ]);
        }

        return DB::transaction(function () use ($data, $clinicId, $branchId, $activeSession, $paymentsInput): Invoice {
            $ownerId = ! empty($data['owner_id']) ? (int) $data['owner_id'] : null;
            $patientId = ! empty($data['patient_id']) ? (int) $data['patient_id'] : null;

            if ($patientId !== null && $ownerId === null) {
                $ownerId = Patient::query()->whereKey($patientId)->value('owner_id');
            }

            $documentType = ($data['document_type'] ?? 'ticket') === 'invoice' ? 'invoice' : 'ticket';
            $prefix = $documentType === 'invoice' ? 'FAC' : 'TKT';
            $invoiceNumber = $this->folioGenerator->next($clinicId, 'invoice_'.$documentType, $prefix, null, 4);

            $isShared = array_key_exists('is_shared_with_owner', $data)
                ? (bool) $data['is_shared_with_owner']
                : true;

            $invoice = Invoice::query()->create([
                'clinic_id' => $clinicId,
                'branch_id' => $branchId,
                'cash_register_session_id' => $activeSession?->id,
                'invoice_number' => $invoiceNumber,
                'document_type' => $documentType,
                'owner_id' => $ownerId,
                'patient_id' => $patientId,
                'appointment_id' => ! empty($data['appointment_id']) ? (int) $data['appointment_id'] : null,
                'issued_at' => now(),
                'cfdi_use' => ($data['cfdi_use'] ?? null) ?: null,
                'payment_form_code' => ($data['payment_form_code'] ?? null) ?: null,
                'is_shared_with_owner' => $isShared,
                'notes' => ($data['notes'] ?? null) ?: null,
                'status' => 'pending',
            ]);

            $subtotal = 0.0;
            $discountTotal = 0.0;
            $taxTotal = 0.0;
            $priceOverrides = [];

            foreach (array_values($data['items']) as $idx => $itemRow) {
                $product = ! empty($itemRow['product_id'])
                    ? Product::query()->findOrFail((int) $itemRow['product_id'])
                    : null;

                $qty = round((float) $itemRow['quantity'], 3);
                $catalogPrice = $product !== null ? round((float) $product->sale_price, 2) : null;
                $unitPrice = array_key_exists('unit_price', $itemRow) && $itemRow['unit_price'] !== null && $itemRow['unit_price'] !== ''
                    ? round((float) $itemRow['unit_price'], 2)
                    : ($catalogPrice ?? 0.0);

                $description = trim((string) ($itemRow['description'] ?? $product?->name ?? 'Concepto'));
                $overrideReason = null;

                if ($catalogPrice !== null && abs($unitPrice - $catalogPrice) > 0.009) {
                    $overrideReason = trim((string) ($itemRow['price_override_reason'] ?? ''));
                    if (mb_strlen($overrideReason) < 5) {
                        throw ValidationException::withMessages([
                            "items.{$idx}.price_override_reason" => "Debes indicar el motivo (mínimo 5 caracteres) por el cambio de precio en {$description} (catálogo: \$".number_format($catalogPrice, 2).', nuevo: $'.number_format($unitPrice, 2).').',
                        ]);
                    }

                    $priceOverrides[] = [
                        'product_id' => $product->id,
                        'sku' => $product->sku,
                        'description' => $description,
                        'original_unit_price' => $catalogPrice,
                        'new_unit_price' => $unitPrice,
                        'reason' => $overrideReason,
                        'changed_by_id' => auth()->id(),
                        'changed_by_name' => auth()->user()?->name,
                    ];
                }

                // Tasa de IVA autoritativa desde el catálogo cuando el renglón proviene de un producto
                $taxRate = $product !== null
                    ? round((float) $product->tax_rate, 2)
                    : round((float) ($itemRow['tax_rate'] ?? 16), 2);

                $gross = round($qty * $unitPrice, 2);

                $discountType = ($itemRow['discount_type'] ?? 'amount') === 'percent' ? 'percent' : 'amount';
                if ($discountType === 'percent') {
                    $discountValue = round(max(0.0, (float) ($itemRow['discount_value'] ?? 0)), 2);
                    if ($discountValue > 100.0) {
                        throw ValidationException::withMessages([
                            "items.{$idx}.discount_value" => "El descuento porcentual de {$description} no puede superar 100%.",
                        ]);
                    }
                    $discount = round($gross * ($discountValue / 100), 2);
                } else {
                    $rawDiscount = $itemRow['discount_value'] ?? $itemRow['discount_amount'] ?? 0;
                    $discountValue = round(max(0.0, (float) $rawDiscount), 2);
                    if ($discountValue > $gross + 0.009) {
                        throw ValidationException::withMessages([
                            "items.{$idx}.discount_value" => "El descuento (\$".number_format($discountValue, 2).") no puede superar el importe de {$description} (\$".number_format($gross, 2).').',
                        ]);
                    }
                    $discount = min($gross, $discountValue);
                }

                $net = max(0.0, round($gross - $discount, 2));
                $taxAmount = round($net * ($taxRate / 100), 2);
                $lineTotal = round($net + $taxAmount, 2);

                $subtotal = round($subtotal + $gross, 2);
                $discountTotal = round($discountTotal + $discount, 2);
                $taxTotal = round($taxTotal + $taxAmount, 2);

                $primaryBatchId = null;
                if ($product !== null && $product->track_inventory) {
                    $allocations = $this->stockLedger->deductStockFEFO(
                        product: $product,
                        branchId: $branchId,
                        quantity: $qty,
                        movementType: 'sale',
                        reference: $invoice,
                        notes: "Venta POS {$invoiceNumber}"
                    );
                    $primaryBatchId = $allocations[0]['batch_id'] ?? null;
                }

                InvoiceItem::query()->create([
                    'invoice_id' => $invoice->id,
                    'product_id' => $product?->id,
                    'product_batch_id' => $primaryBatchId,
                    'description' => $description,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'original_unit_price' => $catalogPrice,
                    'price_override_reason' => $overrideReason,
                    'discount_type' => $discountType,
                    'discount_value' => $discountValue,
                    'discount_amount' => $discount,
                    'tax_rate' => $taxRate,
                    'tax_amount' => $taxAmount,
                    'line_total' => $lineTotal,
                ]);
            }

            $total = round(max(0.0, ($subtotal - $discountTotal) + $taxTotal), 2);
            $allowPartial = (bool) ($data['allow_partial'] ?? false);

            $preparedPayments = [];
            $paidTotal = 0.0;

            foreach ($paymentsInput as $payIdx => $payRow) {
                $method = (string) $payRow['payment_method'];
                $amount = round((float) $payRow['amount'], 2);

                if ($method === 'cash') {
                    $hasTendered = array_key_exists('tendered_amount', $payRow)
                        && $payRow['tendered_amount'] !== null
                        && $payRow['tendered_amount'] !== '';
                    $tendered = $hasTendered ? round((float) $payRow['tendered_amount'], 2) : $amount;

                    if ($tendered + 0.001 < $amount) {
                        throw ValidationException::withMessages([
                            "payments.{$payIdx}.tendered_amount" => 'En pago en efectivo, el monto recibido ($'.number_format($tendered, 2).') no puede ser menor al importe aplicado ($'.number_format($amount, 2).').',
                        ]);
                    }

                    $change = $tendered > $amount ? round($tendered - $amount, 2) : 0.0;
                } else {
                    $tendered = $amount;
                    $change = 0.0;
                }

                $preparedPayments[] = [
                    'payment_method' => $method,
                    'amount' => $amount,
                    'tendered_amount' => $tendered,
                    'change_amount' => $change,
                    'reference_number' => ($payRow['reference_number'] ?? null) ?: null,
                ];

                $paidTotal = round($paidTotal + $amount, 2);
            }

            if ($total > 0.009) {
                if ($paidTotal - $total > 0.009) {
                    throw ValidationException::withMessages([
                        'payments' => 'La suma de los importes aplicados ($'.number_format($paidTotal, 2).') supera el total de la venta ($'.number_format($total, 2).'). Si el cliente entrega efectivo de más, captúralo en el campo Recibido para calcular el cambio.',
                    ]);
                }

                if (! $allowPartial && $paidTotal + 0.009 < $total) {
                    throw ValidationException::withMessages([
                        'payments' => 'La venta es de contado: el pago aplicado ($'.number_format($paidTotal, 2).') es menor al total ($'.number_format($total, 2).'). Activa la opción de abono si deseas dejar saldo pendiente.',
                    ]);
                }

                if ($allowPartial && $paidTotal + 0.009 < $total && $ownerId === null) {
                    throw ValidationException::withMessages([
                        'owner_id' => 'Para registrar una venta con saldo pendiente (abono), debes seleccionar un propietario/cliente.',
                    ]);
                }
            }

            foreach ($preparedPayments as $payData) {
                Payment::query()->create([
                    'clinic_id' => $clinicId,
                    'invoice_id' => $invoice->id,
                    'cash_register_session_id' => $activeSession?->id,
                    'payment_method' => $payData['payment_method'],
                    'amount' => $payData['amount'],
                    'tendered_amount' => $payData['tendered_amount'],
                    'change_amount' => $payData['change_amount'],
                    'reference_number' => $payData['reference_number'],
                    'paid_at' => now(),
                    'created_by' => auth()->id(),
                ]);
            }

            $status = match (true) {
                $total <= 0.009 || $paidTotal + 0.009 >= $total => 'paid',
                $paidTotal > 0 => 'partial',
                default => 'pending',
            };

            $invoice->update([
                'subtotal' => round($subtotal, 2),
                'discount_total' => round($discountTotal, 2),
                'tax_total' => round($taxTotal, 2),
                'total' => $total,
                'paid_total' => min($paidTotal, $total),
                'status' => $status,
            ]);

            $this->auditLogger->log('invoice.created', $invoice, newValues: [
                'invoice_number' => $invoice->invoice_number,
                'subtotal' => $invoice->subtotal,
                'discount_total' => $invoice->discount_total,
                'tax_total' => $invoice->tax_total,
                'total' => $invoice->total,
                'paid_total' => $invoice->paid_total,
                'status' => $invoice->status,
                'allow_partial' => $allowPartial,
                'price_overrides_count' => count($priceOverrides),
            ]);

            if ($priceOverrides !== []) {
                $this->auditLogger->log('invoice.price_overridden', $invoice, newValues: [
                    'invoice_number' => $invoice->invoice_number,
                    'overrides' => $priceOverrides,
                ]);
            }

            return $invoice->fresh(['items', 'payments', 'owner', 'patient']);
        });
    }

    /**
     * Registra un abono posterior sobre un comprobante con saldo pendiente.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordPayment(Invoice $invoice, array $data): Payment
    {
        $method = (string) $data['payment_method'];
        $amount = round((float) $data['amount'], 2);

        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'El monto del abono debe ser mayor a $0.00.',
            ]);
        }

        if ($method === 'cash') {
            $hasTendered = array_key_exists('tendered_amount', $data)
                && $data['tendered_amount'] !== null
                && $data['tendered_amount'] !== '';
            $tendered = $hasTendered ? round((float) $data['tendered_amount'], 2) : $amount;

            if ($tendered + 0.001 < $amount) {
                throw ValidationException::withMessages([
                    'tendered_amount' => 'En efectivo, el monto recibido ($'.number_format($tendered, 2).') no puede ser menor al abono ($'.number_format($amount, 2).').',
                ]);
            }

            $change = $tendered > $amount ? round($tendered - $amount, 2) : 0.0;
        } else {
            $tendered = $amount;
            $change = 0.0;
        }

        return DB::transaction(function () use ($invoice, $method, $amount, $tendered, $change, $data): Payment {
            /** @var Invoice $lockedInvoice */
            $lockedInvoice = Invoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();

            if ($lockedInvoice->status === 'voided') {
                throw ValidationException::withMessages([
                    'amount' => 'No se pueden registrar abonos en una venta anulada.',
                ]);
            }

            $balanceDue = $lockedInvoice->balanceDue();
            if ($balanceDue <= 0.009 || $lockedInvoice->status === 'paid') {
                throw ValidationException::withMessages([
                    'amount' => 'Esta venta ya se encuentra liquidada por completo.',
                ]);
            }

            if ($amount - $balanceDue > 0.009) {
                throw ValidationException::withMessages([
                    'amount' => 'El abono ($'.number_format($amount, 2).') excede el saldo pendiente ($'.number_format($balanceDue, 2).').',
                ]);
            }

            $activeSession = $this->cashRegisterService->activeSessionForBranch((int) $lockedInvoice->branch_id);
            if ($method === 'cash' && $activeSession === null) {
                throw ValidationException::withMessages([
                    'payment_method' => 'Debes abrir un turno de caja en esta sucursal antes de recibir abonos en efectivo.',
                ]);
            }

            $payment = Payment::query()->create([
                'clinic_id' => $lockedInvoice->clinic_id,
                'invoice_id' => $lockedInvoice->id,
                'cash_register_session_id' => $activeSession?->id,
                'payment_method' => $method,
                'amount' => $amount,
                'tendered_amount' => $tendered,
                'change_amount' => $change,
                'reference_number' => ($data['reference_number'] ?? null) ?: null,
                'paid_at' => now(),
                'created_by' => auth()->id(),
            ]);

            $newPaidTotal = round(min((float) $lockedInvoice->total, (float) $lockedInvoice->paid_total + $amount), 2);
            $newStatus = $newPaidTotal + 0.009 >= (float) $lockedInvoice->total ? 'paid' : 'partial';

            $lockedInvoice->update([
                'paid_total' => $newPaidTotal,
                'status' => $newStatus,
            ]);

            $this->auditLogger->log('invoice.payment_recorded', $lockedInvoice, newValues: [
                'invoice_number' => $lockedInvoice->invoice_number,
                'payment_id' => $payment->id,
                'payment_method' => $method,
                'amount' => $amount,
                'tendered_amount' => $tendered,
                'change_amount' => $change,
                'paid_total' => $newPaidTotal,
                'status' => $newStatus,
            ]);

            return $payment;
        });
    }
}
