<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Event;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Home', [
            'events' => Event::published()->upcoming()->limit(3)->get(),
            'latestSet' => Event::published()->past()->whereNotNull('video_url')->first(),
            'courses' => Course::active()->get(['id', 'name', 'slug', 'format', 'summary']),
        ]);
    }
}
