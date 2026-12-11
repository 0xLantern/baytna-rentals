<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class Lease extends Model
{
    use BelongsToAccount;

    public const STATUSES = ['draft' => 'Draft', 'active' => 'Active', 'ended' => 'Ended'];

    public const VAT_RATE = 0.05;

    protected $guarded = [];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'ended_on' => 'date',
        'annual_rent' => 'decimal:2',
        'security_deposit' => 'decimal:2',
        'vat_applicable' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (Lease $lease) {
            if (blank($lease->number)) {
                $year = Carbon::parse($lease->start_date)->year;
                $count = static::where('account_id', $lease->account_id)->count() + 1;
                $lease->number = sprintf('LSE-%d-%04d', $year, $count);
            }
        });

        // Activating a lease (on create or later) builds its cheque schedule once.
        static::saved(function (Lease $lease) {
            if ($lease->status === 'active' && ! $lease->payments()->exists()) {
                $lease->generateSchedule();
            }
        });
    }

    public function unit(): BelongsTo { return $this->belongsTo(Unit::class); }
    public function tenant(): BelongsTo { return $this->belongsTo(Tenant::class); }
    public function payments(): HasMany { return $this->hasMany(RentPayment::class)->orderBy('sequence'); }

    /** Split annual rent into N equal instalments spaced 12/N months apart; the rounding remainder goes on the first. */
    public function generateSchedule(): void
    {
        $n = max(1, (int) $this->cheque_count);
        $totalFils = (int) round($this->annual_rent * 100);
        $each = intdiv($totalFils, $n);
        $remainder = $totalFils - $each * $n;

        DB::transaction(function () use ($n, $each, $remainder) {
            for ($i = 0; $i < $n; $i++) {
                $amount = ($each + ($i === 0 ? $remainder : 0)) / 100;
                $this->payments()->create([
                    'account_id' => $this->account_id,
                    'sequence' => $i + 1,
                    'due_date' => $this->start_date->copy()->addMonthsNoOverflow(intdiv(12 * $i, $n)),
                    'amount' => $amount,
                    'vat_amount' => $this->vat_applicable ? round($amount * self::VAT_RATE, 2) : 0,
                    'method' => 'cheque',
                    'status' => 'pending',
                ]);
            }
        });
    }

    /** End the tenancy: stop it, and cancel instalments that fall after the move-out date. */
    public function end(Carbon|string $on, string $reason): void
    {
        $on = Carbon::parse($on);

        DB::transaction(function () use ($on, $reason) {
            $this->update(['status' => 'ended', 'ended_on' => $on, 'end_reason' => $reason]);
            $this->payments()->where('status', 'pending')->where('due_date', '>', $on)->update(['status' => 'cancelled']);
        });
    }
}
