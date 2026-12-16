<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Models\Seat;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

class ReservationController extends Controller
{
    public function store(Seat $seat, Request $request)
    {
        $d = $request->validate([
            'customer_name' => 'required|string|max:100',
            'phone' => 'required|string|max:30|regex:/^[0-9+\s\-()]{7,20}$/',
            'arrive_at' => 'required|date',
        ]);

        abort_if($seat->openStay()->exists(), 409, 'This seat is in use');

        try {
            $reservation = Reservation::create([
                'seat_id' => $seat->id,
                'customer_name' => $d['customer_name'],
                'phone' => $d['phone'] ?? null,
                'arrive_at' => Carbon::parse($d['arrive_at'])->setTimezone(config('app.timezone')),
                'created_by' => $request->user()->id,
            ]);
        } catch (QueryException $e) {
            if ($e->getCode() === '23505') {
                abort(409, 'This seat is already reserved');
            }
            throw $e;
        }

        return response()->json($reservation, 201);
    }

    public function cancel(Reservation $reservation)
    {
        abort_unless($reservation->status === 'active', 409, 'This reservation is no longer active');
        $reservation->update(['status' => 'cancelled']);

        return $reservation->fresh();
    }
}
