<?php

namespace Tests\Feature;

use App\Models\Dj;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EventLineupTest extends TestCase
{
    use RefreshDatabase;

    public function test_calendar_shows_events_of_the_month_grid(): void
    {
        $this->actingAs(User::factory()->create());
        $dj = Dj::factory()->create(['name' => 'DJ Kismet']);
        $in = Event::factory()->create(['starts_at' => '2027-02-15 17:00', 'stream_url' => 'https://youtube.com/live/abcdefghijk']);
        $in->djs()->attach($dj, ['set_start' => '17:00', 'position' => 0]);
        Event::factory()->create(['starts_at' => '2027-04-10 17:00']);

        $this->get('/admin/calendar?month=2027-02')->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Calendar/Index')
            ->where('month', '2027-02')
            ->where('from', '2027-02-01')
            ->where('to', '2027-02-28')
            ->where('prev', '2027-01')
            ->has('events', 1)
            ->where('events.0.date', '2027-02-15')
            ->where('events.0.djs.0', 'DJ Kismet')
            ->where('events.0.has_stream', true)
        );

        $this->get('/admin/calendar?month=garbage')->assertOk();
    }

    public function test_create_form_is_prefilled_from_calendar_day(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/admin/events/create?date=2027-02-20')
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Events/Form')->where('date', '2027-02-20')->has('djs'));
    }

    public function test_event_saves_lineup_with_set_times_and_stream(): void
    {
        $this->actingAs(User::factory()->create());
        [$a, $b] = Dj::factory()->count(2)->sequence(['name' => 'Ana'], ['name' => 'Boki'])->create();

        $this->post('/admin/events', [
            'title' => 'Sunday Soul',
            'type' => 'dj_set',
            'starts_at' => '2027-02-21T15:00',
            'ends_at' => '2027-02-21T20:00',
            'stream_url' => 'https://youtube.com/live/abcdefghijk',
            'is_published' => '1',
            'return_to' => 'calendar',
            'lineup' => [
                ['dj_id' => $b->id, 'set_start' => '15:00', 'set_end' => '17:30'],
                ['dj_id' => $a->id, 'set_start' => '17:30', 'set_end' => ''],
            ],
        ])->assertRedirect('/admin/calendar?month=2027-02');

        $event = Event::firstOrFail();
        $this->assertSame('Boki · Ana', $event->artist);
        $this->assertSame('abcdefghijk', $event->stream_youtube_id);
        $this->assertSame(['Boki', 'Ana'], $event->djs->pluck('name')->all());
        $this->assertSame('17:30', $event->djs[0]->pivot->set_end);
        $this->assertNull($event->djs[1]->pivot->set_end);

        // Editing keeps a typed artist line and can drop a DJ.
        $this->put("/admin/events/{$event->slug}", [
            'title' => 'Sunday Soul',
            'type' => 'dj_set',
            'artist' => 'Ana & friends',
            'starts_at' => '2027-02-21T15:00',
            'lineup' => [['dj_id' => $a->id]],
        ])->assertRedirect('/admin/events');

        $event->refresh();
        $this->assertSame('Ana & friends', $event->artist);
        $this->assertSame(['Ana'], $event->djs->pluck('name')->all());
    }

    public function test_lineup_rejects_bad_times_and_duplicates(): void
    {
        $this->actingAs(User::factory()->create());
        $dj = Dj::factory()->create();

        $this->post('/admin/events', [
            'title' => 'X', 'type' => 'dj_set', 'starts_at' => '2027-02-21T15:00',
            'lineup' => [['dj_id' => $dj->id, 'set_start' => '25:99'], ['dj_id' => $dj->id]],
        ])->assertSessionHasErrors(['lineup.0.set_start', 'lineup.0.dj_id']);
    }

    public function test_djs_can_be_managed_and_quick_added(): void
    {
        $this->actingAs(User::factory()->create());

        $this->from('/admin/events/create')->post('/admin/djs', ['name' => 'DJ Nova', 'quick' => true])
            ->assertRedirect('/admin/events/create');
        $dj = Dj::firstOrFail();

        $this->post('/admin/djs', ['name' => 'DJ Nova'])->assertSessionHasErrors('name');

        $this->put("/admin/djs/{$dj->id}", ['name' => 'DJ Nova', 'phone' => '070 123 456', 'is_resident' => true])
            ->assertRedirect('/admin/djs');
        $this->assertTrue($dj->fresh()->is_resident);

        $this->get('/admin/djs')->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Djs/Index')
            ->where('djs.0.phone', '070 123 456')
        );

        $this->delete("/admin/djs/{$dj->id}")->assertRedirect('/admin/djs');
        $this->assertSame(0, Dj::count());
    }

    public function test_selected_djs_can_be_marked_as_residents_and_back(): void
    {
        $this->actingAs(User::factory()->create());
        [$first, $second, $other] = Dj::factory()->count(3)->create();
        $ids = [$first->id, $second->id];

        $this->from('/admin/djs')->post('/admin/djs/residents', ['ids' => $ids, 'is_resident' => true])->assertRedirect('/admin/djs');
        $this->assertEqualsCanonicalizing($ids, Dj::where('is_resident', true)->pluck('id')->all());
        $this->assertFalse($other->fresh()->is_resident);

        $this->post('/admin/djs/residents', ['ids' => [$first->id], 'is_resident' => false]);
        $this->assertSame([$second->id], Dj::where('is_resident', true)->pluck('id')->all());

        $this->post('/admin/djs/residents', ['ids' => [], 'is_resident' => true])->assertSessionHasErrors('ids');
    }

    public function test_dj_photos_can_be_added_and_removed(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        $this->post('/admin/djs', ['name' => 'DJ Nova', 'new_photos' => [
            UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg'),
        ]])->assertRedirect('/admin/djs');
        $dj = Dj::firstOrFail();
        [$a, $b] = $dj->photos;
        Storage::disk('public')->assertExists([$a, $b]);

        // Saving other fields keeps the photos.
        $this->put("/admin/djs/{$dj->id}", ['name' => 'DJ Nova', 'genres' => 'funk'])->assertRedirect('/admin/djs');
        $this->assertSame([$a, $b], $dj->fresh()->photos);

        $this->put("/admin/djs/{$dj->id}", ['name' => 'DJ Nova', 'remove_photos' => [$a], 'new_photos' => [UploadedFile::fake()->image('c.jpg')]]);
        $photos = $dj->fresh()->photos;
        $this->assertCount(2, $photos);
        $this->assertSame($b, $photos[0]);
        Storage::disk('public')->assertMissing($a);
        Storage::disk('public')->assertExists($photos);

        $this->get("/admin/djs/{$dj->id}/edit")->assertInertia(fn (Assert $page) => $page
            ->has('dj.photo_items', 2)
            ->where('dj.photo_items.0.url', Storage::disk('public')->url($b))
        );

        $this->delete("/admin/djs/{$dj->id}");
        Storage::disk('public')->assertMissing($photos);
    }

    public function test_dj_photos_are_limited_in_number_size_and_type(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());
        $dj = Dj::factory()->create(['photos' => ['djs/1.jpg', 'djs/2.jpg']]);
        $url = "/admin/djs/{$dj->id}";

        $this->put($url, ['name' => 'X', 'new_photos' => [UploadedFile::fake()->image('3.jpg'), UploadedFile::fake()->image('4.jpg')]])
            ->assertSessionHasErrors('new_photos');
        $this->put($url, ['name' => 'X', 'new_photos' => [UploadedFile::fake()->image('big.jpg')->size(501)]])
            ->assertSessionHasErrors('new_photos.0');
        $this->put($url, ['name' => 'X', 'new_photos' => [UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')]])
            ->assertSessionHasErrors('new_photos.0');

        // A path that is not one of this DJ's photos is ignored.
        Storage::disk('public')->put('events/poster.jpg', 'x');
        $this->put($url, ['name' => 'X', 'remove_photos' => ['events/poster.jpg']])->assertRedirect('/admin/djs');
        Storage::disk('public')->assertExists('events/poster.jpg');
        $this->assertCount(2, $dj->fresh()->photos);
    }

    public function test_public_page_shows_lineup_and_live_stream_without_private_fields(): void
    {
        $dj = Dj::factory()->create(['name' => 'DJ Kismet', 'phone' => '070 000 000']);
        $event = Event::factory()->create(['stream_url' => 'https://instagram.com/1212vinyl/live']);
        $event->djs()->attach($dj, ['set_start' => '17:00', 'set_end' => '20:00', 'position' => 0]);

        $this->get("/nastani/{$event->slug}")->assertInertia(fn (Assert $page) => $page
            ->component('Events/Show')
            ->where('isOver', false)
            ->where('event.djs.0.name', 'DJ Kismet')
            ->where('event.djs.0.pivot.set_start', '17:00')
            ->missing('event.djs.0.phone')
            ->missing('event.djs.0.photo_items')
            ->where('event.stream_url', 'https://instagram.com/1212vinyl/live')
        );
    }
}
