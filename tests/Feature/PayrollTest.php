<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\PayrollEntry;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PayrollTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    public function test_month_calculation_uses_salary_shifts_and_hours(): void
    {
        $monthly = Employee::factory()->create(['name' => 'A', 'monthly_salary' => 32000]);
        $daily = Employee::factory()->daily(1600)->create(['name' => 'B']);
        $hourly = Employee::factory()->create(['name' => 'C', 'pay_type' => 'hourly', 'hourly_rate' => 200, 'monthly_salary' => null]);
        Shift::factory()->for($daily)->create(['date' => '2027-02-01']);
        Shift::factory()->for($daily)->create(['date' => '2027-02-28']);
        Shift::factory()->for($daily)->create(['date' => '2027-03-01']); // other month
        Shift::factory()->for($hourly)->create(['date' => '2027-02-10', 'start' => '16:00', 'end' => '20:30']);

        $this->get('/admin/payroll?month=2027-02')->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Payroll/Index')
            ->where('employees.0.earned.amount', 32000)
            ->where('employees.1.earned.amount', 3200)
            ->where('employees.1.earned.shifts', 2)
            ->where('employees.2.earned.amount', 900)
        );

        $this->post('/admin/payroll/charge-month', ['month' => '2027-02', 'employees' => [$monthly->id, $daily->id, $hourly->id]])
            ->assertSessionHas('success', 'Пресметани плати: 3.');
        // Charging twice does nothing.
        $this->post('/admin/payroll/charge-month', ['month' => '2027-02', 'employees' => [$monthly->id]])
            ->assertSessionHas('success', 'Пресметани плати: 0.');

        $entry = PayrollEntry::where('employee_id', $daily->id)->firstOrFail();
        $this->assertSame('2027-02-28', $entry->date->format('Y-m-d'));
        $this->assertSame('2 смени × 1 600', $entry->notes);
    }

    public function test_ledger_balance_goes_down_with_payments(): void
    {
        $e = Employee::factory()->create();
        PayrollEntry::factory()->for($e)->create(['type' => 'salary', 'amount' => 30000, 'date' => '2027-02-28']);

        $this->post('/admin/payroll', ['employee_id' => $e->id, 'type' => 'advance', 'date' => '2027-02-15', 'amount' => 5000])->assertSessionHasNoErrors();
        $this->post('/admin/payroll', ['employee_id' => $e->id, 'type' => 'bonus', 'date' => '2027-03-01', 'amount' => 2000]);
        $this->post('/admin/payroll', ['employee_id' => $e->id, 'type' => 'cash', 'date' => '2027-03-02', 'amount' => 0])->assertSessionHasErrors('amount');

        $this->get("/admin/payroll?month=2027-02&employee={$e->id}")->assertInertia(fn (Assert $page) => $page
            ->where('employees.0.balance', 27000)
            ->where('totalOwed', 27000)
            ->has('ledger', 3)
            ->where('ledger.0.type', 'bonus')     // newest first
            ->where('ledger.0.balance', 27000)
            ->where('ledger.2.type', 'advance')   // oldest: advance before salary
            ->where('ledger.2.balance', -5000)
        );

        $advance = PayrollEntry::where('type', 'advance')->firstOrFail();
        $this->assertSame('2027-02', $advance->period);
        $this->delete("/admin/payroll/{$advance->id}");
        $this->assertSame(2, PayrollEntry::count());
    }
}
