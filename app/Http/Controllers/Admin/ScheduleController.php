<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Event;
use App\Models\Shift;
use App\Notifications\PushNotification;
use App\Support\Push;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Weekly staff schedule (распоред): employees down the side, days across.
 * Ported from the dosie schedules, but per shift of the day instead of per event.
 */
class ScheduleController extends Controller
{
    public function index(Request $request): Response
    {
        $week = $this->week($request->query('week'));
        $end = $week->addDays(6);

        $shifts = Shift::whereBetween('date', [$week->toDateString(), $end->toDateString()])->orderBy('start')->get();
        $employees = Employee::query()
            ->where(fn ($q) => $q->active()->orWhereIn('id', $shifts->pluck('employee_id')))
            ->orderBy('name')
            ->get(['id', 'name', 'nickname', 'position', 'color', 'is_active']);

        return Inertia::render('Admin/Schedule/Index', [
            'week' => $week->format('Y-m-d'),
            'prev' => $week->subWeek()->format('Y-m-d'),
            'next' => $week->addWeek()->format('Y-m-d'),
            'today' => today()->format('Y-m-d'),
            'days' => collect(range(0, 6))->map(fn ($i) => $week->addDays($i)->format('Y-m-d')),
            'employees' => $employees,
            'shifts' => $shifts,
            'events' => Event::whereBetween('starts_at', [$week->startOfDay(), $end->endOfDay()])->orderBy('starts_at')
                ->get(['id', 'title', 'slug', 'starts_at', 'ends_at'])
                ->map(fn ($e) => ['title' => $e->title, 'slug' => $e->slug, 'date' => $e->starts_at->format('Y-m-d'), 'time' => $e->starts_at->format('H:i')]),
            'presets' => Shift::PRESETS,
            'positions' => Employee::POSITIONS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $shift = Shift::create([...$this->validated($request), 'created_by' => $request->user()->id]);
        $this->notify($shift->employee_id, 'Нова смена', $shift, $request);

        return back()->with('success', 'Смената е додадена.');
    }

    public function update(Request $request, Shift $shift): RedirectResponse
    {
        $before = $shift->replicate();
        $shift->update($this->validated($request, $shift));

        if ((int) $before->employee_id !== (int) $shift->employee_id) {
            $this->notify($before->employee_id, 'Смената е откажана', $before, $request);
            $this->notify($shift->employee_id, 'Нова смена', $shift, $request);
        } elseif ($shift->wasChanged(['date', 'start', 'end', 'position'])) {
            $this->notify($shift->employee_id, 'Променета смена', $shift, $request, 'беше '.$this->describe($before));
        }

        return back()->with('success', 'Смената е ажурирана.');
    }

    public function destroy(Request $request, Shift $shift): RedirectResponse
    {
        $shift->delete();
        $this->notify($shift->employee_id, 'Смената е откажана', $shift, $request);

        return back()->with('success', 'Смената е избришана.');
    }

    /** Copy every shift of the previous week into this one (skipping ones already there). */
    public function copyWeek(Request $request): RedirectResponse
    {
        $week = $this->week($request->input('week'));
        $source = Shift::whereBetween('date', [$week->subWeek()->toDateString(), $week->subDay()->toDateString()])
            ->whereHas('employee', fn ($q) => $q->active())
            ->get();

        $created = 0;
        $perEmployee = [];
        foreach ($source as $shift) {
            $copy = Shift::firstOrCreate(
                ['employee_id' => $shift->employee_id, 'date' => $shift->date->addWeek()->format('Y-m-d'), 'start' => $shift->start],
                ['end' => $shift->end, 'position' => $shift->position, 'notes' => $shift->notes, 'created_by' => $request->user()->id],
            );
            $created += (int) $copy->wasRecentlyCreated;
            if ($copy->wasRecentlyCreated) {
                $perEmployee[$copy->employee_id] = ($perEmployee[$copy->employee_id] ?? 0) + 1;
            }
        }
        foreach ($perEmployee as $employeeId => $count) {
            Push::employee($employeeId, new PushNotification(
                'shift_changed', 'Нов распоред', "Имаш {$count} смени во неделата од {$week->format('d.m.')}.", '/admin/my-shifts?week='.$week->format('Y-m-d'), 'shifts-week',
            ), $request->user());
        }

        return back()->with('success', "Копирани {$created} смени од минатата недела.");
    }

    private function notify(int|string $employeeId, string $title, Shift $shift, Request $request, ?string $extra = null): void
    {
        Push::employee($employeeId, new PushNotification(
            'shift_changed',
            $title,
            $this->describe($shift).($extra ? " ({$extra})" : ''),
            '/admin/my-shifts?week='.$shift->date->format('Y-m-d'),
            'shift-'.($shift->id ?? 'x'),
        ), $request->user());
    }

    /** For example "пет 19.02 · 11:30–16:00". */
    private function describe(Shift $shift): string
    {
        $days = [1 => 'пон', 'вто', 'сре', 'чет', 'пет', 'саб', 'нед'];
        $date = CarbonImmutable::parse($shift->date);

        return "{$days[$date->dayOfWeekIso]} {$date->format('d.m')} · {$shift->start}–{$shift->end}";
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Shift $shift = null): array
    {
        $data = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'date' => ['required', 'date'],
            'start' => ['required', 'date_format:H:i'],
            'end' => ['required', 'date_format:H:i', 'different:start'],
            'position' => ['nullable', Rule::in(array_keys(Employee::POSITIONS))],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $data['date'] = CarbonImmutable::parse($data['date'])->format('Y-m-d');
        $clash = Shift::where('employee_id', $data['employee_id'])->whereDate('date', $data['date'])->where('start', $data['start'])
            ->when($shift, fn ($q) => $q->whereKeyNot($shift->id))->exists();
        if ($clash) {
            throw ValidationException::withMessages(['start' => 'Овој вработен веќе има смена во ова време.']);
        }

        return $data;
    }

    private function week(mixed $value): CarbonImmutable
    {
        $date = rescue(fn () => CarbonImmutable::parse((string) $value), null, false);

        return ($value && $date ? $date : CarbonImmutable::today())->startOfWeek(CarbonImmutable::MONDAY);
    }
}
