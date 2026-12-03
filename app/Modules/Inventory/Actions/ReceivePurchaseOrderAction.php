<?php

namespace App\Modules\Inventory\Actions;

use App\Core\Context\ClinicContext;
use App\Core\Services\AuditLogger;
use App\Core\Support\FolioGenerator;
use App\Modules\Inventory\Models\Product;
use App\Modules\Inventory\Models\PurchaseOrder;
use App\Modules\Inventory\Models\PurchaseOrderItem;
use App\Modules\Inventory\Services\StockLedgerService;
use Illuminate\Support\Facades\DB;

class ReceivePurchaseOrderAction
{
    public function __construct(
        private readonly ClinicContext $context,
        private readonly FolioGenerator $folioGenerator,
        private readonly StockLedgerService $stockLedger,
        private readonly AuditLogger $auditLogger
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data): PurchaseOrder
    {
        $clinicId = (int) $this->context->clinicId();
        $branchId = (int) $this->context->branchId();

        return DB::transaction(function () use ($data, $clinicId, $branchId): PurchaseOrder {
            $orderNumber = $this->folioGenerator->next($clinicId, 'purchase_order', 'OC', null, 4);

            $order = PurchaseOrder::query()->create([
                'clinic_id' => $clinicId,
                'branch_id' => $branchId,
                'supplier_id' => (int) $data['supplier_id'],
                'order_number' => $orderNumber,
                'supplier_invoice_ref' => $data['supplier_invoice_ref'] ?? null,
                'ordered_at' => $data['ordered_at'],
                'received_at' => now(),
                'status' => 'received',
                'notes' => $data['notes'] ?? null,
            ]);

            $subtotal = 0.0;
            $taxTotal = 0.0;

            foreach ($data['items'] as $row) {
                $product = Product::query()->findOrFail((int) $row['product_id']);
                $qty = round((float) $row['quantity'], 3);
                $cost = round((float) $row['unit_cost'], 2);
                $taxRate = (float) $product->tax_rate;
                $lineNet = round($qty * $cost, 2);
                $lineTax = round($lineNet * ($taxRate / 100), 2);

                $subtotal += $lineNet;
                $taxTotal += $lineTax;

                PurchaseOrderItem::query()->create([
                    'purchase_order_id' => $order->id,
                    'product_id' => $product->id,
                    'batch_number' => ($row['batch_number'] ?? null) ?: 'COMPRA-'.$orderNumber,
                    'expiration_date' => ($row['expiration_date'] ?? null) ?: null,
                    'quantity' => $qty,
                    'unit_cost' => $cost,
                    'tax_rate' => $taxRate,
                    'line_total' => round($lineNet + $lineTax, 2),
                ]);

                if ($product->track_inventory) {
                    $this->stockLedger->addStock(
                        product: $product,
                        branchId: $branchId,
                        quantity: $qty,
                        movementType: 'purchase',
                        batchNumber: ($row['batch_number'] ?? null) ?: 'COMPRA-'.$orderNumber,
                        expirationDate: ($row['expiration_date'] ?? null) ?: null,
                        unitCost: $cost,
                        supplierId: $order->supplier_id,
                        reference: $order,
                        notes: "Recepción orden {$orderNumber}"
                    );
                }

                // Actualiza costo de referencia del producto
                $product->update(['cost_price' => $cost]);
            }

            $order->update([
                'subtotal' => round($subtotal, 2),
                'tax_total' => round($taxTotal, 2),
                'total' => round($subtotal + $taxTotal, 2),
            ]);

            $this->auditLogger->log('purchase_order.received', $order, newValues: [
                'order_number' => $order->order_number,
                'total' => $order->total,
            ]);

            return $order;
        });
    }
}
