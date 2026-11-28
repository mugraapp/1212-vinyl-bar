<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Month calendar for planning events (same idea as the dosie calendar:
 * click a day to add an event, click an event to edit it).
 */
class CalendarController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $month = rescue(
            fn () => CarbonImmutable::createFromFormat('!Y-m', (string) $request->query('month')),
            null,
            false,
        ) ?: CarbonImmutable::now()->startOfMonth();

        // Grid runs Monday to Sunday and covers the whole month.
        $from = $month->startOfMonth()->startOfWeek(CarbonImmutable::MONDAY);
        $to = $month->endOfMonth()->endOfWeek(CarbonImmutable::SUNDAY);

        $events = Event::with('djs:id,name')
            ->whereBetween('starts_at', [$from->startOfDay(), $to->endOfDay()])
            ->orderBy('starts_at')
            ->get(['id', 'title', 'slug', 'type', 'artist', 'starts_at', 'ends_at', 'stream_url', 'video_url', 'is_published']);

        return Inertia::render('Admin/Calendar/Index', [
            'month' => $month->format('Y-m'),
            'from' => $from->format('Y-m-d'),
            'to' => $to->format('Y-m-d'),
            'prev' => $month->subMonth()->format('Y-m'),
            'next' => $month->addMonth()->format('Y-m'),
            'today' => now()->format('Y-m-d'),
            'events' => $events->map(fn (Event $e) => [
                'id' => $e->id,
                'slug' => $e->slug,
                'title' => $e->title,
                'type' => $e->type,
                'type_label' => $e->type_label,
                'date' => $e->starts_at->format('Y-m-d'),
                'starts_at' => $e->starts_at,
                'ends_at' => $e->ends_at,
                'djs' => $e->djs->pluck('name'),
                'artist' => $e->artist,
                'has_stream' => filled($e->stream_url),
                'has_video' => filled($e->video_url),
                'is_published' => $e->is_published,
            ]),
            'types' => Event::TYPES,
        ]);
    }
}
