<?php

namespace App\Core\Models;

use App\Core\Concerns\BelongsToClinic;
use App\Core\Concerns\HasAuditFields;
use App\Core\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MediaAttachment extends Model
{
    use BelongsToClinic, HasAuditFields, HasUuid, SoftDeletes;

    protected $table = 'media_attachments';

    protected $fillable = [
        'uuid',
        'clinic_id',
        'attachable_type',
        'attachable_id',
        'category',
        'title',
        'original_name',
        'disk',
        'file_path',
        'mime_type',
        'file_size',
        'is_shared_with_owner',
        'shared_at',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'is_shared_with_owner' => 'boolean',
            'shared_at' => 'datetime',
        ];
    }

    public function attachable(): MorphTo
    {
        return $this->morphTo();
    }
}
