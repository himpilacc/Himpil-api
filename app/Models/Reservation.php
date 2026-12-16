<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reservation extends Model
{
    protected $fillable = ['seat_id', 'customer_name', 'phone', 'arrive_at', 'status', 'created_by'];

    protected $casts = ['arrive_at' => 'datetime'];
}
