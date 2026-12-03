<?php

namespace App\Core\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

trait HasAuditFields
{
    public static function bootHasAuditFields(): void
    {
        static::creating(function (Model $model): void {
            $userId = Auth::id();
            if ($userId === null) {
                return;
            }

            if (empty($model->created_by)) {
                $model->created_by = $userId;
            }
            if (empty($model->updated_by)) {
                $model->updated_by = $userId;
            }
        });

        static::updating(function (Model $model): void {
            $userId = Auth::id();
            if ($userId !== null) {
                $model->updated_by = $userId;
            }
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
