<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToSite;
use App\Models\Concerns\HasAttachments;
use Illuminate\Database\Eloquent\Model;

class RiskAssessment extends Model
{
    use Auditable, BelongsToSite, HasAttachments;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['review_date' => 'date', 'ppe' => 'array', 'permits_required' => 'array'];
    }

    public function zone()
    {
        return $this->belongsTo(Zone::class);
    }

    public function assessor()
    {
        return $this->belongsTo(User::class, 'assessed_by');
    }

    public function steps()
    {
        return $this->hasMany(RiskStep::class)->orderBy('sort');
    }

    public function topResidual(): int
    {
        return (int) $this->steps->max(fn ($s) => $s->residual_likelihood * $s->residual_severity);
    }

    public function topInherent(): int
    {
        return (int) $this->steps->max(fn ($s) => $s->likelihood * $s->severity);
    }
}
