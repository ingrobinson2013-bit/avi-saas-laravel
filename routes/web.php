<?php

use App\Models\Tenant;
use Illuminate\Support\Facades\Route;

// Health checks stateless para Cloud Run / Cloud Monitoring (sin abrir sesión ni escribir en BD en /health)
Route::withoutMiddleware('web')->get('/health', function () {
    return response()->json([
        'status' => 'healthy',
        'service' => 'avipetapp',
        'runtime' => (function_exists('frankenphp_handle_request') || isset($_SERVER['FRANKENPHP_VERSION'])) ? 'frankenphp' : PHP_SAPI,
        'timestamp' => now()->toIso8601String(),
    ]);
});

Route::withoutMiddleware('web')->get('/health/deep', function () {
    try {
        \Illuminate\Support\Facades\DB::select('SELECT 1');
        $stateReady = \Illuminate\Support\Facades\Schema::hasTable('app_json_stores');
        return response()->json([
            'status' => 'healthy',
            'database' => 'connected',
            'state_store' => $stateReady ? 'ready' : 'pending_migration',
            'host_resolved' => request()->getHost(),
            'timestamp' => now()->toIso8601String(),
        ]);
    } catch (\Throwable $e) {
        return response()->json([
            'status' => 'degraded',
            'database' => 'error',
            'timestamp' => now()->toIso8601String(),
        ], 503);
    }
});

// 0.0 Detector de Subdominio de Marca de Producto: AVIPET BioLab® (biolab.avipetapp.com)
$isBioLabHost = function (): bool {
    try {
        $cleanHost = strtolower(trim(request()->getHost()));
        $hostWithoutWww = preg_replace('/^www\./', '', $cleanHost);
        return str_starts_with($hostWithoutWww, 'biolab.');
    } catch (\Throwable $e) {
        return false;
    }
};

// 0. Resolver Dinámico de Clínica por Host (Subdominio *.avipetapp.com o Dominio Personalizado en BD)
$resolveTenantFromHost = function () use ($isBioLabHost): ?Tenant {
    try {
        if ($isBioLabHost()) {
            return null;
        }

        $host = request()->getHost();
        $baseDomain = config('app.base_domain', 'avipetapp.com');
        $cleanHost = strtolower(trim($host));
        $hostWithoutWww = preg_replace('/^www\./', '', $cleanHost);

        // Si es el dominio base principal, URL directa de Cloud Run/Easypanel o entorno local, no forzar tenant por host
        if (in_array($hostWithoutWww, ['localhost', '127.0.0.1', $baseDomain]) || str_contains($cleanHost, 'easypanel.host') || str_ends_with($cleanHost, '.run.app')) {
            return null;
        }

        // 1. Coincidencia exacta con el campo 'domain' configurado en la BD por el SuperAdmin
        $tenant = Tenant::where(function ($query) use ($cleanHost, $hostWithoutWww) {
            $query->where('domain', $cleanHost)
                  ->orWhere('domain', $hostWithoutWww)
                  ->orWhere('domain', 'https://' . $cleanHost)
                  ->orWhere('domain', 'http://' . $cleanHost)
                  ->orWhere('domain', 'https://' . $hostWithoutWww)
                  ->orWhere('domain', 'http://' . $hostWithoutWww);
        })->first();

        if ($tenant) {
            return $tenant;
        }

        // 2. Coincidencia automática por subdominio de avipetapp.com (ej: vet-pet-patitas.avipetapp.com)
        if (str_ends_with($cleanHost, '.' . $baseDomain)) {
            $subdomain = str_replace('.' . $baseDomain, '', $hostWithoutWww);
            if (!empty($subdomain) && !in_array($subdomain, ['www', 'biolab'])) {
                return Tenant::where('slug', $subdomain)
                    ->orWhere('slug', 'LIKE', "%{$subdomain}%")
                    ->orWhere('domain', 'LIKE', "%{$subdomain}%")
                    ->first();
            }
        }

        return null;
    } catch (\Throwable $e) {
        return null;
    }
};

// Helper de acceso Admin Multi-Tenant / Autenticación Obligatoria
$checkAdminAccess = function (?string $slug = null) use ($resolveTenantFromHost) {
    // Si el usuario está autenticado en el sistema
    if (auth()->check()) {
        $user = auth()->user();
        if ($user->role === 'super_admin') {
            return true;
        }
        $targetSlug = $slug ?: $resolveTenantFromHost()?->slug;
        if ($user->tenant && $targetSlug && $user->tenant->slug === $targetSlug) {
            return true;
        }
    }
    return false;
};

// Helper de redirección al Login de Marca Blanca de la Clínica
$redirectToLogin = function (?string $slug = null) use ($resolveTenantFromHost) {
    $tenantHost = $resolveTenantFromHost();
    $loginUrl = $tenantHost ? '/admin/login' : ($slug ? "/admin/{$slug}/login" : '/admin/login');
    if (request()->expectsJson()) {
        return response()->json(['error' => 'Unauthenticated', 'login_url' => $loginUrl], 401);
    }
    session(['url.intended' => request()->fullUrl()]);
    return redirect($loginUrl);
};

// 0.1 Rutas Oficiales de AVIPET BioLab® — Tienda General y Producto Dermo & Gut Superboost
Route::get('/biolab', [App\Http\Controllers\BioLabController::class, 'storeHome'])->name('biolab.home');
Route::get('/biolab/politicas-envio-devoluciones', fn () => view('biolab_policies'))->name('biolab.policies');
Route::get('/politicas-envio-devoluciones', fn () => view('biolab_policies'))->name('biolab.policies.short');
Route::get('/biolab/devoluciones', fn () => redirect('/biolab/politicas-envio-devoluciones#devoluciones', 301));
Route::get('/dermo-gut-superboost', [App\Http\Controllers\BioLabController::class, 'show'])->name('biolab.product.direct');
Route::get('/biolab/dermo-gut-superboost', [App\Http\Controllers\BioLabController::class, 'show'])->name('biolab.product');
Route::get('/producto/dermo-gut-superboost', [App\Http\Controllers\BioLabController::class, 'show'])->name('biolab.product.slug');
Route::post('/biolab/order', [App\Http\Controllers\BioLabController::class, 'storeOrder'])->name('biolab.order.store');
Route::post('/biolab/lead', [App\Http\Controllers\BioLabController::class, 'captureLead'])->name('biolab.lead.capture');
Route::post('/biolab/telemetry', [App\Http\Controllers\BioLabController::class, 'trackTelemetry'])->name('biolab.telemetry');
Route::post('/dermo-gut-superboost/order', [App\Http\Controllers\BioLabController::class, 'storeOrder']);
Route::post('/producto/dermo-gut-superboost/order', [App\Http\Controllers\BioLabController::class, 'storeOrder']);
Route::get('/biolab/pedidos', [App\Http\Controllers\BioLabController::class, 'listOrders'])->name('biolab.orders.list');
Route::get('/biolab/costos', [App\Http\Controllers\BioLabController::class, 'costosPanel'])->name('biolab.finance.panel');
Route::get('/biolab/finance-config', [App\Http\Controllers\BioLabController::class, 'getFinanceConfig'])->name('biolab.finance.get');
Route::post('/biolab/finance-config', [App\Http\Controllers\BioLabController::class, 'saveFinanceConfig'])->name('biolab.finance.save');
Route::post('/biolab/finance-config/reset', [App\Http\Controllers\BioLabController::class, 'resetFinanceConfig'])->name('biolab.finance.reset');
Route::get('/biolab/manifest.webmanifest', [App\Http\Controllers\BioLabController::class, 'manifest'])->name('biolab.manifest');
Route::post('/biolab/push/subscribe', [App\Http\Controllers\BioLabController::class, 'subscribePush'])->name('biolab.push.subscribe');
Route::post('/biolab/push/test', [App\Http\Controllers\BioLabController::class, 'testPush'])->name('biolab.push.test');
Route::get('/biolab/capi-status', [App\Http\Controllers\BioLabController::class, 'capiStatus'])->name('biolab.capi.status');
Route::post('/biolab/capi-test', [App\Http\Controllers\BioLabController::class, 'testCapi'])->name('biolab.capi.test');
Route::post('/biolab/capi-resend', [App\Http\Controllers\BioLabController::class, 'resendOrderCapi'])->name('biolab.capi.resend');
Route::post('/biolab/lead/promote', [App\Http\Controllers\BioLabController::class, 'promoteLeadToOrder'])->name('biolab.lead.promote');
Route::post('/biolab/n8n/send', [App\Http\Controllers\BioLabController::class, 'sendToN8nDropi'])->name('biolab.n8n.send');
Route::post('/biolab/dropi/sync', [App\Http\Controllers\BioLabController::class, 'syncDropiOrders'])->name('biolab.dropi.sync');
Route::post('/biolab/recompra/mark', [App\Http\Controllers\BioLabController::class, 'markRecompraContacted'])->name('biolab.recompra.mark');
Route::post('/biolab/recompra/send-email', [App\Http\Controllers\BioLabController::class, 'sendRecompraEmail'])->name('biolab.recompra.send_email');

// 0.2 Feed XML Oficial de Google Shopping / Google Merchant Center para AVIPET BioLab®
$shoppingFeedHandler = function () {
    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $xml .= '<rss version="2.0" xmlns:g="http://base.google.com/ns/1.0">' . "\n";
    $xml .= '  <channel>' . "\n";
    $xml .= '    <title>AVIPET BioLab® — Suplementos Nutricionales para Perros y Gatos</title>' . "\n";
    $xml .= '    <link>https://avipetapp.com/biolab</link>' . "\n";
    $xml .= '    <description>Suplementos funcionales biotecnológicos para piel, pelo y digestión en Colombia.</description>' . "\n";

    // Item 1: Dermo & Gut Superboost 250g ($69.900)
    $xml .= '    <item>' . "\n";
    $xml .= '      <g:id>BIOLAB-DGS-250G</g:id>' . "\n";
    $xml .= '      <g:title>AVIPET BioLab® Dermo &amp; Gut Superboost (250g - 50 Dosis) | Suplemento Hipoalergénico Picazón y Piel Perros</g:title>' . "\n";
    $xml .= '      <g:description>Suplemento biotecnológico 3 en 1 en polvo para picazón, pododermatitis, caída de pelo y digestión sensible. Con Micro-Proteína Novel Hipoalergénica (40%), Ácido Láurico Dermo-Activo (1.8%), Omega 3-6-9 (7.0%) y Prebióticos. Envío gratis y pago contraentrega en toda Colombia.</g:description>' . "\n";
    $xml .= '      <g:link>https://avipetapp.com/biolab/dermo-gut-superboost</g:link>' . "\n";
    $xml .= '      <g:image_link>https://avipetapp.com/images/biolab/hero-estudio-1-bolsa.jpg</g:image_link>' . "\n";
    $xml .= '      <g:additional_image_link>https://avipetapp.com/images/biolab/empaque-frente-reverso.jpg</g:additional_image_link>' . "\n";
    $xml .= '      <g:condition>new</g:condition>' . "\n";
    $xml .= '      <g:availability>in_stock</g:availability>' . "\n";
    $xml .= '      <g:price>69900.00 COP</g:price>' . "\n";
    $xml .= '      <g:brand>AVIPET BioLab®</g:brand>' . "\n";
    $xml .= '      <g:identifier_exists>no</g:identifier_exists>' . "\n";
    $xml .= '      <g:google_product_category>Animals &amp; Pet Supplies &gt; Pet Supplies &gt; Dog Supplies &gt; Dog Health Supplies &gt; Dog Vitamins &amp; Supplements</g:google_product_category>' . "\n";
    $xml .= '      <g:product_type>Mascotas &gt; Suplementos y Vitaminas &gt; Dermatología y Digestión Canina</g:product_type>' . "\n";
    $xml .= '      <g:shipping>' . "\n";
    $xml .= '        <g:country>CO</g:country>' . "\n";
    $xml .= '        <g:service>Envío Nacional Express Contraentrega</g:service>' . "\n";
    $xml .= '        <g:price>0.00 COP</g:price>' . "\n";
    $xml .= '      </g:shipping>' . "\n";
    $xml .= '    </item>' . "\n";

    // Item 2: Pack Dúo Clínico 500g ($109.900)
    $xml .= '    <item>' . "\n";
    $xml .= '      <g:id>BIOLAB-DGS-DUO-500G</g:id>' . "\n";
    $xml .= '      <g:title>Pack Dúo Clínico AVIPET BioLab® Dermo &amp; Gut Superboost (2 Bolsas x 250g = 500g)</g:title>' . "\n";
    $xml .= '      <g:description>Tratamiento de 60 días para 2 mascotas o perros medianos/grandes. Ahorra $29.900 COP vs. compra individual ($54.950 c/u). Envío gratis y pago contraentrega en toda Colombia.</g:description>' . "\n";
    $xml .= '      <g:link>https://avipetapp.com/biolab/dermo-gut-superboost?pack=duo</g:link>' . "\n";
    $xml .= '      <g:image_link>https://avipetapp.com/images/biolab/empaque-frente-reverso.jpg</g:image_link>' . "\n";
    $xml .= '      <g:condition>new</g:condition>' . "\n";
    $xml .= '      <g:availability>in_stock</g:availability>' . "\n";
    $xml .= '      <g:price>109900.00 COP</g:price>' . "\n";
    $xml .= '      <g:brand>AVIPET BioLab®</g:brand>' . "\n";
    $xml .= '      <g:identifier_exists>no</g:identifier_exists>' . "\n";
    $xml .= '      <g:google_product_category>Animals &amp; Pet Supplies &gt; Pet Supplies &gt; Dog Supplies &gt; Dog Health Supplies &gt; Dog Vitamins &amp; Supplements</g:google_product_category>' . "\n";
    $xml .= '      <g:product_type>Mascotas &gt; Suplementos y Vitaminas &gt; Dermatología y Digestión Canina</g:product_type>' . "\n";
    $xml .= '      <g:shipping>' . "\n";
    $xml .= '        <g:country>CO</g:country>' . "\n";
    $xml .= '        <g:service>Envío Nacional Express Contraentrega</g:service>' . "\n";
    $xml .= '        <g:price>0.00 COP</g:price>' . "\n";
    $xml .= '      </g:shipping>' . "\n";
    $xml .= '    </item>' . "\n";

    // Item 3: Tratamiento 90 Días 750g ($149.900)
    $xml .= '    <item>' . "\n";
    $xml .= '      <g:id>BIOLAB-DGS-TRIO-750G</g:id>' . "\n";
    $xml .= '      <g:title>Tratamiento 90 Días Regeneración Celular AVIPET BioLab® Dermo &amp; Gut Superboost (3 Bolsas x 250g = 750g)</g:title>' . "\n";
    $xml .= '      <g:description>Tratamiento clínico completo para regeneración de piel, pelo y microbiota intestinal. Ahorra $59.800 COP vs. compra individual ($49.967 c/u). Envío gratis y pago contraentrega en toda Colombia.</g:description>' . "\n";
    $xml .= '      <g:link>https://avipetapp.com/biolab/dermo-gut-superboost?pack=trio</g:link>' . "\n";
    $xml .= '      <g:image_link>https://avipetapp.com/images/biolab/hero-estudio-1-bolsa.jpg</g:image_link>' . "\n";
    $xml .= '      <g:condition>new</g:condition>' . "\n";
    $xml .= '      <g:availability>in_stock</g:availability>' . "\n";
    $xml .= '      <g:price>149900.00 COP</g:price>' . "\n";
    $xml .= '      <g:brand>AVIPET BioLab®</g:brand>' . "\n";
    $xml .= '      <g:identifier_exists>no</g:identifier_exists>' . "\n";
    $xml .= '      <g:google_product_category>Animals &amp; Pet Supplies &gt; Pet Supplies &gt; Dog Supplies &gt; Dog Health Supplies &gt; Dog Vitamins &amp; Supplements</g:google_product_category>' . "\n";
    $xml .= '      <g:product_type>Mascotas &gt; Suplementos y Vitaminas &gt; Dermatología y Digestión Canina</g:product_type>' . "\n";
    $xml .= '      <g:shipping>' . "\n";
    $xml .= '        <g:country>CO</g:country>' . "\n";
    $xml .= '        <g:service>Envío Nacional Express Contraentrega</g:service>' . "\n";
    $xml .= '        <g:price>0.00 COP</g:price>' . "\n";
    $xml .= '      </g:shipping>' . "\n";
    $xml .= '    </item>' . "\n";

    $xml .= '  </channel>' . "\n";
    $xml .= '</rss>';

    return response($xml, 200, [
        'Content-Type' => 'application/xml; charset=utf-8',
        'Cache-Control' => 'public, max-age=86400',
    ]);
};
Route::get('/biolab/google-shopping.xml', $shoppingFeedHandler)->name('biolab.shopping.xml');
Route::get('/google-shopping.xml', $shoppingFeedHandler);


// 1. Landing Principal B2B, Tienda General AVIPET BioLab® (biolab.avipetapp.com) ó Storefront de Clínica
Route::get('/', function () use ($resolveTenantFromHost, $isBioLabHost) {
    if (strtolower(trim(request()->getHost())) === 'www.avipetapp.com') {
        return redirect()->to('https://avipetapp.com' . request()->getRequestUri(), 301);
    }
    if ($isBioLabHost()) {
        return app(App\Http\Controllers\BioLabController::class)->storeHome(request());
    }
    $tenant = $resolveTenantFromHost();
    if ($tenant) {
        $plans = $tenant->plans()->with('planBenefits.benefitDefinition')->where('is_active', true)->get();
        $selectedTheme = request('theme') ?: ($tenant->branding['storefront_theme'] ?? 'classic');
        $viewName = $selectedTheme === 'modern' ? 'tenant_storefront_modern' : 'tenant_storefront';
        $response = response()->view($viewName, compact('tenant', 'plans'));
        if (!\App\Services\TenantLocalSeoService::isIndexableTenant($tenant, request()->getHost())) {
            $response->header('X-Robots-Tag', 'noindex, nofollow');
        }
        return $response;
    }
    return \Inertia\Inertia::render('Landing/B2BLanding');
});

// 1.0.1 Favicon First-Party Dinámico en el mismo Subdominio para Google Search (Google-Favicon)
Route::get('/clinic-favicon.webp', function () use ($resolveTenantFromHost) {
    $tenant = $resolveTenantFromHost();
    $slug = request('slug') ?: $tenant?->slug;
    if (!$tenant && $slug) {
        $tenant = Tenant::where('slug', $slug)->first();
    }

    if ($tenant && $tenant->slug === 'vet-pet-patitas' && file_exists(public_path('images/tenants/vet-pet-patitas-logo.webp'))) {
        return response()->file(public_path('images/tenants/vet-pet-patitas-logo.webp'), [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'public, max-age=2592000',
        ]);
    }

    $logoUrl = $tenant?->branding['logo_url'] ?? null;
    if ($logoUrl && str_starts_with($logoUrl, 'http')) {
        try {
            $imageContent = @file_get_contents($logoUrl);
            if ($imageContent !== false) {
                $mime = str_ends_with(strtolower($logoUrl), '.png') ? 'image/png' : 'image/webp';
                return response($imageContent, 200, [
                    'Content-Type' => $mime,
                    'Cache-Control' => 'public, max-age=2592000',
                ]);
            }
        } catch (\Throwable $e) {}
    }

    return response()->file(public_path('favicon.png'), [
        'Content-Type' => 'image/png',
        'Cache-Control' => 'public, max-age=86400',
    ]);
});

// 1.1 Rutas de Afiliación y Carnet directas para Clínicas con Dominio o Subdominio Propio
Route::post('/afiliar', function () use ($resolveTenantFromHost) {
    $tenant = $resolveTenantFromHost();
    if (!$tenant) abort(404, 'Clínica no identificada en este dominio');
    return app(App\Http\Controllers\StorefrontEnrollmentController::class)->store(request(), $tenant->slug);
});

Route::get('/carnet/{subscription_id}', function (string $subscription_id) use ($resolveTenantFromHost) {
    $tenant = $resolveTenantFromHost() ?? Tenant::where('slug', 'vet-pet-patitas')->first() ?? Tenant::first();
    $slug = $tenant?->slug ?? 'vet-pet-patitas';
    return app(App\Http\Controllers\SubscriptionCarnetController::class)->show($slug, $subscription_id);
});

Route::get('/carnet/{subscription_id}/pdf', function (string $subscription_id) use ($resolveTenantFromHost) {
    $tenant = $resolveTenantFromHost() ?? Tenant::where('slug', 'vet-pet-patitas')->first() ?? Tenant::first();
    $slug = $tenant?->slug ?? 'vet-pet-patitas';
    return app(App\Http\Controllers\SubscriptionCarnetController::class)->downloadPdf($slug, $subscription_id);
});

Route::get('/afiche', function () use ($resolveTenantFromHost) {
    $tenant = $resolveTenantFromHost();
    if (!$tenant) abort(404);
    return app(App\Http\Controllers\ClinicFlyerController::class)->show($tenant->slug);
});

Route::get('/afiche/pdf', function () use ($resolveTenantFromHost) {
    $tenant = $resolveTenantFromHost();
    if (!$tenant) abort(404);
    return app(App\Http\Controllers\ClinicFlyerController::class)->downloadPdf($tenant->slug);
});

// 1.2 Páginas Dinámicas de Servicios Locales SEO por Clínica (Multi-Tenant: *.avipetapp.com y dominios propios)
Route::get('/servicios/{serviceSlug}', function (string $serviceSlug) use ($resolveTenantFromHost) {
    $tenant = $resolveTenantFromHost();
    if (!$tenant) {
        abort(404);
    }
    return app(App\Http\Controllers\TenantServicePageController::class)->show(request(), $tenant, $serviceSlug);
})->where('serviceSlug', '[a-z0-9-]+')->name('tenant.service.show');

// 2. Panel Administrativo / Dashboard de la Clínica
Route::get('/admin', function () use ($resolveTenantFromHost, $checkAdminAccess, $redirectToLogin) {
    $tenantHost = $resolveTenantFromHost();

    // Caso A: La petición proviene del subdominio o dominio propio de la clínica
    if ($tenantHost) {
        if (!$checkAdminAccess($tenantHost->slug)) {
            return $redirectToLogin($tenantHost->slug);
        }
        return app(App\Http\Controllers\VetAdmin\DashboardController::class)->index(request(), $tenantHost->slug);
    }

    // Caso B: La petición proviene del dominio central (avipetapp.com)
    if (auth()->check()) {
        $user = auth()->user();
        if ($user->role === 'super_admin') {
            $tenant = Tenant::where('slug', 'vet-pet-patitas')->first() ?? Tenant::first();
            return redirect('/admin/' . ($tenant?->slug ?? 'vet-pet-patitas'));
        }
        if ($user->tenant) {
            $baseDomain = config('app.base_domain', 'avipetapp.com');
            return redirect("https://{$user->tenant->slug}.{$baseDomain}/admin");
        }
    }

    return redirect('/admin/login');
});

// Rutas de Login / Autenticación de Marca Blanca
Route::get('/admin/login', [App\Http\Controllers\ClinicAuthController::class, 'showLoginForm']);
Route::post('/admin/login', [App\Http\Controllers\ClinicAuthController::class, 'login']);

Route::get('/admin/{slug}/login', function (string $slug) use ($resolveTenantFromHost) {
    $tenantHost = $resolveTenantFromHost();
    if ($tenantHost && $slug === $tenantHost->slug) {
        return redirect('/admin/login', 301);
    }
    return app(App\Http\Controllers\ClinicAuthController::class)->showLoginForm(request(), $slug);
});
Route::post('/admin/{slug}/login', [App\Http\Controllers\ClinicAuthController::class, 'login']);

// 2.0 Rutas de Salida / Logout
Route::match(['get', 'post'], '/logout', [App\Http\Controllers\ClinicAuthController::class, 'logout'])->name('logout');
Route::match(['get', 'post'], '/admin/logout', [App\Http\Controllers\ClinicAuthController::class, 'logout']);
Route::match(['get', 'post'], '/admin/{slug}/logout', function (string $slug) use ($resolveTenantFromHost) {
    $tenantHost = $resolveTenantFromHost();
    if ($tenantHost && $slug === $tenantHost->slug) {
        return app(App\Http\Controllers\ClinicAuthController::class)->logout(request());
    }
    return app(App\Http\Controllers\ClinicAuthController::class)->logout(request(), $slug);
});

// 2.1 Dashboard React + TypeScript + Inertia.js (Paradigma B: Monolito Moderno)
Route::get('/admin/{slug}', function (string $slug) use ($checkAdminAccess, $resolveTenantFromHost, $redirectToLogin) {
    if ($slug === 'login') {
        return app(App\Http\Controllers\ClinicAuthController::class)->showLoginForm(request());
    }
    if ($slug === 'logout') {
        return app(App\Http\Controllers\ClinicAuthController::class)->logout(request());
    }

    $tenantHost = $resolveTenantFromHost();
    // Si ya estamos en el subdominio de la clínica y el slug coincide, redirigir limpiamente a /admin
    if ($tenantHost && $slug === $tenantHost->slug) {
        $query = request()->getQueryString();
        return redirect('/admin' . ($query ? '?' . $query : ''), 301);
    }

    // Atajos directos a módulos si alguien entra a /admin/pets en lugar de /admin/{slug}/pets
    $knownSections = ['pets', 'customers', 'plans', 'subscriptions', 'counter-redeem', 'historial-canjes', 'benefit-definitions', 'clinic-settings', 'inteligencia', 'citas', 'logistica', 'renovar-saas', 'reportes', 'metricas', 'crecimiento'];
    if (in_array($slug, $knownSections)) {
        $tenant = $tenantHost ?? auth()->user()?->tenant ?? Tenant::where('slug', 'vet-pet-patitas')->first() ?? Tenant::first();
        if ($tenant) {
            $query = request()->getQueryString();
            return redirect('/admin/' . $tenant->slug . '/' . $slug . ($query ? '?' . $query : ''));
        }
    }

    if (!Tenant::where('slug', $slug)->exists()) {
        abort(404, "La clínica veterinaria '{$slug}' no existe o fue eliminada.");
    }

    if (!$checkAdminAccess($slug)) {
        return $redirectToLogin($slug);
    }
    return app(App\Http\Controllers\VetAdmin\DashboardController::class)->index(request(), $slug);
});

Route::post('/admin/{slug}/ai/chat', [App\Http\Controllers\VetAdmin\AiAssistantController::class, 'chat'])->middleware('throttle:ai-chat');

// 2.2 Módulos Completos de Gestión Clínica conectados a la Base de Datos (Inertia + React)
Route::get('/admin/{slug}/pets', function (string $slug) use ($checkAdminAccess, $redirectToLogin) {
    if (!$checkAdminAccess($slug)) return $redirectToLogin($slug);
    return app(App\Http\Controllers\VetAdmin\VetPagesController::class)->pets(request(), $slug);
});

Route::post('/admin/{slug}/pets/{id}/photo', function (string $slug, string $id) use ($checkAdminAccess) {
    if (!$checkAdminAccess($slug)) return response()->json(['error' => 'Unauthorized'], 401);
    return app(App\Http\Controllers\VetAdmin\VetPagesController::class)->updatePetPhoto(request(), $slug, $id);
});

Route::get('/admin/{slug}/customers', function (string $slug) use ($checkAdminAccess, $redirectToLogin) {
    if (!$checkAdminAccess($slug)) return $redirectToLogin($slug);
    return app(App\Http\Controllers\VetAdmin\VetPagesController::class)->customers(request(), $slug);
});

Route::get('/admin/{slug}/plans', function (string $slug) use ($checkAdminAccess, $redirectToLogin) {
    if (!$checkAdminAccess($slug)) return $redirectToLogin($slug);
    return app(App\Http\Controllers\VetAdmin\VetPagesController::class)->plans(request(), $slug);
});

Route::post('/admin/{slug}/plans', function (string $slug) use ($checkAdminAccess) {
    if (!$checkAdminAccess($slug)) return response()->json(['error' => 'Unauthorized'], 401);
    return app(App\Http\Controllers\VetAdmin\VetPagesController::class)->storePlan(request(), $slug);
});

Route::post('/admin/{slug}/plans/{id}/toggle', function (string $slug, string $id) use ($checkAdminAccess) {
    if (!$checkAdminAccess($slug)) return response()->json(['error' => 'Unauthorized'], 401);
    return app(App\Http\Controllers\VetAdmin\VetPagesController::class)->togglePlan(request(), $slug, $id);
});

Route::delete('/admin/{slug}/plans/{id}', function (string $slug, string $id) use ($checkAdminAccess) {
    if (!$checkAdminAccess($slug)) return response()->json(['error' => 'Unauthorized'], 401);
    return app(App\Http\Controllers\VetAdmin\VetPagesController::class)->destroyPlan(request(), $slug, $id);
});

Route::get('/admin/{slug}/plans/create', function (string $slug) use ($checkAdminAccess, $redirectToLogin) {
    if (!$checkAdminAccess($slug)) return $redirectToLogin($slug);
    return app(App\Http\Controllers\VetAdmin\VetPagesController::class)->planCreate(request(), $slug);
});

Route::get('/admin/{slug}/subscriptions', function (string $slug) use ($checkAdminAccess, $redirectToLogin) {
    if (!$checkAdminAccess($slug)) return $redirectToLogin($slug);
    return app(App\Http\Controllers\VetAdmin\VetPagesController::class)->subscriptions(request(), $slug);
});

Route::post('/admin/{slug}/subscriptions/{id}/approve-payment', function (string $slug, string $id) use ($checkAdminAccess) {
    if (!$checkAdminAccess($slug)) return response()->json(['error' => 'Unauthorized'], 401);
    return app(App\Http\Controllers\VetAdmin\VetPagesController::class)->approveSubscriptionPayment(request(), $slug, $id);
});

Route::post('/admin/{slug}/subscriptions/{id}/send-reminder', function (string $slug, string $id) use ($checkAdminAccess) {
    if (!$checkAdminAccess($slug)) return response()->json(['error' => 'Unauthorized'], 401);
    return app(App\Http\Controllers\VetAdmin\VetPagesController::class)->sendRenewalReminder(request(), $slug, $id);
});

Route::post('/admin/{slug}/subscriptions/{id}/send-preventive', function (string $slug, string $id) use ($checkAdminAccess) {
    if (!$checkAdminAccess($slug)) return response()->json(['error' => 'Unauthorized'], 401);
    return app(App\Http\Controllers\VetAdmin\VetPagesController::class)->sendPreventiveReminder(request(), $slug, $id);
});

Route::get('/v/{slug}/pagar/{contract_id}', function (string $slug, string $contract_id) {
    return app(App\Http\Controllers\VetAdmin\VetPagesController::class)->redirectToB2CPayment(request(), $slug, $contract_id);
});

Route::get('/pagar/{contract_id}', function (string $contract_id) use ($resolveTenantFromHost) {
    $tenant = $resolveTenantFromHost();
    if (!$tenant) abort(404);
    return app(App\Http\Controllers\VetAdmin\VetPagesController::class)->redirectToB2CPayment(request(), $tenant->slug, $contract_id);
});

Route::get('/admin/{slug}/subscriptions/create', function (string $slug) {
    return redirect("/admin/{$slug}/plans");
});

// Rutas directas para Mostrador / Counter Redeem (Tanto con Slug como directo en Subdominio)
Route::get('/admin/counter-redeem', function () use ($resolveTenantFromHost, $checkAdminAccess, $redirectToLogin) {
    $tenant = $resolveTenantFromHost() ?? auth()->user()?->tenant ?? Tenant::where('slug', 'vet-pet-patitas')->first();
    if (!$tenant) return redirect('/admin/login');
    if (!$checkAdminAccess($tenant->slug)) return $redirectToLogin($tenant->slug);
    return app(App\Http\Controllers\VetAdmin\VetPagesController::class)->counterRedeem(request(), $tenant->slug);
});

Route::post('/admin/counter-redeem', function () use ($resolveTenantFromHost, $checkAdminAccess) {
    $tenant = $resolveTenantFromHost() ?? auth()->user()?->tenant ?? Tenant::where('slug', 'vet-pet-patitas')->first();
    if (!$tenant || !$checkAdminAccess($tenant->slug)) return response()->json(['error' => 'Unauthorized'], 401);
    return app(App\Http\Controllers\VetAdmin\VetPagesController::class)->storeCounterRedeem(request(), $tenant->slug);
});

Route::post('/admin/plans', function () use ($resolveTenantFromHost, $checkAdminAccess) {
    $tenant = $resolveTenantFromHost() ?? auth()->user()?->tenant ?? Tenant::where('slug', 'vet-pet-patitas')->first();
    if (!$tenant || !$checkAdminAccess($tenant->slug)) return response()->json(['error' => 'Unauthorized'], 401);
    return app(App\Http\Controllers\VetAdmin\VetPagesController::class)->storePlan(request(), $tenant->slug);
});

Route::get('/admin/{slug}/counter-redeem', function (string $slug) use ($checkAdminAccess, $redirectToLogin) {
    if (!$checkAdminAccess($slug)) return $redirectToLogin($slug);
    return app(App\Http\Controllers\VetAdmin\VetPagesController::class)->counterRedeem(request(), $slug);
});

Route::post('/admin/{slug}/counter-redeem', function (string $slug) use ($checkAdminAccess) {
    if (!$checkAdminAccess($slug)) return response()->json(['error' => 'Unauthorized'], 401);
    return app(App\Http\Controllers\VetAdmin\VetPagesController::class)->storeCounterRedeem(request(), $slug);
});

Route::get('/admin/{slug}/historial-canjes', function (string $slug) use ($checkAdminAccess, $redirectToLogin) {
    if (!$checkAdminAccess($slug)) return $redirectToLogin($slug);
    return app(App\Http\Controllers\VetAdmin\VetPagesController::class)->redemptionHistory(request(), $slug);
});

Route::get('/admin/{slug}/benefit-definitions', function (string $slug) use ($checkAdminAccess, $redirectToLogin) {
    if (!$checkAdminAccess($slug)) return $redirectToLogin($slug);
    return app(App\Http\Controllers\VetAdmin\VetPagesController::class)->services(request(), $slug);
});

Route::post('/admin/{slug}/benefit-definitions', function (string $slug) use ($checkAdminAccess) {
    if (!$checkAdminAccess($slug)) return response()->json(['error' => 'Unauthorized'], 401);
    return app(App\Http\Controllers\VetAdmin\VetPagesController::class)->createService(request(), $slug);
});

Route::delete('/admin/{slug}/benefit-definitions/{id}', function (string $slug, string $id) use ($checkAdminAccess) {
    if (!$checkAdminAccess($slug)) return response()->json(['error' => 'Unauthorized'], 401);
    return app(App\Http\Controllers\VetAdmin\VetPagesController::class)->deleteService(request(), $slug, $id);
});

Route::get('/admin/{slug}/clinic-settings', function (string $slug) use ($checkAdminAccess, $redirectToLogin) {
    if (!$checkAdminAccess($slug)) return $redirectToLogin($slug);
    return app(App\Http\Controllers\VetAdmin\VetPagesController::class)->settings(request(), $slug);
});

Route::post('/admin/{slug}/clinic-settings', function (string $slug) use ($checkAdminAccess, $redirectToLogin) {
    if (!$checkAdminAccess($slug)) return $redirectToLogin($slug);
    return app(App\Http\Controllers\VetAdmin\VetPagesController::class)->updateSettings(request(), $slug);
});

Route::get('/admin/{slug}/inteligencia', function (string $slug) use ($checkAdminAccess, $redirectToLogin) {
    if (!$checkAdminAccess($slug)) return $redirectToLogin($slug);
    return app(App\Http\Controllers\VetAdmin\VetPagesController::class)->intelligence(request(), $slug);
});

Route::post('/admin/{slug}/ai/triage', function (string $slug) use ($checkAdminAccess) {
    if (!$checkAdminAccess($slug)) return response()->json(['error' => 'Unauthorized'], 401);
    return app(App\Http\Controllers\VetAdmin\VetPagesController::class)->runTriage(request(), $slug);
});


Route::get('/admin/{slug}/logistica', function (string $slug) use ($checkAdminAccess, $redirectToLogin) {
    if (!$checkAdminAccess($slug)) return $redirectToLogin($slug);
    return app(App\Http\Controllers\VetAdmin\VetPagesController::class)->logistics(request(), $slug);
});

// 2.2.1 Módulo de Reportes Clínicos y Financieros (Métricas & Crecimiento)
Route::get('/admin/{slug}/reportes/metricas', function (string $slug) use ($checkAdminAccess, $redirectToLogin) {
    if (!$checkAdminAccess($slug)) return $redirectToLogin($slug);
    return app(App\Http\Controllers\VetAdmin\VetPagesController::class)->metrics(request(), $slug);
});

Route::get('/admin/{slug}/reportes/crecimiento', function (string $slug) use ($checkAdminAccess, $redirectToLogin) {
    if (!$checkAdminAccess($slug)) return $redirectToLogin($slug);
    return app(App\Http\Controllers\VetAdmin\VetPagesController::class)->growth(request(), $slug);
});

// 2.3 Módulo de Citas Médicas & Sincronización con Google Calendar
Route::get('/admin/{slug}/citas', function (string $slug) use ($checkAdminAccess, $redirectToLogin) {
    if (!$checkAdminAccess($slug)) return $redirectToLogin($slug);
    return app(App\Http\Controllers\VetAdmin\AppointmentController::class)->index(request(), $slug);
});
Route::post('/admin/{slug}/citas', function (string $slug) use ($checkAdminAccess, $redirectToLogin) {
    if (!$checkAdminAccess($slug)) return $redirectToLogin($slug);
    return app(App\Http\Controllers\VetAdmin\AppointmentController::class)->store(request(), $slug);
});
Route::put('/admin/{slug}/citas/{id}/status', function (string $slug, string $id) use ($checkAdminAccess, $redirectToLogin) {
    if (!$checkAdminAccess($slug)) return $redirectToLogin($slug);
    return app(App\Http\Controllers\VetAdmin\AppointmentController::class)->updateStatus(request(), $slug, $id);
});
Route::get('/admin/{slug}/citas/disponibilidad', function (string $slug) use ($checkAdminAccess) {
    if (!$checkAdminAccess($slug)) return response()->json(['error' => 'Unauthorized'], 401);
    return app(App\Http\Controllers\VetAdmin\AppointmentController::class)->availableSlots(request(), $slug);
});
Route::post('/admin/{slug}/citas/google/connect', function (string $slug) use ($checkAdminAccess, $redirectToLogin) {
    if (!$checkAdminAccess($slug)) return $redirectToLogin($slug);
    return app(App\Http\Controllers\VetAdmin\AppointmentController::class)->connectGoogle(request(), $slug);
});
Route::post('/admin/{slug}/citas/google/disconnect', function (string $slug) use ($checkAdminAccess, $redirectToLogin) {
    if (!$checkAdminAccess($slug)) return $redirectToLogin($slug);
    return app(App\Http\Controllers\VetAdmin\AppointmentController::class)->disconnectGoogle(request(), $slug);
});
Route::post('/admin/{slug}/citas/google/sync-all', function (string $slug) use ($checkAdminAccess, $redirectToLogin) {
    if (!$checkAdminAccess($slug)) return $redirectToLogin($slug);
    return app(App\Http\Controllers\VetAdmin\AppointmentController::class)->syncAllGoogle(request(), $slug);
});

// Aliases amigables hacia los módulos conectados a la base de datos
Route::get('/admin/{slug}/canje-mostrador', fn(string $slug) => redirect("/admin/{$slug}/counter-redeem"));
Route::get('/admin/{slug}/configuracion-clinica', fn(string $slug) => redirect("/admin/{$slug}/clinic-settings"));
Route::get('/admin/{slug}/servicios', fn(string $slug) => redirect("/admin/{$slug}/benefit-definitions"));
Route::get('/admin/{slug}/ai', fn(string $slug) => redirect("/admin/{$slug}/inteligencia"));
Route::get('/admin/{slug}/recepcion', fn(string $slug) => redirect("/admin/{$slug}/counter-redeem"));
Route::get('/admin/{slug}/reportes', fn(string $slug) => redirect("/admin/{$slug}/reportes/metricas"));
Route::get('/admin/{slug}/metricas', fn(string $slug) => redirect("/admin/{$slug}/reportes/metricas"));
Route::get('/admin/{slug}/crecimiento', fn(string $slug) => redirect("/admin/{$slug}/reportes/crecimiento"));
Route::get('/admin/{slug}/reports/metrics', fn(string $slug) => redirect("/admin/{$slug}/reportes/metricas"));
Route::get('/admin/{slug}/reports/growth', fn(string $slug) => redirect("/admin/{$slug}/reportes/crecimiento"));
Route::get('/admin/{slug}/despachos', fn(string $slug) => redirect("/admin/{$slug}/logistica"));
Route::get('/admin/{slug}/envios', fn(string $slug) => redirect("/admin/{$slug}/logistica"));
Route::get('/admin/{slug}/agenda', fn(string $slug) => redirect("/admin/{$slug}/citas"));
Route::get('/admin/{slug}/calendar', fn(string $slug) => redirect("/admin/{$slug}/citas"));
Route::get('/admin/{slug}/historial', fn(string $slug) => redirect("/admin/{$slug}/historial-canjes"));
Route::get('/admin/{slug}/canjes', fn(string $slug) => redirect("/admin/{$slug}/historial-canjes"));
Route::get('/admin/{slug}/historial-canje', fn(string $slug) => redirect("/admin/{$slug}/historial-canjes"));

// 3. Acceso amigable por Slug al Admin de la clínica (ej. /v/vet-pet-patitas/admin -> /admin/vet-pet-patitas)
Route::get('/v/{slug}/admin/{section?}', function (string $slug, ?string $section = null) {
    $tenant = Tenant::where('slug', $slug)->firstOrFail();
    $target = '/admin/' . $tenant->slug . ($section ? '/' . $section : '');
    $query = request()->getQueryString();
    return redirect($target . ($query ? '?' . $query : ''));
})->where('section', '.*');

// 4. Portal B2C de Pacientes de la Clínica (ej. /v/vet-pet-patitas)
Route::get('/v/{slug}', function (string $slug) use ($resolveTenantFromHost) {
    $tenantHost = $resolveTenantFromHost();
    if ($tenantHost && $tenantHost->slug === $slug) {
        return redirect('/', 301);
    }

    $tenant = Tenant::where('slug', $slug)->firstOrFail();

    // Consolidación SEO: redirigir 301 desde avipetapp.com/v/{slug} al subdominio/dominio canónico de la clínica (salvo vista previa)
    $cleanHost = preg_replace('/^www\./', '', strtolower(trim(request()->getHost())));
    $baseDomain = env('APP_BASE_DOMAIN', 'avipetapp.com');
    if ($cleanHost === $baseDomain && !request()->has('theme') && !request()->has('preview')) {
        return redirect()->to(rtrim($tenant->base_url, '/') . '/', 301);
    }

    $plans = $tenant->plans()->with('planBenefits.benefitDefinition')->where('is_active', true)->get();
    $selectedTheme = request('theme') ?: ($tenant->branding['storefront_theme'] ?? 'classic');
    if ($selectedTheme === 'modern') {
        return view('tenant_storefront_modern', compact('tenant', 'plans'));
    }
    return view('tenant_storefront', compact('tenant', 'plans'));
});

// 5. Endpoint de Auto-Afiliación Digital de Pacientes B2C
Route::post('/v/{slug}/afiliar', [App\Http\Controllers\StorefrontEnrollmentController::class, 'store'])->middleware('throttle:storefront-enrollment');

// 6. Carnet Digital y Certificado de Afiliación Imprimible / PDF
Route::get('/v/{slug}/carnet/{subscription_id}', function (string $slug, string $subscription_id) {
    return app(App\Http\Controllers\SubscriptionCarnetController::class)->show($slug, $subscription_id);
})->name('carnet.show');

Route::get('/v/{slug}/carnet/{subscription_id}/pdf', function (string $slug, string $subscription_id) {
    return app(App\Http\Controllers\SubscriptionCarnetController::class)->downloadPdf($slug, $subscription_id);
})->name('carnet.pdf');

// 7. Afiche Oficial de Mostrador con Código QR para Impresión / PDF
Route::get('/v/{slug}/afiche', function (string $slug) use ($resolveTenantFromHost) {
    $tenantHost = $resolveTenantFromHost();
    if ($tenantHost && $tenantHost->slug === $slug) {
        return redirect('/afiche');
    }
    return app(App\Http\Controllers\ClinicFlyerController::class)->show($slug);
})->name('clinic.flyer');

Route::get('/v/{slug}/afiche/pdf', function (string $slug) use ($resolveTenantFromHost) {
    $tenantHost = $resolveTenantFromHost();
    if ($tenantHost && $tenantHost->slug === $slug) {
        return redirect('/afiche/pdf');
    }
    return app(App\Http\Controllers\ClinicFlyerController::class)->downloadPdf($slug);
})->name('clinic.flyer.pdf');

// 8. Onboarding Express B2B en 60 Segundos (15 Días Gratis)
Route::post('/registro-clinica', [App\Http\Controllers\ClinicOnboardingController::class, 'register'])->name('clinic.register');
Route::get('/registro-clinica', fn() => redirect('https://' . config('app.base_domain', 'avipetapp.com') . '/?registro=1#onboarding'));
Route::get('/onboarding', fn() => redirect('https://' . config('app.base_domain', 'avipetapp.com') . '/?registro=1#onboarding'));

// 9. Pasarela B2B: Checkout Oficial Bold para Pago del Canon SaaS de Veterinarias
Route::get('/admin/{slug}/renovar-saas', [App\Http\Controllers\SaaSPaymentController::class, 'showCheckout'])->name('saas.checkout');
Route::get('/v/{slug}/renovar-saas', [App\Http\Controllers\SaaSPaymentController::class, 'showCheckout']);

// 10. Panel SuperAdmin Central (React + Inertia + Tailwind) & Impersonation
Route::redirect('/superadmin', '/super-admin');
Route::redirect('/superadmin/login', '/super-admin/login');

// 10.0 Autenticación Dedicada SuperAdmin (GET + POST)
Route::get('/super-admin/login', function () {
    if (auth()->check() && (auth()->user()->role === 'super_admin' || auth()->user()->email === 'contacto@avipetapp.com')) {
        return redirect('/super-admin');
    }
    return view('auth.superadmin_login');
})->name('superadmin.login');

Route::post('/super-admin/login', function (\Illuminate\Http\Request $request) {
    $request->validate([
        'email' => ['required', 'string', 'email'],
        'password' => ['required', 'string'],
    ], [
        'email.required' => 'El correo electrónico es obligatorio.',
        'email.email' => 'Ingresa un correo electrónico válido.',
        'password.required' => 'La contraseña es obligatoria.',
    ]);

    $credentials = $request->only('email', 'password');
    $remember = $request->boolean('remember');

    if (\Illuminate\Support\Facades\Auth::attempt($credentials, $remember)) {
        $request->session()->regenerate();
        $user = \Illuminate\Support\Facades\Auth::user();

        if ($user->role === 'super_admin' || $user->email === 'contacto@avipetapp.com') {
            $intended = session()->pull('url.intended', '/super-admin');
            return redirect($intended);
        }

        \Illuminate\Support\Facades\Auth::logout();
        return back()->withInput($request->only('email', 'remember'))->withErrors([
            'email' => 'Acceso restringido: Esta cuenta no tiene permisos de Super Administrador.',
        ]);
    }

    return back()->withInput($request->only('email', 'remember'))->withErrors([
        'email' => 'El correo electrónico o la contraseña son incorrectos.',
    ]);
})->name('superadmin.login.post');

Route::prefix('super-admin')->middleware([\App\Http\Middleware\EnsureSuperAdminSession::class])->group(function () {
    // 1. Escritorio / Dashboard
    Route::get('/', [App\Http\Controllers\SuperAdmin\SuperAdminDashboardController::class, 'index'])->name('superadmin.dashboard');

    // 2. Clínicas Veterinarias (Tenants)
    Route::get('/tenants', [App\Http\Controllers\SuperAdmin\SuperAdminTenantController::class, 'index'])->name('superadmin.tenants');
    Route::post('/tenants', [App\Http\Controllers\SuperAdmin\SuperAdminTenantController::class, 'store'])->name('superadmin.tenants.store');
    Route::post('/tenants/{id}/update', [App\Http\Controllers\SuperAdmin\SuperAdminTenantController::class, 'update'])->name('superadmin.tenants.update');
    Route::post('/tenants/{id}/delete', [App\Http\Controllers\SuperAdmin\SuperAdminTenantController::class, 'destroy'])->name('superadmin.tenants.destroy');
    Route::get('/tenants/{id}/edit', fn (string $id) => redirect("/super-admin/tenants?manage={$id}"));

    // 3. Suscripciones y Pagos SaaS
    Route::get('/saas-payment-logs', [App\Http\Controllers\SuperAdmin\SuperAdminPaymentController::class, 'index'])->name('superadmin.payments');
    Route::post('/saas-payment-logs', [App\Http\Controllers\SuperAdmin\SuperAdminPaymentController::class, 'store'])->name('superadmin.payments.store');
    Route::post('/saas-payment-logs/{id}/update', [App\Http\Controllers\SuperAdmin\SuperAdminPaymentController::class, 'update'])->name('superadmin.payments.update');
    Route::post('/saas-payment-logs/{id}/delete', [App\Http\Controllers\SuperAdmin\SuperAdminPaymentController::class, 'destroy'])->name('superadmin.payments.destroy');

    // 4. Usuarios y Doctores
    Route::get('/users', [App\Http\Controllers\SuperAdmin\SuperAdminUserController::class, 'index'])->name('superadmin.users');
    Route::post('/users', [App\Http\Controllers\SuperAdmin\SuperAdminUserController::class, 'store'])->name('superadmin.users.store');
    Route::post('/users/{id}/update', [App\Http\Controllers\SuperAdmin\SuperAdminUserController::class, 'update'])->name('superadmin.users.update');
    Route::post('/users/{id}/delete', [App\Http\Controllers\SuperAdmin\SuperAdminUserController::class, 'destroy'])->name('superadmin.users.destroy');

    // 5. Prospección B2B & Campañas
    Route::get('/prospecto-veterinarias', [App\Http\Controllers\SuperAdmin\SuperAdminProspectoController::class, 'index'])->name('superadmin.prospectos');
    Route::post('/prospecto-veterinarias', [App\Http\Controllers\SuperAdmin\SuperAdminProspectoController::class, 'store'])->name('superadmin.prospectos.store');
    Route::post('/prospecto-veterinarias/{id}/send-outreach', [App\Http\Controllers\SuperAdmin\SuperAdminProspectoController::class, 'sendOutreach'])->name('superadmin.prospectos.send');
    Route::post('/prospecto-veterinarias/{id}/update-estado', [App\Http\Controllers\SuperAdmin\SuperAdminProspectoController::class, 'updateEstado'])->name('superadmin.prospectos.update-estado');
    Route::post('/prospecto-veterinarias/dispatch-batch', [App\Http\Controllers\SuperAdmin\SuperAdminProspectoController::class, 'dispatchBatch'])->name('superadmin.prospectos.dispatch-batch');
    Route::get('/prospecto-veterinarias/campaign-status', [App\Http\Controllers\SuperAdmin\SuperAdminProspectoController::class, 'campaignStatus'])->name('superadmin.prospectos.campaign-status');
    Route::post('/prospecto-veterinarias/scan-region', [App\Http\Controllers\SuperAdmin\SuperAdminProspectoController::class, 'scanRegion'])->name('superadmin.prospectos.scan-region');
    Route::get('/prospecto-veterinarias/scan-status', [App\Http\Controllers\SuperAdmin\SuperAdminProspectoController::class, 'scanStatus'])->name('superadmin.prospectos.scan-status');
    Route::post('/prospecto-veterinarias/import-csv', [App\Http\Controllers\SuperAdmin\SuperAdminProspectoController::class, 'importCsv'])->name('superadmin.prospectos.import-csv');

    // 5.1 Centro de Inteligencia B2B & Salud de Red SaaS
    Route::get('/inteligencia', [App\Http\Controllers\SuperAdmin\SuperAdminInteligenciaController::class, 'index'])->name('superadmin.inteligencia');
    Route::post('/inteligencia/ask', [App\Http\Controllers\SuperAdmin\SuperAdminInteligenciaController::class, 'askCopilot'])->name('superadmin.inteligencia.ask');

    // 6. Configuración Global SaaS
    Route::get('/configuracion', [App\Http\Controllers\SuperAdmin\SuperAdminConfiguracionController::class, 'index'])->name('superadmin.configuracion');
    Route::post('/configuracion', [App\Http\Controllers\SuperAdmin\SuperAdminConfiguracionController::class, 'update'])->name('superadmin.configuracion.update');

    // 7. Cerrar Sesión SuperAdmin (Soporta GET y POST sin bloqueo 419 y preserva nombre de ruta Filament)
    $superAdminLogoutHandler = function (\Illuminate\Http\Request $request) {
        \Illuminate\Support\Facades\Auth::logout();
        session()->forget(['admin_preview', 'admin_demo', 'url.intended', 'impersonated_by']);
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/super-admin/login');
    };
    Route::get('/logout', $superAdminLogoutHandler)->name('superadmin.logout');
    Route::post('/logout', $superAdminLogoutHandler)->name('filament.super-admin.auth.logout');
});

Route::get('/impersonate-clinic/{tenant_id}', [App\Http\Controllers\ImpersonationController::class, 'impersonateTenant'])->name('superadmin.impersonate');
Route::get('/impersonate-clinic-stop', [App\Http\Controllers\ImpersonationController::class, 'stopImpersonating'])->name('superadmin.stop-impersonating');

// 11. SEO: Generador Dinámico de Sitemap XML para Google Search Console
Route::get('/sitemap.xml', function () use ($resolveTenantFromHost, $isBioLabHost) {
    $today = now()->toDateString();

    if ($isBioLabHost()) {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        $xml .= "  <url>\n";
        $xml .= "    <loc>https://avipetapp.com/biolab</loc>\n";
        $xml .= "    <lastmod>{$today}</lastmod>\n";
        $xml .= "    <changefreq>daily</changefreq>\n";
        $xml .= "    <priority>1.0</priority>\n";
        $xml .= "  </url>\n";
        $xml .= "  <url>\n";
        $xml .= "    <loc>https://avipetapp.com/biolab/dermo-gut-superboost</loc>\n";
        $xml .= "    <lastmod>{$today}</lastmod>\n";
        $xml .= "    <changefreq>daily</changefreq>\n";
        $xml .= "    <priority>0.95</priority>\n";
        $xml .= "  </url>\n";
        $xml .= '</urlset>';

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=utf-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    $tenantHost = $resolveTenantFromHost();

    // Si se consulta desde el subdominio o dominio propio de una clínica activa
    if ($tenantHost) {
        if (!\App\Services\TenantLocalSeoService::isIndexableTenant($tenantHost, request()->getHost())) {
            $emptyXml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"></urlset>';
            return response($emptyXml, 200, [
                'Content-Type' => 'application/xml; charset=utf-8',
                'X-Robots-Tag' => 'noindex, nofollow',
            ]);
        }

        $canonicalTenantBase = rtrim($tenantHost->base_url, '/');
        $canonicalTenantUrl = $canonicalTenantBase . '/';
        $lastmod = $today;

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        $xml .= "  <url>\n";
        $xml .= "    <loc>{$canonicalTenantUrl}</loc>\n";
        $xml .= "    <lastmod>{$lastmod}</lastmod>\n";
        $xml .= "    <changefreq>weekly</changefreq>\n";
        $xml .= "    <priority>1.0</priority>\n";
        $xml .= "  </url>\n";

        foreach (\App\Services\TenantLocalSeoService::getServicesForTenant($tenantHost) as $localService) {
            $serviceLoc = $canonicalTenantBase . $localService['url'];
            $xml .= "  <url>\n";
            $xml .= "    <loc>{$serviceLoc}</loc>\n";
            $xml .= "    <lastmod>{$lastmod}</lastmod>\n";
            $xml .= "    <changefreq>weekly</changefreq>\n";
            $xml .= "    <priority>0.90</priority>\n";
            $xml .= "  </url>\n";
        }

        $xml .= '</urlset>';

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=utf-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    $baseUrl = 'https://avipetapp.com';

    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

    // 1. Landing Principal B2B (Máxima prioridad de rastreo)
    $xml .= "  <url>\n";
    $xml .= "    <loc>{$baseUrl}/</loc>\n";
    $xml .= "    <lastmod>{$today}</lastmod>\n";
    $xml .= "    <changefreq>daily</changefreq>\n";
    $xml .= "    <priority>1.0</priority>\n";
    $xml .= "  </url>\n";

    // 1.1 AVIPET BioLab® — Tienda Oficial y Dermo & Gut Superboost (Product Page E-commerce)
    $xml .= "  <url>\n";
    $xml .= "    <loc>{$baseUrl}/biolab</loc>\n";
    $xml .= "    <lastmod>{$today}</lastmod>\n";
    $xml .= "    <changefreq>daily</changefreq>\n";
    $xml .= "    <priority>0.95</priority>\n";
    $xml .= "  </url>\n";
    $xml .= "  <url>\n";
    $xml .= "    <loc>{$baseUrl}/biolab/dermo-gut-superboost</loc>\n";
    $xml .= "    <lastmod>{$today}</lastmod>\n";
    $xml .= "    <changefreq>daily</changefreq>\n";
    $xml .= "    <priority>0.95</priority>\n";
    $xml .= "  </url>\n";
    $xml .= "  <url>\n";
    $xml .= "    <loc>{$baseUrl}/biolab/politicas-envio-devoluciones</loc>\n";
    $xml .= "    <lastmod>{$today}</lastmod>\n";
    $xml .= "    <changefreq>monthly</changefreq>\n";
    $xml .= "    <priority>0.60</priority>\n";
    $xml .= "  </url>\n";
    $xml .= "  <url>\n";
    $xml .= "    <loc>{$baseUrl}/software-planes-salud-veterinaria</loc>\n";
    $xml .= "    <lastmod>{$today}</lastmod>\n";
    $xml .= "    <changefreq>daily</changefreq>\n";
    $xml .= "    <priority>0.95</priority>\n";
    $xml .= "  </url>\n";

    // 2. Landings Comerciales Transaccionales SaaS + Portada del Blog B2B de AviPetApp
    $xml .= "  <url>\n    <loc>{$baseUrl}/carnet-vacunacion-digital-mascotas-qr</loc>\n    <lastmod>{$today}</lastmod>\n    <changefreq>weekly</changefreq>\n    <priority>0.95</priority>\n  </url>\n";
    $xml .= "  <url>\n    <loc>{$baseUrl}/crear-clinica-veterinaria-gratis</loc>\n    <lastmod>{$today}</lastmod>\n    <changefreq>weekly</changefreq>\n    <priority>0.95</priority>\n  </url>\n";
    $xml .= "  <url>\n";
    $xml .= "    <loc>{$baseUrl}/blog</loc>\n";
    $xml .= "    <lastmod>{$today}</lastmod>\n";
    $xml .= "    <changefreq>daily</changefreq>\n";
    $xml .= "    <priority>0.90</priority>\n";
    $xml .= "  </url>\n";

    // 3. Artículos Estratégicos del Blog de AviPetApp (SEO B2B)
    $blogPosts = \App\Services\BlogService::getAllPosts();
    foreach ($blogPosts as $post) {
        $xml .= "  <url>\n";
        $xml .= "    <loc>{$baseUrl}/blog/{$post['slug']}</loc>\n";
        $xml .= "    <lastmod>{$post['updated_at']}</lastmod>\n";
        $xml .= "    <changefreq>weekly</changefreq>\n";
        $xml .= "    <priority>0.85</priority>\n";
        $xml .= "  </url>\n";
    }

    // 4. SEO Programático (Guías BioLab por Raza/Síntoma/Ciudad + Software Veterinario por Ciudad)
    foreach (\App\Services\ProgrammaticSeoService::getAllSitemapPaths(false) as $progPath) {
        $prio = $progPath === '/salud-mascotas' ? '0.90' : '0.80';
        $xml .= "  <url>\n";
        $xml .= "    <loc>{$baseUrl}{$progPath}</loc>\n";
        $xml .= "    <lastmod>{$today}</lastmod>\n";
        $xml .= "    <changefreq>weekly</changefreq>\n";
        $xml .= "    <priority>{$prio}</priority>\n";
        $xml .= "  </url>\n";
    }

    $xml .= '</urlset>';

    return response($xml, 200, [
        'Content-Type' => 'application/xml; charset=utf-8',
        'Cache-Control' => 'public, max-age=3600',
    ]);
});

// 12. Blog SEO B2B para Clínicas Veterinarias
Route::get('/blog', [App\Http\Controllers\BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{slug}', [App\Http\Controllers\BlogController::class, 'show'])->name('blog.show');

// 12.1 Landings Comerciales Transaccionales SaaS B2B (SSR SEO de Alta Intención)
Route::get('/software-planes-salud-veterinaria', fn(\Illuminate\Http\Request $r) => app(App\Http\Controllers\SaaSLandingController::class)->show($r, 'planes-salud'))->name('saas.landing.planes');
Route::get('/carnet-vacunacion-digital-mascotas-qr', fn(\Illuminate\Http\Request $r) => app(App\Http\Controllers\SaaSLandingController::class)->show($r, 'carnet-qr'))->name('saas.landing.carnet');
Route::get('/crear-clinica-veterinaria-gratis', fn(\Illuminate\Http\Request $r) => app(App\Http\Controllers\SaaSLandingController::class)->show($r, 'prueba-gratis'))->name('saas.landing.trial');

// 12.2 SEO Programático SSR (103 URLs: Hub + BioLab Síntoma×Raza + BioLab Ciudad + Software Veterinario×Ciudad)
Route::get('/salud-mascotas', [App\Http\Controllers\ProgrammaticSeoController::class, 'hub'])->name('seo.hub');
Route::get('/salud-mascotas/colombia/{problema}-{ciudad}', [App\Http\Controllers\ProgrammaticSeoController::class, 'showBioLabCity'])
    ->where([
        'problema' => 'suplemento-alergia-picazon|solucion-lamido-de-patas|vitaminas-caida-de-pelo',
        'ciudad' => '[a-z0-9-]+',
    ])
    ->name('seo.biolab.city');
Route::get('/salud-mascotas/{problema}-en-{raza}', [App\Http\Controllers\ProgrammaticSeoController::class, 'showBioLabBreed'])
    ->where([
        'problema' => 'lamido-de-patas|alergia-al-pollo|caida-de-pelo-y-caspa|picazon-y-dermatitis|heces-blandas-y-gastritis',
        'raza' => '[a-z0-9-]+',
    ])
    ->name('seo.biolab.breed');
Route::get('/software-veterinario/{ciudad}', [App\Http\Controllers\ProgrammaticSeoController::class, 'showSaasCity'])
    ->where(['ciudad' => '[a-z0-9-]+'])
    ->name('seo.saas.city');

// 13. Píxel de Seguimiento de Aperturas de Correo (Prospección AviPetApp)
Route::get('/track/p/{id}.png', function ($id) {
    try {
        $prospecto = \App\Models\ProspectoVeterinaria::find($id);
        if ($prospecto) {
            $prospecto->update([
                'abierto_at' => $prospecto->abierto_at ?? now(),
                'aperturas_count' => ($prospecto->aperturas_count ?? 0) + 1,
            ]);
        }
    } catch (\Throwable $e) {}

    // Retorna GIF transparente de 1x1 píxel
    $gif = base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');
    return response($gif, 200, [
        'Content-Type' => 'image/gif',
        'Cache-Control' => 'no-cache, no-store, must-revalidate, max-age=0',
        'Pragma' => 'no-cache',
        'Expires' => '0',
    ]);
})->name('prospecto.track.open');







