<?php

namespace App\Modules\AuthRbac\Models;

use App\Core\Concerns\BelongsToClinic;
use App\Core\Concerns\HasAuditFields;
use Illuminate\Database\Eloquent\Model;

class ClinicSetting extends Model
{
    use BelongsToClinic, HasAuditFields;

    protected $table = 'clinic_settings';

    protected $fillable = [
        'clinic_id',
        'setting_key',
        'setting_value',
        'value_type',
        'created_by',
        'updated_by',
    ];
}
