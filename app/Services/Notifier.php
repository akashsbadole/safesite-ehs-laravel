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
        $sentPayload = false;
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
                $sentPayload = true;
            } catch (\Throwable $e) {
                report($e);
            }
        }

        if ($sentPayload) {
            self::webhook($title, $body, $url, $key);
        }

        return $n;
    }

    /** Optional webhook for SMS/Teams/Slack-style delivery (configured in Settings). */
    public static function webhook(string $title, string $body, string $url = '/', ?string $key = null): void
    {
        $endpoint = (string) (\App\Models\Setting::get('notification_webhook_url', '') ?? '');
        if ($endpoint === '') {
            return;
        }
        try {
            $token = (string) (\App\Models\Setting::get('notification_webhook_token', '', true) ?? '');
            $payload = [
                'title' => $title,
                'body' => $body,
                'url' => url($url),
                'key' => $key,
                'app' => config('app.name', 'SafeSite EHS'),
                'sent_at' => now()->toIso8601String(),
            ];
            $req = \Illuminate\Support\Facades\Http::timeout(5)->acceptJson();
            if ($token !== '') {
                $req = $req->withToken($token);
            }
            $req->post($endpoint, $payload);
        } catch (\Throwable $e) {
            report($e); // never break the main workflow on notification delivery failure
        }
    }

    public static function managers(): Collection
    {
        return User::withoutGlobalScopes()->where('is_active', true)->whereIn('role', ['admin', 'manager'])->get();
    }
}
