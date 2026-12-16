<?php

namespace App\Http\Controllers;

use App\Models\Payment;

class SaleController extends Controller
{
    // Sales of the last 90 days, in the shape the dashboard uses
    public function index()
    {
        return Payment::with(['stay.seat', 'recorder', 'approvedChange', 'qr:id,label'])
            ->where('created_at', '>=', now()->subDays(90))
            ->orderBy('id')
            ->get()
            ->map(function (Payment $p) {
                $st = $p->stay;

                return [
                    'id' => $p->receipt_no,
                    'seat' => $st->seat->name,
                    'customer' => $st->customer_name,
                    'packageHours' => $st->package_hours,
                    'timeIn' => $st->started_at->getTimestamp() * 1000,
                    'timeOut' => $st->ended_at->getTimestamp() * 1000,
                    'elapsed' => $st->ended_at->getTimestamp() - $st->started_at->getTimestamp(),
                    'packageCentavos' => (int) $st->package_centavos,
                    'overtimeCentavos' => (int) $st->overtime_centavos,
                    'total' => $p->effectiveCentavos(),
                    'voided' => $p->isVoided(),
                    'method' => $p->method,
                    'ref' => $p->gcash_ref,
                    'qrId' => $p->payment_qr_id,
                    'qrLabel' => $p->qr?->label,
                    'cash' => $p->cash_received_centavos,
                    'change' => $p->change_centavos ?? 0,
                    'staff' => $p->recorder?->name,
                ];
            });
    }
}
