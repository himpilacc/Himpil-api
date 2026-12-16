<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentQr extends Model
{
    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean'];

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'payment_qr_id');
    }
}
