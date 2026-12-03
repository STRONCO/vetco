<?php

namespace App\Modules\Patients\Models;

use App\Core\Concerns\BelongsToClinic;
use App\Core\Concerns\HasAuditFields;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class SpeciesVisual extends Model
{
    use BelongsToClinic, HasAuditFields;

    protected $table = 'species_visuals';

    protected $fillable = [
        'clinic_id',
        'built_in_key',
        'label',
        'species_name',
        'breed_name',
        'match_terms',
        'accent_color',
        'image_path',
        'priority',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'priority' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Devuelve la lista normalizada (minúsculas y sin acentos) de términos de coincidencia.
     *
     * @return list<string>
     */
    public function normalizedTerms(): array
    {
        $rawParts = preg_split('/[,;\n]+/', (string) $this->match_terms) ?: [];
        $terms = [];

        foreach ($rawParts as $part) {
            $clean = Str::ascii(mb_strtolower(trim($part)));
            if ($clean !== '') {
                $terms[] = $clean;
            }
        }

        return array_values(array_unique($terms));
    }

    public function imageUrl(): ?string
    {
        $relative = ltrim((string) $this->image_path, '/');
        if ($relative === '' || ! is_file(public_path($relative))) {
            return null;
        }

        $version = @filemtime(public_path($relative)) ?: null;

        return asset($relative).($version !== null ? '?v='.$version : '');
    }
}
