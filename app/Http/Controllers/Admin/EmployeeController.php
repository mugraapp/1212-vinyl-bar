<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class EmployeeController extends Controller
{
    public function index(): Response
    {
        $month = [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()];

        return Inertia::render('Admin/Employees/Index', [
            'employees' => Employee::withCount(['shifts as month_shifts' => fn ($q) => $q->whereBetween('date', $month)])
                ->orderByDesc('is_active')->orderBy('name')->get(),
            ...$this->options(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Employees/Form', ['employee' => null, ...$this->options()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $employee = Employee::create($this->validated($request));

        return redirect()->route('admin.employees.index')->with('success', "{$employee->name} е додаден.");
    }

    public function edit(Employee $employee): Response
    {
        return Inertia::render('Admin/Employees/Form', ['employee' => $employee, ...$this->options()]);
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $employee->update($this->validated($request));

        return redirect()->route('admin.employees.index')->with('success', "{$employee->name} е ажуриран.");
    }

    public function destroy(Employee $employee): RedirectResponse
    {
        // Keep history: someone with shifts is only deactivated.
        if ($employee->shifts()->exists()) {
            $employee->update(['is_active' => false]);

            return back()->with('success', "{$employee->name} е деактивиран (има смени во историјата).");
        }
        $employee->delete();

        return back()->with('success', 'Вработениот е избришан.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'nickname' => ['nullable', 'string', 'max:40'],
            'phone' => ['nullable', 'string', 'max:40'],
            'position' => ['required', Rule::in(array_keys(Employee::POSITIONS))],
            'pay_type' => ['required', Rule::in(array_keys(Employee::PAY_TYPES))],
            'monthly_salary' => ['nullable', 'required_if:pay_type,monthly', 'numeric', 'min:0'],
            'daily_rate' => ['nullable', 'required_if:pay_type,daily', 'numeric', 'min:0'],
            'hourly_rate' => ['nullable', 'required_if:pay_type,hourly', 'numeric', 'min:0'],
            'start_date' => ['nullable', 'date'],
            'is_active' => ['boolean'],
            'color' => ['nullable', Rule::in(Employee::COLORS)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'monthly_salary.required_if' => 'Внеси месечна плата.',
            'daily_rate.required_if' => 'Внеси дневница.',
            'hourly_rate.required_if' => 'Внеси цена по час.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function options(): array
    {
        return ['positions' => Employee::POSITIONS, 'payTypes' => Employee::PAY_TYPES, 'colors' => Employee::COLORS];
    }
}
