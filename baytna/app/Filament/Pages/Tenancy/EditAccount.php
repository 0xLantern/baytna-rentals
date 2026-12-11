<?php

namespace App\Filament\Pages\Tenancy;

use App\Models\Account;
use App\Payments\StripeGateway;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Tenancy\EditTenantProfile;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Log;

/** Business settings, including card payments through the landlord's own Stripe account. */
class EditAccount extends EditTenantProfile
{
    public static function getLabel(): string
    {
        return __('Business settings');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('Business'))->columns(2)->schema([
                TextInput::make('name')->label('Business or landlord name')->required()->maxLength(120),
                TextInput::make('phone')->tel(),
                TextInput::make('email')->email(),
                TextInput::make('trn')->label('VAT TRN (optional)')->maxLength(20),
            ]),
            Section::make(__('Card payments'))->columns(2)
                ->description(__('Tenants can pay rent by card in the tenant portal. Money goes straight to your own Stripe account.'))
                ->schema([
                    TextEntry::make('stripe_status')->label('Stripe')
                        ->state(fn (Account $record) => match (true) {
                            blank(config('services.stripe.secret')) => __('Not available: Stripe keys are not set on this server'),
                            $record->stripe_charges_enabled => __('Connected, accepting cards'),
                            filled($record->stripe_account_id) => __('Setup not finished'),
                            default => __('Not connected'),
                        })
                        ->badge()
                        ->color(fn (Account $record) => $record->stripe_charges_enabled ? 'success' : 'warning'),
                    TextInput::make('card_surcharge_percent')->label('Card fee charged to the tenant')
                        ->numeric()->suffix('%')->minValue(0)->maxValue(5)->step(0.01)->required()
                        ->helperText(__('Added on top of the rent and shown to the tenant before they pay. Set 0 to absorb the fee yourself.')),
                ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('connectStripe')
                ->label(fn () => filled($this->tenant->stripe_account_id) ? 'Finish Stripe setup' : 'Connect Stripe')
                ->icon('heroicon-o-credit-card')
                ->visible(fn () => filled(config('services.stripe.secret')) && ! $this->tenant->stripe_charges_enabled)
                ->action(function (StripeGateway $stripe) {
                    /** @var Account $account */
                    $account = $this->tenant;
                    try {
                        if (blank($account->stripe_account_id)) {
                            $account->update(['stripe_account_id' => $stripe->createConnectedAccount($account->email ?: auth()->user()->email, $account->name)]);
                        }
                        $url = $stripe->onboardingUrl(
                            $account->stripe_account_id,
                            route('stripe.connect.refresh', $account),
                            route('stripe.connect.return', $account),
                        );
                    } catch (\Throwable $e) {
                        Log::warning('Stripe connect failed', ['account' => $account->id, 'error' => $e->getMessage()]);
                        Notification::make()->title(__('Stripe could not be reached. Try again in a moment.'))->danger()->send();

                        return;
                    }

                    $this->redirect($url);
                }),
        ];
    }

    public static function profileUrl(Account $account): string
    {
        return static::getUrl(tenant: $account, panel: Filament::getCurrentOrDefaultPanel()->getId());
    }
}
