<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;

class Zone extends Model
{
    use Auditable, BelongsToSite;

    protected $guarded = ['id'];
}
