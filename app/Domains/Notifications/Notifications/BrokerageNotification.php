<?php

namespace App\Domains\Notifications\Notifications;

use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

abstract class BrokerageNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /**
     * @param  array<string, mixed>  $meta
     * @return array<string, mixed>
     */
    protected function buildFilamentDatabaseMessage(
        string $title,
        string $body,
        string $status = 'info',
        ?string $icon = null,
        array $meta = [],
    ): array {
        $notification = FilamentNotification::make()
            ->title($title)
            ->body($body)
            ->status($status);

        if ($icon !== null) {
            $notification->icon($icon);
        }

        $payload = $notification->getDatabaseMessage();
        $payload['meta'] = $meta;

        return $payload;
    }

    protected function buildMailMessage(string $subject, string $title, string $body): MailMessage
    {
        return (new MailMessage)
            ->subject($subject)
            ->greeting(__('notifications.mail.greeting'))
            ->line($title)
            ->line($body)
            ->salutation(__('notifications.mail.salutation'));
    }
}
