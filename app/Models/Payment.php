<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    protected $fillable = ['booking_id', 'customer_id', 'amount', 'method', 'status', 'paid_at'];

    protected $casts = [
        'booking_id'  => 'integer',
        'customer_id' => 'integer',
        'amount'      => 'decimal:2',
        'paid_at'     => 'datetime',
    ];

    public function transactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }
}
