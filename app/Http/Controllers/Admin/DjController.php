<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dj;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
            ->each->makeVisible(['phone', 'notes', 'real_name']);

        return Inertia::render('Admin/Djs/Index', ['djs' => $djs]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Djs/Form', ['dj' => null]);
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
        return Inertia::render('Admin/Djs/Form', ['dj' => $dj->makeVisible(['phone', 'notes', 'real_name'])]);
    }

    public function update(Request $request, Dj $dj): RedirectResponse
    {
        $dj->update($this->validated($request, $dj));

        return redirect()->route('admin.djs.index')->with('success', "{$dj->name} е ажуриран.");
    }

    public function destroy(Dj $dj): RedirectResponse
    {
        $dj->delete();

        return redirect()->route('admin.djs.index')->with('success', 'DJ-от е избришан.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Dj $dj = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:djs,name'.($dj ? ','.$dj->id : '')],
            'real_name' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'instagram' => ['nullable', 'string', 'max:255'],
            'soundcloud' => ['nullable', 'string', 'max:255'],
            'genres' => ['nullable', 'string', 'max:255'],
            'is_resident' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
