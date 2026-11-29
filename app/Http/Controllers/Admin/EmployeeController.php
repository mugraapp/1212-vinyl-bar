<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\User;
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
        return Inertia::render('Admin/Employees/Form', ['employee' => null, 'login' => null, ...$this->options()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $login = $this->validatedLogin($request);
        $employee = Employee::create($this->validated($request));
        $this->syncLogin($employee, $login);

        return redirect()->route('admin.employees.index')->with('success', "{$employee->name} е додаден.");
    }

    public function edit(Employee $employee): Response
    {
        return Inertia::render('Admin/Employees/Form', [
            'employee' => $employee,
            'login' => User::where('employee_id', $employee->id)->first(['id', 'email', 'role']),
            ...$this->options(),
        ]);
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $login = $this->validatedLogin($request, $employee);
        $employee->update($this->validated($request));
        $this->syncLogin($employee, $login);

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
     * Login for the app: staff see only their own shifts. Only an admin can
     * give someone the manager role. An empty e-mail removes the login.
     *
     * Returns null when the form did not send the login fields at all.
     *
     * @return array{email: ?string, password: ?string, role: string}|null
     */
    private function validatedLogin(Request $request, ?Employee $employee = null): ?array
    {
        if (! $request->exists('login_email')) {
            return null;
        }
        $existing = $employee ? User::where('employee_id', $employee->id)->first() : null;
        $roles = $request->user()->isAdmin() ? ['staff', 'manager'] : ['staff'];
        if ($existing?->role === 'admin') {
            $roles[] = 'admin';
        }

        $data = $request->validate([
            'login_email' => ['nullable', 'email', 'max:190', Rule::unique('users', 'email')->ignore($existing?->id)],
            'login_password' => ['nullable', Rule::requiredIf(fn () => $request->filled('login_email') && ! $existing), 'string', 'min:8', 'max:100'],
            'login_role' => ['nullable', Rule::in($roles)],
        ], [
            'login_email.unique' => 'Оваа е-пошта веќе има најава.',
            'login_password.required' => 'Внеси лозинка за најава.',
            'login_password.min' => 'Лозинката треба да има најмалку 8 знаци.',
        ]);

        // A manager cannot change an admin's or another manager's login.
        if ($existing && ! $request->user()->isAdmin() && $existing->role !== 'staff') {
            abort(403);
        }

        return ['email' => $data['login_email'] ?? null, 'password' => $data['login_password'] ?? null, 'role' => $data['login_role'] ?? ($existing?->role ?? 'staff')];
    }

    /**
     * @param  array{email: ?string, password: ?string, role: string}|null  $login
     */
    private function syncLogin(Employee $employee, ?array $login): void
    {
        if ($login === null) {
            return;
        }
        $user = User::where('employee_id', $employee->id)->first();

        if (! $login['email']) {
            if ($user && $user->role !== 'admin') {
                $user->delete();
            }

            return;
        }

        $user ??= new User(['employee_id' => $employee->id]);
        $user->fill(['name' => $employee->name, 'email' => $login['email'], 'role' => $login['role']]);
        if ($login['password']) {
            $user->password = $login['password'];
        }
        $user->employee_id = $employee->id;
        $user->save();
    }

    /**
     * @return array<string, mixed>
     */
    private function options(): array
    {
        return ['positions' => Employee::POSITIONS, 'payTypes' => Employee::PAY_TYPES, 'colors' => Employee::COLORS];
    }
}
