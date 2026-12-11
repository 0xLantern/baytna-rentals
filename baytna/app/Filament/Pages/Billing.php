<?php

namespace App\Filament\Pages;

use App\Filament\Support\CurrentAccount;
use App\Payments\Subscriptions;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Log;

/** The landlord's Baytna plan: trial status, subscribe, switch plan, manage card and invoices. */
class Billing extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'billing';

    protected string $view = 'filament.pages.billing';

    /** Which prices the plan cards show: month or year. */
    public string $interval = 'month';

    public function mount(): void
    {
        $this->interval = $this->account->billing_interval ?: 'month';
    }

    public static function getNavigationGroup(): ?string
    {
        return __('Account');
    }

    public static function getNavigationLabel(): string
    {
        return __('Plan and billing');
    }

    public function getTitle(): string
    {
        return __('Plan and billing');
    }

    public function getAccountProperty()
    {
        return CurrentAccount::get();
    }

    public function available(): bool
    {
        return filled(config('services.stripe.secret'));
    }

    public function subscribe(string $plan, Subscriptions $subscriptions): void
    {
        $account = $this->account;
        try {
            $url = $subscriptions->subscribe($account, $plan, $this->interval, auth()->user()->email, route('billing.return', $account), static::getUrl());
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::warning('Subscription failed', ['account' => $account->id, 'error' => $e->getMessage()]);
            Notification::make()->title(__('Stripe could not be reached. Try again in a moment.'))->danger()->send();

            return;
        }

        if ($url) {
            $this->redirect($url);
        } else {
            Notification::make()->title(__('Plan changed'))->success()->send();
        }
    }

    public function manage(Subscriptions $subscriptions): void
    {
        try {
            $this->redirect($subscriptions->portalUrl($this->account, static::getUrl()));
        } catch (\Throwable $e) {
            Log::warning('Billing portal failed', ['account' => $this->account->id, 'error' => $e->getMessage()]);
            Notification::make()->title(__('Stripe could not be reached. Try again in a moment.'))->danger()->send();
        }
    }
}
