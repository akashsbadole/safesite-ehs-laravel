<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToSite;
use App\Models\Concerns\HasAttachments;
use Illuminate\Database\Eloquent\Model;

class Permit extends Model
{
    use Auditable, BelongsToSite, HasAttachments;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['valid_from' => 'datetime', 'valid_to' => 'datetime', 'closed_at' => 'datetime', 'ppe' => 'array', 'checklist' => 'array', 'gas_readings' => 'array', 'gas_readings_log' => 'array', 'closeout_checklist' => 'array'];
    }

    public function zone()
    {
        return $this->belongsTo(Zone::class);
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function typeLabel(): string
    {
        return config('ehs.permit_types.'.$this->type, $this->type);
    }

    /** Other approved/active permits in the same zone whose window overlaps (SIMOPS conflict). */
    public function conflicts()
    {
        return static::query()->where('id', '!=', $this->id ?? 0)->where('zone_id', $this->zone_id)
            ->whereIn('status', ['approved', 'active'])->where('valid_from', '<', $this->valid_to)->where('valid_to', '>', $this->valid_from)->get();
    }

    public function isExpired(): bool
    {
        return in_array($this->status, ['approved', 'active'], true) && $this->valid_to->isPast();
    }
}
