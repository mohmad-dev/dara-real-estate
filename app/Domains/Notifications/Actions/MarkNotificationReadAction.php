<?php

namespace App\Domains\Notifications\Actions;

use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;

final class MarkNotificationReadAction
{
    public function execute(string $notificationId, User $actor): DatabaseNotification
    {
        /** @var DatabaseNotification $notification */
        $notification = $actor->notifications()->whereKey($notificationId)->firstOrFail();

        if ($notification->read_at === null) {
            $notification->markAsRead();
        }

        return $notification->refresh();
    }
}
