<?php

namespace App\Modules\Inventory\Actions;

use App\Core\Context\ClinicContext;
use App\Core\Services\AuditLogger;
use App\Modules\Inventory\Models\Product;
use App\Modules\Inventory\Services\StockLedgerService;

class AdjustStockAction
{
    public function __construct(
        private readonly ClinicContext $context,
        private readonly StockLedgerService $stockLedger,
        private readonly AuditLogger $auditLogger
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(Product $product, array $data): void
    {
        $branchId = (int) $this->context->branchId();
        $type = (string) $data['movement_type'];
        $qty = (float) $data['quantity'];
        $notes = trim((string) $data['notes']);

        if (in_array($type, ['adjustment_in', 'return'], true)) {
            $this->stockLedger->addStock(
                product: $product,
                branchId: $branchId,
                quantity: $qty,
                movementType: $type,
                batchNumber: ($data['batch_number'] ?? null) ?: 'GENERAL',
                expirationDate: ($data['expiration_date'] ?? null) ?: null,
                unitCost: isset($data['unit_cost']) && $data['unit_cost'] !== '' ? (float) $data['unit_cost'] : null,
                notes: $notes
            );
        } else {
            $this->stockLedger->deductStockFEFO(
                product: $product,
                branchId: $branchId,
                quantity: $qty,
                movementType: $type,
                notes: $notes
            );
        }

        $this->auditLogger->log('inventory.adjusted', $product, newValues: [
            'movement_type' => $type,
            'quantity' => $qty,
            'notes' => $notes,
        ]);
    }
}
