<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RatePlan extends Model
{
    protected $fillable = ['type', 'packages', 'pro_rata_per_hour', 'overtime_per_hour'];

    protected $casts = ['packages' => 'array'];

    public function rates(): array
    {
        return [
            'packages' => $this->packages,
            'pro_rata_per_hour' => (float) $this->pro_rata_per_hour,
            'overtime_per_hour' => (float) $this->overtime_per_hour,
        ];
    }
}