<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_is_displayed_in_french(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('<html lang="fr"', false)
            ->assertSee('surveille les sites web de vos clients')
            ->assertSee('Starter');
    }

    public function test_health_endpoint_responds(): void
    {
        $this->get('/up')->assertOk();
    }
}
