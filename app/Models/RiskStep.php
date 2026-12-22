<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiskStep extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['controls' => 'array'];
    }

    public function inherent(): int
    {
        return $this->likelihood * $this->severity;
    }

    public function residual(): int
    {
        return $this->residual_likelihood * $this->residual_severity;
    }
}
