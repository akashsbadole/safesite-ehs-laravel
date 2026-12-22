<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EhsAlert extends Notification
{
    public function __construct(public string $title, public string $body, public string $url = '/', public string $key = '')
    {
    }

    public function via(object $notifiable): array
    {
        $channels = ['database'];
        $mailEnabled = \App\Models\Setting::get('notification_mail', '1') !== '0';
        $driver = config('mail.default', config('mail.mailer', 'log'));
        // Send mail when enabled and a real mailer is configured (or explicitly allowed for log in local)
        if ($mailEnabled && $notifiable->email && $driver !== 'array') {
            $channels[] = 'mail';
        }
        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject('[EHS] '.$this->title)->line($this->body)->action('Open in SafeSite EHS', url($this->url));
    }

    public function toArray(object $notifiable): array
    {
        return ['title' => $this->title, 'body' => $this->body, 'url' => $this->url, 'key' => $this->key];
    }
}
