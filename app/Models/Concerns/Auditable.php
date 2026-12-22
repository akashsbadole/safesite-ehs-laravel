<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;

trait Auditable
{
    protected static function bootAuditable(): void
    {
        static::created(fn ($m) => AuditLog::record('created', $m, $m->getAttributes()));
        static::updated(function ($m) {
            $changes = collect($m->getChanges())->except(['updated_at'])->all();
            if ($changes) {
                AuditLog::record('updated', $m, $changes);
            }
        });
        static::deleted(fn ($m) => AuditLog::record('deleted', $m, []));
    }
}
