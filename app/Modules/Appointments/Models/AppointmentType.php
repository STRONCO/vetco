<?php

namespace App\Modules\Appointments\Models;

use App\Core\Concerns\BelongsToClinic;
use App\Core\Concerns\HasAuditFields;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AppointmentType extends Model
{
    use BelongsToClinic, HasAuditFields, SoftDeletes;

    protected $table = 'appointment_types';

    protected $fillable = [
        'clinic_id',
        'name',
        'default_duration_min',
        'color_hex',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'default_duration_min' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
