<?php

namespace App\Providers;

use App\Notifications\Channels\WebPushChannel;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use Minishlink\WebPush\WebPush;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Web Push is off until the VAPID keys are in .env (php artisan push:keys).
        $this->app->bind(WebPushChannel::class, function () {
            $config = config('services.webpush');
            if (blank($config['public_key']) || blank($config['private_key'])) {
                return new WebPushChannel(null);
            }

            return new WebPushChannel(new WebPush(
                auth: ['VAPID' => ['subject' => $config['subject'], 'publicKey' => $config['public_key'], 'privateKey' => $config['private_key']]],
                client: new Client(['timeout' => 10, 'connect_timeout' => 5]),
                logger: Log::channel(),
            ));
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
