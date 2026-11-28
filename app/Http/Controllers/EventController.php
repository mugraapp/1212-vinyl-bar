<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Events/Index', [
            'upcoming' => Event::published()->upcoming()->get(),
            'past' => Event::published()->past()->limit(12)->get(),
        ]);
    }

    public function show(Event $event): Response
    {
        abort_unless($event->is_published, 404);

        return Inertia::render('Events/Show', [
            'event' => $event,
            'more' => Event::published()->upcoming()->whereKeyNot($event->id)->limit(3)->get(),
        ]);
    }
}
