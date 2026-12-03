<?php

namespace App\Modules\Grooming\Models;

use App\Core\Concerns\BelongsToClinic;
use App\Core\Concerns\HasAuditFields;
use App\Modules\Inventory\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class GroomingService extends Model
{
    use BelongsToClinic, HasAuditFields, SoftDeletes;

    public const SIZES = [
        'all' => 'Todos los tamaños',
        'small' => 'Chico (S)',
        'medium' => 'Mediano (M)',
        'large' => 'Grande (L)',
        'xl' => 'Extra Grande (XL)',
    ];

    protected $table = 'grooming_services';

    protected $fillable = [
        'clinic_id',
        'product_id',
        'name',
        'pet_size',
        'estimated_duration_min',
        'price',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'estimated_duration_min' => 'integer',
            'price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function sizeLabel(): string
    {
        return self::SIZES[$this->pet_size] ?? ucfirst($this->pet_size);
    }
}

