<?php

namespace App\Reminders;

use App\Models\Account;
use App\Models\Lease;
use App\Models\PaymentSubmission;
use App\Models\ReminderLog;
use App\Models\RentPayment;
use App\Models\Tenant;
use App\Support\Money;
use App\Support\WhatsApp;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Reminders the landlord should send now, each as a ready WhatsApp link written in the tenant's language.
 * A reminder disappears once logged as sent or skipped (one per kind and subject).
 */
class WhatsAppReminders
{
    public const DUE_SOON_DAYS = 3;
    public const LEASE_ENDING_DAYS = 90;   // RERA renewal notice window
    public const PROOF_RESULT_DAYS = 30;   // older review results are not worth a message

    public const KINDS = [
        'bounced' => 'Bounced cheque',
        'due_soon' => 'Payment due soon',
        'proof_rejected' => 'Payment proof rejected',
        'proof_approved' => 'Payment received',
        'lease_ending' => 'Lease ending',
    ];

    /** @return Collection<int, array{key: string, kind: string, tenant: Tenant, subject: Model, date: \Carbon\CarbonInterface, message: string, url: ?string}> */
    public static function due(Account $account): Collection
    {
        $active = $account->leases()->where('status', 'active')->pluck('id');
        $items = collect();

        $payments = RentPayment::whereIn('lease_id', $active)->with('lease.tenant', 'lease.account')
            ->where(fn ($q) => $q->where('status', 'bounced')
                ->orWhere(fn ($q) => $q->where('status', 'pending')->whereBetween('due_date', [today(), today()->addDays(self::DUE_SOON_DAYS)])))
            ->whereDoesntHave('submissions', fn ($q) => $q->where('status', 'pending')) // tenant already sent proof
            ->get();
        foreach ($payments as $p) {
            $items->push(self::item($p->status === 'bounced' ? 'bounced' : 'due_soon', $p->lease->tenant, $p, $p->due_date));
        }

        $account->paymentSubmissions()->whereIn('status', ['approved', 'rejected'])
            ->where('reviewed_at', '>=', now()->subDays(self::PROOF_RESULT_DAYS))
            ->with('tenant', 'rentPayment', 'account')->get()
            ->each(fn (PaymentSubmission $s) => $items->push(self::item('proof_'.$s->status, $s->tenant, $s, $s->reviewed_at)));

        $account->leases()->where('status', 'active')
            ->whereBetween('end_date', [today(), today()->addDays(self::LEASE_ENDING_DAYS)])
            ->with('tenant', 'unit.property', 'unit.parent', 'account')->get()
            ->each(fn (Lease $l) => $items->push(self::item('lease_ending', $l->tenant, $l, $l->end_date)));

        $done = ReminderLog::where('account_id', $account->id)->get()
            ->map(fn ($r) => self::key($r->kind, $r->subject_type, $r->subject_id))->flip();

        $order = array_flip(array_keys(self::KINDS));

        return $items->reject(fn ($i) => $done->has($i['key']))
            ->sortBy([fn ($a, $b) => $order[$a['kind']] <=> $order[$b['kind']], fn ($a, $b) => $a['date'] <=> $b['date']])
            ->values();
    }

    public static function log(Account $account, string $key, string $outcome, ?int $userId): void
    {
        $item = self::due($account)->firstWhere('key', $key);
        abort_unless($item, 404); // stale or another account's reminder

        ReminderLog::firstOrCreate(
            ['kind' => $item['kind'], 'subject_type' => $item['subject']->getMorphClass(), 'subject_id' => $item['subject']->getKey()],
            ['account_id' => $account->id, 'tenant_id' => $item['tenant']->id, 'outcome' => $outcome, 'user_id' => $userId],
        );
    }

    private static function key(string $kind, string $type, int|string $id): string
    {
        return $kind.':'.class_basename($type).':'.$id;
    }

    private static function item(string $kind, Tenant $tenant, Model $subject, $date): array
    {
        $message = self::message($kind, $tenant, $subject);

        return [
            'key' => self::key($kind, $subject->getMorphClass(), $subject->getKey()),
            'kind' => $kind,
            'tenant' => $tenant,
            'subject' => $subject,
            'date' => $date,
            'message' => $message,
            'url' => WhatsApp::link($tenant->phone, $message),
        ];
    }

    /** The message in the tenant's own language (their portal choice, else English). */
    public static function message(string $kind, Tenant $tenant, Model $subject): string
    {
        $lang = $tenant->locale ?: 'en';
        $t = fn (string $text, array $r = []) => __($text, $r, $lang);
        $date = fn ($d) => $d->copy()->locale($lang)->translatedFormat('j M Y');
        $name = (string) str($tenant->name)->before(' ');
        $portal = route('portal.login');
        $account = $subject instanceof Lease ? $subject->account : ($subject->account ?? $tenant->account);

        $body = match ($kind) {
            'due_soon' => $subject->method === 'cheque'
                ? $t('Your rent cheque :cheque for :amount will be deposited on :date. Please make sure the funds are in the account.', [
                    'cheque' => $subject->cheque_number ?: '#'.$subject->sequence, 'amount' => Money::format($subject->total, $lang), 'date' => $date($subject->due_date)])
                : $t('Your rent payment of :amount is due on :date. After paying, please send the proof in your tenant portal: :url', [
                    'amount' => Money::format($subject->total, $lang), 'date' => $date($subject->due_date), 'url' => $portal]),
            'bounced' => $t('Your cheque :cheque for :amount was returned by the bank. Please pay by transfer or give a new cheque, then send the proof in your tenant portal: :url', [
                'cheque' => $subject->cheque_number ?: '#'.$subject->sequence, 'amount' => Money::format($subject->total, $lang), 'url' => $portal]),
            'proof_approved' => $t('We have received your payment of :amount. Thank you. Your receipt is in your tenant portal: :url', [
                'amount' => Money::format($subject->amount, $lang), 'url' => $portal]),
            'proof_rejected' => $t('We could not accept your payment proof for :amount: :reason. Please send it again in your tenant portal: :url', [
                'amount' => Money::format($subject->amount, $lang), 'reason' => $subject->review_note, 'url' => $portal]),
            'lease_ending' => $t('Your lease for :unit ends on :date. Please let us know if you would like to renew.', [
                'unit' => $subject->unit->path(' · '), 'date' => $date($subject->end_date)]),
        };

        return $t('Hello :name,', ['name' => $name])."\n\n".$body."\n\n".$account->name;
    }
}
