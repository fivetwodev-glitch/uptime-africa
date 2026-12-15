<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** Pages publiques destinées aux moteurs de recherche. */
class PublicPageController extends Controller
{
    public function pricing(): View
    {
        return view('pages.pricing', [
            'plans' => Plan::where('is_public', true)->where('is_active', true)->ordered()->get(),
        ]);
    }

    public function sitemap(): Response
    {
        $base = rtrim((string) config('app.url'), '/');
        $urls = [
            ['loc' => $base.'/', 'priority' => '1.0'],
            ['loc' => $base.route('pricing', absolute: false), 'priority' => '0.8'],
            ['loc' => $base.route('register', absolute: false), 'priority' => '0.6'],
        ];

        return response()
            ->view('pages.sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
