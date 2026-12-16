<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Stay extends Model
{
    protected $guarded = [];

    protected $casts = ['started_at' => 'datetime', 'ended_at' => 'datetime'];

    public function seat(): BelongsTo
    {
        return $this->belongsTo(Seat::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }
}