<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToSite;
use App\Models\Concerns\HasAttachments;
use Illuminate\Database\Eloquent\Model;

class Drill extends Model
{
    use Auditable, BelongsToSite, HasAttachments;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['held_at' => 'datetime', 'findings' => 'array'];
    }

    public function zone()
    {
        return $this->belongsTo(Zone::class);
    }

    public function passed(): ?bool
    {
        return $this->evacuation_time_sec && $this->target_time_sec ? $this->evacuation_time_sec <= $this->target_time_sec : null;
    }
}
