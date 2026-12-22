<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\EhsAlert;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class Notifier
{
    /** Send once per $key (idempotent) to one or many users. */
    public static function send(User|Collection|null $users, string $title, string $body, string $url = '/', ?string $key = null): int
    {
        if (! $users) {
            return 0;
        }
        $n = 0;
        foreach ($users instanceof User ? [$users] : $users as $u) {
            if (! $u->is_active) {
                continue;
            }
            if ($key && DB::table('notifications')->where('notifiable_id', $u->id)->where('notifiable_type', User::class)->where('data', 'like', '%"key":"'.$key.'"%')->exists()) {
                continue;
            }
            try {
                $u->notify(new EhsAlert($title, $body, $url, $key ?? ''));
                $n++;
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $n;
    }

    public static function managers(): Collection
    {
        return User::withoutGlobalScopes()->where('is_active', true)->whereIn('role', ['admin', 'manager'])->get();
    }
}
