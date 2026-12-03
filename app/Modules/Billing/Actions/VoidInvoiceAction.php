<?php

namespace App\Modules\Billing\Actions;

use App\Core\Services\AuditLogger;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Services\CashRegisterService;
use App\Modules\Inventory\Models\InventoryMovement;
use App\Modules\Inventory\Services\StockLedgerService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class VoidInvoiceAction
{
    public function __construct(
        private readonly StockLedgerService $stockLedger,
        private readonly CashRegisterService $cashRegisterService,
        private readonly AuditLogger $auditLogger
    ) {}

    public function execute(Invoice $invoice, string $reason): Invoice
    {
        return DB::transaction(function () use ($invoice, $reason): Invoice {
            /** @var Invoice $lockedInvoice */
            $lockedInvoice = Invoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();

            if ($lockedInvoice->status === 'voided') {
                throw ValidationException::withMessages(['void_reason' => 'Esta venta ya fue anulada previamente.']);
            }

            $invoice = $lockedInvoice;
            $invoice->load(['items.product', 'items.batch', 'payments.session']);
            $noteText = Str::limit("Devolución por anulación {$invoice->invoice_number}: {$reason}", 255, '');

            // Devolución exacta multi-lote FEFO leyendo los movimientos reales de salida de la venta
            $saleMovements = InventoryMovement::query()
                ->with(['product', 'batch'])
                ->where('reference_type', $invoice->getMorphClass())
                ->where('reference_id', $invoice->id)
                ->where('movement_type', 'sale')
                ->get();

            if ($saleMovements->isNotEmpty()) {
                foreach ($saleMovements as $movement) {
                    if ($movement->product === null || ! $movement->product->track_inventory) {
                        continue;
                    }

                    $qtyToRestore = round(abs((float) $movement->quantity_delta), 3);
                    if ($qtyToRestore <= 0) {
                        continue;
                    }

                    $this->stockLedger->addStock(
                        product: $movement->product,
                        branchId: (int) $invoice->branch_id,
                        quantity: $qtyToRestore,
                        movementType: 'return',
                        batchNumber: $movement->batch?->batch_number ?: 'DEVOLUCION',
                        expirationDate: $movement->batch?->expiration_date?->toDateString(),
                        unitCost: (float) ($movement->unit_cost ?? $movement->product->cost_price),
                        reference: $invoice,
                        notes: $noteText
                    );
                }
            } else {
                // Respaldo para ventas sin movimientos registrados en Kardex
                foreach ($invoice->items as $item) {
                    if ($item->product !== null && $item->product->track_inventory) {
                        $this->stockLedger->addStock(
                            product: $item->product,
                            branchId: (int) $invoice->branch_id,
                            quantity: (float) $item->quantity,
                            movementType: 'return',
                            batchNumber: $item->batch?->batch_number ?: 'DEVOLUCION',
                            expirationDate: $item->batch?->expiration_date?->toDateString(),
                            unitCost: (float) $item->product->cost_price,
                            reference: $invoice,
                            notes: $noteText
                        );
                    }
                }
            }

            // Si la venta tenía pagos en efectivo de un turno ya cerrado y hay caja abierta hoy,
            // registrar un egreso de reembolso para que el cajón físico cuadre.
            $closedCashRefund = round(
                (float) $invoice->payments
                    ->filter(fn ($pay): bool => $pay->payment_method === 'cash' && $pay->session?->status === 'closed')
                    ->sum('amount'),
                2
            );

            $refundMovementId = null;
            if ($closedCashRefund > 0) {
                $activeSession = $this->cashRegisterService->activeSessionForBranch((int) $invoice->branch_id);
                if ($activeSession !== null) {
                    $refundMovement = $this->cashRegisterService->recordMovement(
                        session: $activeSession,
                        type: 'cash_out',
                        amount: $closedCashRefund,
                        concept: "Reembolso en efectivo por anulación {$invoice->invoice_number}"
                    );
                    $refundMovementId = $refundMovement->id;
                }
            }

            $invoice->update([
                'status' => 'voided',
                'void_reason' => trim($reason),
                'voided_at' => now(),
            ]);

            $this->auditLogger->log('invoice.voided', $invoice, newValues: [
                'invoice_number' => $invoice->invoice_number,
                'void_reason' => $reason,
                'closed_cash_refund' => $closedCashRefund,
                'refund_movement_id' => $refundMovementId,
            ]);

            return $invoice;
        });
    }
}
