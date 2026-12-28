<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** Pages publiques destinées aux moteurs de recherche. */
class PublicPageController extends Controller
{
    public function home(): View
    {
        return view('home', ['plans' => $this->publicPlans()]);
    }

    public function pricing(): View
    {
        return view('pages.pricing', ['plans' => $this->publicPlans()]);
    }

    /** @return Collection<int, Plan> */
    private function publicPlans(): Collection
    {
        return Plan::where('is_public', true)->where('is_active', true)->ordered()->get();
    }

    public function about(): View
    {
        return view('pages.about', $this->identity());
    }

    public function contact(): View
    {
        return view('pages.contact', $this->identity());
    }

    public function legal(): View
    {
        return view('pages.legal', $this->identity());
    }

    public function privacy(): View
    {
        return view('pages.privacy', $this->identity());
    }

    /** Généré (et non statique) pour que l'adresse du sitemap suive APP_URL. */
    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /webhooks/',
            'Disallow: /declencheur/',
            'Disallow: /reinitialisation/',
            '',
            'Sitemap: '.rtrim((string) config('app.url'), '/').'/sitemap.xml',
        ];

        return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    /** @return array{publisher: array<string, ?string>, contactEmail: ?string} */
    private function identity(): array
    {
        return [
            'publisher' => (array) config('uptime.publisher'),
            'contactEmail' => config('uptime.support_email') ?: config('mail.from.address'),
        ];
    }

    public function sitemap(): Response
    {
        $base = rtrim((string) config('app.url'), '/');
        $urls = [
            ['loc' => $base.'/', 'priority' => '1.0'],
            ['loc' => $base.route('pricing', absolute: false), 'priority' => '0.8'],
            ['loc' => $base.route('register', absolute: false), 'priority' => '0.6'],
            ['loc' => $base.route('about', absolute: false), 'priority' => '0.5'],
            ['loc' => $base.route('contact', absolute: false), 'priority' => '0.5'],
            ['loc' => $base.route('legal', absolute: false), 'priority' => '0.2'],
            ['loc' => $base.route('privacy', absolute: false), 'priority' => '0.2'],
        ];

        return response()
            ->view('pages.sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
