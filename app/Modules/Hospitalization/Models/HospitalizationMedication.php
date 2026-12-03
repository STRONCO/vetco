<?php

namespace App\Modules\Hospitalization\Models;

use App\Core\Concerns\BelongsToClinic;
use App\Models\User;
use App\Modules\Inventory\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HospitalizationMedication extends Model
{
    use BelongsToClinic;

    protected $table = 'hospitalization_medications';

    protected $fillable = [
        'clinic_id',
        'hospitalization_id',
        'product_id',
        'medication_name',
        'dosage',
        'route',
        'scheduled_at',
        'administered_at',
        'administered_by',
        'status',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'administered_at' => 'datetime',
        ];
    }

    public function hospitalization(): BelongsTo
    {
        return $this->belongsTo(Hospitalization::class, 'hospitalization_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function administrator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'administered_by');
    }
}

