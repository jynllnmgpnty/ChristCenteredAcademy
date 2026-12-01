<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashierClosingDenomination extends Model
{
    protected $fillable = [
        'cashier_closing_id',
        'denomination',
        'quantity',
        'subtotal',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'subtotal' => 'decimal:2',
    ];

    public function cashierClosing(): BelongsTo
    {
        return $this->belongsTo(CashierClosing::class);
    }
}

