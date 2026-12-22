<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLog extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['changes' => 'array'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function record(string $action, Model $m, array $changes = []): void
    {
        $skip = ['password', 'remember_token'];
        $changes = array_diff_key($changes, array_flip($skip));
        foreach ($changes as $k => $v) {
            if (is_string($v) && strlen($v) > 300) {
                $changes[$k] = substr($v, 0, 300).'…';
            }
        }
        static::create([
            'user_id' => Auth::id(), 'auditable_type' => $m::class, 'auditable_id' => $m->getKey(), 'action' => $action,
            'changes' => $changes, 'ip' => request()?->ip(),
        ]);
    }

    public function label(): string
    {
        return class_basename((string) $this->auditable_type).' #'.$this->auditable_id;
    }
}
