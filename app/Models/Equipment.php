<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToSite;
use App\Models\Concerns\HasAttachments;
use Illuminate\Database\Eloquent\Model;

class Equipment extends Model
{
    use Auditable, BelongsToSite, HasAttachments;

    protected $table = 'equipment';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['last_inspected_on' => 'date', 'next_due_on' => 'date'];
    }

    public function zone()
    {
        return $this->belongsTo(Zone::class);
    }

    public function logs()
    {
        return $this->hasMany(EquipmentLog::class)->latest('performed_on');
    }

    public function isLowStock(): bool
    {
        return $this->min_quantity !== null && $this->quantity !== null && $this->quantity < $this->min_quantity;
    }
}
