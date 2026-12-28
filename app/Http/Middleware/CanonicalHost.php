<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Une seule adresse pour Google : www.domaine et anciens domaines → domaine (301), en production.
 * Le domaine de référence est celui d'APP_URL ; les anciens sont listés dans APP_LEGACY_HOSTS.
 * Les webhooks ne sont jamais redirigés : Meta et SasPay ne suivent pas les redirections.
 */
class CanonicalHost
{
    public function handle(Request $request, Closure $next): Response
    {
        $canonical = parse_url((string) config('app.url'), PHP_URL_HOST);

        if (app()->isProduction() && $canonical
            && in_array($request->method(), ['GET', 'HEAD'], true)
            && ! $request->is('webhooks/*')
            && in_array(strtolower($request->getHost()), $this->redirectedHosts(strtolower($canonical)), true)) {
            return redirect()->away(rtrim((string) config('app.url'), '/').$request->getRequestUri(), 301);
        }

        return $next($request);
    }

    /** @return list<string> */
    private function redirectedHosts(string $canonical): array
    {
        $hosts = ['www.'.$canonical];
        foreach ((array) config('app.legacy_hosts') as $legacy) {
            array_push($hosts, $legacy, 'www.'.$legacy);
        }

        // Jamais de boucle, même si le domaine actuel figure par erreur dans la liste.
        return array_values(array_diff($hosts, [$canonical]));
    }
}
