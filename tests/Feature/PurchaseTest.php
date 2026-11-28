<?php

namespace Tests\Feature;

use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PurchaseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    public function test_cash_purchase_is_paid_on_the_spot(): void
    {
        $supplier = Supplier::factory()->create();

        $this->post('/admin/purchases', [
            'supplier_id' => $supplier->id,
            'date' => '2027-02-10',
            'payment_type' => 'cash',
            'category' => 'coffee',
            'amount' => '1180',
            'tax' => '',
            'due_date' => '2027-03-01',
            'is_paid' => '0',
        ])->assertRedirect('/admin/purchases?month=2027-02');

        $p = Purchase::firstOrFail();
        $this->assertSame('2027-02-10', $p->paid_at->format('Y-m-d'));
        $this->assertNull($p->due_date);
        $this->assertSame('0.00', $p->tax);
        $this->assertNotNull($p->user_id);
    }

    public function test_invoice_needs_number_and_stays_unpaid_until_marked(): void
    {
        $supplier = Supplier::factory()->create();
        $base = ['supplier_id' => $supplier->id, 'date' => '2027-02-10', 'payment_type' => 'invoice', 'category' => 'drinks', 'amount' => '5900', 'tax' => '900'];

        $this->post('/admin/purchases', $base)->assertSessionHasErrors('document_number');
        $this->post('/admin/purchases', [...$base, 'tax' => '9999', 'document_number' => '1'])->assertSessionHasErrors('tax');

        Storage::fake('local');
        $this->post('/admin/purchases', [...$base, 'document_number' => 'F-12/27', 'due_date' => '2027-02-25',
            'attachment' => UploadedFile::fake()->image('faktura.jpg')])->assertRedirect();

        $p = Purchase::firstOrFail();
        $this->assertFalse($p->is_paid);
        Storage::disk('local')->assertExists($p->attachment_path);
        $this->get("/admin/purchases/{$p->id}/attachment")->assertOk();

        $this->post('/admin/purchases/mark-paid', ['ids' => [$p->id]])->assertSessionHas('success');
        $this->assertTrue($p->fresh()->is_paid);

        $this->delete("/admin/purchases/{$p->id}");
        Storage::disk('local')->assertMissing($p->attachment_path);
    }

    public function test_index_filters_month_and_totals(): void
    {
        $a = Supplier::factory()->create();
        Purchase::factory()->for($a)->create(['date' => '2027-02-01', 'amount' => 1000, 'tax' => 100, 'payment_type' => 'cash']);
        Purchase::factory()->for($a)->invoice()->create(['date' => '2027-02-04', 'amount' => 2000, 'tax' => 300, 'category' => 'drinks']);
        Purchase::factory()->for($a)->invoice()->create(['date' => '2027-01-20', 'amount' => 500]);

        $this->get('/admin/purchases?month=2027-02')->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Purchases/Index')
            ->has('purchases.data', 2)
            ->where('totals.amount', 3000)
            ->where('totals.tax', 400)
            ->where('totals.unpaidAll', 2500)
            ->where('totals.unpaidCount', 2)
        );

        $this->get('/admin/purchases?month=2027-02&payment_type=invoice')->assertInertia(fn (Assert $page) => $page->has('purchases.data', 1));

        // Unpaid defaults to all months.
        $this->get('/admin/purchases?status=unpaid')->assertInertia(fn (Assert $page) => $page
            ->where('filters.month', 'all')
            ->has('purchases.data', 2)
        );
    }

    public function test_suppliers_with_purchases_cannot_be_deleted(): void
    {
        $this->from('/admin/purchases/create')->post('/admin/suppliers', ['name' => 'Lavazza', 'quick' => true])
            ->assertRedirect('/admin/purchases/create');
        $supplier = Supplier::firstOrFail();
        Purchase::factory()->for($supplier)->create();

        $this->delete("/admin/suppliers/{$supplier->id}")->assertSessionHas('error');
        $this->assertNotNull($supplier->fresh());

        $this->get('/admin/suppliers')->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Suppliers/Index')
            ->where('suppliers.0.purchases_count', 1)
        );
    }

    public function test_guests_cannot_reach_purchases(): void
    {
        auth()->logout();
        $this->get('/admin/purchases')->assertRedirect('/login');
    }
}
