<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Enrollment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SchoolController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('School', [
            'courses' => Course::active()->get(),
            'levels' => Enrollment::LEVELS,
        ]);
    }

    public function enroll(Request $request): RedirectResponse
    {
        // Honeypot: bots fill every field, people never see this one.
        if (filled($request->input('website'))) {
            return back()->with('success', 'Ви благодариме! Ќе ве контактираме наскоро.');
        }

        $data = $request->validate([
            'course_id' => ['required', Rule::exists('courses', 'id')->where('is_active', true)],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'level' => ['required', Rule::in(array_keys(Enrollment::LEVELS))],
            'message' => ['nullable', 'string', 'max:2000'],
        ], [], [
            'course_id' => 'програма',
            'name' => 'име',
            'email' => 'е-пошта',
            'phone' => 'телефон',
            'level' => 'ниво',
            'message' => 'порака',
        ]);

        Enrollment::create($data);

        return back()->with('success', 'Ви благодариме! Ќе ве контактираме наскоро.');
    }
}
