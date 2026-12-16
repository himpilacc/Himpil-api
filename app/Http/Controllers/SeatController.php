<?php

namespace App\Http\Controllers;

use App\Models\RatePlan;
use App\Models\Reservation;
use App\Models\Seat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SeatController extends Controller
{
    // Seat map: every active seat with its open session and reservation
    public function index()
    {
        return Seat::where('is_active', true)->with(['openStay', 'activeReservation'])->orderBy('id')->get();
    }

    public function rates()
    {
        return RatePlan::all();
    }

    private function adminOnly(Request $request): void
    {
        abort_unless($request->user()->role === 'admin', 403, 'Admin only');
    }

    private function validated(Request $request, ?Seat $seat = null): array
    {
        $d = $request->validate(['name' => 'required|string|max:50', 'type' => 'required|string']);
        $d['name'] = trim($d['name']);
        abort_unless(RatePlan::where('type', $d['type'])->exists(), 422, 'There is no rate for this type yet');

        $taken = Seat::whereRaw('lower(name) = ?', [mb_strtolower($d['name'])])
            ->where('is_active', true)
            ->when($seat, fn ($q) => $q->where('id', '!=', $seat->id))
            ->exists();
        abort_if($taken, 422, 'That name is already used');

        return $d;
    }

    public function store(Request $request)
    {
        $this->adminOnly($request);
        $d = $this->validated($request);

        // A removed seat with the same name is brought back
        $seat = Seat::whereRaw('lower(name) = ?', [mb_strtolower($d['name'])])->where('is_active', false)->first() ?? new Seat;
        $seat->fill([...$d, 'is_active' => true])->save();

        return response()->json($seat, 201);
    }

    public function update(Seat $seat, Request $request)
    {
        $this->adminOnly($request);
        $d = $this->validated($request, $seat);
        abort_if($d['type'] !== $seat->type && $seat->openStay()->exists(), 409, 'End the session before changing the type');
        $seat->update($d);

        return $seat;
    }

    // Removing hides the seat, so past sales are kept
    public function destroy(Seat $seat, Request $request)
    {
        $this->adminOnly($request);
        abort_if($seat->openStay()->exists(), 409, 'This seat has an active session. End and pay it first.');

        DB::transaction(function () use ($seat) {
            Reservation::where('seat_id', $seat->id)->where('status', 'active')->update(['status' => 'cancelled']);
            $seat->update(['is_active' => false]);
        });

        return response()->noContent();
    }

    public function updateRates(Request $request)
    {
        $this->adminOnly($request);
        $d = $request->validate([
            'rates' => 'required|array',
            'rates.*.packages' => 'required|array|min:1',
            'rates.*.packages.*' => 'required|integer|min:0',
            'rates.*.proRataPerHour' => 'required|integer|min:0',
            'rates.*.overtimePerHour' => 'required|integer|min:0',
        ]);

        DB::transaction(function () use ($d) {
            foreach ($d['rates'] as $type => $rate) {
                $plan = RatePlan::where('type', $type)->first();
                abort_unless($plan, 422, "There is no rate plan for {$type}");
                $plan->forceFill([
                    'packages' => $rate['packages'],
                    'pro_rata_per_hour' => $rate['proRataPerHour'],
                    'overtime_per_hour' => $rate['overtimePerHour'],
                ])->save();
            }
        });

        return RatePlan::all();
    }
}
