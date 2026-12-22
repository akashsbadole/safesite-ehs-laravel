<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;

class InspectionSchedule extends Model
{
    use Auditable, BelongsToSite;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['next_due' => 'date', 'is_active' => 'boolean'];
    }

    public function template()
    {
        return $this->belongsTo(ChecklistTemplate::class, 'template_id');
    }

    public function zone()
    {
        return $this->belongsTo(Zone::class);
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function advance(): void
    {
        $d = $this->next_due->copy();
        $this->next_due = match ($this->frequency) {
            'daily' => $d->addDay(), 'weekly' => $d->addWeek(), 'monthly' => $d->addMonth(), default => $d->addMonths(3),
        };
        while ($this->next_due->lt(now()->startOfDay())) {
            $this->next_due = match ($this->frequency) {
                'daily' => $this->next_due->addDay(), 'weekly' => $this->next_due->addWeek(), 'monthly' => $this->next_due->addMonth(), default => $this->next_due->addMonths(3),
            };
        }
        $this->save();
    }
}
