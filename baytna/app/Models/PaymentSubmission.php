<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/** Proof of payment sent by a tenant. Changes nothing on the cheque schedule until the landlord approves it. */
class PaymentSubmission extends Model
{
    use BelongsToAccount;

    public const STATUSES = ['pending' => 'Waiting for review', 'approved' => 'Approved', 'rejected' => 'Rejected'];

    public const METHODS = ['transfer' => 'Bank transfer', 'cheque' => 'New cheque', 'cash' => 'Cash', 'card' => 'Card'];

    protected $guarded = [];

    protected $casts = ['paid_on' => 'date', 'reviewed_at' => 'datetime', 'amount' => 'decimal:2'];

    public function rentPayment(): BelongsTo { return $this->belongsTo(RentPayment::class); }
    public function tenant(): BelongsTo { return $this->belongsTo(Tenant::class); }
    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }

    /** Approving clears the instalment. A bounced cheque is first replaced so its history stays visible. */
    public function approve(User $by): void
    {
        DB::transaction(function () use ($by) {
            $payment = $this->rentPayment;

            if ($payment->status === 'bounced') {
                $payment = $payment->replaceWith(['method' => $this->method, 'due_date' => $payment->due_date]);
                $this->update(['rent_payment_id' => $payment->id]);
            }

            $payment->update(['method' => $this->method, 'cheque_number' => $this->reference ?: $payment->cheque_number]);
            $payment->markCleared($this->paid_on->toDateString());

            $this->update(['status' => 'approved', 'reviewed_by' => $by->id, 'reviewed_at' => now()]);
        });
    }

    public function reject(User $by, string $note): void
    {
        $this->update(['status' => 'rejected', 'review_note' => $note, 'reviewed_by' => $by->id, 'reviewed_at' => now()]);
    }
}
