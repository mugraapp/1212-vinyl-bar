<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Event;
use Illuminate\Database\Seeder;

/**
 * Sample events and sign-ups for local development only.
 * php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DatabaseSeeder::class);

        $samples = [
            ['Sunday Soul Session', 'dj_set', 'DJ Kiko', 3, 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'],
            ['Jazz & Coffee', 'listening', null, 5, null],
            ['Guest: Kismet Selectors', 'guest', 'Kismet crew', 9, null],
            ['Отворен час: DJ школа', 'school', null, 12, null],
            ['Local brands market', 'market', 'URMA · TRZ Collective', 16, null],
        ];

        foreach ($samples as [$title, $type, $artist, $days, $video]) {
            Event::firstOrCreate(['title' => $title], [
                'type' => $type,
                'artist' => $artist,
                'starts_at' => now()->addDays($days)->setTime(17, 0),
                'ends_at' => now()->addDays($days)->setTime(20, 0),
                'description' => 'Плочи на винил, коктели и добро друштво. Влезот е слободен.',
                'video_url' => $video,
                'is_published' => true,
            ]);
        }

        Event::firstOrCreate(['title' => 'Opening warm-up'], [
            'type' => 'dj_set', 'artist' => '1212 residents',
            'starts_at' => now()->subDays(4)->setTime(17, 0),
            'description' => 'Прв тест сет на новиот пулт.',
            'video_url' => 'https://youtu.be/dQw4w9WgXcQ',
            'is_published' => true,
        ]);

        if (Enrollment::count() === 0) {
            Enrollment::factory()->count(3)->for(Course::first())->create();
        }
    }
}
