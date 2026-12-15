<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Une seule adresse pour Google : www.domaine → domaine (301), en production.
 * Le domaine de référence est celui d'APP_URL ; les autres hôtes ne sont pas touchés.
 */
class CanonicalHost
{
    public function handle(Request $request, Closure $next): Response
    {
        $canonical = parse_url((string) config('app.url'), PHP_URL_HOST);

        if (app()->isProduction() && $canonical
            && in_array($request->method(), ['GET', 'HEAD'], true)
            && strtolower($request->getHost()) === 'www.'.strtolower($canonical)) {
            return redirect()->away(rtrim((string) config('app.url'), '/').$request->getRequestUri(), 301);
        }

        return $next($request);
    }
}
