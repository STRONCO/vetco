<?php

namespace App\Core\Concerns;

use App\Core\Context\ClinicContext;
use App\Core\Scopes\ClinicScope;
use App\Modules\AuthRbac\Models\Clinic;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToClinic
{
    public static function bootBelongsToClinic(): void
    {
        static::addGlobalScope(new ClinicScope());

        static::creating(function (Model $model): void {
            if (empty($model->clinic_id)) {
                $clinicId = app(ClinicContext::class)->clinicId();
                if ($clinicId !== null) {
                    $model->clinic_id = $clinicId;
                }
            }
        });
    }

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class, 'clinic_id');
    }

    public function scopeWithoutClinicScope(Builder $query): Builder
    {
        return $query->withoutGlobalScope(ClinicScope::class);
    }

    public function scopeForClinic(Builder $query, int $clinicId): Builder
    {
        return $query->withoutGlobalScope(ClinicScope::class)
            ->where($this->qualifyColumn('clinic_id'), $clinicId);
    }
}
