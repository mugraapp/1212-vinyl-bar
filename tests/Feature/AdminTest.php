<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/admin/events')->assertRedirect('/login');
    }

    public function test_staff_can_log_in_and_out(): void
    {
        $user = User::factory()->create(['password' => 'secret-pass']);

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', ['email' => $user->email, 'password' => 'secret-pass'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_dashboard_shows_counts(): void
    {
        Event::factory()->count(2)->create();
        Enrollment::factory()->count(3)->create();

        $this->actingAs(User::factory()->create())->get('/admin')->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dashboard')
            ->where('stats.upcoming', 2)
            ->where('stats.newEnrollments', 3)
        );
    }

    public function test_event_can_be_created_with_poster_updated_and_deleted(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        $this->post('/admin/events', [
            'title' => 'Opening Night',
            'type' => 'guest',
            'artist' => 'Kismet',
            'starts_at' => '2027-02-15T17:00',
            'ends_at' => '2027-02-15T20:00',
            'is_published' => '1',
            'image' => UploadedFile::fake()->image('poster.jpg', 800, 1000),
        ])->assertRedirect('/admin/events')->assertSessionHas('success');

        $event = Event::firstOrFail();
        $this->assertSame('opening-night-2027-02-15', $event->slug);
        $this->assertSame('2027-02-15 17:00', $event->starts_at->format('Y-m-d H:i'));
        $this->assertTrue($event->is_published);
        Storage::disk('public')->assertExists($event->image_path);
        $oldImage = $event->image_path;

        $this->put("/admin/events/{$event->slug}", [
            'title' => 'Opening Night',
            'type' => 'guest',
            'starts_at' => '2027-02-15T18:00',
            'is_published' => '0',
            'remove_image' => '1',
        ])->assertRedirect('/admin/events');

        $event->refresh();
        $this->assertFalse($event->is_published);
        $this->assertNull($event->image_path);
        Storage::disk('public')->assertMissing($oldImage);

        $this->delete("/admin/events/{$event->slug}")->assertRedirect('/admin/events');
        $this->assertSame(0, Event::count());
    }

    public function test_event_end_must_be_after_start(): void
    {
        $this->actingAs(User::factory()->create())->post('/admin/events', [
            'title' => 'X', 'type' => 'dj_set', 'starts_at' => '2027-02-15T17:00', 'ends_at' => '2027-02-15T16:00',
        ])->assertSessionHasErrors('ends_at');
    }

    public function test_course_with_enrollments_is_deactivated_instead_of_deleted(): void
    {
        $this->actingAs(User::factory()->create());
        $used = Enrollment::factory()->create()->course;
        $unused = Course::factory()->create();

        $this->delete("/admin/courses/{$used->id}");
        $this->delete("/admin/courses/{$unused->id}");

        $this->assertFalse($used->fresh()->is_active);
        $this->assertNull($unused->fresh());
    }

    public function test_course_price_can_stay_empty(): void
    {
        $this->actingAs(User::factory()->create())->post('/admin/courses', [
            'name' => 'Почетен курс', 'format' => 'course', 'price_eur' => '', 'is_active' => true,
        ])->assertRedirect('/admin/courses');

        $this->assertNull(Course::first()->price_eur);
    }

    public function test_enrollments_can_be_filtered_and_updated(): void
    {
        $this->actingAs(User::factory()->create());
        $new = Enrollment::factory()->create();
        Enrollment::factory()->create(['status' => 'enrolled']);

        $this->get('/admin/enrollments?status=new')->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Enrollments/Index')
            ->has('enrollments.data', 1)
        );

        $this->patch("/admin/enrollments/{$new->id}", ['status' => 'contacted', 'notes' => 'Јавено во понеделник'])
            ->assertSessionHas('success');
        $this->assertSame('contacted', $new->fresh()->status);
        $this->assertSame('Јавено во понеделник', $new->fresh()->notes);
    }

    public function test_seeder_creates_admin_and_school_programs(): void
    {
        $this->seed();

        $this->assertSame(1, User::count());
        $this->assertSame(['Почетен курс', 'Приватни часови', 'Викенд работилници'], Course::active()->pluck('name')->all());
    }
}
