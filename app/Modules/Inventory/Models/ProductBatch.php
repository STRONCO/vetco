<?php

namespace App\Modules\Inventory\Models;

use App\Core\Concerns\BelongsToClinic;
use App\Core\Concerns\HasAuditFields;
use App\Modules\AuthRbac\Models\Branch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductBatch extends Model
{
    use BelongsToClinic, HasAuditFields, SoftDeletes;

    protected $table = 'product_batches';

    protected $fillable = [
        'clinic_id',
        'branch_id',
        'product_id',
        'supplier_id',
        'batch_number',
        'expiration_date',
        'quantity_on_hand',
        'unit_cost',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'expiration_date' => 'date',
            'quantity_on_hand' => 'decimal:3',
            'unit_cost' => 'decimal:2',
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

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function isExpired(): bool
    {
        return $this->expiration_date !== null && $this->expiration_date->isPast();
    }

    public function isExpiringSoon(int $days = 60): bool
    {
        return $this->expiration_date !== null
            && ! $this->isExpired()
            && $this->expiration_date->lte(today()->addDays($days));
    }
}
