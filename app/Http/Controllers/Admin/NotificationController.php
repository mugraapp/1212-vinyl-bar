<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PushSubscription;
use App\Models\User;
use App\Notifications\PushNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Phone notifications: which types a user wants, and the phones and
 * browsers they turned them on for.
 */
class NotificationController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Admin/Notifications', [
            'types' => $user->pushTypes(),
            'devices' => $user->pushSubscriptions()->latest()->get(['id', 'device', 'created_at', 'last_used_at']),
            'vapidKey' => config('services.webpush.public_key'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate(['types' => ['array'], 'types.*' => ['boolean']]);

        $prefs = $user->notification_prefs ?? [];
        foreach (array_keys($user->pushTypes()) as $type) {
            if (array_key_exists($type, $data['types'] ?? [])) {
                $prefs[$type] = (bool) $data['types'][$type];
            }
        }
        $user->update(['notification_prefs' => $prefs]);

        return back()->with('success', 'Зачувано.');
    }

    public function subscribe(Request $request): JsonResponse
    {
        $data = $request->validate([
            'endpoint' => ['required', 'url:https', 'max:1000'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
            'contentEncoding' => ['nullable', 'in:aes128gcm,aesgcm'],
        ]);

        PushSubscription::updateOrCreate(['endpoint_hash' => hash('sha256', $data['endpoint'])], [
            'user_id' => $request->user()->id,
            'endpoint' => $data['endpoint'],
            'public_key' => $data['keys']['p256dh'],
            'auth_token' => $data['keys']['auth'],
            'content_encoding' => $data['contentEncoding'] ?? 'aes128gcm',
            'device' => $this->device((string) $request->userAgent()),
        ]);

        return response()->json(['ok' => true]);
    }

    public function unsubscribe(Request $request): JsonResponse|RedirectResponse
    {
        $query = $request->user()->pushSubscriptions();
        if ($request->filled('id')) {
            $query->whereKey($request->integer('id'))->delete();

            return back()->with('success', 'Уредот е отстранет.');
        }
        $query->where('endpoint_hash', hash('sha256', (string) $request->input('endpoint')))->delete();

        return response()->json(['ok' => true]);
    }

    public function test(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $user->pushSubscriptions()->exists()) {
            return back()->with('error', 'Прво вклучи известувања на овој уред.');
        }
        $user->notify(new PushNotification('test', '1212 Vinyl Bar', 'Известувањата работат 🎶', '/admin/notifications'));

        return back()->with('success', 'Испратено. Треба да стигне за неколку секунди.');
    }

    /** A short readable name like "iPhone · Safari" for the device list. */
    private function device(string $agent): string
    {
        $os = match (true) {
            Str::contains($agent, 'iPhone') => 'iPhone',
            Str::contains($agent, 'iPad') => 'iPad',
            Str::contains($agent, 'Android') => 'Android',
            Str::contains($agent, 'Mac OS') => 'Mac',
            Str::contains($agent, 'Windows') => 'Windows',
            default => 'Уред',
        };
        $browser = match (true) {
            Str::contains($agent, ['Edg/']) => 'Edge',
            Str::contains($agent, ['Firefox', 'FxiOS']) => 'Firefox',
            Str::contains($agent, ['Chrome', 'CriOS']) => 'Chrome',
            Str::contains($agent, 'Safari') => 'Safari',
            default => 'прелистувач',
        };

        return "{$os} · {$browser}";
    }
}
