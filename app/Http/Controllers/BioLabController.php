<?php

namespace App\Http\Controllers;

use App\Services\PersistentJsonStore;
use App\Services\WebPushService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class BioLabController extends Controller
{
    /**
     * Clasifica el canal real de adquisición de un pedido o carrito (Google Shopping Gratis, Google SEO, Google Ads, Meta Ads, Blog Interno o Directo)
     */
    public static function resolveTrafficChannel(array $item): string
    {
        $explicit = strtolower(trim((string) ($item['traffic_channel'] ?? '')));
        if (in_array($explicit, ['recompra_vip', 'google_shopping_free', 'google_ads', 'google_organic', 'seo_blog_interno', 'meta_ads', 'direct'], true)) {
            return $explicit;
        }

        $src = strtolower(trim((string) ($item['utm_source'] ?? '')));
        $med = strtolower(trim((string) ($item['utm_medium'] ?? '')));
        $ref = strtolower(trim((string) ($item['referrer'] ?? '')));
        $host = strtolower(trim((string) ($item['host'] ?? '')));

        if (!empty($item['is_recompra']) || str_contains($src, 'recompra') || in_array(strtoupper(trim((string) ($item['coupon_code'] ?? ''))), ['VIP10', 'VOLVER10'], true)) {
            return 'recompra_vip';
        }

        if (!empty($item['srsltid']) || ($src === 'google_shopping' && $med === 'free_listing')) {
            return 'google_shopping_free';
        }
        if (
            !empty($item['gclid'])
            || !empty($item['gbraid'])
            || !empty($item['wbraid'])
            || (str_contains($src, 'google') && in_array($med, ['cpc', 'ppc', 'paid', 'paid_search', 'pmax', 'shopping_ads'], true))
        ) {
            return 'google_ads';
        }
        if (
            !empty($item['fbclid'])
            || !empty($item['utm_content'])
            || !empty($item['ad_name'])
            || str_contains($src, 'fb')
            || str_contains($src, 'facebook')
            || str_contains($src, 'ig')
            || str_contains($src, 'instagram')
            || str_contains($src, 'meta')
        ) {
            return 'meta_ads';
        }
        if (str_contains($ref, 'avipetapp.com/blog') || str_contains($ref, 'avipetapp.com/salud-mascotas') || str_contains($src, 'avipetapp_seo')) {
            return 'seo_blog_interno';
        }
        if (str_contains($ref, 'google.') || ($src === 'google' && $med === 'organic') || $src === 'search_organic') {
            return 'google_organic';
        }
        if (str_starts_with($host, 'biolab.')) {
            return 'meta_ads';
        }
        return 'direct';
    }

    public static function trafficChannelMeta(string $channel): array
    {
        return match ($channel) {
            'recompra_vip' => [
                'label' => 'Recompra VIP ($0 CPA)',
                'emoji' => '♻️',
                'dot_class' => 'bg-[#0F9F9A]',
                'badge_class' => 'bg-teal-50 text-[#0F766E] border border-teal-200',
            ],
            'google_shopping_free' => [
                'label' => 'Google Shopping Gratis',
                'emoji' => '🛍️',
                'dot_class' => 'bg-emerald-600',
                'badge_class' => 'bg-emerald-50 text-emerald-800 border border-emerald-200',
            ],
            'google_ads' => [
                'label' => 'Google Ads',
                'emoji' => '💰',
                'dot_class' => 'bg-sky-600',
                'badge_class' => 'bg-sky-50 text-sky-800 border border-sky-200',
            ],
            'google_organic' => [
                'label' => 'Google Orgánico (SEO)',
                'emoji' => '🔍',
                'dot_class' => 'bg-[#0E7490]',
                'badge_class' => 'bg-cyan-50 text-[#0E7490] border border-cyan-200',
            ],
            'seo_blog_interno' => [
                'label' => 'Guías SEO AviPetApp',
                'emoji' => '🐾',
                'dot_class' => 'bg-[#6D28D9]',
                'badge_class' => 'bg-violet-50 text-[#6D28D9] border border-violet-200',
            ],
            'meta_ads' => [
                'label' => 'Meta Ads (FB / IG)',
                'emoji' => '📣',
                'dot_class' => 'bg-indigo-600',
                'badge_class' => 'bg-indigo-50 text-indigo-800 border border-indigo-200',
            ],
            default => [
                'label' => 'Directo / WhatsApp',
                'emoji' => '🌐',
                'dot_class' => 'bg-slate-400',
                'badge_class' => 'bg-slate-100 text-[#5C6B85] border border-slate-200',
            ],
        };
    }

    /**
     * Renderiza la Tienda Oficial General (Flagship Storefront) en https://biolab.avipetapp.com
     */
    public function storeHome(Request $request)
    {
        return Inertia::render('BioLab/StoreHome', [
            'whatsappNumber' => '573235813942',
            'isSubdomain' => str_starts_with(strtolower($request->getHost()), 'biolab.'),
        ]);
    }

    /**
     * Renderiza la Product Page de alta conversión para AVIPET BioLab® — Dermo & Gut Superboost
     * en https://biolab.avipetapp.com/dermo-gut-superboost
     */
    public function show(Request $request)
    {
        return Inertia::render('BioLab/DermoGutSuperboost', [
            'whatsappNumber' => '573235813942',
            'canonicalUrl' => 'https://biolab.avipetapp.com/dermo-gut-superboost',
            'mainDomainUrl' => 'https://avipetapp.com/biolab/dermo-gut-superboost',
            'isSubdomain' => str_starts_with(strtolower($request->getHost()), 'biolab.'),
        ]);
    }

    /**
     * Registra un pedido Contraentrega (Pago en Casa) de AVIPET BioLab®
     * Incluye Escudo Anti-Bot de 5 Capas (Honeypot, Tiempo Mínimo, Lock Atómico, RateLimiter por IP/Teléfono y Validación Celular Colombia)
     */
    public function storeOrder(Request $request)
    {
        // CAPA 1: Honeypot Anti-Bot (campo oculto que los humanos nunca llenan)
        if ($request->filled('website_url')) {
            Log::warning('🤖 [Anti-Bot BioLab] Honeypot activado desde IP: ' . $request->ip());
            return response()->json([
                'success' => false,
                'message' => 'Solicitud bloqueada por el filtro de seguridad anti-bots.',
            ], 422);
        }

        // CAPA 2: Verificación de tiempo humano mínimo de llenado usando reloj consistente del cliente
        $elapsedMs = (int) $request->input('elapsed_ms', 5000);
        if ($elapsedMs > 0 && $elapsedMs < 1200) {
            Log::warning("🤖 [Anti-Bot BioLab] Envío demasiado rápido ({$elapsedMs}ms) desde IP: " . $request->ip());
            return response()->json([
                'success' => false,
                'message' => 'Por favor verifica tus datos antes de enviar el pedido.',
            ], 429);
        }

        $validated = $request->validate([
            'bundle_id' => 'required|string|in:1_bolsa,2_bolsas,3_bolsas',
            'customer_name' => 'required|string|min:2|max:120',
            'customer_phone' => 'required|string|max:40',
            'customer_email' => 'nullable|email|max:120',
            'department' => 'nullable|string|max:80',
            'city' => 'required|string|min:2|max:80',
            'address' => 'required|string|min:3|max:255',
            'neighborhood' => 'nullable|string|max:120',
            'pet_type' => 'nullable|string|max:40',
            'pet_name' => 'nullable|string|max:80',
            'pet_weight' => 'nullable|string|max:60',
            'payment_method' => 'nullable|string|max:120',
            'payment_mode' => 'nullable|string|in:cod,prepaid',
            'order_bump' => 'nullable|boolean',
            'notes' => 'nullable|string|max:500',
        ]);

        // CAPA 3: Validación estricta de número celular colombiano (10 dígitos iniciando en 3, sin dígitos repetidos falsos)
        $cleanPhone = preg_replace('/\D+/', '', $validated['customer_phone']);
        if (str_starts_with($cleanPhone, '57') && strlen($cleanPhone) === 12) {
            $cleanPhone = substr($cleanPhone, 2);
        }
        if (!preg_match('/^3\d{9}$/', $cleanPhone) || preg_match('/^3(\d)\1{8}$/', $cleanPhone)) {
            return response()->json([
                'success' => false,
                'message' => 'Por favor ingresa un número de celular / WhatsApp válido en Colombia (10 dígitos, ej: 300 123 4567).',
            ], 422);
        }

        $ip = $request->ip() ?: 'unknown';

        // CAPA 4: Candado Atómico (evita doble clic simultáneo o ráfagas paralelas de bots en el mismo segundo)
        $lockKey = 'biolab_cod_mutex_' . md5($ip . '_' . $cleanPhone);
        if (!Cache::add($lockKey, true, now()->addSeconds(12))) {
            return response()->json([
                'success' => false,
                'message' => 'Tu pedido ya se está procesando en este momento. Por favor espera unos segundos.',
            ], 429);
        }

        // CAPA 5: Protección contra pedidos duplicados por Teléfono o IP (Cooldown de 15 minutos por teléfono y máx 2 por hora por IP)
        $phoneCooldownKey = 'biolab_cod_phone_' . $cleanPhone;
        $ipRateKey = 'biolab_cod_ip_' . md5($ip);

        if (Cache::has($phoneCooldownKey)) {
            $prevCode = Cache::get($phoneCooldownKey);
            return response()->json([
                'success' => false,
                'message' => "🔒 Ya registramos tu pedido (#{$prevCode}) hace unos minutos. Nuestro equipo ya lo está alistando para despacho.",
            ], 429);
        }

        if (RateLimiter::tooManyAttempts($ipRateKey, 2)) {
            Log::warning("🛡️ [Anti-Bot BioLab] Rate limit por IP excedido ({$ip})");
            return response()->json([
                'success' => false,
                'message' => '🔒 Ya recibimos tu pedido desde esta conexión. Si deseas modificar tu orden, escríbenos directamente por WhatsApp.',
            ], 429);
        }

        RateLimiter::hit($ipRateKey, 3600); // ventana de 1 hora

        $bundles = [
            '1_bolsa' => [
                'title' => '1 Bolsa Dermo & Gut Superboost (250g)',
                'bags' => 1,
                'grams' => '250g',
                'price' => 69900,
                'prepaid_discount' => 5000,
                'formatted_price' => '$69.900 COP',
                'savings' => '$17.800 COP',
            ],
            '2_bolsas' => [
                'title' => 'Oferta Dúo Clínico — 2 Bolsas (500g)',
                'bags' => 2,
                'grams' => '500g',
                'price' => 109900,
                'prepaid_discount' => 10000,
                'formatted_price' => '$109.900 COP',
                'savings' => '$65.500 COP ($54.950 c/u)',
            ],
            '3_bolsas' => [
                'title' => 'Tratamiento Completo 90 Días — 3 Bolsas (750g)',
                'bags' => 3,
                'grams' => '750g',
                'price' => 149900,
                'prepaid_discount' => 10000,
                'formatted_price' => '$149.900 COP',
                'savings' => '$113.200 COP ($49.967 c/u)',
            ],
        ];

        $selectedBundle = $bundles[$validated['bundle_id']] ?? $bundles['2_bolsas'];
        $paymentMode = ($validated['payment_mode'] ?? 'cod') === 'prepaid' ? 'prepaid' : 'cod';
        $originalPrice = (int) $selectedBundle['price'];
        $rawCoupon = strtoupper(trim((string) $request->input('coupon_code', '')));
        $validVipCoupon = in_array($rawCoupon, ['VIP10', 'VOLVER10'], true) ? $rawCoupon : null;
        $couponDiscount = $validVipCoupon ? ($originalPrice - (int) (round(($originalPrice * 0.90) / 100) * 100)) : 0;
        $priceAfterCoupon = max(1000, $originalPrice - $couponDiscount);
        $prepaidDiscount = $paymentMode === 'prepaid' ? (int) ($selectedBundle['prepaid_discount'] ?? 0) : 0;
        $finalPrice = max(1000, $priceAfterCoupon - $prepaidDiscount);
        $formattedFinalPrice = '$' . number_format($finalPrice, 0, ',', '.') . ' COP';
        $paymentMethodLabel = $paymentMode === 'prepaid'
            ? 'Pago Anticipado Nequi / Llave Bre-B (con descuento)'
            : ($validated['payment_method'] ?? 'Contraentrega (Efectivo / Transferencia al recibir)');
        $orderCode = 'BIO-' . now()->format('ym') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        $hasOrderBump = (bool) ($validated['order_bump'] ?? true);

        // Registrar el bloqueo de 15 minutos para este celular para impedir duplicados
        Cache::put($phoneCooldownKey, $orderCode, now()->addMinutes(15));

        $orderPayload = [
            'order_code' => $orderCode,
            'created_at' => now()->toIso8601String(),
            'product' => 'AVIPET BioLab® — Dermo & Gut Superboost',
            'bundle_id' => $validated['bundle_id'],
            'bundle_title' => $selectedBundle['title'],
            'total_cop' => $finalPrice,
            'original_total_cop' => $originalPrice,
            'coupon_code' => $validVipCoupon,
            'coupon_discount_cop' => $couponDiscount,
            'is_recompra' => (bool) $request->boolean('is_recompra') || $validVipCoupon !== null,
            'prepaid_discount_cop' => $prepaidDiscount,
            'formatted_total' => $formattedFinalPrice,
            'payment_mode' => $paymentMode,
            'dropi_shipping_type' => $paymentMode === 'prepaid' ? 'SIN RECAUDO' : 'CON RECAUDO',
            'order_bump' => $hasOrderBump,
            'order_bump_vip_guide' => $hasOrderBump,
            'customer_name' => $validated['customer_name'],
            'customer_phone' => $cleanPhone,
            'customer_email' => $validated['customer_email'] ?? null,
            'department' => !empty($validated['department']) ? $validated['department'] : 'Colombia',
            'city' => $validated['city'],
            'address' => $validated['address'],
            'neighborhood' => $validated['neighborhood'] ?? null,
            'pet_type' => $validated['pet_type'] ?? 'Perro / Gato',
            'pet_name' => $validated['pet_name'] ?? null,
            'pet_weight' => $validated['pet_weight'] ?? null,
            'payment_method' => $paymentMethodLabel,
            'notes' => $validated['notes'] ?? null,
            'ip' => $ip,
            'host' => $request->getHost(),
            'utm_source' => $request->input('utm_source'),
            'utm_medium' => $request->input('utm_medium'),
            'utm_campaign' => $request->input('utm_campaign') ?: $request->input('campaign_name'),
            'utm_content' => $request->input('utm_content') ?: ($request->input('ad_name') ?: $request->input('ad')),
            'utm_term' => $request->input('utm_term') ?: ($request->input('adset_name') ?: $request->input('adset')),
            'fbclid' => $request->input('fbclid'),
            'srsltid' => $request->input('srsltid'),
            'gclid' => $request->input('gclid') ?: ($request->input('gbraid') ?: $request->input('wbraid')),
            'referrer' => $request->input('referrer'),
            'traffic_channel' => $request->input('traffic_channel'),
        ];
        $orderPayload['traffic_channel'] = self::resolveTrafficChannel($orderPayload);
        $channelMeta = self::trafficChannelMeta($orderPayload['traffic_channel']);

        // 1. Guardar en almacén durable PostgreSQL (app_json_stores) + Cache y limpiar de carritos abandonados si estaba allí
        try {
            $existingOrders = PersistentJsonStore::get('biolab_orders_cache', 'biolab_orders.json', []);
            array_unshift($existingOrders, $orderPayload);
            PersistentJsonStore::put('biolab_orders_cache', $existingOrders, 'biolab_orders.json', true);

            // Si este celular estaba en carritos abandonados, removerlo porque ya compró
            $leads = PersistentJsonStore::get('biolab_leads_cache', 'biolab_leads.json', []);
            if (!empty($leads)) {
                $leads = array_values(array_filter($leads, fn($l) => ($l['customer_phone'] ?? '') !== $cleanPhone));
                PersistentJsonStore::put('biolab_leads_cache', $leads, 'biolab_leads.json', true);
            }
        } catch (\Throwable $e) {
            Log::warning('No se pudo persistir pedido BioLab: ' . $e->getMessage());
        }

        Log::info("📦 [AVIPET BioLab] Nuevo Pedido Contraentrega {$orderCode}", $orderPayload);

        // 1.5 Meta Conversions API (CAPI) — PRIORIDAD #1 antes de WebPush/SMTP para garantizar envío automático 100%
        $capiResult = $this->sendMetaCapiPurchase($request, $orderPayload, (int) ($selectedBundle['bags'] ?? 1));
        if ($capiResult !== null) {
            try {
                $existingOrders = PersistentJsonStore::get('biolab_orders_cache', 'biolab_orders.json', []);
                if (!empty($existingOrders) && ($existingOrders[0]['order_code'] ?? '') === $orderCode) {
                    $existingOrders[0]['capi_status'] = $capiResult['status'] ?? ($capiResult['error'] ?? 'unknown');
                    PersistentJsonStore::put('biolab_orders_cache', $existingOrders, 'biolab_orders.json', true);
                }
            } catch (\Throwable $e) {
                // ignore non-critical status save
            }
        }

        // 1.6 Notificación Push PWA en segundo plano a dispositivos suscritos
        try {
            $pushTag = $paymentMode === 'prepaid' ? '⚡ ANTICIPADO ' : '';
            $pushBody = "{$pushTag}{$orderPayload['customer_name']} • {$orderPayload['formatted_total']} ({$orderPayload['city']}) — {$channelMeta['emoji']} {$channelMeta['label']}";
            WebPushService::sendToAll([
                'title' => $paymentMode === 'prepaid' ? "⚡ ¡Pedido Anticipado {$orderCode}!" : "🛒 ¡Nuevo Pedido {$orderCode}!",
                'body' => $pushBody,
                'url' => '/biolab/pedidos?pin=2026',
                'tag' => 'biolab-order-' . $orderCode,
                'icon' => '/brand/favicons/favicon-192.png',
                'requireInteraction' => true,
            ]);
        } catch (\Throwable $e) {
            Log::warning('WebPush storeOrder error: ' . $e->getMessage());
        }

        // 1.7 Despachar a SalvaOrden PRO (n8n -> Huella Dropi + Cotización + Telegram 1-Clic)
        $this->dispatchToN8nSalvaOrden('order', $orderPayload);

        $guidePdfUrl = 'https://biolab.avipetapp.com/guias/guia-nutricion-clinica-hipoalergenica-avipet-biolab.pdf';

        // 2. Notificar por correo al equipo de despachos
        try {
            $notifyEmails = array_filter(array_map('trim', explode(',', (string) config('app.admin_notify_emails', 'contacto@avipetapp.com'))));
            if (!empty($notifyEmails)) {
                $customerDigits = '57' . $cleanPhone;
                $discountText = '$' . number_format($prepaidDiscount, 0, ',', '.');
                if ($paymentMode === 'prepaid') {
                    $adminToCustomerWaText = "Hola *{$orderPayload['customer_name']}* 🐾 ¡Gracias por tu pedido en *AVIPET BioLab®*!\n\n"
                        . "✅ *Orden:* {$orderCode}\n"
                        . "📦 *Producto:* {$selectedBundle['title']}\n"
                        . "⚡ *Total con descuento por Pago Anticipado:* {$formattedFinalPrice} (ahorraste {$discountText} • Envío Gratis SIN RECAUDO)\n"
                        . "📍 *Dirección:* {$orderPayload['address']}, {$orderPayload['city']} ({$orderPayload['department']})\n\n"
                        . "Te comparto nuestra *Llave Bre-B / Nequi* para que nos envíes el comprobante y despachar tu paquete con prioridad hoy mismo. 🚚";
                    $mailTitle = "⚡ NUEVO PEDIDO ANTICIPADO (SIN RECAUDO) — AVIPET BioLab®";
                    $mailTotalLine = "Total a Transferir (con desc. -{$discountText}): {$formattedFinalPrice} (Envío Gratis — SIN RECAUDO)";
                    $mailSubject = "⚡ Pedido Anticipado {$orderCode} ({$formattedFinalPrice}) - {$orderPayload['city']}";
                } else {
                    $adminToCustomerWaText = "Hola *{$orderPayload['customer_name']}* 🐾 ¡Gracias por tu pedido en *AVIPET BioLab®*!\n\n"
                        . "✅ *Orden confirmada:* {$orderCode}\n"
                        . "📦 *Producto:* {$selectedBundle['title']}\n"
                        . "💰 *Total a pagar al recibir en casa:* {$formattedFinalPrice} (Envío Gratis)\n"
                        . "📍 *Dirección:* {$orderPayload['address']}, {$orderPayload['city']} ({$orderPayload['department']})\n\n"
                        . "🎁 *AQUÍ TIENES TU BONO VIP GRATIS (Guía Clínica de Nutrición Hipoalergénica en PDF):*\n"
                        . "{$guidePdfUrl}\n\n"
                        . "Por favor confírmanos con un *SÍ* para despachar tu paquete con prioridad hoy mismo. 🚚";
                    $mailTitle = "🔬 NUEVO PEDIDO CONTRAENTREGA — AVIPET BioLab®";
                    $mailTotalLine = "Total a Cobrar en Casa: {$formattedFinalPrice} (Envío Gratis)";
                    $mailSubject = "🛒 Nuevo Pedido Contraentrega {$orderCode} ({$formattedFinalPrice}) - {$orderPayload['city']}";
                }
                $adminToCustomerWaUrl = "https://wa.me/{$customerDigits}?text=" . rawurlencode($adminToCustomerWaText);

                $mailBody = "{$mailTitle}\n"
                    . "================================================\n"
                    . "Código de Pedido: {$orderCode}\n"
                    . "Producto: AVIPET BioLab® — Dermo & Gut Superboost\n"
                    . "Presentación: {$selectedBundle['title']}\n"
                    . "Modalidad Dropi: {$orderPayload['dropi_shipping_type']}\n"
                    . "Canal de Origen: {$channelMeta['emoji']} {$channelMeta['label']}" . (!empty($orderPayload['utm_campaign']) ? " ({$orderPayload['utm_campaign']})" : '') . "\n"
                    . "Dominio de Entrada: {$orderPayload['host']}\n"
                    . "Bono Guía PDF + Despacho Prioritario: " . ($hasOrderBump ? 'SÍ INCLUIDO (GRATIS)' : 'No seleccionado') . "\n"
                    . "{$mailTotalLine}\n"
                    . "Método: {$orderPayload['payment_method']}\n\n"
                    . "👤 DATOS DE ENTREGA:\n"
                    . "• Cliente: {$orderPayload['customer_name']}\n"
                    . "• WhatsApp / Tel: {$orderPayload['customer_phone']}\n"
                    . "• Ciudad / Depto: {$orderPayload['city']} ({$orderPayload['department']})\n"
                    . "• Dirección: {$orderPayload['address']}" . ($orderPayload['neighborhood'] ? " — Barrio/Apto: {$orderPayload['neighborhood']}" : "") . "\n\n"
                    . "🐾 DATOS DEL PELUDO:\n"
                    . "• Especie: {$orderPayload['pet_type']}\n"
                    . "• Nombre: " . ($orderPayload['pet_name'] ?: 'No indicado') . "\n"
                    . "• Peso: " . ($orderPayload['pet_weight'] ?: 'No indicado') . "\n"
                    . "• Notas: " . ($orderPayload['notes'] ?: 'Ninguna') . "\n\n"
                    . "📲 ENVIAR CONFIRMACIÓN + GUÍA PDF AL WHATSAPP DEL CLIENTE (1 CLIC):\n"
                    . "{$adminToCustomerWaUrl}\n\n"
                    . "📄 URL Directa de la Guía PDF:\n"
                    . "{$guidePdfUrl}\n";

                Mail::raw($mailBody, function ($message) use ($notifyEmails, $mailSubject) {
                    $message->to($notifyEmails)
                        ->subject($mailSubject);
                });
            }
        } catch (\Throwable $e) {
            Log::warning('Error enviando correo de pedido BioLab: ' . $e->getMessage());
        }

        // 3. Construir URL de confirmación rápida para WhatsApp
        if ($paymentMode === 'prepaid') {
            $discountText = '$' . number_format($prepaidDiscount, 0, ',', '.');
            $waMessage = "Hola *AVIPET BioLab®* 🔬🐾\n"
                . "Acabo de registrar mi pedido con *PAGO ANTICIPADO (-{$discountText} OFF) + Envío Gratis*:\n\n"
                . "🧾 *Orden:* {$orderCode}\n"
                . "📦 *Kit elegido:* {$selectedBundle['title']}\n"
                . "⚡ *Total a transferir (con descuento):* {$formattedFinalPrice}\n\n"
                . "📍 *Datos de despacho:*\n"
                . "• *Nombre:* {$orderPayload['customer_name']}\n"
                . "• *Celular:* {$orderPayload['customer_phone']}\n"
                . "• *Ciudad:* {$orderPayload['city']}, {$orderPayload['department']}\n"
                . "• *Dirección:* {$orderPayload['address']}" . ($orderPayload['neighborhood'] ? " ({$orderPayload['neighborhood']})" : "") . "\n\n"
                . "Por favor compárteme la *Llave Bre-B / Nequi* para transferir y enviarte el comprobante.";
        } else {
            $waMessage = "Hola *AVIPET BioLab®* 🔬🐾\n"
                . "Acabo de registrar mi pedido con *Pago Contraentrega + Envío Gratis*:\n\n"
                . "🧾 *Orden:* {$orderCode}\n"
                . "📦 *Kit elegido:* {$selectedBundle['title']}\n"
                . "💰 *Total a pagar al recibir:* {$formattedFinalPrice}\n\n"
                . "📍 *Datos de despacho:*\n"
                . "• *Nombre:* {$orderPayload['customer_name']}\n"
                . "• *Celular:* {$orderPayload['customer_phone']}\n"
                . "• *Ciudad:* {$orderPayload['city']}, {$orderPayload['department']}\n"
                . "• *Dirección:* {$orderPayload['address']}" . ($orderPayload['neighborhood'] ? " ({$orderPayload['neighborhood']})" : "") . "\n"
                . "• *Mascota:* {$orderPayload['pet_type']}" . ($orderPayload['pet_name'] ? " ({$orderPayload['pet_name']})" : "") . ($orderPayload['pet_weight'] ? " - {$orderPayload['pet_weight']}" : "") . "\n\n"
                . "🩺 ¡Quedo atento(a) a mi ingreso a la Comunidad VIP con la Médica Veterinaria, mi Guía Clínica en PDF y la guía de despacho!";
        }

        $whatsappUrl = 'https://wa.me/573235813942?text=' . rawurlencode($waMessage);

        return response()->json([
            'success' => true,
            'order_code' => $orderCode,
            'order' => $orderPayload,
            'whatsapp_url' => $whatsappUrl,
            'guide_pdf_url' => '/guias/guia-nutricion-clinica-hipoalergenica-avipet-biolab.pdf',
        ]);
    }

    /**
     * Captura automática de carrito iniciado (cuando el usuario escribe su WhatsApp en el modal)
     * para recuperar el pedido si cierra la ventana antes de terminar la dirección
     */
    public function captureLead(Request $request)
    {
        $rawPhone = (string) $request->input('customer_phone', '');
        $cleanPhone = preg_replace('/\D+/', '', $rawPhone);
        if (str_starts_with($cleanPhone, '57') && strlen($cleanPhone) === 12) {
            $cleanPhone = substr($cleanPhone, 2);
        }

        if (!preg_match('/^3\d{9}$/', $cleanPhone)) {
            return response()->json(['saved' => false]);
        }

        $leadPayload = [
            'created_at' => now()->toIso8601String(),
            'customer_phone' => $cleanPhone,
            'customer_name' => trim((string) $request->input('customer_name', '')),
            'bundle_id' => (string) $request->input('bundle_id', '1_bolsa'),
            'department' => trim((string) $request->input('department', '')),
            'city' => trim((string) $request->input('city', '')),
            'address' => trim((string) $request->input('address', '')),
            'utm_source' => $request->input('utm_source'),
            'utm_medium' => $request->input('utm_medium'),
            'utm_campaign' => $request->input('utm_campaign') ?: $request->input('campaign_name'),
            'utm_content' => $request->input('utm_content') ?: ($request->input('ad_name') ?: $request->input('ad')),
            'utm_term' => $request->input('utm_term') ?: ($request->input('adset_name') ?: $request->input('adset')),
            'fbclid' => $request->input('fbclid'),
            'srsltid' => $request->input('srsltid'),
            'gclid' => $request->input('gclid') ?: ($request->input('gbraid') ?: $request->input('wbraid')),
            'referrer' => $request->input('referrer'),
            'host' => $request->getHost(),
            'traffic_channel' => $request->input('traffic_channel'),
            'whatsapp_recovery_url' => 'https://wa.me/57' . $cleanPhone . '?text=' . rawurlencode(
                "Hola 🐾 Vimos que estabas pidiendo tu *DERMO & GUT SUPERBOOST®* de *AVIPET BioLab®* con Envío Gratis y Pago Contraentrega. ¿Te ayudo por aquí a confirmar tu dirección de entrega?"
            ),
        ];
        $leadPayload['traffic_channel'] = self::resolveTrafficChannel($leadPayload);

        try {
            $leads = PersistentJsonStore::get('biolab_leads_cache', 'biolab_leads.json', []);
            // Actualizar si ya existe el mismo teléfono o insertar al inicio
            $leads = array_values(array_filter($leads, fn($l) => ($l['customer_phone'] ?? '') !== $cleanPhone));
            array_unshift($leads, $leadPayload);
            $leads = array_slice($leads, 0, 200);
            PersistentJsonStore::put('biolab_leads_cache', $leads, 'biolab_leads.json', true);

            // Notificar máximo 1 vez cada 10 minutos por celular para no hacer spam mientras escribe
            if (Cache::add("biolab_lead_pushed_{$cleanPhone}", true, now()->addMinutes(10))) {
                $leadName = $leadPayload['customer_name'] !== '' ? $leadPayload['customer_name'] : 'Cliente sin nombre';
                $leadCity = $leadPayload['city'] !== '' ? " ({$leadPayload['city']})" : '';
                WebPushService::sendToAll([
                    'title' => '⚠️ Carrito Abandonado — AVIPET BioLab',
                    'body' => "{$leadName}{$leadCity} • Cel: {$cleanPhone}. ¡Toca para recuperar por WhatsApp!",
                    'url' => '/biolab/pedidos?pin=2026',
                    'tag' => 'biolab-lead-' . $cleanPhone,
                    'icon' => '/brand/favicons/favicon-192.png',
                    'requireInteraction' => true,
                ]);
                // Revisar Huella Dropi del lead en vivo vía SalvaOrden PRO (n8n -> Telegram)
                $this->dispatchToN8nSalvaOrden('lead', $leadPayload);
            }
        } catch (\Throwable $e) {
            Log::warning('No se pudo guardar lead BioLab: ' . $e->getMessage());
        }

        return response()->json(['saved' => true]);
    }

    /**
     * Telemetría ultraligera de Mapa de Calor (Scroll por sección, Clics y Embudo del Modal)
     */
    public function trackTelemetry(Request $request)
    {
        $sessionId = substr(preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $request->input('session_id', '')), 0, 64);
        if (empty($sessionId)) {
            return response()->json(['ok' => false]);
        }

        $maxScroll = max(0, min(100, (int) $request->input('max_scroll_pct', 0)));
        $sections = array_values(array_unique(array_filter((array) $request->input('sections', []), 'is_string')));
        $clicks = array_values(array_unique(array_filter((array) $request->input('clicks', []), 'is_string')));

        try {
            $sessions = PersistentJsonStore::get('biolab_telemetry_sessions', 'biolab_telemetry.json', []);

            $existing = $sessions[$sessionId] ?? [
                'first_seen' => now()->toIso8601String(),
                'max_scroll_pct' => 0,
                'sections' => ['hero_gallery'],
                'clicks' => [],
            ];

            $existing['last_seen'] = now()->toIso8601String();
            $existing['max_scroll_pct'] = max((int) ($existing['max_scroll_pct'] ?? 0), $maxScroll);
            $existing['sections'] = array_values(array_unique(array_merge($existing['sections'] ?? [], $sections, ['hero_gallery'])));
            $existing['clicks'] = array_values(array_unique(array_merge($existing['clicks'] ?? [], $clicks)));
            $attr = (array) $request->input('attribution', []);
            if (!empty($attr)) {
                $existing['attribution'] = array_merge($existing['attribution'] ?? [], $attr);
            }

            $sessions[$sessionId] = $existing;
            if (count($sessions) > 500) {
                $sessions = array_slice($sessions, -500, 500, true);
            }

            PersistentJsonStore::put('biolab_telemetry_sessions', $sessions, 'biolab_telemetry.json');
        } catch (\Throwable $e) {
            // ignore telemetry errors
        }

        return response()->json(['ok' => true]);
    }

    /**
     * Panel visual en vivo de pedidos registrados, carritos iniciados, mapa de calor y costos/equilibrio (protegido por PIN)
     */
    public function listOrders(Request $request, ?string $forcedTab = null)
    {
        $authorized = $request->query('pin') === '2026';
        $requestedTab = (string) $request->query('tab', '');
        $defaultTab = $forcedTab ?: (in_array($requestedTab, ['today', 'all', 'costos'], true) ? $requestedTab : 'today');

        $orders = [];
        $leads = [];
        $heatmap = [
            'total_sessions' => 0,
            'active_now' => 0,
            'avg_scroll_pct' => 0,
            'sections' => [],
            'clicks' => [],
            'modal_funnel' => [],
        ];

        if ($authorized) {
            $orders = PersistentJsonStore::get('biolab_orders_cache', 'biolab_orders.json', []);
            $leads = PersistentJsonStore::get('biolab_leads_cache', 'biolab_leads.json', []);
            $sessions = PersistentJsonStore::get('biolab_telemetry_sessions', 'biolab_telemetry.json', []);

            $bogotaNow = now('America/Bogota');
            $todayStartTs = $bogotaNow->copy()->startOfDay()->timestamp;
            $tenMinsAgo = now()->subMinutes(10)->timestamp;

            $aggregateHeatmap = function (array $sessionsList) use ($tenMinsAgo) {
                $totalSessions = count($sessionsList);
                $activeNow = 0;
                $scrollSum = 0;
                $sectionCounts = [
                    'hero_gallery' => 0,
                    'plan_selector' => 0,
                    'demo_gif' => 0,
                    'problem_agitation' => 0,
                    'formula_ingredients' => 0,
                    'dosage_calculator' => 0,
                    'reviews_social' => 0,
                    'faq_guarantee' => 0,
                ];
                $clickCounts = [
                    'thumb_gallery' => 0,
                    'pkg_1_bolsa' => 0,
                    'pkg_2_bolsas' => 0,
                    'pkg_3_bolsas' => 0,
                    'cta_open_modal' => 0,
                    'modal_focus_phone' => 0,
                    'modal_focus_name' => 0,
                    'modal_focus_dept_city' => 0,
                    'modal_focus_address' => 0,
                    'modal_pay_cod' => 0,
                    'modal_pay_prepaid' => 0,
                    'modal_click_whatsapp' => 0,
                    'modal_submit_attempt' => 0,
                ];

                foreach ($sessionsList as $s) {
                    $scrollSum += (int) ($s['max_scroll_pct'] ?? 0);
                    if (!empty($s['last_seen']) && strtotime($s['last_seen']) >= $tenMinsAgo) {
                        $activeNow++;
                    }
                    foreach (($s['sections'] ?? []) as $sec) {
                        if (isset($sectionCounts[$sec])) {
                            $sectionCounts[$sec]++;
                        }
                    }
                    foreach (($s['clicks'] ?? []) as $clk) {
                        if (isset($clickCounts[$clk])) {
                            $clickCounts[$clk]++;
                        }
                    }
                }

                return [
                    'total_sessions' => $totalSessions,
                    'active_now' => $activeNow,
                    'avg_scroll_pct' => $totalSessions > 0 ? round($scrollSum / $totalSessions) : 0,
                    'sections' => $sectionCounts,
                    'clicks' => $clickCounts,
                ];
            };

            $todaySessions = array_filter($sessions, function($s) use ($todayStartTs) {
                $seen = !empty($s['last_seen']) ? strtotime($s['last_seen']) : (!empty($s['first_seen']) ? strtotime($s['first_seen']) : 0);
                return $seen >= $todayStartTs;
            });

            $todayOrders = array_values(array_filter($orders, function($o) use ($todayStartTs) {
                return !empty($o['created_at']) && strtotime($o['created_at']) >= $todayStartTs;
            }));

            $todayLeads = array_values(array_filter($leads, function($l) use ($todayStartTs) {
                return !empty($l['created_at']) && strtotime($l['created_at']) >= $todayStartTs;
            }));

            $allHeatmap = $aggregateHeatmap($sessions);
            $todayHeatmap = $aggregateHeatmap($todaySessions);
            $heatmap = $todayHeatmap; // default

            $aggregateChannels = function (array $ordersList, array $leadsList): array {
                $buckets = [
                    'google_shopping_free' => ['orders' => 0, 'revenue' => 0, 'leads' => 0],
                    'google_seo' => ['orders' => 0, 'revenue' => 0, 'leads' => 0],
                    'google_ads' => ['orders' => 0, 'revenue' => 0, 'leads' => 0],
                    'meta_direct' => ['orders' => 0, 'revenue' => 0, 'leads' => 0],
                ];
                $mapBucket = function (string $ch): string {
                    return match ($ch) {
                        'google_shopping_free' => 'google_shopping_free',
                        'google_organic', 'seo_blog_interno' => 'google_seo',
                        'google_ads' => 'google_ads',
                        default => 'meta_direct',
                    };
                };
                foreach ($ordersList as $o) {
                    $b = $mapBucket(self::resolveTrafficChannel($o));
                    $buckets[$b]['orders']++;
                    $buckets[$b]['revenue'] += (int) ($o['total_cop'] ?? 0);
                }
                foreach ($leadsList as $l) {
                    $b = $mapBucket(self::resolveTrafficChannel($l));
                    $buckets[$b]['leads']++;
                }
                return $buckets;
            };
            $todayChannels = $aggregateChannels($todayOrders, $todayLeads);
            $allChannels = $aggregateChannels($orders, $leads);

            $dropiStore = PersistentJsonStore::get('biolab_dropi_orders_cache', 'biolab_dropi_orders.json', []);
            $dropiOrders = is_array($dropiStore['orders'] ?? null) ? $dropiStore['orders'] : [];
            $dropiSyncedAt = $dropiStore['synced_at'] ?? null;
            $recompraLog = PersistentJsonStore::get('biolab_recompra_log', 'biolab_recompra_log.json', []);

            // Enriquecer tarjetas locales con estado real en Dropi (última orden por celular)
            $dropiByPhone = [];
            foreach ($dropiOrders as $do) {
                $dp = $this->normalizeCoPhone((string) ($do['customer_phone'] ?? ''));
                if ($dp === '') {
                    continue;
                }
                if (!isset($dropiByPhone[$dp])) {
                    $dropiByPhone[$dp] = $do;
                }
            }
            $attachDropi = function (array $list) use ($dropiByPhone): array {
                return array_map(function ($o) use ($dropiByPhone) {
                    $p = $this->normalizeCoPhone((string) ($o['customer_phone'] ?? ''));
                    if ($p !== '' && isset($dropiByPhone[$p])) {
                        $d = $dropiByPhone[$p];
                        $o['dropi_order_id'] = (string) ($d['order_id'] ?? '');
                        $o['dropi_status'] = strtoupper(trim((string) ($d['status'] ?? '')));
                        $o['dropi_tracking_code'] = (string) ($d['tracking_code'] ?? '');
                        $o['dropi_carrier'] = (string) ($d['shipping_company'] ?? '');
                    }
                    return $o;
                }, $list);
            };
            $orders = $attachDropi($orders);
            $todayOrders = $attachDropi($todayOrders);

            $recompraData = $this->buildRecompraDashboardData($orders, $dropiOrders, $recompraLog, $dropiSyncedAt);
        }

        if ($request->query('format') === 'json') {
            if (!$authorized) {
                return response()->json(['error' => 'Unauthorized'], 401);
            }
            return response()->json([
                'today_orders' => count($todayOrders ?? []),
                'total_orders' => count($orders),
                'orders' => $orders,
                'today_abandoned_checkouts' => count($todayLeads ?? []),
                'total_abandoned_checkouts' => count($leads),
                'abandoned_checkouts' => $leads,
                'today_heatmap' => $todayHeatmap ?? [],
                'all_heatmap' => $allHeatmap ?? [],
            ]);
        }

        $vapidPublicKey = null;
        $financeConfig = $this->defaultFinanceConfig();
        if ($authorized) {
            try {
                $vapidPublicKey = WebPushService::getVapidKeys()['publicKey'] ?? null;
            } catch (\Throwable $e) {
                Log::warning('VAPID key init error: ' . $e->getMessage());
            }
            $financeConfig = $this->loadFinanceConfig();
        }

        return view('biolab_orders_panel', [
            'authorized' => $authorized,
            'todayOrders' => $todayOrders ?? [],
            'allOrders' => $orders,
            'todayLeads' => $todayLeads ?? [],
            'allLeads' => $leads,
            'todayHeatmap' => $todayHeatmap ?? [],
            'allHeatmap' => $allHeatmap ?? [],
            'todayChannels' => $todayChannels ?? [],
            'allChannels' => $allChannels ?? [],
            'recompraData' => $recompraData ?? ['synced_at' => null, 'needs_sync' => true, 'stats' => ['total_dropi' => 0, 'delivered_orders' => 0, 'delivered_rate_pct' => 0, 'unique_customers' => 0, 'ready_count' => 0, 'upcoming_count' => 0, 'contacted_count' => 0, 'potential_revenue_cop' => 0], 'customers' => []],
            'todayDate' => isset($bogotaNow) ? $bogotaNow->format('d/m/Y') : now()->format('d/m/Y'),
            'vapidPublicKey' => $vapidPublicKey,
            'financeConfig' => $financeConfig,
            'defaultTab' => $defaultTab,
            'panelActionPath' => $forcedTab === 'costos' ? '/biolab/costos' : '/biolab/pedidos',
        ]);
    }

    /**
     * Acceso directo al Panel Financiero (Costos de Producción, Ganancia Neta y Punto de Equilibrio)
     */
    public function costosPanel(Request $request)
    {
        return $this->listOrders($request, 'costos');
    }

    /**
     * Configuración financiera por defecto para AVIPET BioLab® — Dermo & Gut Superboost (250g)
     */
    private function defaultFinanceConfig(): array
    {
        return [
            'product_name' => 'Dermo & Gut Superboost (250g)',
            'target_bag_grams' => 250.0,
            'waste_pct' => 3.0,
            'ingredients' => [
                [
                    'name' => 'Proteína Hermetia illucens (Bulto 25kg con envío)',
                    'supplier' => 'Regenera Colombia',
                    'purchase_kg' => 25.0,
                    'purchase_price' => 700000,
                    'inbound_shipping' => 0,
                    'grams_per_bag' => 190.0,
                    'is_main_batch' => true,
                ],
                [
                    'name' => 'Harina de Linaza Dorada Molida (1kg)',
                    'supplier' => 'MercadoLibre',
                    'purchase_kg' => 1.0,
                    'purchase_price' => 20900,
                    'inbound_shipping' => 0,
                    'grams_per_bag' => 22.5,
                    'is_main_batch' => false,
                ],
                [
                    'name' => 'Levadura de Cerveza Inactiva Sin Gluten (2kg)',
                    'supplier' => 'Madre Tierra (MercadoLibre)',
                    'purchase_kg' => 2.0,
                    'purchase_price' => 103800,
                    'inbound_shipping' => 0,
                    'grams_per_bag' => 20.0,
                    'is_main_batch' => false,
                ],
                [
                    'name' => 'Harina de Ahuyama Deshidratada (2kg)',
                    'supplier' => 'Nutrimaz Fábrica',
                    'purchase_kg' => 2.0,
                    'purchase_price' => 95960,
                    'inbound_shipping' => 12000,
                    'grams_per_bag' => 13.75,
                    'is_main_batch' => false,
                ],
                [
                    'name' => 'Cúrcuma en Polvo Pura (250g)',
                    'supplier' => 'MercadoLibre',
                    'purchase_kg' => 0.25,
                    'purchase_price' => 10900,
                    'inbound_shipping' => 0,
                    'grams_per_bag' => 2.5,
                    'is_main_batch' => false,
                ],
                [
                    'name' => 'Perejil en Polvo Natural (250g)',
                    'supplier' => 'MercadoLibre',
                    'purchase_kg' => 0.25,
                    'purchase_price' => 11900,
                    'inbound_shipping' => 0,
                    'grams_per_bag' => 1.25,
                    'is_main_batch' => false,
                ],
            ],
            'packaging' => [
                'doypack_bag' => 1127,
                'labels' => 2550,
                'scoop' => 250,
                'labor_per_bag' => 1000,
                'other_per_bag' => 0,
            ],
            'prices' => [
                '1_bolsa' => 69900,
                '2_bolsas' => 109900,
                '3_bolsas' => 149900,
            ],
            'logistics' => [
                'shipping_per_order' => 14500,
                'dispatch_packaging' => 473,
                'cod_fee_pct' => 3.5,
                'cod_fee_fixed' => 0,
                'return_rate_pct' => 10.0,
                'return_shipping_multiplier' => 1.8,
                'gateway_or_tax_pct' => 0.0,
            ],
            'marketing' => [
                'cpa_per_order' => 18000,
                'ad_spend_today' => 0,
                'ad_spend_total' => 0,
            ],
            'sales_mix' => [
                'pct_1_bolsa' => 55,
                'pct_2_bolsas' => 30,
                'pct_3_bolsas' => 15,
            ],
            'fixed_costs' => [
                ['name' => 'Hosting, dominio y software', 'monthly_cop' => 120000],
                ['name' => 'Herramientas IA / diseño / contenidos', 'monthly_cop' => 150000],
                ['name' => 'Servicios / operación taller Zipaquirá', 'monthly_cop' => 250000],
                ['name' => 'Trámites / contabilidad / imprevistos', 'monthly_cop' => 180000],
            ],
            'batch' => [
                'use_auto_main_batch' => true,
                'custom_batch_investment' => 700000,
                'target_monthly_profit' => 5000000,
            ],
            'updated_at' => null,
        ];
    }

    /**
     * Carga la configuración financiera persistida (PostgreSQL -> Cache -> JSON local -> defaults)
     */
    private function loadFinanceConfig(): array
    {
        $defaults = $this->defaultFinanceConfig();
        $loaded = null;

        try {
            if (Schema::hasTable('biolab_finance_settings')) {
                $rawPayload = DB::table('biolab_finance_settings')
                    ->where('setting_key', 'dermo_gut_250g')
                    ->value('payload');
                if (is_string($rawPayload) && $rawPayload !== '') {
                    $decoded = json_decode($rawPayload, true);
                    if (is_array($decoded)) {
                        $loaded = $decoded;
                    }
                } elseif (is_array($rawPayload)) {
                    $loaded = $rawPayload;
                }
            }
        } catch (\Throwable $e) {
            Log::warning('BioLab finance DB load fallback: ' . $e->getMessage());
        }

        if (!is_array($loaded)) {
            $cached = Cache::get('biolab_finance_config_v1');
            if (is_array($cached)) {
                $loaded = $cached;
            }
        }

        if (!is_array($loaded)) {
            try {
                if (Storage::disk('local')->exists('biolab_finance_config.json')) {
                    $decoded = json_decode(Storage::disk('local')->get('biolab_finance_config.json'), true);
                    if (is_array($decoded)) {
                        $loaded = $decoded;
                    }
                }
            } catch (\Throwable $e) {
                // ignore
            }
        }

        if (!is_array($loaded)) {
            return $defaults;
        }

        return $this->sanitizeFinanceConfig($loaded);
    }

    /**
     * Normaliza y valida los valores de costos, fórmula y punto de equilibrio
     */
    private function sanitizeFinanceConfig(array $raw): array
    {
        $defaults = $this->defaultFinanceConfig();
        $num = fn ($val, float $fallback = 0.0, float $min = 0.0, float $max = 999999999.0): float =>
            is_numeric($val) ? max($min, min($max, (float) $val)) : $fallback;

        $ingredients = [];
        if (isset($raw['ingredients']) && is_array($raw['ingredients'])) {
            foreach (array_slice($raw['ingredients'], 0, 40) as $idx => $item) {
                if (!is_array($item)) {
                    continue;
                }
                $name = trim(mb_substr((string) ($item['name'] ?? ''), 0, 120));
                if ($name === '') {
                    $name = 'Ingrediente ' . ($idx + 1);
                }
                $ingredients[] = [
                    'name' => $name,
                    'supplier' => trim(mb_substr((string) ($item['supplier'] ?? ''), 0, 100)),
                    'purchase_kg' => $num($item['purchase_kg'] ?? 1, 1.0, 0.001, 100000.0),
                    'purchase_price' => round($num($item['purchase_price'] ?? 0, 0.0, 0.0, 999999999.0)),
                    'inbound_shipping' => round($num($item['inbound_shipping'] ?? 0, 0.0, 0.0, 999999999.0)),
                    'grams_per_bag' => round($num($item['grams_per_bag'] ?? 0, 0.0, 0.0, 10000.0), 2),
                    'is_main_batch' => (bool) ($item['is_main_batch'] ?? false),
                ];
            }
        }
        if (empty($ingredients)) {
            $ingredients = $defaults['ingredients'];
        }

        $fixedCosts = [];
        if (isset($raw['fixed_costs']) && is_array($raw['fixed_costs'])) {
            foreach (array_slice($raw['fixed_costs'], 0, 30) as $idx => $fc) {
                if (!is_array($fc)) {
                    continue;
                }
                $fcName = trim(mb_substr((string) ($fc['name'] ?? ''), 0, 120));
                if ($fcName === '') {
                    $fcName = 'Gasto fijo ' . ($idx + 1);
                }
                $fixedCosts[] = [
                    'name' => $fcName,
                    'monthly_cop' => round($num($fc['monthly_cop'] ?? 0, 0.0, 0.0, 999999999.0)),
                ];
            }
        } else {
            $fixedCosts = $defaults['fixed_costs'];
        }

        $pkg = is_array($raw['packaging'] ?? null) ? $raw['packaging'] : [];
        $prices = is_array($raw['prices'] ?? null) ? $raw['prices'] : [];
        $logi = is_array($raw['logistics'] ?? null) ? $raw['logistics'] : [];
        $mkt = is_array($raw['marketing'] ?? null) ? $raw['marketing'] : [];
        $mix = is_array($raw['sales_mix'] ?? null) ? $raw['sales_mix'] : [];
        $batch = is_array($raw['batch'] ?? null) ? $raw['batch'] : [];

        return [
            'product_name' => trim(mb_substr((string) ($raw['product_name'] ?? $defaults['product_name']), 0, 120)) ?: $defaults['product_name'],
            'target_bag_grams' => round($num($raw['target_bag_grams'] ?? $defaults['target_bag_grams'], 250.0, 1.0, 10000.0), 2),
            'waste_pct' => round($num($raw['waste_pct'] ?? $defaults['waste_pct'], 3.0, 0.0, 50.0), 2),
            'ingredients' => $ingredients,
            'packaging' => [
                'doypack_bag' => round($num($pkg['doypack_bag'] ?? $defaults['packaging']['doypack_bag'], 1127)),
                'labels' => round($num($pkg['labels'] ?? $defaults['packaging']['labels'], 2550)),
                'scoop' => round($num($pkg['scoop'] ?? $defaults['packaging']['scoop'], 250)),
                'labor_per_bag' => round($num($pkg['labor_per_bag'] ?? $defaults['packaging']['labor_per_bag'], 1000)),
                'other_per_bag' => round($num($pkg['other_per_bag'] ?? $defaults['packaging']['other_per_bag'], 0)),
            ],
            'prices' => [
                '1_bolsa' => round($num($prices['1_bolsa'] ?? $defaults['prices']['1_bolsa'], 69900, 1000)),
                '2_bolsas' => round($num($prices['2_bolsas'] ?? $defaults['prices']['2_bolsas'], 109900, 1000)),
                '3_bolsas' => round($num($prices['3_bolsas'] ?? $defaults['prices']['3_bolsas'], 149900, 1000)),
            ],
            'logistics' => [
                'shipping_per_order' => round($num($logi['shipping_per_order'] ?? $defaults['logistics']['shipping_per_order'], 14500)),
                'dispatch_packaging' => round($num($logi['dispatch_packaging'] ?? $defaults['logistics']['dispatch_packaging'], 473)),
                'cod_fee_pct' => round($num($logi['cod_fee_pct'] ?? $defaults['logistics']['cod_fee_pct'], 3.5, 0.0, 30.0), 2),
                'cod_fee_fixed' => round($num($logi['cod_fee_fixed'] ?? $defaults['logistics']['cod_fee_fixed'], 0)),
                'return_rate_pct' => round($num($logi['return_rate_pct'] ?? $defaults['logistics']['return_rate_pct'], 10.0, 0.0, 80.0), 2),
                'return_shipping_multiplier' => round($num($logi['return_shipping_multiplier'] ?? $defaults['logistics']['return_shipping_multiplier'], 1.8, 0.0, 4.0), 2),
                'gateway_or_tax_pct' => round($num($logi['gateway_or_tax_pct'] ?? $defaults['logistics']['gateway_or_tax_pct'], 0.0, 0.0, 40.0), 2),
            ],
            'marketing' => [
                'cpa_per_order' => round($num($mkt['cpa_per_order'] ?? $defaults['marketing']['cpa_per_order'], 18000)),
                'ad_spend_today' => round($num($mkt['ad_spend_today'] ?? $defaults['marketing']['ad_spend_today'], 0)),
                'ad_spend_total' => round($num($mkt['ad_spend_total'] ?? $defaults['marketing']['ad_spend_total'], 0)),
            ],
            'sales_mix' => [
                'pct_1_bolsa' => round($num($mix['pct_1_bolsa'] ?? $defaults['sales_mix']['pct_1_bolsa'], 55, 0, 100), 1),
                'pct_2_bolsas' => round($num($mix['pct_2_bolsas'] ?? $defaults['sales_mix']['pct_2_bolsas'], 30, 0, 100), 1),
                'pct_3_bolsas' => round($num($mix['pct_3_bolsas'] ?? $defaults['sales_mix']['pct_3_bolsas'], 15, 0, 100), 1),
            ],
            'fixed_costs' => $fixedCosts,
            'batch' => [
                'use_auto_main_batch' => (bool) ($batch['use_auto_main_batch'] ?? $defaults['batch']['use_auto_main_batch']),
                'custom_batch_investment' => round($num($batch['custom_batch_investment'] ?? $defaults['batch']['custom_batch_investment'], 700000)),
                'target_monthly_profit' => round($num($batch['target_monthly_profit'] ?? $defaults['batch']['target_monthly_profit'], 5000000)),
            ],
            'updated_at' => $raw['updated_at'] ?? null,
        ];
    }

    /**
     * Persiste la configuración financiera en PostgreSQL, Cache y JSON local
     */
    private function persistFinanceConfig(array $config): bool
    {
        $config['updated_at'] = now('America/Bogota')->toIso8601String();
        $savedToDb = false;

        try {
            if (Schema::hasTable('biolab_finance_settings')) {
                DB::table('biolab_finance_settings')->updateOrInsert(
                    ['setting_key' => 'dermo_gut_250g'],
                    [
                        'payload' => json_encode($config, JSON_UNESCAPED_UNICODE),
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
                $savedToDb = true;
            }
        } catch (\Throwable $e) {
            Log::warning('BioLab finance DB save error: ' . $e->getMessage());
        }

        try {
            Cache::forever('biolab_finance_config_v1', $config);
            Storage::disk('local')->put('biolab_finance_config.json', json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        } catch (\Throwable $e) {
            Log::warning('BioLab finance cache/file save error: ' . $e->getMessage());
        }

        return $savedToDb;
    }

    /**
     * API JSON para consultar la configuración financiera actual
     */
    public function getFinanceConfig(Request $request)
    {
        if ((string) $request->query('pin', '') !== '2026') {
            return response()->json(['ok' => false, 'error' => 'PIN inválido'], 401);
        }

        return response()->json([
            'ok' => true,
            'config' => $this->loadFinanceConfig(),
        ]);
    }

    /**
     * API JSON para guardar precios de producción, logística, pauta y gastos fijos
     */
    public function saveFinanceConfig(Request $request)
    {
        if ((string) $request->input('pin', '') !== '2026') {
            return response()->json(['ok' => false, 'error' => 'PIN inválido'], 401);
        }

        $incoming = $request->input('config');
        if (!is_array($incoming)) {
            return response()->json(['ok' => false, 'error' => 'Formato de configuración inválido'], 422);
        }

        $sanitized = $this->sanitizeFinanceConfig($incoming);
        $savedToDb = $this->persistFinanceConfig($sanitized);
        $sanitized['updated_at'] = now('America/Bogota')->toIso8601String();

        return response()->json([
            'ok' => true,
            'saved_to_db' => $savedToDb,
            'config' => $sanitized,
        ]);
    }

    /**
     * Restaura la configuración financiera a los valores base de fábrica
     */
    public function resetFinanceConfig(Request $request)
    {
        if ((string) $request->input('pin', '') !== '2026') {
            return response()->json(['ok' => false, 'error' => 'PIN inválido'], 401);
        }

        $defaults = $this->defaultFinanceConfig();
        $savedToDb = $this->persistFinanceConfig($defaults);
        $defaults['updated_at'] = now('America/Bogota')->toIso8601String();

        return response()->json([
            'ok' => true,
            'saved_to_db' => $savedToDb,
            'config' => $defaults,
        ]);
    }

    /**
     * Web App Manifest para instalar el Panel de Pedidos BioLab como PWA móvil
     */
    public function manifest()
    {
        return response()->json([
            'id' => '/biolab/pedidos?pin=2026',
            'name' => 'AVIPET BioLab® Pedidos',
            'short_name' => 'BioLab Pedidos',
            'description' => 'Panel de pedidos contraentrega y carritos abandonados en tiempo real.',
            'start_url' => '/biolab/pedidos?pin=2026',
            'scope' => '/biolab/',
            'display' => 'standalone',
            'orientation' => 'portrait',
            'background_color' => '#020617',
            'theme_color' => '#059669',
            'icons' => [
                [
                    'src' => '/brand/favicons/favicon-192.png',
                    'sizes' => '192x192',
                    'type' => 'image/png',
                    'purpose' => 'any maskable',
                ],
                [
                    'src' => '/brand/favicons/favicon-512.png',
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'any maskable',
                ],
            ],
        ], 200, [
            'Content-Type' => 'application/manifest+json; charset=utf-8',
        ]);
    }

    /**
     * Guarda la suscripción Web Push (VAPID) de un celular/navegador autorizado
     */
    public function subscribePush(Request $request)
    {
        if ((string) $request->input('pin', '') !== '2026') {
            return response()->json(['ok' => false, 'error' => 'PIN inválido'], 401);
        }

        $subscription = $request->input('subscription');
        if (!is_array($subscription) || empty($subscription['endpoint']) || empty($subscription['keys']['p256dh']) || empty($subscription['keys']['auth'])) {
            return response()->json(['ok' => false, 'error' => 'Suscripción inválida'], 422);
        }

        $subscription['user_agent'] = substr((string) $request->userAgent(), 0, 180);
        WebPushService::saveSubscription($subscription);

        return response()->json(['ok' => true]);
    }

    /**
     * Envía una notificación push de prueba a todos los dispositivos suscritos
     */
    public function testPush(Request $request)
    {
        if ((string) $request->input('pin', '') !== '2026') {
            return response()->json(['ok' => false, 'error' => 'PIN inválido'], 401);
        }

        $result = WebPushService::sendToAll([
            'title' => '🔔 Prueba AVIPET BioLab®',
            'body' => '¡Listo! Recibirás alertas así por cada pedido y carrito abandonado.',
            'url' => '/biolab/pedidos?pin=2026',
            'tag' => 'biolab-test-' . time(),
            'icon' => '/brand/favicons/favicon-192.png',
            'requireInteraction' => false,
        ]);

        return response()->json(['ok' => true, 'result' => $result]);
    }

    /**
     * Envía el evento Purchase a Meta Conversions API (CAPI) con deduplicación por order_code
     */
    private function sendMetaCapiPurchase(Request $request, array $orderPayload, int $numItems = 1): ?array
    {
        $pixelId = config('services.meta.pixel_id', '1655560125395952');
        $capiToken = config('services.meta.capi_token');
        if (empty($pixelId) || empty($capiToken)) {
            $err = ['at' => now()->toIso8601String(), 'order_code' => $orderPayload['order_code'] ?? null, 'error' => 'missing_pixel_or_token'];
            Cache::forever('biolab_last_capi_result', $err);
            return $err;
        }

        try {
            $realIp = $request->header('CF-Connecting-IP')
                ?: trim(explode(',', (string) $request->header('X-Forwarded-For'))[0])
                ?: $request->ip();

            $fbc = $request->input('fbc') ?: $request->cookie('_fbc');
            if (empty($fbc) && !empty($orderPayload['fbclid'])) {
                $fbc = 'fb.1.' . (int) (microtime(true) * 1000) . '.' . $orderPayload['fbclid'];
            }
            $fbp = $request->input('fbp') ?: $request->cookie('_fbp');

            $normalizeMetaText = function (?string $val, bool $stripSpaces = true): ?string {
                if ($val === null || trim($val) === '') {
                    return null;
                }
                $clean = mb_strtolower(\Illuminate\Support\Str::ascii(trim($val)), 'UTF-8');
                $clean = $stripSpaces
                    ? preg_replace('/[^a-z0-9]/', '', $clean)
                    : preg_replace('/[^a-z0-9@._+-]/', '', $clean);
                return $clean !== '' ? hash('sha256', $clean) : null;
            };

            $nameParts = preg_split('/\s+/', trim((string) ($orderPayload['customer_name'] ?? ''))) ?: [];
            $firstName = $nameParts[0] ?? '';
            $lastName = count($nameParts) > 1 ? implode(' ', array_slice($nameParts, 1)) : '';
            $phoneDigits = '57' . preg_replace('/\D+/', '', (string) ($orderPayload['customer_phone'] ?? ''));

            $fnHash = $normalizeMetaText($firstName);
            $lnHash = $normalizeMetaText($lastName);
            $ctHash = $normalizeMetaText($orderPayload['city'] ?? null);
            $stHash = $normalizeMetaText($orderPayload['department'] ?? null);
            $emHash = $normalizeMetaText($orderPayload['customer_email'] ?? null, false);

            $userData = array_filter([
                'ph' => [hash('sha256', $phoneDigits)],
                'em' => $emHash ? [$emHash] : null,
                'fn' => $fnHash ? [$fnHash] : null,
                'ln' => $lnHash ? [$lnHash] : null,
                'ct' => $ctHash ? [$ctHash] : null,
                'st' => $stHash ? [$stHash] : null,
                'country' => [hash('sha256', 'co')],
                'external_id' => [hash('sha256', 'biolab_' . $phoneDigits)],
                'client_ip_address' => $realIp ?: null,
                'client_user_agent' => $request->userAgent() ?: null,
                'fbc' => $fbc ?: null,
                'fbp' => $fbp ?: null,
            ], fn ($v) => $v !== null);

            $eventData = [
                'event_name' => 'Purchase',
                'event_time' => time(),
                'event_id' => $orderPayload['order_code'],
                'action_source' => 'website',
                'event_source_url' => 'https://biolab.avipetapp.com/dermo-gut-superboost',
                'user_data' => $userData,
                'custom_data' => [
                    'currency' => 'COP',
                    'value' => (float) ($orderPayload['total_cop'] ?? 69900),
                    'order_id' => $orderPayload['order_code'],
                    'content_ids' => [$orderPayload['bundle_id'] ?? '1_bolsa'],
                    'content_type' => 'product',
                    'num_items' => max(1, $numItems),
                ],
            ];

            $body = ['data' => [$eventData]];
            $testCode = config('services.meta.test_event_code');
            if (!empty($testCode)) {
                $body['test_event_code'] = $testCode;
            }

            $client = new \GuzzleHttp\Client(['timeout' => 8.0, 'http_errors' => false]);
            $res = $client->post("https://graph.facebook.com/v21.0/{$pixelId}/events?access_token=" . urlencode($capiToken), [
                'json' => $body,
            ]);
            $result = [
                'at' => now()->toIso8601String(),
                'order_code' => $orderPayload['order_code'] ?? null,
                'status' => $res->getStatusCode(),
                'body' => json_decode((string) $res->getBody(), true),
                'auto' => true,
            ];
            Cache::forever('biolab_last_capi_result', $result);
            return $result;
        } catch (\Throwable $e) {
            $err = [
                'at' => now()->toIso8601String(),
                'order_code' => $orderPayload['order_code'] ?? null,
                'error' => $e->getMessage(),
                'auto' => true,
            ];
            Cache::forever('biolab_last_capi_result', $err);
            Log::warning('Meta CAPI Purchase error: ' . $e->getMessage());
            return $err;
        }
    }

    /**
     * Diagnóstico de configuración y último envío a Meta CAPI
     */
    public function capiStatus(Request $request)
    {
        if ((string) $request->query('pin', '') !== '2026') {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $token = (string) config('services.meta.capi_token', '');
        return response()->json([
            'pixel_id' => config('services.meta.pixel_id'),
            'has_capi_token' => $token !== '',
            'token_prefix' => $token !== '' ? substr($token, 0, 8) . '...' : null,
            'last_capi_result' => Cache::get('biolab_last_capi_result'),
        ]);
    }

    /**
     * Envía un evento de prueba Purchase a Meta CAPI (requiere test_event_code de Meta "Probar eventos")
     */
    public function testCapi(Request $request)
    {
        if ((string) $request->input('pin', '') !== '2026') {
            return response()->json(['ok' => false, 'error' => 'PIN inválido'], 401);
        }

        $pixelId = config('services.meta.pixel_id');
        $capiToken = config('services.meta.capi_token');
        if (empty($pixelId) || empty($capiToken)) {
            return response()->json(['ok' => false, 'error' => 'Falta META_CAPI_ACCESS_TOKEN en Easypanel'], 422);
        }

        $testCode = trim((string) $request->input('test_event_code', ''));
        $body = [
            'data' => [[
                'event_name' => 'Purchase',
                'event_time' => time(),
                'event_id' => 'TEST-' . time(),
                'action_source' => 'website',
                'event_source_url' => 'https://biolab.avipetapp.com/dermo-gut-superboost',
                'user_data' => [
                    'ph' => [hash('sha256', '573001234567')],
                    'country' => [hash('sha256', 'co')],
                    'client_ip_address' => $request->header('CF-Connecting-IP') ?: $request->ip(),
                    'client_user_agent' => $request->userAgent() ?: 'Mozilla/5.0',
                ],
                'custom_data' => [
                    'currency' => 'COP',
                    'value' => 69900,
                    'order_id' => 'TEST-' . time(),
                    'content_ids' => ['1_bolsa'],
                    'content_type' => 'product',
                    'num_items' => 1,
                ],
            ]],
        ];
        if ($testCode !== '') {
            $body['test_event_code'] = $testCode;
        }

        try {
            $client = new \GuzzleHttp\Client(['timeout' => 8.0, 'http_errors' => false]);
            $res = $client->post("https://graph.facebook.com/v21.0/{$pixelId}/events?access_token=" . urlencode($capiToken), [
                'json' => $body,
            ]);
            return response()->json([
                'ok' => $res->getStatusCode() >= 200 && $res->getStatusCode() < 300,
                'status' => $res->getStatusCode(),
                'meta_response' => json_decode((string) $res->getBody(), true),
            ]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Reenvía una orden existente (por order_code) a Meta Conversions API (CAPI)
     */
    public function resendOrderCapi(Request $request)
    {
        if ((string) $request->input('pin', '') !== '2026') {
            return response()->json(['ok' => false, 'error' => 'PIN inválido'], 401);
        }

        $orderCode = trim((string) $request->input('order_code', ''));
        if ($orderCode === '') {
            return response()->json(['ok' => false, 'error' => 'Falta order_code'], 422);
        }

        $pixelId = config('services.meta.pixel_id');
        $capiToken = config('services.meta.capi_token');
        if (empty($pixelId) || empty($capiToken)) {
            return response()->json(['ok' => false, 'error' => 'Falta META_CAPI_ACCESS_TOKEN'], 422);
        }

        $orders = PersistentJsonStore::get('biolab_orders_cache', 'biolab_orders.json', []);

        $order = null;
        foreach ($orders as $o) {
            if (($o['order_code'] ?? '') === $orderCode) {
                $order = $o;
                break;
            }
        }

        if (!$order) {
            return response()->json(['ok' => false, 'error' => 'Orden no encontrada'], 404);
        }

        $normalizeMetaText = function (?string $val, bool $stripSpaces = true): ?string {
            if ($val === null || trim($val) === '') {
                return null;
            }
            $clean = mb_strtolower(\Illuminate\Support\Str::ascii(trim($val)), 'UTF-8');
            $clean = $stripSpaces
                ? preg_replace('/[^a-z0-9]/', '', $clean)
                : preg_replace('/[^a-z0-9@._+-]/', '', $clean);
            return $clean !== '' ? hash('sha256', $clean) : null;
        };

        $eventTs = !empty($order['created_at']) ? strtotime($order['created_at']) : time();
        if (!$eventTs || (time() - $eventTs) > 6 * 86400) {
            $eventTs = time();
        }

        $fbc = !empty($order['fbclid']) ? ('fb.1.' . ($eventTs * 1000) . '.' . $order['fbclid']) : null;
        $nameParts = preg_split('/\s+/', trim((string) ($order['customer_name'] ?? ''))) ?: [];
        $firstName = $nameParts[0] ?? '';
        $lastName = count($nameParts) > 1 ? implode(' ', array_slice($nameParts, 1)) : '';
        $phoneDigits = '57' . preg_replace('/\D+/', '', (string) ($order['customer_phone'] ?? ''));

        $fnHash = $normalizeMetaText($firstName);
        $lnHash = $normalizeMetaText($lastName);
        $ctHash = $normalizeMetaText($order['city'] ?? null);
        $stHash = $normalizeMetaText($order['department'] ?? null);
        $emHash = $normalizeMetaText($order['customer_email'] ?? null, false);

        $userData = array_filter([
            'ph' => [hash('sha256', $phoneDigits)],
            'em' => $emHash ? [$emHash] : null,
            'fn' => $fnHash ? [$fnHash] : null,
            'ln' => $lnHash ? [$lnHash] : null,
            'ct' => $ctHash ? [$ctHash] : null,
            'st' => $stHash ? [$stHash] : null,
            'country' => [hash('sha256', 'co')],
            'external_id' => [hash('sha256', 'biolab_' . $phoneDigits)],
            'client_ip_address' => $order['ip'] ?? null,
            'fbc' => $fbc,
        ], fn ($v) => $v !== null);

        $bags = ($order['bundle_id'] ?? '') === '3_bolsas' ? 3 : (($order['bundle_id'] ?? '') === '2_bolsas' ? 2 : 1);
        $body = [
            'data' => [[
                'event_name' => 'Purchase',
                'event_time' => $eventTs,
                'event_id' => $order['order_code'],
                'action_source' => 'website',
                'event_source_url' => 'https://biolab.avipetapp.com/dermo-gut-superboost',
                'user_data' => $userData,
                'custom_data' => [
                    'currency' => 'COP',
                    'value' => (float) ($order['total_cop'] ?? 69900),
                    'order_id' => $order['order_code'],
                    'content_ids' => [$order['bundle_id'] ?? '1_bolsa'],
                    'content_type' => 'product',
                    'num_items' => $bags,
                ],
            ]],
        ];

        try {
            $client = new \GuzzleHttp\Client(['timeout' => 8.0, 'http_errors' => false]);
            $res = $client->post("https://graph.facebook.com/v21.0/{$pixelId}/events?access_token=" . urlencode($capiToken), [
                'json' => $body,
            ]);
            $decoded = json_decode((string) $res->getBody(), true);
            Cache::forever('biolab_last_capi_result', [
                'at' => now()->toIso8601String(),
                'order_code' => $order['order_code'],
                'status' => $res->getStatusCode(),
                'body' => $decoded,
                'resent' => true,
            ]);

            return response()->json([
                'ok' => $res->getStatusCode() >= 200 && $res->getStatusCode() < 300,
                'status' => $res->getStatusCode(),
                'meta_response' => $decoded,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Convierte un Carrito Abandonado completo en Pedido Confirmado y envía Purchase automático a Meta CAPI
     */
    public function promoteLeadToOrder(Request $request)
    {
        if ((string) $request->input('pin', '') !== '2026') {
            return response()->json(['ok' => false, 'error' => 'PIN inválido'], 401);
        }

        $phone = preg_replace('/\D+/', '', (string) $request->input('customer_phone', ''));
        if ($phone === '') {
            return response()->json(['ok' => false, 'error' => 'Falta teléfono'], 422);
        }

        $leads = PersistentJsonStore::get('biolab_leads_cache', 'biolab_leads.json', []);

        $targetLead = null;
        foreach ($leads as $l) {
            if (($l['customer_phone'] ?? '') === $phone) {
                $targetLead = $l;
                break;
            }
        }

        if (!$targetLead) {
            return response()->json(['ok' => false, 'error' => 'Carrito no encontrado'], 404);
        }

        $bundles = [
            '1_bolsa' => ['title' => '1 Bolsa Dermo & Gut Superboost (250g)', 'bags' => 1, 'price' => 69900, 'formatted_price' => '$69.900 COP'],
            '2_bolsas' => ['title' => 'Oferta Dúo Clínico — 2 Bolsas (500g)', 'bags' => 2, 'price' => 109900, 'formatted_price' => '$109.900 COP'],
            '3_bolsas' => ['title' => 'Tratamiento Completo 90 Días — 3 Bolsas (750g)', 'bags' => 3, 'price' => 149900, 'formatted_price' => '$149.900 COP'],
        ];
        $bundleId = $targetLead['bundle_id'] ?? '1_bolsa';
        $selectedBundle = $bundles[$bundleId] ?? $bundles['1_bolsa'];
        $orderCode = 'BIO-' . now()->format('ym') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));

        $orderPayload = [
            'order_code' => $orderCode,
            'created_at' => $targetLead['created_at'] ?? now()->toIso8601String(),
            'product' => 'AVIPET BioLab® — Dermo & Gut Superboost',
            'bundle_id' => $bundleId,
            'bundle_title' => $selectedBundle['title'],
            'total_cop' => $selectedBundle['price'],
            'formatted_total' => $selectedBundle['formatted_price'],
            'order_bump' => true,
            'order_bump_vip_guide' => true,
            'customer_name' => !empty($targetLead['customer_name']) ? $targetLead['customer_name'] : 'Cliente Confirmado',
            'customer_phone' => $phone,
            'customer_email' => null,
            'department' => !empty($targetLead['department']) ? $targetLead['department'] : 'Colombia',
            'city' => !empty($targetLead['city']) ? $targetLead['city'] : 'Por confirmar',
            'address' => !empty($targetLead['address']) ? $targetLead['address'] : 'Confirmado por WhatsApp',
            'neighborhood' => null,
            'pet_type' => 'Perro',
            'pet_name' => null,
            'pet_weight' => null,
            'payment_method' => 'Contraentrega (Efectivo / Transferencia al recibir)',
            'notes' => 'Convertido desde Carrito Iniciado',
            'ip' => $request->header('CF-Connecting-IP') ?: $request->ip(),
            'host' => $request->getHost(),
            'utm_source' => $targetLead['utm_source'] ?? null,
            'utm_medium' => $targetLead['utm_medium'] ?? null,
            'utm_campaign' => $targetLead['utm_campaign'] ?? null,
            'utm_content' => $targetLead['utm_content'] ?? null,
            'utm_term' => $targetLead['utm_term'] ?? null,
            'fbclid' => $targetLead['fbclid'] ?? null,
            'srsltid' => $targetLead['srsltid'] ?? null,
            'gclid' => $targetLead['gclid'] ?? null,
            'referrer' => $targetLead['referrer'] ?? null,
            'traffic_channel' => self::resolveTrafficChannel($targetLead),
        ];

        $capiResult = $this->sendMetaCapiPurchase($request, $orderPayload, (int) $selectedBundle['bags']);
        if ($capiResult !== null) {
            $orderPayload['capi_status'] = $capiResult['status'] ?? ($capiResult['error'] ?? 'unknown');
        }

        $existingOrders = PersistentJsonStore::get('biolab_orders_cache', 'biolab_orders.json', []);
        array_unshift($existingOrders, $orderPayload);
        PersistentJsonStore::put('biolab_orders_cache', $existingOrders, 'biolab_orders.json', true);

        $leads = array_values(array_filter($leads, fn ($l) => ($l['customer_phone'] ?? '') !== $phone));
        PersistentJsonStore::put('biolab_leads_cache', $leads, 'biolab_leads.json', true);

        // Enviar pedido promovido a SalvaOrden PRO (n8n -> Huella + Cotización + Telegram 1-Clic)
        $this->dispatchToN8nSalvaOrden('order', $orderPayload);

        return response()->json([
            'ok' => true,
            'order_code' => $orderCode,
            'capi_result' => $capiResult,
        ]);
    }

    /**
     * Reenvía manualmente un pedido o lead existente desde /biolab/pedidos hacia SalvaOrden PRO (n8n -> Dropi MCP + Telegram)
     */
    public function sendToN8nDropi(Request $request)
    {
        if ((string) $request->input('pin', '') !== '2026') {
            return response()->json(['ok' => false, 'error' => 'PIN inválido'], 401);
        }

        $type = strtolower(trim((string) $request->input('type', 'order')));
        if ($type === 'lead') {
            $phone = preg_replace('/\D+/', '', (string) $request->input('customer_phone', ''));
            if ($phone === '') {
                return response()->json(['ok' => false, 'error' => 'Falta customer_phone'], 422);
            }
            $leads = PersistentJsonStore::get('biolab_leads_cache', 'biolab_leads.json', []);
            $target = null;
            foreach ($leads as $l) {
                if (($l['customer_phone'] ?? '') === $phone) {
                    $target = $l;
                    break;
                }
            }
            if (!$target) {
                return response()->json(['ok' => false, 'error' => 'Lead no encontrado'], 404);
            }
            $res = $this->dispatchToN8nSalvaOrden('lead', $target);
            return response()->json($res, $res['ok'] ? 200 : 502);
        }

        $orderCode = trim((string) $request->input('order_code', ''));
        if ($orderCode === '') {
            return response()->json(['ok' => false, 'error' => 'Falta order_code'], 422);
        }
        $orders = PersistentJsonStore::get('biolab_orders_cache', 'biolab_orders.json', []);
        $target = null;
        foreach ($orders as $o) {
            if (($o['order_code'] ?? '') === $orderCode) {
                $target = $o;
                break;
            }
        }
        if (!$target) {
            return response()->json(['ok' => false, 'error' => 'Orden no encontrada'], 404);
        }
        $res = $this->dispatchToN8nSalvaOrden('order', $target);
        return response()->json($res, $res['ok'] ? 200 : 502);
    }

    /**
     * Dispara evento no-bloqueante hacia n8n SalvaOrden PRO (responseMode: onReceived, ~50ms)
     */
    private function dispatchToN8nSalvaOrden(string $event, array $payload): array
    {
        $url = trim((string) config('services.n8n.biolab_webhook_url', 'https://n8n.avipetapp.com/webhook/biolab-evento'));
        if ($url === '') {
            return ['ok' => false, 'error' => 'Webhook n8n no configurado'];
        }
        $secret = trim((string) config('services.n8n.biolab_webhook_secret', 'biolab-salvaorden-2026'));

        try {
            $client = new \GuzzleHttp\Client([
                'timeout' => 3.5,
                'connect_timeout' => 2.0,
                'http_errors' => false,
            ]);
            $body = array_merge($payload, ['event' => $event]);
            $res = $client->post($url, [
                'headers' => [
                    'Accept' => 'application/json',
                    'X-Biolab-Secret' => $secret,
                ],
                'json' => $body,
            ]);
            $status = $res->getStatusCode();
            $ok = $status >= 200 && $status < 300;
            if (!$ok) {
                Log::warning("n8n SalvaOrden webhook HTTP {$status} ({$event})");
            }
            return ['ok' => $ok, 'status' => $status];
        } catch (\Throwable $e) {
            Log::warning("n8n SalvaOrden webhook error ({$event}): " . $e->getMessage());
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    private function normalizeCoPhone(string $raw): string
    {
        $digits = preg_replace('/\D+/', '', $raw);
        if (str_starts_with($digits, '57') && strlen($digits) === 12) {
            $digits = substr($digits, 2);
        }
        return strlen($digits) === 10 && str_starts_with($digits, '3') ? $digits : '';
    }

    /**
     * Sincroniza órdenes reales desde Dropi MCP (vía n8n webhook dropi-sync-orders) y guarda en PostgreSQL durable
     */
    public function syncDropiOrders(Request $request)
    {
        $pin = (string) $request->input('pin', '');
        $secret = (string) $request->header('X-Biolab-Secret', $request->input('secret', ''));
        $expectedSecret = trim((string) config('services.n8n.biolab_webhook_secret', 'biolab-salvaorden-2026'));

        if ($pin !== '2026' && ($expectedSecret === '' || !hash_equals($expectedSecret, $secret))) {
            return response()->json(['ok' => false, 'error' => 'No autorizado'], 401);
        }

        $days = max(7, min(89, (int) $request->input('days', 89)));
        $syncUrl = trim((string) config('services.n8n.dropi_sync_webhook_url', 'https://n8n.avipetapp.com/webhook/dropi-sync-orders'));

        try {
            $client = new \GuzzleHttp\Client([
                'timeout' => 35.0,
                'connect_timeout' => 5.0,
                'http_errors' => false,
            ]);
            $res = $client->post($syncUrl, [
                'headers' => [
                    'Accept' => 'application/json',
                    'X-Biolab-Secret' => $expectedSecret,
                ],
                'json' => ['days' => $days],
            ]);

            $status = $res->getStatusCode();
            $decoded = json_decode((string) $res->getBody(), true);
            if ($status < 200 || $status >= 300 || !is_array($decoded) || empty($decoded['ok'])) {
                return response()->json([
                    'ok' => false,
                    'error' => 'Dropi sync respondió HTTP ' . $status,
                ], 502);
            }

            $orders = is_array($decoded['orders'] ?? null) ? $decoded['orders'] : [];
            $syncedAt = now()->toIso8601String();
            PersistentJsonStore::put('biolab_dropi_orders_cache', [
                'synced_at' => $syncedAt,
                'days' => $days,
                'count' => count($orders),
                'orders' => $orders,
            ], 'biolab_dropi_orders.json', false);

            $deliveredCount = count(array_filter($orders, fn ($o) => strtoupper(trim((string) ($o['status'] ?? ''))) === 'ENTREGADO'));

            return response()->json([
                'ok' => true,
                'synced_at' => $syncedAt,
                'total_orders' => count($orders),
                'delivered_orders' => $deliveredCount,
            ]);
        } catch (\Throwable $e) {
            Log::warning('BioLab syncDropiOrders error: ' . $e->getMessage());
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 502);
        }
    }

    /**
     * Marca o desmarca un cliente entregado en Dropi como contactado para recompra
     */
    public function markRecompraContacted(Request $request)
    {
        if ((string) $request->input('pin', '') !== '2026') {
            return response()->json(['ok' => false, 'error' => 'PIN inválido'], 401);
        }

        $phone = $this->normalizeCoPhone((string) $request->input('customer_phone', ''));
        if ($phone === '') {
            return response()->json(['ok' => false, 'error' => 'Teléfono inválido'], 422);
        }

        $channel = trim((string) $request->input('channel', 'whatsapp'));
        $dropiOrderId = trim((string) $request->input('dropi_order_id', ''));
        $unmark = (bool) $request->boolean('unmark', false);

        $log = PersistentJsonStore::get('biolab_recompra_log', 'biolab_recompra_log.json', []);
        if ($unmark) {
            unset($log[$phone]);
        } else {
            $log[$phone] = [
                'contacted_at' => now()->toIso8601String(),
                'channel' => $channel,
                'dropi_order_id' => $dropiOrderId,
            ];
        }
        PersistentJsonStore::put('biolab_recompra_log', $log, 'biolab_recompra_log.json', true);

        return response()->json([
            'ok' => true,
            'phone' => $phone,
            'contacted' => !$unmark,
            'entry' => $log[$phone] ?? null,
        ]);
    }

    /**
     * Envía correo de marca con link prellenado + 10% OFF VIP a un cliente entregado en Dropi que tenga email registrado
     */
    public function sendRecompraEmail(Request $request)
    {
        if ((string) $request->input('pin', '') !== '2026') {
            return response()->json(['ok' => false, 'error' => 'PIN inválido'], 401);
        }

        $email = trim((string) $request->input('customer_email', ''));
        $phone = $this->normalizeCoPhone((string) $request->input('customer_phone', ''));
        $name = trim((string) $request->input('customer_name', 'Cliente AVIPET BioLab'));
        $city = trim((string) $request->input('city', ''));
        $reorderUrl = trim((string) $request->input('reorder_url', ''));
        $dropiOrderId = trim((string) $request->input('dropi_order_id', ''));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return response()->json(['ok' => false, 'error' => 'Correo electrónico no válido'], 422);
        }
        if ($reorderUrl === '') {
            $reorderUrl = 'https://avipetapp.com/biolab/dermo-gut-superboost?recompra=1&cupon=VIP10&pack=duo';
        }

        $firstName = explode(' ', $name)[0] ?: 'Hola';
        $subject = "{$firstName}, tu 10% OFF exclusivo de cliente AVIPET BioLab® (envío gratis)";
        $body = "Hola {$firstName},\n\n"
            . "Te escribimos de AVIPET BioLab® para saber cómo ha evolucionado tu mascota con Dermo & Gut Superboost (piel, picazón, pelaje y digestión).\n\n"
            . "Calculamos que ya estás cerca de terminar tu presentación actual, así que activamos tu beneficio exclusivo de cliente recurrente:\n\n"
            . "• 10% OFF adicional con el código VIP10 (ya aplicado en tu enlace)\n"
            . "• 1 Bolsa (250 g): $62.900 COP  |  Pack Dúo (2 Bolsas): $98.900 COP  |  Pack Trío (3 Bolsas): $134.900 COP\n"
            . "• Envío GRATIS a " . ($city !== '' ? $city : 'toda Colombia') . " y Pago Contraentrega\n\n"
            . "Reordena en 2 clics con tus datos prellenados aquí:\n"
            . "{$reorderUrl}\n\n"
            . "Si tienes alguna duda sobre dosificación o prefieres pedir directo por WhatsApp, escríbenos al +57 323 581 3942.\n\n"
            . "Un abrazo,\n"
            . "Equipo AVIPET BioLab® · AviPetApp (RN NODIA AI S.A.S.)\n";

        try {
            Mail::raw($body, function ($message) use ($email, $subject) {
                $message->to($email)->subject($subject);
            });

            if ($phone !== '') {
                $log = PersistentJsonStore::get('biolab_recompra_log', 'biolab_recompra_log.json', []);
                $log[$phone] = [
                    'contacted_at' => now()->toIso8601String(),
                    'channel' => 'email',
                    'dropi_order_id' => $dropiOrderId,
                ];
                PersistentJsonStore::put('biolab_recompra_log', $log, 'biolab_recompra_log.json', true);
            }

            return response()->json(['ok' => true, 'email' => $email]);
        } catch (\Throwable $e) {
            Log::warning('BioLab sendRecompraEmail error: ' . $e->getMessage());
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Construye el motor de recompra únicamente con pedidos confirmados ENTREGADO en Dropi
     */
    private function buildRecompraDashboardData(array $localOrders, array $dropiOrders, array $recompraLog, ?string $syncedAt): array
    {
        $nowBogota = now('America/Bogota');
        $needsSync = true;
        if ($syncedAt) {
            try {
                $needsSync = \Carbon\Carbon::parse($syncedAt)->diffInHours(now()) >= 6;
            } catch (\Throwable $e) {
                $needsSync = true;
            }
        }

        // Índice de correos/direcciones/mascotas locales por teléfono
        $localMetaByPhone = [];
        foreach ($localOrders as $lo) {
            $lp = $this->normalizeCoPhone((string) ($lo['customer_phone'] ?? ''));
            if ($lp === '') {
                continue;
            }
            if (!isset($localMetaByPhone[$lp])) {
                $localMetaByPhone[$lp] = [
                    'email' => $lo['customer_email'] ?? null,
                    'address' => $lo['address'] ?? null,
                    'pet_name' => $lo['pet_name'] ?? null,
                    'pet_type' => $lo['pet_type'] ?? null,
                ];
            } else {
                if (empty($localMetaByPhone[$lp]['email']) && !empty($lo['customer_email'])) {
                    $localMetaByPhone[$lp]['email'] = $lo['customer_email'];
                }
                if (empty($localMetaByPhone[$lp]['address']) && !empty($lo['address'])) {
                    $localMetaByPhone[$lp]['address'] = $lo['address'];
                }
            }
        }

        $totalDropi = count($dropiOrders);
        $deliveredCount = 0;
        $byPhone = [];

        foreach ($dropiOrders as $do) {
            $status = strtoupper(trim((string) ($do['status'] ?? '')));
            if ($status !== 'ENTREGADO') {
                continue;
            }
            $deliveredCount++;
            $phone = $this->normalizeCoPhone((string) ($do['customer_phone'] ?? ''));
            if ($phone === '') {
                continue;
            }

            $createdStr = (string) ($do['created_at'] ?? '');
            try {
                $createdAt = \Carbon\Carbon::parse($createdStr, 'America/Bogota');
            } catch (\Throwable $e) {
                $createdAt = $nowBogota->copy();
            }

            $total = (int) round((float) ($do['total'] ?? 69900));
            $bags = $total >= 135000 ? 3 : ($total >= 95000 ? 2 : 1);

            if (!isset($byPhone[$phone])) {
                $byPhone[$phone] = [
                    'customer_phone' => $phone,
                    'customer_name' => trim((string) ($do['customer_name'] ?? 'Cliente')),
                    'city' => ucwords(strtolower(trim((string) ($do['city'] ?? '')))),
                    'latest_order_id' => (string) ($do['order_id'] ?? ''),
                    'latest_tracking_code' => (string) ($do['tracking_code'] ?? ''),
                    'latest_carrier' => (string) ($do['shipping_company'] ?? ''),
                    'latest_total' => $total,
                    'latest_bags' => $bags,
                    'latest_created_at' => $createdAt,
                    'delivered_orders_count' => 1,
                    'total_spent_cop' => $total,
                ];
            } else {
                $byPhone[$phone]['delivered_orders_count']++;
                $byPhone[$phone]['total_spent_cop'] += $total;
                if ($createdAt->greaterThan($byPhone[$phone]['latest_created_at'])) {
                    $byPhone[$phone]['customer_name'] = trim((string) ($do['customer_name'] ?? $byPhone[$phone]['customer_name']));
                    $byPhone[$phone]['city'] = ucwords(strtolower(trim((string) ($do['city'] ?? $byPhone[$phone]['city']))));
                    $byPhone[$phone]['latest_order_id'] = (string) ($do['order_id'] ?? '');
                    $byPhone[$phone]['latest_tracking_code'] = (string) ($do['tracking_code'] ?? '');
                    $byPhone[$phone]['latest_carrier'] = (string) ($do['shipping_company'] ?? '');
                    $byPhone[$phone]['latest_total'] = $total;
                    $byPhone[$phone]['latest_bags'] = $bags;
                    $byPhone[$phone]['latest_created_at'] = $createdAt;
                }
            }
        }

        $customers = [];
        $readyCount = 0;
        $upcomingCount = 0;
        $contactedCount = 0;

        foreach ($byPhone as $phone => $c) {
            // Fecha estimada de entrega física = fecha despacho Dropi + 3 días hábiles promedio en Colombia
            $estDeliveredAt = $c['latest_created_at']->copy()->addDays(3);
            $daysSinceDispatch = max(0, (int) $c['latest_created_at']->diffInDays($nowBogota, false));
            $daysSinceDelivery = max(0, (int) $estDeliveredAt->diffInDays($nowBogota, false));

            // Ventana inteligente según cantidad de bolsas entregadas
            $bags = (int) $c['latest_bags'];
            $readyFromDay = $bags === 3 ? 75 : ($bags === 2 ? 50 : 27);
            $upcomingFromDay = max(18, $readyFromDay - 7);

            $contactEntry = $recompraLog[$phone] ?? null;
            $isContacted = false;
            $contactedAtLabel = null;
            $contactedChannel = null;
            if (is_array($contactEntry) && !empty($contactEntry['contacted_at'])) {
                try {
                    $cAt = \Carbon\Carbon::parse($contactEntry['contacted_at'])->timezone('America/Bogota');
                    // Si el contacto fue posterior a la última orden entregada (o en los últimos 21 días), cuenta como contactado
                    if ($cAt->greaterThanOrEqualTo($c['latest_created_at'])) {
                        $isContacted = true;
                        $contactedAtLabel = $cAt->format('d/m/Y h:i A');
                        $contactedChannel = $contactEntry['channel'] ?? 'whatsapp';
                    }
                } catch (\Throwable $e) {
                }
            }

            if ($isContacted) {
                $stage = 'contacted';
                $contactedCount++;
            } elseif ($daysSinceDelivery >= $readyFromDay) {
                $stage = 'ready';
                $readyCount++;
            } elseif ($daysSinceDelivery >= $upcomingFromDay) {
                $stage = 'upcoming';
                $upcomingCount++;
            } else {
                $stage = 'in_use';
            }

            $localMeta = $localMetaByPhone[$phone] ?? [];
            $recommendedPack = $bags === 1 ? 'duo' : ($bags === 2 ? 'duo' : 'trio');
            $queryParams = array_filter([
                'recompra' => '1',
                'cupon' => 'VIP10',
                'pack' => $recommendedPack,
                'name' => $c['customer_name'],
                'phone' => $phone,
                'city' => $c['city'],
                'email' => $localMeta['email'] ?? null,
                'address' => $localMeta['address'] ?? null,
                'utm_source' => 'recompra_dropi',
                'utm_medium' => 'whatsapp_vip',
            ], fn ($v) => $v !== null && $v !== '');

            $reorderUrl = 'https://avipetapp.com/biolab/dermo-gut-superboost?' . http_build_query($queryParams);
            $firstName = ucfirst(strtolower(explode(' ', trim($c['customer_name']))[0] ?: 'Hola'));
            $bagLabel = $bags === 1 ? '1 bolsa (250 g)' : "{$bags} bolsas";

            $waText = "Hola *{$firstName}* 🐾 Te escribimos de *AVIPET BioLab®*.\n\n"
                . "¿Cómo ha seguido tu peludo con *Dermo & Gut Superboost* (piel, picazón, caída de pelo y digestión)?\n\n"
                . "Vimos que hace aproximadamente *{$daysSinceDelivery} días* recibiste tu pedido ({$bagLabel}), así que seguramente ya estás cerca de terminarlo. Para que no interrumpas su progreso, te activamos un *10% OFF exclusivo de cliente VIP* (código *VIP10*):\n\n"
                . "• 1 Bolsa (250 g): *\$62.900 COP* (envío gratis)\n"
                . "• Pack Dúo (2 Bolsas): *\$98.900 COP* (envío gratis)\n"
                . "• Pack Trío 90 días: *\$134.900 COP* (envío gratis)\n\n"
                . "Aquí tienes tu enlace personal con tus datos prellenados y el descuento ya aplicado (pagas contraentrega en casa):\n"
                . "{$reorderUrl}\n\n"
                . "O si prefieres, respóndeme por aquí con *1, 2 o 3 bolsas* y te lo dejamos despachado hoy mismo. 🚚";

            $customers[] = [
                'customer_phone' => $phone,
                'customer_name' => $c['customer_name'],
                'city' => $c['city'],
                'customer_email' => $localMeta['email'] ?? null,
                'pet_name' => $localMeta['pet_name'] ?? null,
                'latest_order_id' => $c['latest_order_id'],
                'latest_tracking_code' => $c['latest_tracking_code'],
                'latest_carrier' => $c['latest_carrier'],
                'latest_total' => $c['latest_total'],
                'latest_bags' => $bags,
                'bag_label' => $bagLabel,
                'delivered_orders_count' => $c['delivered_orders_count'],
                'total_spent_cop' => $c['total_spent_cop'],
                'dispatch_date' => $c['latest_created_at']->format('d/m/Y'),
                'est_delivery_date' => $estDeliveredAt->format('d/m/Y'),
                'days_since_dispatch' => $daysSinceDispatch,
                'days_since_delivery' => $daysSinceDelivery,
                'ready_from_day' => $readyFromDay,
                'stage' => $stage,
                'is_contacted' => $isContacted,
                'contacted_at_label' => $contactedAtLabel,
                'contacted_channel' => $contactedChannel,
                'reorder_url' => $reorderUrl,
                'wa_url' => 'https://wa.me/57' . $phone . '?text=' . rawurlencode($waText),
            ];
        }

        // Ordenar: primero 'ready' (más días primero), luego 'upcoming', luego 'in_use', luego 'contacted'
        $stagePriority = ['ready' => 1, 'upcoming' => 2, 'in_use' => 3, 'contacted' => 4];
        usort($customers, function ($a, $b) use ($stagePriority) {
            $pa = $stagePriority[$a['stage']] ?? 9;
            $pb = $stagePriority[$b['stage']] ?? 9;
            if ($pa !== $pb) {
                return $pa <=> $pb;
            }
            return $b['days_since_delivery'] <=> $a['days_since_delivery'];
        });

        $deliveredRatePct = $totalDropi > 0 ? round(($deliveredCount / $totalDropi) * 100, 1) : 0;
        // Ingreso potencial estimado si el 40% de los listos+próximos reordena Pack Dúo VIP ($98.900)
        $potentialRevenueCop = (int) round(($readyCount + $upcomingCount) * 0.40 * 98900);

        return [
            'synced_at' => $syncedAt,
            'synced_at_label' => $syncedAt
                ? \Carbon\Carbon::parse($syncedAt)->timezone('America/Bogota')->format('d/m/Y h:i A')
                : null,
            'needs_sync' => $needsSync,
            'stats' => [
                'total_dropi' => $totalDropi,
                'delivered_orders' => $deliveredCount,
                'delivered_rate_pct' => $deliveredRatePct,
                'unique_customers' => count($customers),
                'ready_count' => $readyCount,
                'upcoming_count' => $upcomingCount,
                'contacted_count' => $contactedCount,
                'potential_revenue_cop' => $potentialRevenueCop,
            ],
            'customers' => $customers,
        ];
    }
}
