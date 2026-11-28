<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnrollmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitor_can_sign_up_for_a_course(): void
    {
        $course = Course::factory()->create();

        $this->from('/dj-skola')->post('/dj-skola/prijava', [
            'course_id' => $course->id,
            'name' => 'Ана Петрова',
            'email' => 'ana@example.com',
            'phone' => '070 000 000',
            'level' => 'beginner',
            'message' => 'Попладне ми одговара',
        ])->assertRedirect('/dj-skola')->assertSessionHas('success');

        $this->assertDatabaseHas('enrollments', ['email' => 'ana@example.com', 'status' => 'new', 'course_id' => $course->id]);
    }

    public function test_sign_up_is_validated_in_macedonian(): void
    {
        $this->post('/dj-skola/prijava', ['level' => 'beginner'])
            ->assertSessionHasErrors(['course_id', 'name', 'email']);

        $this->assertStringContainsString('задолжително', session('errors')->first('name'));
        $this->assertSame(0, Enrollment::count());
    }

    public function test_inactive_courses_cannot_be_chosen(): void
    {
        $course = Course::factory()->create(['is_active' => false]);

        $this->post('/dj-skola/prijava', [
            'course_id' => $course->id, 'name' => 'X', 'email' => 'x@example.com', 'level' => 'beginner',
        ])->assertSessionHasErrors('course_id');
    }

    public function test_honeypot_silently_drops_bots(): void
    {
        $course = Course::factory()->create();

        $this->post('/dj-skola/prijava', [
            'course_id' => $course->id, 'name' => 'Bot', 'email' => 'bot@example.com', 'level' => 'beginner', 'website' => 'spam.example',
        ])->assertSessionHas('success');

        $this->assertSame(0, Enrollment::count());
    }
}
