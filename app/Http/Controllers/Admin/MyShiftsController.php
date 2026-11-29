<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Event;
use App\Models\Shift;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * A staff member's own shifts, week by week. Shows nothing else of the bar.
 */
class MyShiftsController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $value = $request->query('week');
        $date = $value ? rescue(fn () => CarbonImmutable::parse((string) $value), null, false) : null;
        $week = ($date ?? CarbonImmutable::today())->startOfWeek(CarbonImmutable::MONDAY);
        $end = $week->addDays(6);
        $employee = $request->user()->employee;

        $shifts = $employee
            ? Shift::where('employee_id', $employee->id)->whereBetween('date', [$week->toDateString(), $end->toDateString()])
                ->orderBy('date')->orderBy('start')->get(['id', 'date', 'start', 'end', 'position', 'notes'])
            : collect();

        return Inertia::render('Admin/MyShifts', [
            'employee' => $employee?->only('id', 'name', 'nickname'),
            'week' => $week->format('Y-m-d'),
            'prev' => $week->subWeek()->format('Y-m-d'),
            'next' => $week->addWeek()->format('Y-m-d'),
            'today' => today()->format('Y-m-d'),
            'days' => collect(range(0, 6))->map(fn ($i) => $week->addDays($i)->format('Y-m-d')),
            'shifts' => $shifts,
            'events' => Event::published()->whereBetween('starts_at', [$week->startOfDay(), $end->endOfDay()])->orderBy('starts_at')
                ->get(['title', 'starts_at'])
                ->map(fn ($e) => ['title' => $e->title, 'date' => $e->starts_at->format('Y-m-d'), 'time' => $e->starts_at->format('H:i')]),
            'positions' => Employee::POSITIONS,
        ]);
    }
}
