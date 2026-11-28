<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Event;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ScheduleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    public function test_employee_needs_the_rate_for_their_pay_type(): void
    {
        $this->post('/admin/employees', ['name' => 'Ана', 'position' => 'barista', 'pay_type' => 'daily'])
            ->assertSessionHasErrors('daily_rate');

        $this->post('/admin/employees', ['name' => 'Ана', 'position' => 'barista', 'pay_type' => 'daily', 'daily_rate' => 1500, 'is_active' => true])
            ->assertRedirect('/admin/employees');
        $this->assertSame('1500.00', Employee::first()->daily_rate);
    }

    public function test_week_view_shows_shifts_hours_and_events(): void
    {
        $ana = Employee::factory()->create(['name' => 'Ана']);
        Employee::factory()->create(['is_active' => false]);
        Shift::factory()->for($ana)->create(['date' => '2027-02-15', 'start' => '11:30', 'end' => '16:00']); // Monday
        Shift::factory()->for($ana)->create(['date' => '2027-02-21', 'start' => '16:00', 'end' => '20:30']); // Sunday
        Shift::factory()->for($ana)->create(['date' => '2027-02-24']); // next week
        Event::factory()->create(['starts_at' => '2027-02-19 17:00']);

        $this->get('/admin/schedule?week=2027-02-17')->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Schedule/Index')
            ->where('week', '2027-02-15')
            ->where('days.6', '2027-02-21')
            ->has('employees', 1)
            ->has('shifts', 2)
            ->where('shifts.0.hours', 4.5)
            ->where('events.0.date', '2027-02-19')
        );
    }

    public function test_shift_can_be_added_edited_removed_without_double_booking(): void
    {
        $ana = Employee::factory()->create();
        $base = ['employee_id' => $ana->id, 'date' => '2027-02-15', 'start' => '11:30', 'end' => '20:30'];

        $this->from('/admin/schedule')->post('/admin/shifts', $base)->assertRedirect('/admin/schedule');
        $this->post('/admin/shifts', $base)->assertSessionHasErrors('start');
        $this->post('/admin/shifts', [...$base, 'start' => '25:00'])->assertSessionHasErrors('start');

        $shift = Shift::firstOrFail();
        $this->assertSame(9.0, $shift->hours);
        $this->put("/admin/shifts/{$shift->id}", [...$base, 'end' => '16:00', 'position' => 'shop'])->assertSessionHasNoErrors();
        $this->assertSame('shop', $shift->fresh()->position);

        $this->delete("/admin/shifts/{$shift->id}");
        $this->assertSame(0, Shift::count());
    }

    public function test_copy_previous_week_skips_existing_and_inactive(): void
    {
        $ana = Employee::factory()->create();
        $gone = Employee::factory()->create(['is_active' => false]);
        Shift::factory()->for($ana)->create(['date' => '2027-02-15']);
        Shift::factory()->for($ana)->create(['date' => '2027-02-16', 'start' => '16:00', 'end' => '20:30']);
        Shift::factory()->for($gone)->create(['date' => '2027-02-16']);
        Shift::factory()->for($ana)->create(['date' => '2027-02-22']); // already planned

        $this->post('/admin/schedule/copy-week', ['week' => '2027-02-22'])->assertSessionHas('success', 'Копирани 1 смени од минатата недела.');
        $this->assertTrue(Shift::whereDate('date', '2027-02-23')->where('start', '16:00')->exists());
        $this->assertSame(5, Shift::count());
    }

    public function test_employee_with_shifts_is_deactivated_not_deleted(): void
    {
        $ana = Employee::factory()->create();
        Shift::factory()->for($ana)->create();

        $this->delete("/admin/employees/{$ana->id}");
        $this->assertFalse($ana->fresh()->is_active);
    }
}
