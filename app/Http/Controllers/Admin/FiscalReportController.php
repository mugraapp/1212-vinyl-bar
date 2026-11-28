<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FiscalReport;
use App\Models\Purchase;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class FiscalReportController extends Controller
{
    /** Month view: one row per day, so a missing Z report stands out. */
    public function index(Request $request): Response
    {
        $month = rescue(fn () => CarbonImmutable::createFromFormat('!Y-m', (string) $request->query('month')), null, false)
            ?: CarbonImmutable::now()->startOfMonth();
        $from = $month->startOfMonth();
        $to = $month->endOfMonth();

        $reports = FiscalReport::whereBetween('date', [$from->toDateString(), $to->toDateString()])->orderBy('date')->get()->keyBy(fn ($r) => $r->date->format('Y-m-d'));

        $days = [];
        for ($d = $from; $d <= $to; $d = $d->addDay()) {
            $days[] = ['date' => $d->format('Y-m-d'), 'weekday' => $d->dayOfWeekIso, 'report' => $reports[$d->format('Y-m-d')] ?? null];
        }

        $sum = fn (string $col) => round((float) $reports->sum($col), 2);
        $lastDay = min($to, CarbonImmutable::today());
        $openingDay = CarbonImmutable::parse(config('bar.opening_date', '2027-02-15'));
        $missing = collect($days)->filter(fn ($d) => ! $d['report'] && $d['date'] <= $lastDay->format('Y-m-d') && $d['date'] >= $openingDay->format('Y-m-d'))->count();

        return Inertia::render('Admin/FiscalReports/Index', [
            'month' => $month->format('Y-m'),
            'prev' => $month->subMonth()->format('Y-m'),
            'next' => $month->addMonth()->format('Y-m'),
            'today' => today()->format('Y-m-d'),
            'days' => $days,
            'rates' => FiscalReport::RATES,
            'totals' => [
                'total' => $sum('total'),
                'total_vat' => $sum('total_vat'),
                'cash' => $sum('cash'),
                'card' => $sum('card'),
                'byRate' => collect(FiscalReport::RATES)->mapWithKeys(fn ($r) => [$r => ['turnover' => $sum("turnover_{$r}"), 'vat' => $sum("vat_{$r}")]]),
                'days' => $reports->count(),
                'average' => $reports->count() ? round($reports->avg('total'), 2) : 0,
                'best' => ($best = $reports->sortByDesc('total')->first()) ? ['date' => $best->date->format('Y-m-d'), 'total' => (float) $best->total] : null,
                'notDeposited' => round((float) FiscalReport::whereNull('deposited_at')->sum('cash'), 2),
                'purchases' => round((float) Purchase::whereBetween('date', [$from->toDateString(), $to->toDateString()])->sum('amount'), 2),
                'missing' => $missing,
            ],
            'openingDate' => $openingDay->format('Y-m-d'),
        ]);
    }

    public function create(Request $request): Response
    {
        $date = $request->date('date')?->format('Y-m-d') ?? today()->format('Y-m-d');
        if ($existing = FiscalReport::whereDate('date', $date)->first()) {
            return $this->edit($existing);
        }

        return Inertia::render('Admin/FiscalReports/Form', ['report' => null, 'date' => $date, 'rates' => FiscalReport::RATES]);
    }

    public function store(Request $request): RedirectResponse
    {
        $report = FiscalReport::create([...$this->validated($request), 'user_id' => $request->user()->id]);

        return redirect()->route('admin.fiscal.index', ['month' => $report->date->format('Y-m')])
            ->with('success', 'Дневниот промет е зачуван.');
    }

    public function edit(FiscalReport $fiscal): Response
    {
        return Inertia::render('Admin/FiscalReports/Form', ['report' => $fiscal, 'date' => null, 'rates' => FiscalReport::RATES]);
    }

    public function update(Request $request, FiscalReport $fiscal): RedirectResponse
    {
        $fiscal->update($this->validated($request, $fiscal));

        return redirect()->route('admin.fiscal.index', ['month' => $fiscal->date->format('Y-m')])
            ->with('success', 'Дневниот промет е ажуриран.');
    }

    public function destroy(FiscalReport $fiscal): RedirectResponse
    {
        $fiscal->delete();

        return redirect()->route('admin.fiscal.index', ['month' => $fiscal->date->format('Y-m')])->with('success', 'Извештајот е избришан.');
    }

    /** Record that the cash of several days was deposited to the bank. */
    public function deposit(Request $request): RedirectResponse
    {
        $data = $request->validate(['ids' => ['required', 'array'], 'ids.*' => ['integer'], 'deposited_at' => ['required', 'date']]);
        $count = FiscalReport::whereIn('id', $data['ids'])->whereNull('deposited_at')->update(['deposited_at' => $data['deposited_at']]);

        return back()->with('success', "Уплатата е запишана за {$count} дена.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?FiscalReport $report = null): array
    {
        $rules = [
            'date' => ['required', 'date', Rule::unique('fiscal_reports', 'date')->ignore($report)],
            'z_number' => ['nullable', 'string', 'max:20'],
            'cash' => ['nullable', 'numeric', 'min:0'],
            'card' => ['nullable', 'numeric', 'min:0'],
            'deposited_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
        foreach (FiscalReport::RATES as $rate) {
            $rules["turnover_{$rate}"] = ['nullable', 'numeric', 'min:0'];
            $rules["vat_{$rate}"] = ['nullable', 'numeric', 'min:0', "lte:turnover_{$rate}"];
        }

        $data = $request->validate($rules, [
            'date.unique' => 'За овој ден веќе има внесен промет.',
        ]);

        foreach (FiscalReport::RATES as $rate) {
            $data["turnover_{$rate}"] = (float) ($data["turnover_{$rate}"] ?? 0);
            // VAT left empty is calculated from the gross turnover.
            $data["vat_{$rate}"] = isset($data["vat_{$rate}"]) ? (float) $data["vat_{$rate}"] : FiscalReport::vatFromGross($data["turnover_{$rate}"], $rate);
        }

        if (collect(FiscalReport::RATES)->sum(fn ($r) => $data["turnover_{$r}"]) <= 0) {
            throw ValidationException::withMessages(['turnover_18' => 'Внеси промет барем по една стапка.']);
        }

        return $data;
    }
}
