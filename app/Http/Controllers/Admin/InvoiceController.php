<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoicePayment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class InvoiceController extends Controller
{
    public function index(Request $request): Response
    {
        $year = (int) ($request->query('year') ?: now()->year);
        $filters = ['year' => $year, 'type' => $request->query('type'), 'status' => $request->query('status'), 'client' => $request->query('client')];

        $invoices = Invoice::query()
            ->whereBetween('date', ["{$year}-01-01", "{$year}-12-31"])
            ->when(isset(Invoice::TYPES[(string) $filters['type']]), fn ($q) => $q->where('type', $filters['type']))
            ->when($filters['client'], fn ($q, $id) => $q->where('client_id', $id))
            ->orderByDesc('date')->orderByDesc('id')
            ->get()
            ->when(isset(Invoice::STATUSES[(string) $filters['status']]), fn ($c) => $c->where('status', $filters['status'])->values());

        $real = $invoices->where('type', '!=', 'proforma');

        return Inertia::render('Admin/Invoices/Index', [
            'invoices' => $invoices,
            'totals' => [
                'total' => round($real->sum('total'), 2),
                'vat' => round($real->sum('vat'), 2),
                'paid' => round($real->sum('paid'), 2),
                'open' => round($real->sum('balance'), 2),
                'overdue' => round($real->where('is_overdue', true)->sum('balance'), 2),
            ],
            'filters' => $filters,
            'years' => range(now()->year + 1, 2026),
            'types' => Invoice::TYPES,
            'statuses' => Invoice::STATUSES,
            'clients' => Client::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create(Request $request): Response
    {
        $type = isset(Invoice::TYPES[(string) $request->query('type')]) ? $request->query('type') : 'invoice';

        return Inertia::render('Admin/Invoices/Form', [
            'invoice' => null,
            'defaults' => [
                'type' => $type,
                'number' => Invoice::nextNumber($type, now()->year),
                'date' => today()->format('Y-m-d'),
                'due_date' => today()->addDays(15)->format('Y-m-d'),
            ],
            ...$this->options(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $invoice = DB::transaction(function () use ($request) {
            [$data, $items] = $this->validated($request);
            $invoice = Invoice::create([...$data, 'created_by' => $request->user()->id]);
            $this->saveItems($invoice, $items);

            return $invoice;
        });

        return redirect()->route('admin.invoices.show', $invoice)->with('success', "Фактурата {$invoice->number} е зачувана.");
    }

    public function show(Invoice $invoice): Response
    {
        return Inertia::render('Admin/Invoices/Show', [
            'invoice' => $invoice->load('items', 'payments'),
            'types' => Invoice::TYPES,
            'statuses' => Invoice::STATUSES,
            'methods' => InvoicePayment::METHODS,
            'today' => today()->format('Y-m-d'),
        ]);
    }

    public function print(Invoice $invoice): Response
    {
        return Inertia::render('Admin/Invoices/Print', [
            'invoice' => $invoice->load('items', 'payments'),
            'types' => Invoice::TYPES,
            'company' => config('bar.company'),
            'vatRates' => Invoice::VAT_RATES,
        ]);
    }

    public function edit(Invoice $invoice): Response
    {
        return Inertia::render('Admin/Invoices/Form', ['invoice' => $invoice->load('items'), 'defaults' => null, ...$this->options()]);
    }

    public function update(Request $request, Invoice $invoice): RedirectResponse
    {
        DB::transaction(function () use ($request, $invoice) {
            [$data, $items] = $this->validated($request, $invoice);
            $invoice->update($data);
            $invoice->items()->delete();
            $this->saveItems($invoice, $items);
        });

        return redirect()->route('admin.invoices.show', $invoice)->with('success', "Фактурата {$invoice->number} е ажурирана.");
    }

    public function destroy(Invoice $invoice): RedirectResponse
    {
        if ($invoice->payments()->exists()) {
            return back()->with('error', 'Фактурата има уплати. Прво избриши ги уплатите.');
        }
        $invoice->delete();

        return redirect()->route('admin.invoices.index')->with('success', 'Фактурата е избришана.');
    }

    public function storePayment(Request $request, Invoice $invoice): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date'],
            'method' => ['required', Rule::in(array_keys(InvoicePayment::METHODS))],
            'amount' => ['required', 'numeric', 'gt:0'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);
        $invoice->payments()->create($data);
        $invoice->unsetRelation('payments')->recalculate();

        return back()->with('success', 'Уплатата е запишана.');
    }

    public function destroyPayment(Invoice $invoice, InvoicePayment $payment): RedirectResponse
    {
        abort_unless($payment->invoice_id === $invoice->id, 404);
        $payment->delete();
        $invoice->unsetRelation('payments')->recalculate();

        return back()->with('success', 'Уплатата е избришана.');
    }

    /**
     * @return array{0: array<string, mixed>, 1: array<int, array<string, mixed>>}
     */
    private function validated(Request $request, ?Invoice $invoice = null): array
    {
        $data = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'type' => ['required', Rule::in(array_keys(Invoice::TYPES))],
            'number' => ['required', 'string', 'max:20', Rule::unique('invoices')->where('type', $request->input('type'))->ignore($invoice)],
            'date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit' => ['required', 'string', 'max:12'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.vat_rate' => ['required', Rule::in(Invoice::VAT_RATES)],
            'items.*.discount' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ], [
            'number.unique' => 'Овој број веќе постои.',
            'items.required' => 'Додај барем една ставка.',
        ]);

        $items = $data['items'];
        unset($data['items']);

        // Snapshot the buyer, so later edits to the client don't change issued invoices.
        $client = Client::findOrFail($data['client_id']);
        $data += [
            'client_name' => $client->name,
            'client_tax_number' => $client->tax_number,
            'client_address' => $client->address,
            'client_city' => $client->city,
        ];

        return [$data, $items];
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function saveItems(Invoice $invoice, array $items): void
    {
        foreach (array_values($items) as $i => $item) {
            $discount = (float) ($item['discount'] ?? 0);
            $invoice->items()->create([
                'description' => $item['description'],
                'quantity' => $item['quantity'],
                'unit' => $item['unit'],
                'unit_price' => $item['unit_price'],
                'vat_rate' => (int) $item['vat_rate'],
                'discount' => $discount,
                'position' => $i,
                ...InvoiceItem::amounts((float) $item['quantity'], (float) $item['unit_price'], (int) $item['vat_rate'], $discount),
            ]);
        }
        $invoice->unsetRelation('items')->recalculate();
    }

    /**
     * @return array<string, mixed>
     */
    private function options(): array
    {
        return [
            'clients' => Client::orderBy('name')->get(['id', 'name', 'tax_number', 'city']),
            'types' => Invoice::TYPES,
            'vatRates' => Invoice::VAT_RATES,
            'units' => Invoice::UNITS,
        ];
    }
}
