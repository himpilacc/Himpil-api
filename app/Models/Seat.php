<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Seat extends Model
{
    protected $fillable = ['name', 'type', 'is_active'];

    public function openStay(): HasOne
    {
        return $this->hasOne(Stay::class)->whereIn('status', ['active', 'ended']);
    }

    public function activeReservation(): HasOne
    {
        return $this->hasOne(Reservation::class)->where('status', 'active');
    }
}
