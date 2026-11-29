<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\PushNotification;
use Illuminate\Support\Facades\Notification;

/**
 * Helpers to send phone notifications to the right people.
 */
class Push
{
    /** Admins and managers, except the person who made the change. */
    public static function team(PushNotification $notification, ?User $except = null): void
    {
        $users = User::team()->whereHas('pushSubscriptions')
            ->when($except, fn ($q) => $q->whereKeyNot($except->id))
            ->get();

        Notification::send($users, $notification);
    }

    /** The login linked to an employee, if they have one (and it is not the one making the change). */
    public static function employee(int|string|null $employeeId, PushNotification $notification, ?User $except = null): void
    {
        $user = $employeeId ? User::where('employee_id', $employeeId)->whereHas('pushSubscriptions')->first() : null;

        if ($user && $user->id !== $except?->id) {
            $user->notify($notification);
        }
    }
}
