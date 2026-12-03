<?php

namespace App\Modules\Inventory\Models;

use App\Core\Concerns\BelongsToClinic;
use App\Models\User;
use App\Modules\AuthRbac\Models\Branch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryMovement extends Model
{
    public const UPDATED_AT = null;

    public const TYPES = [
        'purchase' => 'Compra a proveedor',
        'sale' => 'Venta POS',
        'clinical_dispense' => 'Consumo clínico',
        'hospital_dispense' => 'Consumo hospitalización',
        'adjustment_in' => 'Ajuste entrada',
        'adjustment_out' => 'Ajuste salida',
        'transfer_in' => 'Traspaso entrada',
        'transfer_out' => 'Traspaso salida',
        'expired' => 'Baja por caducidad',
        'return' => 'Devolución / Anulación',
    ];

    protected $table = 'inventory_movements';

    protected $fillable = [
        'clinic_id',
        'branch_id',
        'product_id',
        'product_batch_id',
        'movement_type',
        'quantity_delta',
        'stock_after',
        'unit_cost',
        'reference_type',
        'reference_id',
        'notes',
        'created_by',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity_delta' => 'decimal:3',
            'stock_after' => 'decimal:3',
            'unit_cost' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ProductBatch::class, 'product_batch_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->movement_type] ?? ucfirst($this->movement_type);
    }
}
