<?php

namespace App\Http\Controllers;

use App\Models\RatePlan;
use App\Models\Seat;

class SeatController extends Controller
{
    // Seat map: every active seat with its open session (if any)
    public function index()
    {
        return Seat::where('is_active', true)->with('openStay')->orderBy('id')->get();
    }

    public function rates()
    {
        return RatePlan::all();
    }
}