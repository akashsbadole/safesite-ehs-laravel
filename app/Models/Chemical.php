<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToSite;
use App\Models\Concerns\HasAttachments;
use Illuminate\Database\Eloquent\Model;

class Chemical extends Model
{
    use Auditable, BelongsToSite, HasAttachments;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['hazard_classes' => 'array', 'ppe' => 'array', 'sds_revised_on' => 'date', 'sds_review_due' => 'date'];
    }

    public function zone()
    {
        return $this->belongsTo(Zone::class);
    }
}
