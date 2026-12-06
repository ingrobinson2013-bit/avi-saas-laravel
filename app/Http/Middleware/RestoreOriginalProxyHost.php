<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restaura el host público original (ej. avipetapp.com, biolab.avipetapp.com,
 * vet-pet-patitas.avipetapp.com o dominio propio de una clínica) cuando el
 * tráfico entra a Google Cloud Run a través del Cloudflare Worker proxy.
 *
 * Seguridad (fail-closed): solo confía en `X-Avi-Original-Host` si
 * `AVI_PROXY_SECRET` está configurado y coincide en tiempo constante con
 * `X-Avi-Proxy-Secret`, impidiendo spoofing de tenants directo a `*.run.app`.
 */
class RestoreOriginalProxyHost
{
    public function handle(Request $request, Closure $next): Response
    {
        $expectedSecret = (string) config('app.proxy_secret', '');
        $providedSecret = (string) $request->headers->get('X-Avi-Proxy-Secret', '');
        $origHost = strtolower(trim((string) $request->headers->get('X-Avi-Original-Host', '')));

        if (
            $origHost !== ''
            && $expectedSecret !== ''
            && hash_equals($expectedSecret, $providedSecret)
            && self::isValidHostname($origHost)
        ) {
            $request->headers->set('Host', $origHost);
            $request->headers->set('X-Forwarded-Host', $origHost);
            $request->headers->set('X-Forwarded-Proto', 'https');
            $request->headers->set('X-Forwarded-Port', '443');

            $request->server->set('HTTP_HOST', $origHost);
            $request->server->set('SERVER_NAME', $origHost);
            $request->server->set('SERVER_PORT', '443');
            $request->server->set('HTTPS', 'on');
            $request->server->set('HTTP_X_FORWARDED_HOST', $origHost);
            $request->server->set('HTTP_X_FORWARDED_PROTO', 'https');

            // Preservar la IP real del visitante reportada por Cloudflare
            $cfIp = trim((string) $request->headers->get('CF-Connecting-IP', ''));
            if ($cfIp !== '' && filter_var($cfIp, FILTER_VALIDATE_IP) !== false) {
                $request->headers->set('X-Forwarded-For', $cfIp);
                $request->server->set('HTTP_X_FORWARDED_FOR', $cfIp);
            }

            URL::forceScheme('https');
            URL::forceRootUrl('https://' . $origHost);
        }

        return $next($request);
    }

    private static function isValidHostname(string $host): bool
    {
        if (strlen($host) > 253) {
            return false;
        }

        return preg_match(
            '/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)+$/',
            $host
        ) === 1;
    }
}
