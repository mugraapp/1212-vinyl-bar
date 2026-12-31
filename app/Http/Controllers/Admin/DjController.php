<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dj;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class DjController extends Controller
{
    public function index(): Response
    {
        $djs = Dj::withCount(['events', 'events as upcoming_count' => fn ($q) => $q->where('starts_at', '>=', now()->startOfDay())])
            ->orderByDesc('is_resident')
            ->orderBy('name')
            ->get()
            ->each->makeVisible(['phone', 'notes', 'real_name', 'photo_items']);

        return Inertia::render('Admin/Djs/Index', ['djs' => $djs]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Djs/Form', ['dj' => null, ...$this->photoLimits()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $dj = Dj::create($this->validated($request));

        // Quick add from the event form: stay on that page.
        if ($request->boolean('quick')) {
            return back()->with('success', "{$dj->name} е додаден.");
        }

        return redirect()->route('admin.djs.index')->with('success', "{$dj->name} е зачуван.");
    }

    public function edit(Dj $dj): Response
    {
        return Inertia::render('Admin/Djs/Form', ['dj' => $dj->makeVisible(['phone', 'notes', 'real_name', 'photo_items']), ...$this->photoLimits()]);
    }

    public function update(Request $request, Dj $dj): RedirectResponse
    {
        $dj->update($this->validated($request, $dj));

        return redirect()->route('admin.djs.index')->with('success', "{$dj->name} е ажуриран.");
    }

    public function destroy(Dj $dj): RedirectResponse
    {
        Storage::disk('public')->delete($dj->photos ?? []);
        $dj->delete();

        return redirect()->route('admin.djs.index')->with('success', 'DJ-от е избришан.');
    }

    public function setResidents(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'max:1000'],
            'ids.*' => ['integer'],
            'is_resident' => ['required', 'boolean'],
        ]);

        $count = Dj::whereIn('id', $data['ids'])->update(['is_resident' => $data['is_resident']]);

        return back()->with('success', $data['is_resident'] ? "Означени како резиденти: {$count}." : "Тргнати од резиденти: {$count}.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Dj $dj = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:djs,name'.($dj ? ','.$dj->id : '')],
            'real_name' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'instagram' => ['nullable', 'string', 'max:255'],
            'soundcloud' => ['nullable', 'string', 'max:255'],
            'genres' => ['nullable', 'string', 'max:255'],
            'is_resident' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'new_photos' => ['array', 'max:'.Dj::MAX_PHOTOS],
            'new_photos.*' => ['image', 'max:'.Dj::MAX_PHOTO_KB],
            'remove_photos' => ['array'],
            'remove_photos.*' => ['string'],
        ]);
        unset($data['new_photos'], $data['remove_photos']);

        $current = $dj?->photos ?? [];
        $removed = array_intersect($current, $request->input('remove_photos', []));
        $kept = array_values(array_diff($current, $removed));
        $uploads = $request->file('new_photos', []);

        if (count($kept) + count($uploads) > Dj::MAX_PHOTOS) {
            throw ValidationException::withMessages(['new_photos' => 'Најмногу '.Dj::MAX_PHOTOS.' слики по DJ.']);
        }

        if ($removed || $uploads) {
            Storage::disk('public')->delete($removed);
            $data['photos'] = [...$kept, ...array_map(fn ($file) => $file->store('djs', 'public'), $uploads)];
        }

        return $data;
    }

    /**
     * @return array{maxPhotos: int, maxPhotoKb: int}
     */
    private function photoLimits(): array
    {
        return ['maxPhotos' => Dj::MAX_PHOTOS, 'maxPhotoKb' => Dj::MAX_PHOTO_KB];
    }
}
