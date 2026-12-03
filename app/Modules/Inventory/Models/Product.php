<?php

namespace App\Modules\Inventory\Models;

use App\Core\Concerns\BelongsToClinic;
use App\Core\Concerns\HasAuditFields;
use App\Core\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use BelongsToClinic, HasAuditFields, HasUuid, SoftDeletes;

    public const TYPES = [
        'medication' => 'Medicamento',
        'vaccine' => 'Vacuna / Biológico',
        'supply' => 'Insumo Clínico',
        'food' => 'Alimento / Dieta',
        'accessory' => 'Accesorio',
        'clinical_service' => 'Servicio Clínico',
    ];

    protected $table = 'products';

    protected $fillable = [
        'uuid',
        'clinic_id',
        'category_id',
        'sku',
        'barcode',
        'name',
        'item_type',
        'active_ingredient',
        'presentation',
        'unit_of_measure',
        'cost_price',
        'sale_price',
        'tax_rate',
        'min_stock',
        'track_inventory',
        'track_batches',
        'requires_prescription',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'cost_price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'min_stock' => 'decimal:3',
            'track_inventory' => 'boolean',
            'track_batches' => 'boolean',
            'requires_prescription' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    public function batches(): HasMany
    {
        return $this->hasMany(ProductBatch::class, 'product_id');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class, 'product_id')->latest('id');
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->item_type] ?? ucfirst($this->item_type);
    }
}
