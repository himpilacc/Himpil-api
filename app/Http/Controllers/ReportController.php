<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    private const SHOP_TZ = 'Asia/Manila';

    // Today's totals for the floor screen (staff and admin)
    public function today()
    {
        return $this->totals(now(self::SHOP_TZ)->toDateString());
    }

    // Daily sales for any date (admin only)
    public function daily(Request $request)
    {
        abort_unless($request->user()->role === 'admin', 403, 'Admin only');
        $d = $request->validate(['date' => 'nullable|date_format:Y-m-d']);

        return $this->totals($d['date'] ?? now(self::SHOP_TZ)->toDateString());
    }

    // A "day" is midnight to midnight in the shop's time, whatever the server uses
    private function totals(string $date): array
    {
        $start = now(self::SHOP_TZ)->parse($date, self::SHOP_TZ)->startOfDay();
        $from = $start->copy()->setTimezone(config('app.timezone'));
        $to = $start->copy()->addDay()->setTimezone(config('app.timezone'));

        $rows = Payment::with('approvedChange')->where('created_at', '>=', $from)->where('created_at', '<', $to)->get()
            ->reject(fn (Payment $p) => $p->isVoided());
        $sum = fn ($list) => (int) $list->sum(fn (Payment $p) => $p->effectiveCentavos());

        return [
            'date' => $date,
            'sessions' => $rows->count(),
            'total_centavos' => $sum($rows),
            'cash_centavos' => $sum($rows->where('method', 'cash')),
            'gcash_centavos' => $sum($rows->where('method', 'gcash')),
        ];
    }
}
