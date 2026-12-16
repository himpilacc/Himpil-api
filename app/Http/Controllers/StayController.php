<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\PaymentQr;
use App\Models\RatePlan;
use App\Models\Reservation;
use App\Models\Seat;
use App\Models\Stay;
use App\Services\BillingService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StayController extends Controller
{
    // 1. Start a session (time-in is the server clock, never the browser's)
    public function store(Request $request)
    {
        $d = $request->validate([
            'seat_id' => 'required|exists:seats,id',
            'customer_name' => 'required|string|max:100',
            'package_hours' => 'required|integer',
        ]);

        $seat = Seat::findOrFail($d['seat_id']);
        $plan = RatePlan::where('type', $seat->type)->firstOrFail();
        abort_unless(isset($plan->packages[$d['package_hours']]), 422, 'Package not available for this seat');

        try {
            $stay = Stay::create([
                'seat_id' => $seat->id,
                'customer_name' => $d['customer_name'],
                'package_hours' => $d['package_hours'],
                'started_at' => now(),
                'started_by' => $request->user()->id,
            ]);
        } catch (QueryException $e) {
            if ($e->getCode() === '23505') { // unique violation: seat already in use
                abort(409, 'This seat already has an open session');
            }
            throw $e;
        }

        // Starting a session uses up this seat's reservation
        Reservation::where('seat_id', $seat->id)->where('status', 'active')->update(['status' => 'used']);

        return response()->json($stay->load('seat'), 201);
    }

    // 2. End the session: time-out + bill calculated on the server
    public function end(Stay $stay, BillingService $billing)
    {
        abort_unless($stay->status === 'active', 409, 'Session is not active');

        $endedAt = now();
        $seconds = max(0, $endedAt->getTimestamp() - $stay->started_at->getTimestamp());
        $plan = RatePlan::where('type', $stay->seat->type)->firstOrFail();
        $bill = $billing->calculate($seconds, $stay->package_hours, $plan->rates());

        $stay->update([
            'ended_at' => $endedAt,
            'status' => 'ended',
            'package_centavos' => $bill['package_centavos'],
            'overtime_seconds' => $bill['overtime_seconds'],
            'overtime_centavos' => $bill['overtime_centavos'],
            'total_centavos' => $bill['total_centavos'],
        ]);

        return $stay->fresh()->load('seat');
    }

    // 3. Record payment (cash or GCash) and create the receipt number
    public function pay(Stay $stay, Request $request)
    {
        abort_unless($stay->status === 'ended', 409, 'End the session before recording payment');

        $d = $request->validate([
            'method' => 'required|in:cash,gcash',
            'cash_received' => 'required_if:method,cash|nullable|numeric|min:0',
            'gcash_ref' => 'required_if:method,gcash|nullable|string|max:60',
            'qr_id' => 'nullable|integer|exists:payment_qrs,id',
        ]);

        $total = $stay->total_centavos;
        $cash = $change = null;
        if ($d['method'] === 'cash') {
            $cash = (int) round($d['cash_received'] * 100);
            abort_if($cash < $total, 422, 'Cash received is less than the total');
            $change = $cash - $total;
        }

        // For GCash, remember which QR the customer paid to (the one shown, else the one in use)
        $qrId = null;
        if ($d['method'] === 'gcash') {
            $qrId = $d['qr_id'] ?? PaymentQr::where('is_active', true)->value('id');
        }

        $payment = DB::transaction(function () use ($stay, $d, $total, $cash, $change, $qrId, $request) {
            $p = Payment::create([
                'stay_id' => $stay->id,
                'method' => $d['method'],
                'amount_centavos' => $total,
                'cash_received_centavos' => $cash,
                'change_centavos' => $change,
                'gcash_ref' => $d['gcash_ref'] ?? null,
                'payment_qr_id' => $qrId,
                'receipt_no' => 'HMP-'.now()->format('Ymd').'-'.str_pad((string) $stay->id, 5, '0', STR_PAD_LEFT),
                'recorded_by' => $request->user()->id,
            ]);
            $stay->update(['status' => 'paid']);

            return $p;
        });

        return response()->json(['payment' => $payment, 'stay' => $stay->fresh()->load('seat')], 201);
    }

    // Cancel: admin only, a reason is required, and it goes to the audit log
    public function cancel(Stay $stay, Request $request)
    {
        abort_unless($request->user()->role === 'admin', 403, 'Admin only');
        abort_if(in_array($stay->status, ['paid', 'cancelled']), 409, 'This session can no longer be cancelled');
        $d = $request->validate(['reason' => 'required|string|max:500']);

        DB::transaction(function () use ($stay, $d, $request) {
            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => 'stay.cancelled',
                'entity_type' => 'stay',
                'entity_id' => $stay->id,
                'reason' => $d['reason'],
                'meta' => ['previous_status' => $stay->status, 'total_centavos' => $stay->total_centavos],
            ]);
            $stay->update(['status' => 'cancelled']);
        });

        return $stay->fresh();
    }
}
