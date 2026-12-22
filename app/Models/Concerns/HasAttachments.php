<?php

namespace App\Models\Concerns;

use App\Models\Attachment;
use App\Models\AuditLog;
use App\Models\Comment;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasAttachments
{
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable')->latest();
    }

    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable')->oldest();
    }

    public function auditTrail()
    {
        return AuditLog::where('auditable_type', static::class)->where('auditable_id', $this->getKey())->latest()->limit(30)->get();
    }
}
