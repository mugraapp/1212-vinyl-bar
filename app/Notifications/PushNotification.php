<?php

namespace App\Notifications;

use App\Models\User;
use App\Notifications\Channels\WebPushChannel;
use Illuminate\Notifications\Notification;

/**
 * A phone notification of one type from User::PUSH_TYPES, so the user's
 * on/off setting for that type is respected. Type "test" always goes out.
 */
class PushNotification extends Notification
{
    public function __construct(
        public string $type,
        public string $title,
        public string $body,
        public string $url = '/admin',
        public ?string $topic = null,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(User $notifiable): array
    {
        return $this->type === 'test' || $notifiable->wantsPush($this->type) ? [WebPushChannel::class] : [];
    }

    /**
     * @return array{title: string, body: string, url: string, tag: string|null}
     */
    public function toWebPush(User $notifiable): array
    {
        return ['title' => $this->title, 'body' => $this->body, 'url' => $this->url, 'tag' => $this->topic];
    }

    /** Same topic replaces an older, unseen notification on the phone. */
    public function topic(): ?string
    {
        return $this->topic;
    }
}
