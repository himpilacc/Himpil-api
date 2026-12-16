<?php

namespace App\Http\Controllers;

use App\Models\ChangeRequest;
use App\Models\Payment;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ChangeRequestController extends Controller
{
    // Admin sees every request, staff see only their own
    public function index(Request $request)
    {
        $user = $request->user();

        return ChangeRequest::with(['payment.stay', 'requester', 'decider'])
            ->when($user->role !== 'admin', fn ($q) => $q->where('requested_by', $user->id))
            ->orderBy('id')
            ->get()
            ->map(fn (ChangeRequest $r) => [
                'id' => $r->id,
                'saleId' => $r->payment->receipt_no,
                'customer' => $r->payment->stay->customer_name,
                'type' => $r->type,
                'currentTotal' => (int) $r->current_total_centavos,
                'newTotal' => (int) $r->new_total_centavos,
                'reason' => $r->reason,
                'status' => $r->status,
                'requestedBy' => $r->requester->name,
                'requestedAt' => $r->created_at->getTimestamp() * 1000,
                'decidedBy' => $r->decider?->name,
                'decidedAt' => $r->decided_at ? $r->decided_at->getTimestamp() * 1000 : null,
                'note' => $r->note,
            ]);
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'sale_id' => 'required|string',
            'type' => 'required|in:void,price',
            'new_total_centavos' => 'required_if:type,price|nullable|integer|min:0',
            'reason' => 'required|string|max:500',
        ]);

        $payment = Payment::with('approvedChange')->where('receipt_no', $d['sale_id'])->firstOrFail();
        abort_if($payment->isVoided(), 409, 'This sale is already voided');

        $user = $request->user();
        $isAdmin = $user->role === 'admin';

        try {
            $r = ChangeRequest::create([
                'payment_id' => $payment->id,
                'type' => $d['type'],
                'current_total_centavos' => $payment->effectiveCentavos(),
                'new_total_centavos' => $d['type'] === 'price' ? $d['new_total_centavos'] : 0,
                'reason' => $d['reason'],
                'requested_by' => $user->id,
                // An admin's own change applies right away
                'status' => $isAdmin ? 'approved' : 'pending',
                'decided_by' => $isAdmin ? $user->id : null,
                'decided_at' => $isAdmin ? now() : null,
                'note' => $isAdmin ? 'Made by admin directly' : null,
            ]);
        } catch (QueryException $e) {
            if ($e->getCode() === '23505') {
                abort(409, 'This sale already has a pending request');
            }
            throw $e;
        }

        // An admin change must not jump ahead of a waiting request
        if ($isAdmin) {
            ChangeRequest::where('payment_id', $payment->id)->where('status', 'pending')->update([
                'status' => 'rejected',
                'decided_by' => $user->id,
                'decided_at' => now(),
                'note' => 'Replaced by an admin change',
            ]);
        }

        return response()->json(['id' => $r->id, 'status' => $r->status], 201);
    }

    public function decide(ChangeRequest $changeRequest, Request $request)
    {
        abort_unless($request->user()->role === 'admin', 403, 'Admin only');
        $d = $request->validate(['approve' => 'required|boolean', 'note' => 'nullable|string|max:500']);

        DB::transaction(function () use ($changeRequest, $d, $request) {
            $r = ChangeRequest::lockForUpdate()->findOrFail($changeRequest->id);
            abort_unless($r->status === 'pending', 409, 'This request was already decided');
            $r->update([
                'status' => $d['approve'] ? 'approved' : 'rejected',
                'decided_by' => $request->user()->id,
                'decided_at' => now(),
                'note' => $d['note'] ?? null,
            ]);
        });

        return response()->noContent();
    }
}
