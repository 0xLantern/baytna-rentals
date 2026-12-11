<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TenantPortalInvite extends Notification
{
    public function __construct(public string $url, public string $landlord) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__(':landlord invited you to your tenant portal', ['landlord' => $this->landlord]))
            ->greeting(__('Hello :name', ['name' => $notifiable->name]))
            ->line(__('See your cheques, send payment proof and report repairs from your phone.'))
            ->action(__('Set your password'), $this->url)
            ->line(__('This link works for :days days.', ['days' => \App\Models\Tenant::INVITE_DAYS]));
    }
}
