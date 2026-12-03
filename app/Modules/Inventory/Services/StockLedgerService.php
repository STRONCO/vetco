<?php

namespace App\Modules\Inventory\Services;

use App\Modules\Inventory\Models\InventoryMovement;
use App\Modules\Inventory\Models\Product;
use App\Modules\Inventory\Models\ProductBatch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockLedgerService
{
    /**
     * Registra una entrada de stock por lote en una sucursal y escribe en el kardex inmutable.
     */
    public function addStock(
        Product $product,
        int $branchId,
        float $quantity,
        string $movementType = 'adjustment_in',
        ?string $batchNumber = null,
        ?string $expirationDate = null,
        ?float $unitCost = null,
        ?int $supplierId = null,
        ?Model $reference = null,
        ?string $notes = null
    ): InventoryMovement {
        if ($quantity <= 0) {
            throw ValidationException::withMessages(['quantity' => 'La cantidad de entrada debe ser mayor a cero.']);
        }

        return DB::transaction(function () use (
            $product,
            $branchId,
            $quantity,
            $movementType,
            $batchNumber,
            $expirationDate,
            $unitCost,
            $supplierId,
            $reference,
            $notes
        ): InventoryMovement {
            $normalizedLot = strtoupper(trim((string) ($batchNumber ?: 'GENERAL')));
            $cost = $unitCost ?? (float) $product->cost_price;

            $batch = ProductBatch::withTrashed()
                ->withoutClinicScope()
                ->where('branch_id', $branchId)
                ->where('product_id', $product->id)
                ->where('batch_number', $normalizedLot)
                ->lockForUpdate()
                ->first();

            if ($batch === null) {
                $batch = ProductBatch::query()->create([
                    'clinic_id' => $product->clinic_id,
                    'branch_id' => $branchId,
                    'product_id' => $product->id,
                    'supplier_id' => $supplierId,
                    'batch_number' => $normalizedLot,
                    'expiration_date' => $expirationDate ?: null,
                    'quantity_on_hand' => $quantity,
                    'unit_cost' => $cost,
                ]);
            } else {
                if ($batch->trashed()) {
                    $batch->restore();
                }
                $batch->update([
                    'quantity_on_hand' => round((float) $batch->quantity_on_hand + $quantity, 3),
                    'expiration_date' => $expirationDate ?: $batch->expiration_date,
                    'unit_cost' => $cost,
                    'supplier_id' => $supplierId ?? $batch->supplier_id,
                ]);
            }

            $totalAfter = $this->branchStock($product->id, $branchId);

            return InventoryMovement::query()->create([
                'clinic_id' => $product->clinic_id,
                'branch_id' => $branchId,
                'product_id' => $product->id,
                'product_batch_id' => $batch->id,
                'movement_type' => $movementType,
                'quantity_delta' => round($quantity, 3),
                'stock_after' => $totalAfter,
                'unit_cost' => $cost,
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
                'notes' => $notes,
                'created_by' => auth()->id(),
                'created_at' => now(),
            ]);
        });
    }

    /**
     * Descuenta inventario automáticamente aplicando FEFO (First Expired, First Out).
     * Devuelve el arreglo de lotes y cantidades descontadas para trazabilidad en facturas/recetas.
     *
     * @return list<array{batch_id: int, quantity: float, unit_cost: float}>
     */
    public function deductStockFEFO(
        Product $product,
        int $branchId,
        float $quantity,
        string $movementType = 'sale',
        ?int $preferredBatchId = null,
        ?Model $reference = null,
        ?string $notes = null
    ): array {
        if (! $product->track_inventory) {
            return [];
        }

        if ($quantity <= 0) {
            throw ValidationException::withMessages(['quantity' => 'La cantidad a descontar debe ser mayor a cero.']);
        }

        return DB::transaction(function () use (
            $product,
            $branchId,
            $quantity,
            $movementType,
            $preferredBatchId,
            $reference,
            $notes
        ): array {
            $batchesQuery = ProductBatch::query()
                ->withoutClinicScope()
                ->where('branch_id', $branchId)
                ->where('product_id', $product->id)
                ->where('quantity_on_hand', '>', 0);

            if ($preferredBatchId !== null) {
                $batchesQuery->whereKey($preferredBatchId);
            } else {
                // FEFO: primero caducidades más próximas (los sin fecha de caducidad al final)
                $batchesQuery
                    ->orderByRaw('CASE WHEN expiration_date IS NULL THEN 1 ELSE 0 END ASC')
                    ->orderBy('expiration_date', 'asc')
                    ->orderBy('id', 'asc');
            }

            $batches = $batchesQuery->lockForUpdate()->get();
            $available = round((float) $batches->sum('quantity_on_hand'), 3);

            if ($available + 0.0001 < $quantity) {
                throw ValidationException::withMessages([
                    'items' => "Stock insuficiente para {$product->name} (disponible: {$available} {$product->unit_of_measure}, solicitado: {$quantity}).",
                ]);
            }

            $remaining = $quantity;
            $allocations = [];

            foreach ($batches as $batch) {
                if ($remaining <= 0.0001) {
                    break;
                }

                $batchQty = (float) $batch->quantity_on_hand;
                $take = round(min($batchQty, $remaining), 3);

                $batch->update([
                    'quantity_on_hand' => round($batchQty - $take, 3),
                ]);

                $totalAfter = $this->branchStock($product->id, $branchId);

                InventoryMovement::query()->create([
                    'clinic_id' => $product->clinic_id,
                    'branch_id' => $branchId,
                    'product_id' => $product->id,
                    'product_batch_id' => $batch->id,
                    'movement_type' => $movementType,
                    'quantity_delta' => -1 * $take,
                    'stock_after' => $totalAfter,
                    'unit_cost' => (float) $batch->unit_cost,
                    'reference_type' => $reference?->getMorphClass(),
                    'reference_id' => $reference?->getKey(),
                    'notes' => $notes,
                    'created_by' => auth()->id(),
                    'created_at' => now(),
                ]);

                $allocations[] = [
                    'batch_id' => $batch->id,
                    'quantity' => $take,
                    'unit_cost' => (float) $batch->unit_cost,
                ];

                $remaining = round($remaining - $take, 3);
            }

            return $allocations;
        });
    }

    public function branchStock(int $productId, int $branchId): float
    {
        return round((float) ProductBatch::query()
            ->withoutClinicScope()
            ->where('branch_id', $branchId)
            ->where('product_id', $productId)
            ->sum('quantity_on_hand'), 3);
    }
}
