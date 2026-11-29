<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ComingSoonTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['bar.coming_soon' => true]);
    }

    public function test_visitors_see_only_the_coming_soon_page(): void
    {
        $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('ComingSoon')
            ->where('bar.name', '1212 Vinyl Bar')
        );
    }

    public function test_other_public_pages_redirect_home(): void
    {
        $this->get('/nastani')->assertRedirect('/');
        $this->get('/dj-skola')->assertRedirect('/');
        $this->post('/dj-skola/prijava', [])->assertRedirect('/');
    }

    public function test_login_and_admin_still_work(): void
    {
        $this->get('/login')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Auth/Login'));
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/up')->assertOk();
    }

    public function test_logged_in_staff_still_see_the_full_site(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/')
            ->assertInertia(fn (Assert $page) => $page->component('Home'));
    }

    public function test_full_site_returns_when_switched_off(): void
    {
        config(['bar.coming_soon' => false]);

        $this->get('/')->assertInertia(fn (Assert $page) => $page->component('Home'));
        $this->get('/nastani')->assertOk();
    }
}
