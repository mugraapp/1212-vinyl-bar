<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Employee;
use App\Models\Event;
use App\Models\FiscalReport;
use App\Models\Invoice;
use App\Models\Purchase;
use App\Models\PushSubscription;
use App\Models\Shift;
use App\Models\User;
use App\Notifications\Channels\WebPushChannel;
use App\Notifications\PushNotification;
use GuzzleHttp\Psr7\Request as PsrRequest;
use GuzzleHttp\Psr7\Response as PsrResponse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Minishlink\WebPush\MessageSentReport;
use Minishlink\WebPush\WebPush;
use Mockery;
use Tests\TestCase;

class PushNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function subscribe(User $user, string $endpoint = 'https://push.example/abc'): PushSubscription
    {
        return PushSubscription::create([
            'user_id' => $user->id,
            'endpoint' => $endpoint,
            'endpoint_hash' => hash('sha256', $endpoint),
            'public_key' => 'BPublicKey',
            'auth_token' => 'auth',
        ]);
    }

    private function sentTo(User $user, string $type): bool
    {
        return Notification::sent($user, PushNotification::class)->contains(fn ($n) => $n->type === $type);
    }

    public function test_staff_only_reach_their_own_shifts_and_notifications(): void
    {
        $ana = Employee::factory()->create(['name' => 'Ана']);
        $other = Employee::factory()->create();
        Shift::factory()->for($ana)->create(['date' => '2027-02-15']);
        Shift::factory()->for($other)->create(['date' => '2027-02-16']);
        $staff = User::factory()->staff($ana)->create();

        $this->actingAs($staff);
        $this->get('/admin')->assertRedirect('/admin/my-shifts');
        $this->get('/admin/schedule')->assertRedirect('/admin/my-shifts');
        $this->get('/admin/payroll')->assertRedirect('/admin/my-shifts');
        $this->post('/admin/shifts', [])->assertForbidden();
        $this->get('/admin/notifications')->assertOk();

        $this->get('/admin/my-shifts?week=2027-02-17')->assertInertia(fn (Assert $page) => $page
            ->component('Admin/MyShifts')
            ->where('employee.name', 'Ана')
            ->has('shifts', 1)
            ->where('shifts.0.date', '2027-02-15')
            ->missing('employees')
        );
    }

    public function test_payroll_is_for_admins_only(): void
    {
        $this->actingAs(User::factory()->manager()->create());
        $this->get('/admin/schedule')->assertOk();
        $this->post('/admin/payroll', [])->assertForbidden();

        $this->actingAs(User::factory()->create());
        $this->get('/admin/payroll')->assertOk();
    }

    public function test_employee_form_creates_changes_and_removes_a_login(): void
    {
        $this->actingAs(User::factory()->manager()->create());
        $base = ['name' => 'Ана', 'position' => 'barista', 'pay_type' => 'monthly', 'monthly_salary' => 30000, 'is_active' => true];

        $this->post('/admin/employees', [...$base, 'login_email' => 'ana@1212.mk'])->assertSessionHasErrors('login_password');
        $this->post('/admin/employees', [...$base, 'login_email' => 'ana@1212.mk', 'login_password' => 'tajna1234', 'login_role' => 'manager'])
            ->assertSessionHasErrors('login_role'); // only an admin can make managers

        $this->post('/admin/employees', [...$base, 'login_email' => 'ana@1212.mk', 'login_password' => 'tajna1234'])->assertRedirect('/admin/employees');
        $employee = Employee::firstWhere('name', 'Ана');
        $login = User::firstWhere('email', 'ana@1212.mk');
        $this->assertSame('staff', $login->role);
        $this->assertSame($employee->id, $login->employee_id);

        // Saving without the login fields leaves the login alone; empty e-mail removes it.
        $this->put("/admin/employees/{$employee->id}", $base)->assertRedirect();
        $this->assertModelExists($login);
        $this->put("/admin/employees/{$employee->id}", [...$base, 'login_email' => ''])->assertRedirect();
        $this->assertModelMissing($login);
    }

    public function test_device_can_subscribe_and_choose_types(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->postJson('/admin/push-subscriptions', [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/xyz',
            'keys' => ['p256dh' => 'BKey', 'auth' => 'secret'],
            'contentEncoding' => 'aes128gcm',
        ], ['User-Agent' => 'Mozilla/5.0 (Linux; Android 14) Chrome/130'])->assertOk();
        $this->assertSame('Android · Chrome', $user->pushSubscriptions()->first()->device);

        $this->put('/admin/notifications', ['types' => ['event' => false, 'shift_changed' => true]])->assertRedirect();
        $user->refresh();
        $this->assertFalse($user->wantsPush('event'));
        $this->assertTrue($user->wantsPush('enrollment'));
        $this->assertFalse($user->wantsPush('shift_changed')); // admin without an employee
        $this->assertArrayNotHasKey('shift_changed', $user->notification_prefs);

        $this->deleteJson('/admin/push-subscriptions', ['endpoint' => 'https://fcm.googleapis.com/fcm/send/xyz'])->assertOk();
        $this->assertSame(0, $user->pushSubscriptions()->count());
    }

    public function test_staff_hear_about_changes_to_their_shifts(): void
    {
        Notification::fake();
        $ana = Employee::factory()->create();
        $staff = User::factory()->staff($ana)->create();
        $this->subscribe($staff);
        $this->actingAs(User::factory()->create());

        $this->post('/admin/shifts', ['employee_id' => $ana->id, 'date' => '2027-02-19', 'start' => '11:30', 'end' => '16:00'])->assertRedirect();
        Notification::assertSentTo($staff, PushNotification::class, fn ($n) => $n->type === 'shift_changed' && $n->title === 'Нова смена' && $n->body === 'пет 19.02 · 11:30–16:00');

        $shift = Shift::first();
        $this->put("/admin/shifts/{$shift->id}", ['employee_id' => $ana->id, 'date' => '2027-02-19', 'start' => '12:00', 'end' => '16:00'])->assertRedirect();
        Notification::assertSentTo($staff, PushNotification::class, fn ($n) => $n->title === 'Променета смена' && str_contains($n->body, 'беше пет 19.02 · 11:30–16:00'));

        $this->delete("/admin/shifts/{$shift->id}")->assertRedirect();
        Notification::assertSentTo($staff, PushNotification::class, fn ($n) => $n->title === 'Смената е откажана');
        Notification::assertSentToTimes($staff, PushNotification::class, 3);

        // Switched off: nothing goes out.
        $staff->update(['notification_prefs' => ['shift_changed' => false]]);
        $this->post('/admin/shifts', ['employee_id' => $ana->id, 'date' => '2027-02-20', 'start' => '11:30', 'end' => '16:00']);
        Notification::assertSentToTimes($staff, PushNotification::class, 3);
    }

    public function test_team_hears_about_events_and_sign_ups_but_not_staff_or_the_editor(): void
    {
        Notification::fake();
        $editor = User::factory()->create();
        $manager = User::factory()->manager()->create();
        $staff = User::factory()->staff()->create();
        foreach ([$editor, $manager, $staff] as $u) {
            $this->subscribe($u, "https://push.example/{$u->id}");
        }

        $this->actingAs($editor)->post('/admin/events', [
            'title' => 'Vinyl Sunday', 'type' => 'dj_set', 'starts_at' => '2027-02-21 17:00', 'is_published' => true,
        ])->assertRedirect();
        $this->assertTrue($this->sentTo($manager, 'event'));
        $this->assertFalse($this->sentTo($editor, 'event'));
        $this->assertFalse($this->sentTo($staff, 'event'));

        // A text-only edit does not ping anyone again.
        $event = Event::first();
        $this->put("/admin/events/{$event->id}", ['title' => 'Vinyl Sunday', 'type' => 'dj_set', 'starts_at' => '2027-02-21 17:00', 'is_published' => true, 'description' => 'Ново']);
        Notification::assertSentToTimes($manager, PushNotification::class, 1);

        auth()->logout();
        $course = Course::factory()->create(['name' => 'Почетен курс']);
        $this->post('/dj-skola/prijava', ['course_id' => $course->id, 'name' => 'Марко', 'email' => 'm@example.com', 'level' => 'beginner']);
        Notification::assertSentTo($editor, PushNotification::class, fn ($n) => $n->type === 'enrollment' && $n->body === 'Марко · Почетен курс');
        $this->assertFalse($this->sentTo($staff, 'enrollment'));
    }

    public function test_daily_reminders(): void
    {
        Notification::fake();
        $this->travelTo('2027-03-10 09:00');
        $admin = User::factory()->create();
        $ana = Employee::factory()->create();
        $staff = User::factory()->staff($ana)->create();
        $this->subscribe($admin, 'https://push.example/a');
        $this->subscribe($staff, 'https://push.example/s');

        Purchase::factory()->invoice()->create(['due_date' => '2027-03-11', 'amount' => 5900]);
        Purchase::factory()->invoice()->create(['due_date' => '2027-03-20']);
        $this->artisan('push:purchases-due')->assertOk();
        Notification::assertSentTo($admin, PushNotification::class, fn ($n) => $n->type === 'purchase_due' && $n->title === 'За плаќање: 1 фактури' && str_contains($n->body, '5.900 ден (утре)'));

        $this->artisan('push:fiscal-missing');
        $this->assertTrue($this->sentTo($admin, 'fiscal_missing'));
        FiscalReport::factory()->create(['date' => '2027-03-10']);
        $this->artisan('push:fiscal-missing');
        $this->assertCount(1, Notification::sent($admin, PushNotification::class)->filter(fn ($n) => $n->type === 'fiscal_missing'));

        Shift::factory()->for($ana)->create(['date' => '2027-03-11', 'start' => '11:30', 'end' => '16:00']);
        $this->artisan('push:shift-reminders');
        Notification::assertSentTo($staff, PushNotification::class, fn ($n) => $n->type === 'shift_reminder' && $n->body === 'Смена 11:30–16:00.');

        $invoice = Invoice::factory()->create(['due_date' => '2027-03-01', 'client_name' => 'Кафе Доо']);
        $invoice->forceFill(['total' => 11800, 'paid' => 0])->save();
        $this->artisan('push:invoices-overdue');
        Notification::assertSentTo($admin, PushNotification::class, fn ($n) => $n->type === 'invoice_overdue' && str_contains($n->body, 'Кафе Доо'));
        $this->assertFalse($this->sentTo($staff, 'invoice_overdue'));
    }

    public function test_channel_sends_and_drops_expired_subscriptions(): void
    {
        $user = User::factory()->create();
        $live = $this->subscribe($user, 'https://push.example/live');
        $gone = $this->subscribe($user, 'https://push.example/gone');

        $webPush = Mockery::mock(WebPush::class);
        $webPush->shouldReceive('queueNotification')->twice()->withArgs(fn ($sub, $payload, $options) => json_decode($payload, true)['title'] === 'Здраво' && $options['topic'] === 'hello');
        $webPush->shouldReceive('flush')->once()->andReturnUsing(function () {
            yield new MessageSentReport(new PsrRequest('POST', 'https://push.example/live'), new PsrResponse(201));
            yield new MessageSentReport(new PsrRequest('POST', 'https://push.example/gone'), new PsrResponse(410), false, 'Gone');
        });
        $this->app->instance(WebPushChannel::class, new WebPushChannel($webPush));

        $user->notify(new PushNotification('test', 'Здраво', 'Тест', '/admin', 'hello'));

        $this->assertNotNull($live->fresh()->last_used_at);
        $this->assertModelMissing($gone);
    }

    public function test_without_vapid_keys_nothing_is_sent(): void
    {
        config(['services.webpush.public_key' => null]);
        $user = User::factory()->create();
        $this->subscribe($user);

        $user->notify(new PushNotification('test', 'Здраво', 'Тест'));

        $this->assertModelExists($user->pushSubscriptions()->first());
    }

    public function test_keys_can_be_written_to_env_only_once(): void
    {
        $this->app->setBasePath($dir = sys_get_temp_dir().'/push-keys-'.uniqid());
        mkdir($dir);
        file_put_contents("{$dir}/.env", "APP_NAME=1212\nVAPID_PUBLIC_KEY=\n");

        $this->artisan('push:keys --write')->assertExitCode(0);
        $env = file_get_contents("{$dir}/.env");
        $this->assertMatchesRegularExpression('/^VAPID_PUBLIC_KEY=B\S{60,}$/m', $env);
        $this->assertMatchesRegularExpression('/^VAPID_PRIVATE_KEY=\S{40,}$/m', $env);
        $this->assertSame(1, substr_count($env, 'VAPID_PUBLIC_KEY='));

        $this->artisan('push:keys --write')->assertExitCode(1);
        $this->assertSame($env, file_get_contents("{$dir}/.env"));
    }
}
