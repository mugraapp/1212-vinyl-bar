<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CourseController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Courses/Index', [
            'courses' => Course::withCount('enrollments')->orderBy('sort')->orderBy('id')->get(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Courses/Form', ['course' => null, 'formats' => Course::FORMATS]);
    }

    public function store(Request $request): RedirectResponse
    {
        Course::create($this->validated($request));

        return redirect()->route('admin.courses.index')->with('success', 'Програмата е зачувана.');
    }

    public function edit(Course $course): Response
    {
        return Inertia::render('Admin/Courses/Form', ['course' => $course, 'formats' => Course::FORMATS]);
    }

    public function update(Request $request, Course $course): RedirectResponse
    {
        $course->update($this->validated($request));

        return redirect()->route('admin.courses.index')->with('success', 'Програмата е ажурирана.');
    }

    public function destroy(Course $course): RedirectResponse
    {
        if ($course->enrollments()->exists()) {
            $course->update(['is_active' => false]);

            return back()->with('success', 'Програмата има пријави, па е само деактивирана.');
        }
        $course->delete();

        return redirect()->route('admin.courses.index')->with('success', 'Програмата е избришана.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'format' => ['required', Rule::in(array_keys(Course::FORMATS))],
            'summary' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'duration' => ['nullable', 'string', 'max:80'],
            'max_students' => ['nullable', 'integer', 'min:1', 'max:100'],
            'price_eur' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'price_unit' => ['nullable', 'string', 'max:40'],
            'is_active' => ['boolean'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:1000'],
        ]) + ['sort' => 0];
    }
}
