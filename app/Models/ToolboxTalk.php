<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;

class ToolboxTalk extends Model
{
    use Auditable, BelongsToSite;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['held_at' => 'datetime', 'key_points' => 'array', 'discussion' => 'array', 'quiz' => 'array'];
    }

    public function zone()
    {
        return $this->belongsTo(Zone::class);
    }

    public function conductor()
    {
        return $this->belongsTo(User::class, 'conducted_by');
    }

    public function attendees()
    {
        return $this->belongsToMany(User::class, 'toolbox_attendees');
    }
}
