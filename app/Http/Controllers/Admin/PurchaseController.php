<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Purchase;
use App\Models\Supplier;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PurchaseController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only(['month', 'payment_type', 'category', 'supplier', 'status']);
        // "Unpaid" looks across all months by default; otherwise the current month.
        $param = $filters['month'] ?? (($filters['status'] ?? null) === 'unpaid' ? 'all' : null);
        $month = $param === 'all' ? null : (rescue(fn () => CarbonImmutable::createFromFormat('!Y-m', (string) $param), null, false) ?: CarbonImmutable::now()->startOfMonth());
        $filters['month'] = $month?->format('Y-m') ?? 'all';

        $query = fn (): Builder => Purchase::query()
            ->when($month, fn ($q) => $q->whereBetween('date', [$month->startOfMonth()->toDateString(), $month->endOfMonth()->toDateString()]))
            ->when(isset(Purchase::PAYMENT_TYPES[$filters['payment_type'] ?? '']), fn ($q) => $q->where('payment_type', $filters['payment_type']))
            ->when(isset(Purchase::CATEGORIES[$filters['category'] ?? '']), fn ($q) => $q->where('category', $filters['category']))
            ->when($filters['supplier'] ?? null, fn ($q, $id) => $q->where('supplier_id', $id))
            ->when(($filters['status'] ?? null) === 'unpaid', fn ($q) => $q->unpaid())
            ->when(($filters['status'] ?? null) === 'paid', fn ($q) => $q->whereNotNull('paid_at'));

        return Inertia::render('Admin/Purchases/Index', [
            'purchases' => $query()->with('supplier:id,name')->orderByDesc('date')->orderByDesc('id')->paginate(50)->withQueryString(),
            'totals' => [
                'amount' => (float) $query()->sum('amount'),
                'tax' => (float) $query()->sum('tax'),
                'byPayment' => $query()->selectRaw('payment_type, sum(amount) as total')->groupBy('payment_type')->pluck('total', 'payment_type'),
                'byCategory' => $query()->selectRaw('category, sum(amount) as total')->groupBy('category')->orderByDesc('total')->pluck('total', 'category'),
                'unpaidAll' => (float) Purchase::unpaid()->sum('amount'),
                'unpaidCount' => Purchase::unpaid()->count(),
            ],
            'filters' => $filters,
            ...$this->options(),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Admin/Purchases/Form', [
            'purchase' => null,
            'defaults' => [
                'date' => $request->date('date')?->format('Y-m-d') ?? today()->format('Y-m-d'),
                'payment_type' => isset(Purchase::PAYMENT_TYPES[(string) $request->query('payment_type')]) ? $request->query('payment_type') : 'cash',
            ],
            ...$this->options(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $purchase = Purchase::create([...$this->validated($request), 'user_id' => $request->user()->id]);

        return $this->redirect($request, $purchase)->with('success', 'Набавката е зачувана.');
    }

    public function edit(Purchase $purchase): Response
    {
        return Inertia::render('Admin/Purchases/Form', ['purchase' => $purchase, 'defaults' => null, ...$this->options()]);
    }

    public function update(Request $request, Purchase $purchase): RedirectResponse
    {
        $purchase->update($this->validated($request, $purchase));

        return $this->redirect($request, $purchase)->with('success', 'Набавката е ажурирана.');
    }

    public function destroy(Purchase $purchase): RedirectResponse
    {
        if ($purchase->attachment_path) {
            Storage::delete($purchase->attachment_path);
        }
        $purchase->delete();

        return back()->with('success', 'Набавката е избришана.');
    }

    /** Mark several purchases paid at once (like "плати ги" in dosie). */
    public function markPaid(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'max:200'],
            'ids.*' => ['integer'],
            'paid_at' => ['nullable', 'date'],
        ]);

        $count = Purchase::whereIn('id', $data['ids'])->unpaid()->update(['paid_at' => $data['paid_at'] ?? today()]);

        return back()->with('success', "Означени како платени: {$count}.");
    }

    public function attachment(Purchase $purchase): StreamedResponse
    {
        abort_unless($purchase->attachment_path && Storage::exists($purchase->attachment_path), 404);

        return Storage::response($purchase->attachment_path);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Purchase $purchase = null): array
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'date' => ['required', 'date'],
            'payment_type' => ['required', Rule::in(array_keys(Purchase::PAYMENT_TYPES))],
            'category' => ['required', Rule::in(array_keys(Purchase::CATEGORIES))],
            'document_number' => ['nullable', 'required_if:payment_type,invoice', 'string', 'max:80'],
            'amount' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'tax' => ['nullable', 'numeric', 'min:0', 'lte:amount'],
            'due_date' => ['nullable', 'date', 'after_or_equal:date'],
            'is_paid' => ['boolean'],
            'paid_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,heic,pdf', 'max:10240'],
            'remove_attachment' => ['boolean'],
            'stay' => ['boolean'],
        ], [
            'document_number.required_if' => 'Внеси број на фактура.',
        ]);

        $data['tax'] ??= 0;

        // Cash and fiscal-receipt purchases are paid on the spot.
        if (in_array($data['payment_type'], Purchase::PAID_ON_THE_SPOT, true)) {
            $data['paid_at'] = $data['date'];
            $data['due_date'] = null;
        } elseif (! ($data['is_paid'] ?? false)) {
            $data['paid_at'] = null;
        } else {
            $data['paid_at'] ??= $purchase?->paid_at ?? today();
        }

        if (($data['remove_attachment'] ?? false) || $request->hasFile('attachment')) {
            if ($purchase?->attachment_path) {
                Storage::delete($purchase->attachment_path);
            }
            $data['attachment_path'] = null;
        }
        if ($request->hasFile('attachment')) {
            $data['attachment_path'] = $request->file('attachment')->store('purchases');
        }

        unset($data['is_paid'], $data['attachment'], $data['remove_attachment'], $data['stay']);

        return $data;
    }

    private function redirect(Request $request, Purchase $purchase): RedirectResponse
    {
        // "Save and add another" keeps the date and payment type for quick entry of a pile of receipts.
        if ($request->boolean('stay')) {
            return redirect()->route('admin.purchases.create', [
                'date' => $purchase->date->format('Y-m-d'),
                'payment_type' => $purchase->payment_type,
            ]);
        }

        return redirect()->route('admin.purchases.index', ['month' => $purchase->date->format('Y-m')]);
    }

    /**
     * @return array<string, mixed>
     */
    private function options(): array
    {
        return [
            'suppliers' => Supplier::orderBy('name')->get(['id', 'name']),
            'paymentTypes' => Purchase::PAYMENT_TYPES,
            'categories' => Purchase::CATEGORIES,
            'paidOnTheSpot' => Purchase::PAID_ON_THE_SPOT,
        ];
    }
}
