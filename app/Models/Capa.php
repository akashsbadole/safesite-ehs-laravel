<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToSite;
use App\Models\Concerns\HasAttachments;
use Illuminate\Database\Eloquent\Model;

class Capa extends Model
{
    use Auditable, BelongsToSite, HasAttachments;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['due_date' => 'date', 'completed_at' => 'datetime', 'verified_at' => 'datetime', 'actions' => 'array'];
    }

    public function zone()
    {
        return $this->belongsTo(Zone::class);
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function source()
    {
        return $this->morphTo();
    }

    public function isOverdue(): bool
    {
        return $this->status !== 'closed' && $this->due_date->startOfDay()->lt(now()->startOfDay());
    }

    public function scopeOpen($q)
    {
        return $q->where('status', '!=', 'closed');
    }
}
