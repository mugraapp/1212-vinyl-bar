<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_shows_only_published_upcoming_events(): void
    {
        Event::factory()->create(['title' => 'Visible']);
        Event::factory()->draft()->create(['title' => 'Draft']);
        Event::factory()->past()->create(['title' => 'Old']);

        $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Home')
            ->has('events', 1)
            ->where('events.0.title', 'Visible')
            ->where('bar.hours', 'Секој ден · 12:00 – 20:00')
        );
    }

    public function test_home_features_the_latest_recorded_set(): void
    {
        Event::factory()->past()->create(['video_url' => 'https://youtu.be/dQw4w9WgXcQ']);

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('latestSet.youtube_id', 'dQw4w9WgXcQ')
        );
    }

    public function test_klub_tribute_page_renders(): void
    {
        $this->get('/klub-1212')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Klub'));
    }

    public function test_events_page_splits_upcoming_and_past(): void
    {
        Event::factory()->count(2)->create();
        Event::factory()->past()->create();

        $this->get('/nastani')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Events/Index')
            ->has('upcoming', 2)
            ->has('past', 1)
        );
    }

    public function test_event_page_uses_slug_and_hides_drafts(): void
    {
        $event = Event::factory()->create(['title' => 'Sunday Soul', 'starts_at' => '2027-03-07 17:00']);
        $draft = Event::factory()->draft()->create();

        $this->assertSame('sunday-soul-2027-03-07', $event->slug);
        $this->get('/nastani/sunday-soul-2027-03-07')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Events/Show')
            ->where('event.title', 'Sunday Soul')
        );
        $this->get("/nastani/{$draft->slug}")->assertNotFound();
    }

    public function test_cyrillic_titles_get_latin_slugs(): void
    {
        $event = Event::factory()->create(['title' => 'Отворен час', 'starts_at' => '2027-02-15 15:00']);

        $this->assertSame('otvoren-cas-2027-02-15', $event->slug);
    }

    public function test_school_page_lists_only_active_courses(): void
    {
        Course::factory()->create(['name' => 'Active']);
        Course::factory()->create(['name' => 'Hidden', 'is_active' => false]);

        $this->get('/dj-skola')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('School')
            ->has('courses', 1)
            ->where('courses.0.name', 'Active')
        );
    }

    public function test_youtube_ids_are_parsed_from_common_urls(): void
    {
        foreach ([
            'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'https://youtube.com/watch?feature=share&v=dQw4w9WgXcQ',
            'https://youtu.be/dQw4w9WgXcQ?t=10',
            'https://www.youtube.com/live/dQw4w9WgXcQ',
        ] as $url) {
            $this->assertSame('dQw4w9WgXcQ', (new Event(['video_url' => $url]))->youtube_id, $url);
        }
        $this->assertNull((new Event(['video_url' => 'https://instagram.com/p/x']))->youtube_id);
    }
}
