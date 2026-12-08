<?php

namespace App\Modules\Patients\Models;

use App\Core\Concerns\BelongsToClinic;
use App\Core\Concerns\HasAuditFields;
use App\Core\Concerns\HasMediaAttachments;
use App\Core\Concerns\HasUuid;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\Clinical\Models\ClinicalRecord;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Patient extends Model
{
    use BelongsToClinic, HasAuditFields, HasMediaAttachments, HasUuid, SoftDeletes;

    protected $table = 'patients';

    protected $fillable = [
        'uuid',
        'clinic_id',
        'owner_id',
        'name',
        'species',
        'breed',
        'sex',
        'birth_date',
        'is_birth_date_estimated',
        'color',
        'current_weight_kg',
        'microchip_number',
        'reproductive_status',
        'blood_type',
        'allergies',
        'chronic_conditions',
        'avatar_path',
        'card_visual_mode',
        'portal_visual_mode',
        'is_deceased',
        'deceased_at',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'deceased_at' => 'date',
            'is_birth_date_estimated' => 'boolean',
            'is_deceased' => 'boolean',
            'is_active' => 'boolean',
            'current_weight_kg' => 'decimal:3',
        ];
    }

    public static function formatWeight(float|int|string|null $kg): ?string
    {
        if ($kg === null || $kg === '') {
            return null;
        }

        $value = round((float) $kg, 3);
        if ($value <= 0) {
            return null;
        }

        if ($value < 1.0) {
            $grams = (int) round($value * 1000);

            return "{$grams} g";
        }

        $formatted = rtrim(rtrim(number_format($value, 3, '.', ''), '0'), '.');

        return "{$formatted} kg";
    }

    public function formattedWeight(): ?string
    {
        return self::formatWeight($this->current_weight_kg);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('patients.is_active', true);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class, 'owner_id');
    }

    public function preventiveLogs(): HasMany
    {
        return $this->hasMany(PatientPreventiveLog::class, 'patient_id')->latest('applied_at')->latest('id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'patient_id')->latest('scheduled_start');
    }

    public function clinicalRecords(): HasMany
    {
        return $this->hasMany(ClinicalRecord::class, 'patient_id')->latest('consultation_date')->latest('id');
    }

    public function ageLabel(): string
    {
        if ($this->birth_date === null) {
            return 'Sin fecha de nac.';
        }

        $referenceDate = ($this->is_deceased && $this->deceased_at !== null)
            ? $this->deceased_at
            : now();

        $diff = $this->birth_date->diff($referenceDate);
        $prefix = $this->is_birth_date_estimated ? '~' : '';

        if ($diff->y >= 1) {
            $years = $diff->y === 1 ? '1 año' : "{$diff->y} años";

            return $prefix.($diff->m > 0 ? "{$years}, {$diff->m} m" : $years);
        }
        if ($diff->m >= 1) {
            return $prefix.($diff->m === 1 ? '1 mes' : "{$diff->m} meses");
        }

        return $prefix.max(1, $diff->d).' días';
    }

    public function hasAvatar(): bool
    {
        return ! empty($this->avatar_path);
    }

    public function avatarUrl(): ?string
    {
        if (! $this->hasAvatar()) {
            return null;
        }

        return route('media.patients.avatar', [
            'patient' => $this->uuid,
            'v' => $this->updated_at?->timestamp ?? 1,
        ]);
    }

    public function resolvedCardVisualMode(): string
    {
        return ($this->card_visual_mode === 'photo' && $this->hasAvatar()) ? 'photo' : 'system';
    }

    public function resolvedPortalVisualMode(): string
    {
        if (! $this->hasAvatar()) {
            return 'system';
        }

        $mode = $this->portal_visual_mode ?: $this->card_visual_mode;

        return $mode === 'photo' ? 'photo' : 'system';
    }

    /**
     * Resuelve la miniatura (foto real o ilustración de especie/raza) para listados en tabla.
     *
     * @return array{type: 'photo'|'engraving'|'fallback', url: ?string, accent: string, initial: string}
     */
    public function tableThumbnail(): array
    {
        $visual = \App\Modules\Patients\Support\SpeciesVisualCatalog::resolve($this->species, $this->breed);

        if ($this->resolvedCardVisualMode() === 'photo') {
            return [
                'type' => 'photo',
                'url' => $this->avatarUrl(),
                'accent' => $visual['accent'],
                'initial' => mb_strtoupper(mb_substr((string) $this->name, 0, 1)) ?: 'M',
            ];
        }

        if (! empty($visual['image_url'])) {
            return [
                'type' => 'engraving',
                'url' => $visual['image_url'],
                'accent' => $visual['accent'],
                'initial' => mb_strtoupper(mb_substr((string) $this->name, 0, 1)) ?: 'M',
            ];
        }

        return [
            'type' => 'fallback',
            'url' => null,
            'accent' => $visual['accent'],
            'initial' => mb_strtoupper(mb_substr((string) $this->name, 0, 1)) ?: 'M',
        ];
    }
}
