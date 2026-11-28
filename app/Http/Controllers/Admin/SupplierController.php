<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SupplierController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Suppliers/Index', [
            'suppliers' => Supplier::withCount('purchases')
                ->withSum('purchases', 'amount')
                ->withSum(['purchases as unpaid_sum' => fn ($q) => $q->unpaid()], 'amount')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Suppliers/Form', ['supplier' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $supplier = Supplier::create($this->validated($request));

        if ($request->boolean('quick')) {
            return back()->with('success', "{$supplier->name} е додаден.");
        }

        return redirect()->route('admin.suppliers.index')->with('success', "{$supplier->name} е зачуван.");
    }

    public function edit(Supplier $supplier): Response
    {
        return Inertia::render('Admin/Suppliers/Form', ['supplier' => $supplier]);
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $supplier->update($this->validated($request, $supplier));

        return redirect()->route('admin.suppliers.index')->with('success', "{$supplier->name} е ажуриран.");
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        if ($supplier->purchases()->exists()) {
            return back()->with('error', 'Добавувачот има набавки и не може да се избрише.');
        }
        $supplier->delete();

        return redirect()->route('admin.suppliers.index')->with('success', 'Добавувачот е избришан.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Supplier $supplier = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:suppliers,name'.($supplier ? ','.$supplier->id : '')],
            'company_name' => ['nullable', 'string', 'max:255'],
            'tax_number' => ['nullable', 'string', 'max:40'],
            'bank_account' => ['nullable', 'string', 'max:40'],
            'bank' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
