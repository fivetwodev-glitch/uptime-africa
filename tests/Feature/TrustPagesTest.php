<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrustPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_are_displayed_and_linked_from_home(): void
    {
        $home = $this->get('/')->assertOk();

        foreach (['/a-propos', '/contact', '/mentions-legales', '/confidentialite'] as $path) {
            $home->assertSee($path.'"', false);
            $this->get($path)->assertOk()->assertSee('<h1', false);
        }
    }

    public function test_publisher_details_are_shown_only_when_defined(): void
    {
        config(['uptime.publisher.name' => 'Société Test', 'uptime.publisher.phone' => null, 'uptime.support_email' => 'contact@example.com']);

        $this->get('/mentions-legales')->assertSee('Société Test')->assertSee('un service de Société Test')->assertSee('contact@example.com')->assertDontSee('Téléphone');
    }

    public function test_robots_txt_follows_app_url(): void
    {
        config(['app.url' => 'https://nouveau.example']);

        $this->get('/robots.txt')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('Disallow: /admin')
            ->assertSee('Sitemap: https://nouveau.example/sitemap.xml');
    }

    public function test_legacy_domain_redirects_to_the_same_page(): void
    {
        $this->moveDomain();

        foreach (['ancien.example', 'www.ancien.example', 'www.nouveau.example'] as $host) {
            $this->get("https://$host/contact?x=1")->assertStatus(301)->assertRedirect('https://nouveau.example/contact?x=1');
        }
        $this->get('https://nouveau.example/contact')->assertOk();
    }

    public function test_webhooks_still_answer_on_the_legacy_domain(): void
    {
        $this->moveDomain();

        $this->get('https://ancien.example/webhooks/saspay')->assertOk();
    }

    private function moveDomain(): void
    {
        config(['app.url' => 'https://nouveau.example', 'app.legacy_hosts' => ['ancien.example', 'nouveau.example']]);
        $this->app['env'] = 'production';
    }
}
