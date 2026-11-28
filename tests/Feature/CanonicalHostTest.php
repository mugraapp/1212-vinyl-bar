<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CanonicalHostTest extends TestCase
{
    use RefreshDatabase;

    public function test_secondary_domain_redirects_to_main_domain_in_production(): void
    {
        config(['app.url' => 'https://1212vinyl.mk']);
        $this->app['env'] = 'production';

        $this->get('http://1212.mk/nastani?x=1')
            ->assertStatus(301)
            ->assertRedirect('https://1212vinyl.mk/nastani?x=1');

        $this->get('https://1212vinyl.mk/')->assertOk();
    }

    public function test_no_redirect_outside_production(): void
    {
        config(['app.url' => 'https://1212vinyl.mk']);

        $this->get('http://1212.mk/')->assertOk();
    }
}
