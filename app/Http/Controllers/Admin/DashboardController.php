<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\Event;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Admin/Dashboard', [
            'upcoming' => Event::upcoming()->limit(5)->get(),
            'newEnrollments' => Enrollment::with('course:id,name')->where('status', 'new')->latest()->limit(5)->get(),
            'stats' => [
                'upcoming' => Event::upcoming()->count(),
                'drafts' => Event::where('is_published', false)->count(),
                'newEnrollments' => Enrollment::where('status', 'new')->count(),
                'enrolled' => Enrollment::where('status', 'enrolled')->count(),
            ],
        ]);
    }
}
