<?php

namespace App\Models;

use App\Core\Concerns\HasAuditFields;
use App\Core\Concerns\HasUuid;
use App\Modules\AuthRbac\Models\Branch;
use App\Modules\AuthRbac\Models\Clinic;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasAuditFields, HasFactory, HasRoles, HasUuid, Notifiable, SoftDeletes;

    protected string $guard_name = 'web';

    protected $fillable = [
        'uuid',
        'default_clinic_id',
        'default_branch_id',
        'name',
        'email',
        'password',
        'phone',
        'user_type',
        'professional_license',
        'specialty',
        'signature_path',
        'ui_theme',
        'ui_accent',
        'ui_font_size',
        'preferred_agenda_view',
        'is_active',
        'last_login_at',
        'created_by',
        'updated_by',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function defaultClinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class, 'default_clinic_id');
    }

    public function defaultBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'default_branch_id');
    }

    public function clinics(): BelongsToMany
    {
        return $this->belongsToMany(Clinic::class, 'clinic_user')
            ->withPivot(['branch_id', 'is_active'])
            ->withTimestamps();
    }

    public function isStaff(): bool
    {
        return $this->user_type === 'staff';
    }

    public function isOwner(): bool
    {
        return $this->user_type === 'owner';
    }

    public function resolvedUiTheme(): string
    {
        return $this->ui_theme === 'light' ? 'light' : 'dark';
    }

    public function resolvedUiAccent(): string
    {
        $accent = is_string($this->ui_accent) ? strtolower(trim($this->ui_accent)) : '';
        if (preg_match('/^#[0-9a-f]{6}$/', $accent) === 1) {
            return $accent;
        }

        if ($this->ui_theme === 'purple') {
            return '#a855f7';
        }

        return (string) config('vetco.default_accent', '#3b82f6');
    }

    public function resolvedUiFontSize(): string
    {
        $size = is_string($this->ui_font_size) ? strtolower(trim($this->ui_font_size)) : '';

        return in_array($size, ['sm', 'md', 'lg', 'xl'], true) ? $size : 'md';
    }

    public function belongsToClinic(int $clinicId): bool
    {
        if ($this->default_clinic_id === $clinicId) {
            return true;
        }

        return $this->clinics()
            ->where('clinics.id', $clinicId)
            ->wherePivot('is_active', true)
            ->exists();
    }
}
