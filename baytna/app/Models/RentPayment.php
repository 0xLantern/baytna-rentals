<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/** One scheduled rent instalment — usually a post-dated cheque. */
class RentPayment extends Model
{
    use BelongsToAccount;

    public const METHODS = ['cheque' => 'Cheque', 'transfer' => 'Bank transfer', 'cash' => 'Cash', 'card' => 'Card'];

    public const STATUSES = [
        'pending' => 'Pending',
        'deposited' => 'Deposited',
        'cleared' => 'Cleared',
        'bounced' => 'Bounced',
        'replaced' => 'Replaced',
        'cancelled' => 'Cancelled',
    ];

    public const STATUS_COLORS = [
        'pending' => 'gray',
        'deposited' => 'info',
        'cleared' => 'success',
        'bounced' => 'danger',
        'replaced' => 'warning',
        'cancelled' => 'gray',
    ];

    protected $guarded = [];

    protected $casts = [
        'due_date' => 'date',
        'paid_on' => 'date',
        'amount' => 'decimal:2',
        'vat_amount' => 'decimal:2',
    ];

    public function lease(): BelongsTo { return $this->belongsTo(Lease::class); }
    public function replacedBy(): BelongsTo { return $this->belongsTo(RentPayment::class, 'replaced_by_id'); }
    public function submissions(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(PaymentSubmission::class); }

    public function getTotalAttribute(): float
    {
        return (float) $this->amount + (float) $this->vat_amount;
    }

    /** Money still expected and late: pending, deposited-but-not-cleared, or bounced, past the due date. */
    public function scopeOverdue(Builder $q): Builder
    {
        return $q->whereIn('status', ['pending', 'deposited', 'bounced'])->whereDate('due_date', '<', today());
    }

    public function markDeposited(): void
    {
        $this->update(['status' => 'deposited']);
    }

    public function markCleared(?string $on = null): void
    {
        $this->update(['status' => 'cleared', 'paid_on' => $on ?? today()]);
    }

    public function markBounced(?string $note = null): void
    {
        $this->update(['status' => 'bounced', 'notes' => trim(($this->notes ? $this->notes."\n" : '').($note ?? ''))]);
    }

    /** Swap this instalment for a new one (new cheque, transfer, cash). The original stays as a record. */
    public function replaceWith(array $data): RentPayment
    {
        return DB::transaction(function () use ($data) {
            $new = $this->replicate(['replaced_by_id', 'paid_on', 'cheque_number', 'bank', 'notes']);
            $new->fill([
                'status' => 'pending',
                'method' => $data['method'] ?? 'cheque',
                'cheque_number' => $data['cheque_number'] ?? null,
                'bank' => $data['bank'] ?? null,
                'due_date' => $data['due_date'] ?? $this->due_date,
                'notes' => __('Replaces cheque :ref', ['ref' => $this->cheque_number ?: '#'.$this->id]),
            ])->save();

            $this->update(['status' => 'replaced', 'replaced_by_id' => $new->id]);

            return $new;
        });
    }
}
