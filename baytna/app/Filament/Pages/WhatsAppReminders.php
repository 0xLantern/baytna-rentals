<?php

namespace App\Filament\Pages;

use App\Filament\Support\CurrentAccount;
use App\Reminders\WhatsAppReminders as Reminders;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

/** Landlord's list of WhatsApp reminders to send today. Each opens WhatsApp with the message written. */
class WhatsAppReminders extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'whatsapp-reminders';

    protected string $view = 'filament.pages.whatsapp-reminders';

    public static function getNavigationGroup(): ?string
    {
        return __('Operations');
    }

    public static function getNavigationLabel(): string
    {
        return __('WhatsApp reminders');
    }

    public function getTitle(): string
    {
        return __('WhatsApp reminders');
    }

    public static function getNavigationBadge(): ?string
    {
        $n = Reminders::due(CurrentAccount::get())->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }

    public function getRemindersProperty(): Collection
    {
        return Reminders::due(CurrentAccount::get());
    }

    public function markSent(string $key): void
    {
        if (! CurrentAccount::get()->canWrite()) {
            return; // read-only plan: the link still opens, the reminder just stays listed
        }
        Reminders::log(CurrentAccount::get(), $key, 'sent', auth()->id());
    }

    public function skip(string $key): void
    {
        if (! CurrentAccount::get()->canWrite()) {
            return;
        }
        Reminders::log(CurrentAccount::get(), $key, 'skipped', auth()->id());
    }
}
