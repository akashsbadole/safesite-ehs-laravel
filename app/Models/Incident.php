<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToSite;
use App\Models\Concerns\HasAttachments;
use Illuminate\Database\Eloquent\Model;

class Incident extends Model
{
    use Auditable, BelongsToSite, HasAttachments;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime', 'closed_at' => 'datetime', 'investigation_due' => 'date', 'whys' => 'array', 'is_recordable' => 'boolean'];
    }

    public function zone()
    {
        return $this->belongsTo(Zone::class);
    }

    public function reporter()
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function investigator()
    {
        return $this->belongsTo(User::class, 'investigator_id');
    }

    public function capas()
    {
        return $this->morphMany(Capa::class, 'source');
    }

    public function typeLabel(): string
    {
        return config('ehs.incident_types.'.$this->type, $this->type);
    }
}
