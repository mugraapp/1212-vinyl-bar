<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\PayrollEntry;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Staff payroll (плата), ported from the dosie PayrollPlata page: a ledger
 * per employee with a running balance, plus a monthly "calculate salaries"
 * step that uses the shift schedule for daily and hourly staff.
 */
class PayrollController extends Controller
{
    public function index(Request $request): Response
    {
        $month = $this->month($request->query('month'));

        $balances = PayrollEntry::query()->select('employee_id')->selectRaw(PayrollEntry::signedSql().' as balance')
            ->groupBy('employee_id')->pluck('balance', 'employee_id');
        $charged = PayrollEntry::where('type', 'salary')->where('period', $month->format('Y-m'))->pluck('employee_id')->flip();

        $employees = Employee::orderByDesc('is_active')->orderBy('name')->get()
            ->filter(fn ($e) => $e->is_active || abs((float) ($balances[$e->id] ?? 0)) > 0.004)
            ->values()
            ->map(fn (Employee $e) => [
                'id' => $e->id,
                'name' => $e->name,
                'nickname' => $e->nickname,
                'position' => $e->position,
                'pay_type' => $e->pay_type,
                'is_active' => $e->is_active,
                'balance' => round((float) ($balances[$e->id] ?? 0), 2),
                'earned' => $e->is_active ? $e->earnedIn($month) : null,
                'charged' => isset($charged[$e->id]),
            ]);

        $selected = $request->integer('employee') ?: null;
        $ledger = [];
        if ($selected) {
            $running = 0.0;
            $ledger = PayrollEntry::with('author:id,name')->where('employee_id', $selected)->orderBy('date')->orderBy('id')->get()
                ->map(function (PayrollEntry $p) use (&$running) {
                    $running += $p->signed_amount;

                    return [...$p->toArray(), 'balance' => round($running, 2)];
                })
                ->reverse()->values();
        }

        return Inertia::render('Admin/Payroll/Index', [
            'month' => $month->format('Y-m'),
            'prev' => $month->subMonth()->format('Y-m'),
            'next' => $month->addMonth()->format('Y-m'),
            'employees' => $employees,
            'selected' => $selected,
            'ledger' => $ledger,
            'totalOwed' => round($employees->sum(fn ($e) => max(0, $e['balance'])), 2),
            'charges' => PayrollEntry::CHARGES,
            'payments' => PayrollEntry::PAYMENTS,
            'payTypes' => Employee::PAY_TYPES,
            'today' => today()->format('Y-m-d'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $entry = PayrollEntry::create([...$this->validated($request), 'created_by' => $request->user()->id]);

        return back()->with('success', 'Ставката „'.PayrollEntry::types()[$entry->type].'“ е запишана.');
    }

    public function update(Request $request, PayrollEntry $payroll): RedirectResponse
    {
        $payroll->update($this->validated($request));

        return back()->with('success', 'Ставката е ажурирана.');
    }

    public function destroy(PayrollEntry $payroll): RedirectResponse
    {
        $payroll->delete();

        return back()->with('success', 'Ставката е избришана.');
    }

    /** Charge the month's salary to the chosen employees (once per month each). */
    public function chargeMonth(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'month' => ['required', 'date_format:Y-m'],
            'employees' => ['required', 'array'],
            'employees.*' => ['integer', 'exists:employees,id'],
        ]);
        $month = $this->month($data['month']);

        $created = 0;
        foreach (Employee::whereIn('id', $data['employees'])->get() as $employee) {
            $exists = $employee->payrollEntries()->where('type', 'salary')->where('period', $month->format('Y-m'))->exists();
            $earned = $employee->earnedIn($month);
            if ($exists || $earned['amount'] <= 0) {
                continue;
            }
            $employee->payrollEntries()->create([
                'type' => 'salary',
                'date' => $month->endOfMonth()->toDateString(),
                'period' => $month->format('Y-m'),
                'amount' => $earned['amount'],
                'notes' => $earned['note'],
                'created_by' => $request->user()->id,
            ]);
            $created++;
        }

        return back()->with('success', "Пресметани плати: {$created}.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'type' => ['required', Rule::in(array_keys(PayrollEntry::types()))],
            'date' => ['required', 'date'],
            'period' => ['nullable', 'date_format:Y-m'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);
        $data['period'] ??= CarbonImmutable::parse($data['date'])->format('Y-m');

        return $data;
    }

    /** Defaults to last month: salaries are calculated after the month ends. */
    private function month(mixed $value): CarbonImmutable
    {
        return rescue(fn () => CarbonImmutable::createFromFormat('!Y-m', (string) $value), null, false)
            ?: CarbonImmutable::now()->startOfMonth()->subMonth();
    }
}
