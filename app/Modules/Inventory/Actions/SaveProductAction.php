<?php

namespace App\Modules\Inventory\Actions;

use App\Core\Context\ClinicContext;
use App\Core\Services\AuditLogger;
use App\Modules\Inventory\Models\Product;
use App\Modules\Inventory\Services\StockLedgerService;
use Illuminate\Support\Facades\DB;

class SaveProductAction
{
    public function __construct(
        private readonly ClinicContext $context,
        private readonly StockLedgerService $stockLedger,
        private readonly AuditLogger $auditLogger
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data, ?Product $product = null): Product
    {
        $clinicId = (int) $this->context->clinicId();
        $branchId = (int) $this->context->branchId();
        $isNew = $product === null;

        return DB::transaction(function () use ($data, $product, $clinicId, $branchId, $isNew): Product {
            $isService = ($data['item_type'] ?? '') === 'clinical_service';
            $trackInventory = $isService ? false : (bool) ($data['track_inventory'] ?? true);

            $payload = [
                'clinic_id' => $clinicId,
                'category_id' => ! empty($data['category_id']) ? (int) $data['category_id'] : null,
                'sku' => strtoupper(trim((string) $data['sku'])),
                'barcode' => ! empty($data['barcode']) ? trim((string) $data['barcode']) : null,
                'name' => trim((string) $data['name']),
                'item_type' => (string) $data['item_type'],
                'active_ingredient' => $data['active_ingredient'] ?? null,
                'presentation' => $data['presentation'] ?? null,
                'unit_of_measure' => trim((string) $data['unit_of_measure']),
                'cost_price' => round((float) $data['cost_price'], 2),
                'sale_price' => round((float) $data['sale_price'], 2),
                'tax_rate' => round((float) $data['tax_rate'], 2),
                'min_stock' => round((float) $data['min_stock'], 3),
                'track_inventory' => $trackInventory,
                'track_batches' => $trackInventory && (bool) ($data['track_batches'] ?? false),
                'requires_prescription' => (bool) ($data['requires_prescription'] ?? false),
                'is_active' => (bool) ($data['is_active'] ?? true),
            ];

            if ($isNew) {
                $product = Product::query()->create($payload);
                $initialStock = (float) ($data['initial_stock'] ?? 0);
                if ($trackInventory && $initialStock > 0) {
                    $this->stockLedger->addStock(
                        product: $product,
                        branchId: $branchId,
                        quantity: $initialStock,
                        movementType: 'adjustment_in',
                        batchNumber: $data['initial_batch_number'] ?? 'INICIAL',
                        expirationDate: ($data['initial_expiration_date'] ?? null) ?: null,
                        unitCost: (float) $product->cost_price,
                        notes: 'Inventario inicial al registrar producto'
                    );
                }
                $this->auditLogger->log('product.created', $product, newValues: ['sku' => $product->sku, 'name' => $product->name]);
            } else {
                $product->update($payload);
                $this->auditLogger->log('product.updated', $product, newValues: ['sku' => $product->sku, 'sale_price' => $product->sale_price]);
            }

            return $product;
        });
    }
}
