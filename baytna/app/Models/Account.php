<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A landlord or management company. Every record belongs to one account (Filament tenant). */
class Account extends Model
{
    protected $guarded = [];

    protected $casts = ['stripe_charges_enabled' => 'boolean', 'card_surcharge_percent' => 'decimal:2', 'trial_ends_at' => 'datetime'];

    protected static function booted(): void
    {
        static::creating(fn (Account $a) => $a->trial_ends_at ??= now()->addDays(config('plans.trial_days')));
    }

    public function onTrial(): bool
    {
        return ! $this->subscribed() && $this->trial_ends_at?->isFuture();
    }

    public function subscribed(): bool
    {
        return in_array($this->subscription_status, ['active', 'trialing'], true);
    }

    /** False = read-only: trial over or subscription unpaid. Records stay; nothing can be added or changed. */
    public function canWrite(): bool
    {
        return $this->subscribed() || $this->onTrial();
    }

    /** Max units, rooms, partitions and beds together; null = unlimited (trial has no limit). */
    public function unitLimit(): ?int
    {
        return $this->subscribed() ? config("plans.plans.{$this->plan}.unit_limit") : null;
    }

    public function acceptsCards(): bool
    {
        return $this->stripe_charges_enabled && filled($this->stripe_account_id) && filled(config('services.stripe.secret'));
    }

    /** Card fee the tenant pays on top of an instalment, rounded to fils. */
    public function cardSurcharge(float $amount): float
    {
        return round($amount * (float) $this->card_surcharge_percent / 100, 2);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    public function owners(): HasMany { return $this->hasMany(Owner::class); }
    public function properties(): HasMany { return $this->hasMany(Property::class); }
    public function units(): HasMany { return $this->hasMany(Unit::class); }
    public function tenants(): HasMany { return $this->hasMany(Tenant::class); }
    public function leases(): HasMany { return $this->hasMany(Lease::class); }
    public function rentPayments(): HasMany { return $this->hasMany(RentPayment::class); }
    public function expenses(): HasMany { return $this->hasMany(Expense::class); }
    public function maintenanceRequests(): HasMany { return $this->hasMany(MaintenanceRequest::class); }
    public function paymentSubmissions(): HasMany { return $this->hasMany(PaymentSubmission::class); }
    public function cardPayments(): HasMany { return $this->hasMany(CardPayment::class); }
}
