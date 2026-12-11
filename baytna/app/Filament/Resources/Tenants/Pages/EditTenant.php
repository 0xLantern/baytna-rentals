<?php

namespace App\Filament\Resources\Tenants\Pages;

use App\Filament\Resources\Tenants\TenantResource;
use App\Models\Tenant;
use App\Notifications\TenantPortalInvite;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Log;

class EditTenant extends EditRecord
{
    protected static string $resource = TenantResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('invite')
                ->label(fn (Tenant $record) => $record->hasPortalAccess() ? 'Send new portal link' : 'Invite to tenant portal')
                ->icon('heroicon-o-envelope')
                ->color('primary')
                ->requiresConfirmation()
                ->modalDescription(fn (Tenant $record) => __('We email :email a link to set a password. You also get the link to share by WhatsApp.', ['email' => $record->email ?: '—']))
                ->action(function (Tenant $record) {
                    if (blank($record->email)) {
                        Notification::make()->title(__('Add the tenant\'s email first'))->danger()->send();

                        return;
                    }
                    if ($record->emailTakenByAnotherPortalTenant()) {
                        Notification::make()->title(__('This email already has a tenant portal login'))
                            ->body(__('Each portal login needs its own email.'))->danger()->send();

                        return;
                    }

                    $url = route('portal.invite', $record->issueInvite());

                    try {
                        $record->notify(new TenantPortalInvite($url, $record->account->name));
                        $sent = true;
                    } catch (\Throwable $e) {
                        Log::warning('Portal invite email failed', ['tenant' => $record->id, 'error' => $e->getMessage()]);
                        $sent = false;
                    }

                    Notification::make()
                        ->title($sent ? __('Invite sent to :email', ['email' => $record->email]) : __('Email could not be sent'))
                        ->body(__('Share this link if needed (valid :days days): :url', ['days' => Tenant::INVITE_DAYS, 'url' => $url]))
                        ->color($sent ? 'success' : 'warning')
                        ->persistent()
                        ->send();
                }),
            DeleteAction::make(),
        ];
    }
}
