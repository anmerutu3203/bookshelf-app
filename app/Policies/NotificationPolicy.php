<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;

class NotificationPolicy
{
    /**
     * 通知を既読にできるのは宛先のユーザーのみ。
     */
    public function update(User $user, DatabaseNotification $notification): bool
    {
        return $notification->notifiable()->is($user);
    }
}
