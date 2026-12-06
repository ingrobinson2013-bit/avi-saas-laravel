/**
 * Cloudflare Worker — Proxy Multi-Tenant Wildcard para AviPetApp & AVIPET BioLab
 *
 * Enruta `avipetapp.com`, `www.avipetapp.com`, `biolab.avipetapp.com`,
 * `*.avipetapp.com` (subdominios dinámicos de clínicas), `staging.avipetapp.com`
 * y dominios personalizados hacia Google Cloud Run Gen 2 sin pagar Load Balancer.
 *
 * Variables requeridas en Cloudflare:
 * - PROD_ORIGIN     (var)    ej. "https://avi-app-180620965577.us-central1.run.app"
 * - STAGING_ORIGIN  (var)    ej. "https://avi-staging-180620965577.us-central1.run.app"
 * - AVI_PROXY_SECRET (secret) mismo valor almacenado en GCP Secret Manager
 */

const STATIC_EXT_RE = /\.(?:css|js|mjs|webp|jpe?g|png|gif|ico|svg|woff2?|ttf|eot)$/i;

export default {
  async fetch(request, env) {
    const incomingUrl = new URL(request.url);
    const originalHost = incomingUrl.hostname.toLowerCase();

    // Redirección HTTP -> HTTPS en caso de que el SSL de Cloudflare no esté en Always HTTPS
    if (incomingUrl.protocol === 'http:') {
      incomingUrl.protocol = 'https:';
      return Response.redirect(incomingUrl.toString(), 301);
    }

    const isStaging = originalHost === 'staging.avipetapp.com' || originalHost.endsWith('.staging.avipetapp.com');
    const originBase = (isStaging && env.STAGING_ORIGIN) ? env.STAGING_ORIGIN : env.PROD_ORIGIN;

    if (!originBase) {
      return new Response('Proxy origin not configured', { status: 502 });
    }

    const originUrl = new URL(originBase);
    const targetUrl = new URL(incomingUrl.pathname + incomingUrl.search, originUrl.origin);

    // Copiar cabeceras preservando cookies, Inertia, Livewire y tokens; fijar Host al origen .run.app
    const upstreamHeaders = new Headers(request.headers);
    upstreamHeaders.set('Host', originUrl.host);
    upstreamHeaders.set('X-Avi-Original-Host', originalHost);
    upstreamHeaders.set('X-Forwarded-Host', originalHost);
    upstreamHeaders.set('X-Forwarded-Proto', 'https');
    upstreamHeaders.set('X-Forwarded-Port', '443');

    if (env.AVI_PROXY_SECRET) {
      upstreamHeaders.set('X-Avi-Proxy-Secret', env.AVI_PROXY_SECRET);
    }

    const clientIp = request.headers.get('CF-Connecting-IP');
    if (clientIp) {
      upstreamHeaders.set('CF-Connecting-IP', clientIp);
      upstreamHeaders.set('X-Forwarded-For', clientIp);
    }

    const isStaticGet =
      (request.method === 'GET' || request.method === 'HEAD') &&
      (incomingUrl.pathname.startsWith('/build/') ||
        incomingUrl.pathname.startsWith('/brand/') ||
        incomingUrl.pathname.startsWith('/guias/') ||
        (STATIC_EXT_RE.test(incomingUrl.pathname) && incomingUrl.pathname !== '/clinic-favicon.webp'));

    const init = {
      method: request.method,
      headers: upstreamHeaders,
      redirect: 'manual', // Nunca seguir redirects dentro del Worker (preserva cookies y barra URL)
    };

    if (request.method !== 'GET' && request.method !== 'HEAD') {
      init.body = request.body;
    }

    if (isStaticGet) {
      init.cf = {
        cacheEverything: true,
        cacheTtl: 86400 * 30,
      };
    }

    const upstreamResponse = await fetch(targetUrl.toString(), init);

    // Clonar cabeceras preservando múltiples Set-Cookie
    const responseHeaders = new Headers(upstreamResponse.headers);

    // Reescribir header Location si Laravel/Caddy emitiera la URL interna .run.app
    const location = responseHeaders.get('Location');
    if (location) {
      try {
        const parsedLoc = new URL(location, `https://${originalHost}`);
        if (parsedLoc.host === originUrl.host) {
          parsedLoc.protocol = 'https:';
          parsedLoc.host = originalHost;
          responseHeaders.set('Location', parsedLoc.toString());
        }
      } catch {
        // Mantener Location relativo intacto
      }
    }

    // Limpiar atributo Domain=<origin>.run.app si existiera en alguna cookie
    if (typeof responseHeaders.getSetCookie === 'function') {
      const cookies = responseHeaders.getSetCookie();
      if (cookies.some((c) => c.toLowerCase().includes(originUrl.hostname.toLowerCase()))) {
        responseHeaders.delete('Set-Cookie');
        for (const cookie of cookies) {
          const cleaned = cookie.replace(
            new RegExp(`;\\s*Domain=${originUrl.hostname.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}`, 'i'),
            ''
          );
          responseHeaders.append('Set-Cookie', cleaned);
        }
      }
    }

    if (!responseHeaders.has('Strict-Transport-Security')) {
      responseHeaders.set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    return new Response(upstreamResponse.body, {
      status: upstreamResponse.status,
      statusText: upstreamResponse.statusText,
      headers: responseHeaders,
    });
  },
};
