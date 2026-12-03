<?php

namespace App\Modules\Clinical\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClinicalTreatment extends Model
{
    public $timestamps = false;

    protected $table = 'clinical_treatments';

    protected $fillable = [
        'clinical_record_id',
        'product_id',
        'sort_order',
        'base_product',
        'basic_dosage',
        'presentation',
        'administration_route',
        'frequency_duration',
        'dispensed_quantity',
    ];

    public function clinicalRecord(): BelongsTo
    {
        return $this->belongsTo(ClinicalRecord::class, 'clinical_record_id');
    }
}
