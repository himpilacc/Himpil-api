<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Payment extends Model
{
    protected $guarded = [];

    public function stay(): BelongsTo
    {
        return $this->belongsTo(Stay::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    // The GCash QR that was shown to the customer for this payment
    public function qr(): BelongsTo
    {
        return $this->belongsTo(PaymentQr::class, 'payment_qr_id');
    }

    // The latest approved correction, if any
    public function approvedChange(): HasOne
    {
        return $this->hasOne(ChangeRequest::class)->ofMany(['id' => 'max'], fn ($q) => $q->where('status', 'approved'));
    }

    public function isVoided(): bool
    {
        return $this->approvedChange?->type === 'void';
    }

    // What the sale counts as after corrections. The original amount is never overwritten.
    public function effectiveCentavos(): int
    {
        $c = $this->approvedChange;
        if (! $c) {
            return (int) $this->amount_centavos;
        }

        return $c->type === 'void' ? 0 : (int) $c->new_total_centavos;
    }
}
