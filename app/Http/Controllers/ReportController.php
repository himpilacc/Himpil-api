<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    // Daily sales with separate cash and GCash totals (admin only)
    // Set APP_TIMEZONE=Asia/Manila so "today" matches the shop's day.
    public function daily(Request $request)
    {
        abort_unless($request->user()->role === 'admin', 403, 'Admin only');
        $date = $request->query('date', today()->toDateString());

        $rows = Payment::whereDate('created_at', $date)->get();

        return [
            'date' => $date,
            'sessions' => $rows->count(),
            'total_centavos' => (int) $rows->sum('amount_centavos'),
            'cash_centavos' => (int) $rows->where('method', 'cash')->sum('amount_centavos'),
            'gcash_centavos' => (int) $rows->where('method', 'gcash')->sum('amount_centavos'),
        ];
    }
}