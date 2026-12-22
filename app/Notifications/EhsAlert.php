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
        return $notifiable->email ? ['database', 'mail'] : ['database'];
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
