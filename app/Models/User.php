<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Auditable, Notifiable;

    protected $guarded = ['id'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'last_login_at' => 'datetime', 'password' => 'hashed', 'is_active' => 'boolean'];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function trainingRecords(): HasMany
    {
        return $this->hasMany(TrainingRecord::class);
    }

    public function requirements()
    {
        return $this->belongsToMany(Course::class, 'training_requirements');
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function roleLabel(): string
    {
        return config('ehs.roles.'.$this->role, $this->role);
    }

    /** Central role/permission matrix. */
    public function allows(string $action, string $module): bool
    {
        if (! $this->is_active) {
            return false;
        }
        $adminOnly = in_array($module, config('ehs.admin_modules'), true);
        $mgrOnly = in_array($module, config('ehs.manager_modules'), true);

        return match ($this->role) {
            'admin' => true,
            'manager' => ! $adminOnly,
            'supervisor' => ! $adminOnly && (! $mgrOnly || $action === 'view') && in_array($action, ['view', 'create', 'update', 'approve', 'export', 'ai'], true),
            'worker' => ! $adminOnly && ! $mgrOnly && $module !== 'reports' && (
                $action === 'view'
                || ($action === 'create' && in_array($module, config('ehs.worker_create'), true))
                || ($action === 'ai' && in_array($module, ['ai', 'copilot'], true))
            ),
            'auditor' => ! $adminOnly && in_array($action, ['view', 'export'], true),
            default => false,
        };
    }
}
