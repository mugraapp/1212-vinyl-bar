<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class EnrollmentController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->query('status');
        $courseId = $request->query('course');

        return Inertia::render('Admin/Enrollments/Index', [
            'enrollments' => Enrollment::with('course:id,name')
                ->when(array_key_exists((string) $status, Enrollment::STATUSES), fn ($q) => $q->where('status', $status))
                ->when($courseId, fn ($q) => $q->where('course_id', $courseId))
                ->latest()
                ->paginate(25)
                ->withQueryString(),
            'filters' => ['status' => $status, 'course' => $courseId],
            'statuses' => Enrollment::STATUSES,
            'levels' => Enrollment::LEVELS,
            'courses' => Course::orderBy('sort')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, Enrollment $enrollment): RedirectResponse
    {
        $enrollment->update($request->validate([
            'status' => ['required', Rule::in(array_keys(Enrollment::STATUSES))],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]));

        return back()->with('success', 'Пријавата е ажурирана.');
    }
}
