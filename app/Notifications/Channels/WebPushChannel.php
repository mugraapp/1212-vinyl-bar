<?php

namespace App\Notifications\Channels;

use App\Models\PushSubscription;
use App\Notifications\PushNotification;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Throwable;

/**
 * Sends a notification to every phone or browser the user subscribed.
 * Subscriptions the push service reports as gone are deleted. A failure
 * is logged and never breaks the request that caused the notification.
 */
class WebPushChannel
{
    public function __construct(private ?WebPush $webPush) {}

    public function send(object $notifiable, PushNotification $notification): void
    {
        if (! $this->webPush) {
            return;
        }

        $subscriptions = $notifiable->pushSubscriptions()->get();
        if ($subscriptions->isEmpty()) {
            return;
        }

        $payload = json_encode($notification->toWebPush($notifiable), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        try {
            foreach ($subscriptions as $subscription) {
                $this->webPush->queueNotification(Subscription::create([
                    'endpoint' => $subscription->endpoint,
                    'publicKey' => $subscription->public_key,
                    'authToken' => $subscription->auth_token,
                    'contentEncoding' => $subscription->content_encoding,
                ]), $payload, ['TTL' => 6 * 3600, 'urgency' => 'high', 'topic' => $notification->topic()]);
            }

            foreach ($this->webPush->flush() as $report) {
                $hash = hash('sha256', $report->getEndpoint());
                if ($report->isSuccess()) {
                    PushSubscription::where('endpoint_hash', $hash)->update(['last_used_at' => now()]);
                } elseif ($report->isSubscriptionExpired()) {
                    PushSubscription::where('endpoint_hash', $hash)->delete();
                } else {
                    Log::warning('Web push failed', ['reason' => $report->getReason()]);
                }
            }
        } catch (Throwable $e) {
            Log::error('Web push error', ['error' => $e->getMessage()]);
        }
    }
}
