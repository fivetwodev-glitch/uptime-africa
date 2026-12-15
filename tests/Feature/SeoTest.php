<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_has_description_canonical_and_structured_data(): void
    {
        config(['app.url' => 'https://uptimeafrica.online']);

        $this->get('/')
            ->assertOk()
            ->assertSee('<meta name="description"', false)
            ->assertSee('<link rel="canonical" href="https://uptimeafrica.online/">', false)
            ->assertSee('<meta property="og:title"', false)
            ->assertSee('<meta name="robots" content="index, follow">', false)
            ->assertSee('"@type":"FAQPage"', false)
            ->assertSee('Questions fréquentes');
    }

    public function test_pricing_page_lists_public_plans(): void
    {
        $this->get('/tarifs')
            ->assertOk()
            ->assertSee('Tarifs de la surveillance de sites web')
            ->assertSee('Starter')
            ->assertSee('Pro')
            ->assertSee('Business');
    }

    public function test_sitemap_lists_public_pages(): void
    {
        config(['app.url' => 'https://uptimeafrica.online']);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<loc>https://uptimeafrica.online/</loc>', false)
            ->assertSee('<loc>https://uptimeafrica.online/tarifs</loc>', false)
            ->assertSee('<loc>https://uptimeafrica.online/inscription</loc>', false);
    }

    public function test_login_page_is_not_indexed(): void
    {
        $this->get('/connexion')->assertOk()->assertSee('<meta name="robots" content="noindex, follow">', false);
    }

    public function test_www_redirects_to_main_domain_in_production(): void
    {
        config(['app.url' => 'https://uptimeafrica.online']);
        $this->app['env'] = 'production';

        $this->get('https://www.uptimeafrica.online/tarifs?x=1')
            ->assertStatus(301)
            ->assertRedirect('https://uptimeafrica.online/tarifs?x=1');
    }

    public function test_main_domain_is_not_redirected(): void
    {
        config(['app.url' => 'https://uptimeafrica.online']);
        $this->app['env'] = 'production';

        $this->get('https://uptimeafrica.online/tarifs')->assertOk();
    }
}
