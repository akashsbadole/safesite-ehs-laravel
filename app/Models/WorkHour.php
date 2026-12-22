<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;

class WorkHour extends Model
{
    use BelongsToSite;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['month' => 'date', 'hours' => 'float'];
    }
}
