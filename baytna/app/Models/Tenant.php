<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

/** A renter. Also the tenant-portal login (guard "tenant") once invited. */
class Tenant extends Authenticatable
{
    use BelongsToAccount, Notifiable;

    public const INVITE_DAYS = 7;

    protected $guarded = [];

    protected $hidden = ['password', 'remember_token', 'invite_token'];

    protected $casts = [
        'emirates_id_expiry' => 'date',
        'invite_expires_at' => 'datetime',
        'portal_activated_at' => 'datetime',
        'password' => 'hashed',
    ];

    public function leases(): HasMany { return $this->hasMany(Lease::class); }
    public function paymentSubmissions(): HasMany { return $this->hasMany(PaymentSubmission::class); }
    public function maintenanceRequests(): HasMany { return $this->hasMany(MaintenanceRequest::class); }

    public function rentPayments(): \Illuminate\Database\Eloquent\Relations\HasManyThrough
    {
        return $this->hasManyThrough(RentPayment::class, Lease::class);
    }

    public function hasPortalAccess(): bool
    {
        return $this->portal_activated_at !== null;
    }

    /** Create a one-time invite; returns the plain token (only its hash is stored). */
    public function issueInvite(): string
    {
        $token = Str::random(48);
        $this->forceFill([
            'invite_token' => hash('sha256', $token),
            'invite_expires_at' => now()->addDays(self::INVITE_DAYS),
        ])->save();

        return $token;
    }

    public static function findByInvite(string $token): ?self
    {
        return static::where('invite_token', hash('sha256', $token))
            ->where('invite_expires_at', '>', now())
            ->first();
    }

    /** Portal login is by email, so one email may only have one portal-enabled tenant record. */
    public function emailTakenByAnotherPortalTenant(): bool
    {
        return filled($this->email) && static::where('email', $this->email)
            ->whereKeyNot($this->getKey())
            ->where(fn ($q) => $q->whereNotNull('portal_activated_at')->orWhere('invite_expires_at', '>', now()))
            ->exists();
    }
}
