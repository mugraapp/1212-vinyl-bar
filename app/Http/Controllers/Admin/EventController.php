<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dj;
use App\Models\Event;
use App\Notifications\PushNotification;
use App\Support\Push;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Events/Index', [
            'upcoming' => Event::upcoming()->get(),
            'past' => Event::past()->limit(30)->get(),
        ]);
    }

    public function create(Request $request): Response
    {
        $date = $request->date('date');

        return Inertia::render('Admin/Events/Form', [
            'event' => null,
            'date' => $date?->format('Y-m-d'),
            ...$this->formOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $event = Event::create($data['event']);
        $this->syncLineup($event, $data['lineup']);
        $this->notifyTeam($event, 'Нов настан', $request);

        return $this->back($request)->with('success', "Настанот „{$event->title}“ е зачуван.");
    }

    public function edit(Event $event): Response
    {
        $event->load('djs');

        return Inertia::render('Admin/Events/Form', [
            'event' => $event,
            'date' => null,
            ...$this->formOptions(),
        ]);
    }

    public function update(Request $request, Event $event): RedirectResponse
    {
        $data = $this->validated($request, $event);
        $event->update($data['event']);
        $this->syncLineup($event, $data['lineup']);
        // Only changes people need to know about, not every text edit.
        if ($event->wasChanged(['title', 'starts_at', 'ends_at', 'is_published'])) {
            $this->notifyTeam($event, 'Променет настан', $request);
        }

        return $this->back($request)->with('success', "Настанот „{$event->title}“ е ажуриран.");
    }

    private function notifyTeam(Event $event, string $title, Request $request): void
    {
        $body = "{$event->title} · {$event->starts_at->format('d.m. H:i')}".($event->is_published ? '' : ' (нацрт)');
        Push::team(new PushNotification('event', $title, $body, "/admin/events/{$event->id}/edit", "event-{$event->id}"), $request->user());
    }

    public function destroy(Event $event): RedirectResponse
    {
        if ($event->image_path) {
            Storage::disk('public')->delete($event->image_path);
        }
        $event->delete();

        return redirect()->route('admin.events.index')->with('success', 'Настанот е избришан.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Event $event = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'type' => ['required', Rule::in(array_keys(Event::TYPES))],
            'artist' => ['nullable', 'string', 'max:160'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'description' => ['nullable', 'string', 'max:5000'],
            'video_url' => ['nullable', 'url', 'max:255'],
            'stream_url' => ['nullable', 'url', 'max:255'],
            'lineup' => ['array', 'max:12'],
            'lineup.*.dj_id' => ['required', 'distinct', 'exists:djs,id'],
            'lineup.*.set_start' => ['nullable', 'date_format:H:i'],
            'lineup.*.set_end' => ['nullable', 'date_format:H:i'],
            'return_to' => ['nullable', 'in:calendar,list'],
            'is_published' => ['boolean'],
            'image' => ['nullable', 'image', 'max:5120'],
            'remove_image' => ['boolean'],
        ]);

        $remove = $data['remove_image'] ?? false;
        $lineup = $data['lineup'] ?? [];
        unset($data['image'], $data['remove_image'], $data['lineup'], $data['return_to']);

        if (($remove || $request->hasFile('image')) && $event?->image_path) {
            Storage::disk('public')->delete($event->image_path);
            $data['image_path'] = null;
        }
        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('events', 'public');
        }

        // The public site shows `artist`; fill it from the line-up when left empty.
        if (blank($data['artist'] ?? null) && $lineup) {
            $names = Dj::whereIn('id', array_column($lineup, 'dj_id'))->pluck('name', 'id');
            $data['artist'] = collect($lineup)->map(fn ($row) => $names[$row['dj_id']] ?? null)->filter()->join(' · ');
        }

        return ['event' => $data, 'lineup' => $lineup];
    }

    /**
     * @param  array<int, array{dj_id: int|string, set_start?: ?string, set_end?: ?string}>  $lineup
     */
    private function syncLineup(Event $event, array $lineup): void
    {
        $event->djs()->sync(collect($lineup)->values()->mapWithKeys(fn ($row, $i) => [
            $row['dj_id'] => [
                'set_start' => $row['set_start'] ?? null,
                'set_end' => $row['set_end'] ?? null,
                'position' => $i,
            ],
        ])->all());
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'types' => Event::TYPES,
            'djs' => Dj::orderByDesc('is_resident')->orderBy('name')->get(['id', 'name', 'is_resident']),
        ];
    }

    private function back(Request $request): RedirectResponse
    {
        if ($request->input('return_to') === 'calendar') {
            return redirect()->route('admin.calendar', ['month' => $request->date('starts_at')?->format('Y-m')]);
        }

        return redirect()->route('admin.events.index');
    }
}
