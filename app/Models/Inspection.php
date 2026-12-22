<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToSite;
use App\Models\Concerns\HasAttachments;
use Illuminate\Database\Eloquent\Model;

class Inspection extends Model
{
    use Auditable, BelongsToSite, HasAttachments;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    public function template()
    {
        return $this->belongsTo(ChecklistTemplate::class, 'template_id');
    }

    public function zone()
    {
        return $this->belongsTo(Zone::class);
    }

    public function inspector()
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    public function responses()
    {
        return $this->hasMany(InspectionResponse::class);
    }
}
