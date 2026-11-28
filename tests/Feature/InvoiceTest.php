<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InvoiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    private function payload(Client $client, array $overrides = []): array
    {
        return [
            'client_id' => $client->id,
            'type' => 'invoice',
            'number' => '001/2027',
            'date' => '2027-02-20',
            'due_date' => '2027-03-07',
            'items' => [
                ['description' => 'DJ сет', 'quantity' => 1, 'unit' => 'услуга', 'unit_price' => 10000, 'vat_rate' => 18],
                ['description' => 'Кафе', 'quantity' => 20, 'unit' => 'ком', 'unit_price' => 100, 'vat_rate' => 10, 'discount' => 10],
            ],
            ...$overrides,
        ];
    }

    public function test_invoice_totals_snapshot_and_next_number(): void
    {
        $client = Client::factory()->create(['name' => 'Kismet ДООЕЛ', 'tax_number' => '4030000000000']);

        $this->get('/admin/invoices/create')->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Invoices/Form')
            ->where('defaults.number', sprintf('001/%d', now()->year))
        );

        $this->post('/admin/invoices', $this->payload($client))->assertRedirect();
        $invoice = Invoice::with('items')->firstOrFail();

        // 10000 + 18% = 11800; 20 × 100 − 10% = 1800 + 10% = 1980
        $this->assertSame('11800.00', $invoice->subtotal);
        $this->assertSame('1980.00', $invoice->vat);
        $this->assertSame('13780.00', $invoice->total);
        $this->assertSame('1800.00', $invoice->items[1]->net);
        $this->assertSame('Kismet ДООЕЛ', $invoice->client_name);
        $this->assertSame('unpaid', $invoice->status);

        // Editing the client later does not change the issued invoice.
        $client->update(['name' => 'Kismet New']);
        $this->assertSame('Kismet ДООЕЛ', $invoice->fresh()->client_name);

        $this->assertSame('002/2027', Invoice::nextNumber('invoice', 2027));
        $this->assertSame('001/2027', Invoice::nextNumber('proforma', 2027));

        $this->post('/admin/invoices', $this->payload($client))->assertSessionHasErrors('number');
        $this->post('/admin/invoices', $this->payload($client, ['number' => '002/2027', 'items' => []]))->assertSessionHasErrors('items');
    }

    public function test_payments_change_status_and_block_delete(): void
    {
        $client = Client::factory()->create();
        $this->post('/admin/invoices', $this->payload($client));
        $invoice = Invoice::firstOrFail();

        $this->post("/admin/invoices/{$invoice->id}/payments", ['date' => '2027-02-25', 'method' => 'bank', 'amount' => 5000])->assertSessionHasNoErrors();
        $this->assertSame('partial', $invoice->fresh()->status);

        $this->post("/admin/invoices/{$invoice->id}/payments", ['date' => '2027-03-01', 'method' => 'cash', 'amount' => 8780]);
        $invoice->refresh();
        $this->assertSame('paid', $invoice->status);
        $this->assertSame(0.0, $invoice->balance);

        $this->delete("/admin/invoices/{$invoice->id}")->assertSessionHas('error');

        $payment = $invoice->payments()->latest('id')->first();
        $this->delete("/admin/invoices/{$invoice->id}/payments/{$payment->id}");
        $this->assertSame('partial', $invoice->fresh()->status);
    }

    public function test_update_replaces_items_and_index_totals(): void
    {
        $client = Client::factory()->create();
        $this->post('/admin/invoices', $this->payload($client));
        $invoice = Invoice::firstOrFail();

        $this->put("/admin/invoices/{$invoice->id}", $this->payload($client, [
            'items' => [['description' => 'Закуп', 'quantity' => 2, 'unit' => 'час', 'unit_price' => 5000, 'vat_rate' => 18]],
        ]))->assertRedirect("/admin/invoices/{$invoice->id}");

        $this->assertSame(1, $invoice->items()->count());
        $this->assertSame('11800.00', $invoice->fresh()->total);

        $this->post('/admin/invoices', $this->payload($client, ['type' => 'proforma', 'number' => '001/2027']))->assertSessionHasNoErrors();

        $this->get('/admin/invoices?year=2027')->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Invoices/Index')
            ->has('invoices', 2)
            ->where('totals.total', 11800)   // proforma not counted
            ->where('totals.overdue', 0)
        );

        $this->get("/admin/invoices/{$invoice->id}/print")->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Invoices/Print')
            ->has('company.name')
        );
    }

    public function test_company_details_are_not_shared_on_public_pages(): void
    {
        auth()->logout();
        $this->get('/')->assertInertia(fn (Assert $page) => $page->missing('bar.company'));
    }
}
