<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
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

    public function create(): Response
    {
        return Inertia::render('Admin/Events/Form', ['event' => null, 'types' => Event::TYPES]);
    }

    public function store(Request $request): RedirectResponse
    {
        $event = Event::create($this->validated($request));

        return redirect()->route('admin.events.index')->with('success', "Настанот „{$event->title}“ е зачуван.");
    }

    public function edit(Event $event): Response
    {
        return Inertia::render('Admin/Events/Form', ['event' => $event, 'types' => Event::TYPES]);
    }

    public function update(Request $request, Event $event): RedirectResponse
    {
        $event->update($this->validated($request, $event));

        return redirect()->route('admin.events.index')->with('success', "Настанот „{$event->title}“ е ажуриран.");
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
            'is_published' => ['boolean'],
            'image' => ['nullable', 'image', 'max:5120'],
            'remove_image' => ['boolean'],
        ]);

        $remove = $data['remove_image'] ?? false;
        unset($data['image'], $data['remove_image']);

        if (($remove || $request->hasFile('image')) && $event?->image_path) {
            Storage::disk('public')->delete($event->image_path);
            $data['image_path'] = null;
        }
        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('events', 'public');
        }

        return $data;
    }
}
