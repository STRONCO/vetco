<?php

namespace App\Core\Scopes;

use App\Core\Context\ClinicContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class ClinicScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $clinicId = app(ClinicContext::class)->clinicId();

        if ($clinicId !== null) {
            $builder->where($model->qualifyColumn('clinic_id'), $clinicId);
        }
    }
}
