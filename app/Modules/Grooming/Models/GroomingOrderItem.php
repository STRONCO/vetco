<?php

namespace App\Modules\Grooming\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GroomingOrderItem extends Model
{
    public $timestamps = false;

    protected $table = 'grooming_order_items';

    protected $fillable = [
        'grooming_order_id',
        'grooming_service_id',
        'service_name',
        'price',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(GroomingOrder::class, 'grooming_order_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(GroomingService::class, 'grooming_service_id');
    }
}

