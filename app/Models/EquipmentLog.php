<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EquipmentLog extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['performed_on' => 'date'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
