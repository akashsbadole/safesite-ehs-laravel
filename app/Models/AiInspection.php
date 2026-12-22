<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;

class AiInspection extends Model
{
    use Auditable, BelongsToSite;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['hazards' => 'array', 'positives' => 'array', 'capa_map' => 'array'];
    }

    public function zone()
    {
        return $this->belongsTo(Zone::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
