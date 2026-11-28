<?php

namespace Tests\Feature;

use App\Models\FiscalReport;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FiscalReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    public function test_daily_report_computes_vat_and_totals(): void
    {
        $this->post('/admin/fiscal', [
            'date' => '2027-02-15',
            'turnover_18' => '11800',
            'vat_18' => '',
            'turnover_10' => '1100',
            'vat_10' => '100',
            'turnover_5' => '',
            'turnover_0' => '500',
            'cash' => '9000',
            'card' => '4400',
        ])->assertRedirect('/admin/fiscal?month=2027-02');

        $r = FiscalReport::firstOrFail();
        $this->assertSame('1800.00', $r->vat_18);
        $this->assertSame('13400.00', $r->total);
        $this->assertSame('1900.00', $r->total_vat);
        $this->assertSame('0.00', $r->vat_0);
    }

    public function test_one_report_per_day_and_turnover_required(): void
    {
        FiscalReport::factory()->create(['date' => '2027-02-15']);

        $this->post('/admin/fiscal', ['date' => '2027-02-15', 'turnover_18' => 100])->assertSessionHasErrors('date');
        $this->post('/admin/fiscal', ['date' => '2027-02-16'])->assertSessionHasErrors('turnover_18');
        $this->post('/admin/fiscal', ['date' => '2027-02-16', 'turnover_18' => 100, 'vat_18' => 500])->assertSessionHasErrors('vat_18');

        // Opening "create" for a day that has a report opens that report.
        $this->get('/admin/fiscal/create?date=2027-02-15')->assertInertia(fn (Assert $page) => $page
            ->component('Admin/FiscalReports/Form')
            ->where('report.date', '2027-02-15')
        );
    }

    public function test_month_view_totals_missing_days_and_deposit(): void
    {
        Carbon::setTestNow('2027-02-20 15:00');
        $a = FiscalReport::factory()->create(['date' => '2027-02-15', 'cash' => 5000]);
        $b = FiscalReport::factory()->create(['date' => '2027-02-16', 'turnover_18' => 23600, 'vat_18' => 3600, 'cash' => 7000]);
        Purchase::factory()->create(['date' => '2027-02-01', 'amount' => 4000]);
        FiscalReport::factory()->create(['date' => '2027-01-31']);

        $this->get('/admin/fiscal?month=2027-02')->assertInertia(fn (Assert $page) => $page
            ->component('Admin/FiscalReports/Index')
            ->has('days', 28)
            ->where('totals.total', 35400)
            ->where('totals.average', 17700)
            ->where('totals.best.date', '2027-02-16')
            ->where('totals.purchases', 4000)
            ->where('totals.notDeposited', 20000) // all months, incl. 31 Jan
            ->where('totals.missing', 4) // 17, 18, 19, 20 Feb; days before opening don't count
        );

        $this->post('/admin/fiscal/deposit', ['ids' => [$a->id, $b->id], 'deposited_at' => '2027-02-20'])->assertSessionHas('success');
        $this->assertSame('2027-02-20', $a->fresh()->deposited_at->format('Y-m-d'));

        $this->delete("/admin/fiscal/{$a->id}")->assertRedirect('/admin/fiscal?month=2027-02');
        $this->assertSame(1, FiscalReport::count());
    }
}
