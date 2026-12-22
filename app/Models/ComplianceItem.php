<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToSite;
use App\Models\Concerns\HasAttachments;
use Illuminate\Database\Eloquent\Model;

class ComplianceItem extends Model
{
    use Auditable, BelongsToSite, HasAttachments;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['issued_on' => 'date', 'expires_on' => 'date'];
    }
}
