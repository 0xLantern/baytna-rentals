<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A Stripe Checkout attempt for one rent instalment. */
class CardPayment extends Model
{
    use BelongsToAccount;

    protected $guarded = [];

    protected $casts = ['amount' => 'decimal:2', 'surcharge' => 'decimal:2', 'paid_at' => 'datetime'];

    public function rentPayment(): BelongsTo { return $this->belongsTo(RentPayment::class); }
    public function tenant(): BelongsTo { return $this->belongsTo(Tenant::class); }

    public function getTotalFilsAttribute(): int
    {
        return (int) round(((float) $this->amount + (float) $this->surcharge) * 100);
    }
}
