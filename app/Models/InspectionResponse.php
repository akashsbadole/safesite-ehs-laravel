<?php

namespace App\Models;

use App\Models\Concerns\HasAttachments;
use Illuminate\Database\Eloquent\Model;

class InspectionResponse extends Model
{
    use HasAttachments;

    protected $guarded = ['id'];

    public function item()
    {
        return $this->belongsTo(ChecklistItem::class, 'item_id');
    }
}
