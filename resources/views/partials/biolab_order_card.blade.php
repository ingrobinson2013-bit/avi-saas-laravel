@php
    $orderCode = $order['order_code'] ?? 'BIO-000';
    $phone = $order['customer_phone'] ?? '';
    $name = $order['customer_name'] ?? 'Cliente';
    $bundleTitle = $order['bundle_title'] ?? '1 Bolsa Dermo & Gut Superboost';
    $formattedTotal = $order['formatted_total'] ?? '$69.900 COP';
    $createdAt = !empty($order['created_at'])
        ? \Carbon\Carbon::parse($order['created_at'])->timezone('America/Bogota')->format('d/m/Y h:i A')
        : '';
    $bundleId = $order['bundle_id'] ?? '1_bolsa';
    $isOneBag = $bundleId === '1_bolsa';
    $isPrepaid = ($order['payment_mode'] ?? 'cod') === 'prepaid';
    $prepaidDiscountCop = (int) ($order['prepaid_discount_cop'] ?? ($isOneBag ? 5000 : 10000));
    $prepaidDiscountFmt = '$' . number_format($prepaidDiscountCop, 0, ',', '.');
    $baseTotalCop = (int) ($order['total_cop'] ?? ($bundleId === '3_bolsas' ? 149900 : ($bundleId === '2_bolsas' ? 109900 : 69900)));
    $prepaidOfferTotalFmt = '$' . number_format(max(1000, $baseTotalCop - $prepaidDiscountCop), 0, ',', '.');

    $upsellLine = $isOneBag
        ? "\n🎁 *Beneficio exclusivo al confirmar hoy:* si deseas agregar una *2.ª bolsa* en este mismo envío gratis, te sale en solo *\$40.000 adicionales* (te quedan las 2 bolsas en *\$109.900*, ahorras \$29.900).\n"
        : "";
    $prepaidHintLine = !$isPrepaid
        ? "\n⚡ *Opcional:* si prefieres transferir por *Nequi / Llave Bre-B* antes de generar la guía, te descontamos *{$prepaidDiscountFmt}* (te queda en *{$prepaidOfferTotalFmt}*) y sale con despacho prioritario hoy.\n"
        : "";

    if ($isPrepaid) {
        $confirmMsg = "Hola *{$name}* 🐾 ¡Gracias por tu pedido en *AVIPET BioLab®*!\n\n"
            . "✅ *Orden:* {$orderCode}\n"
            . "🥄 *Producto:* {$bundleTitle} (Polvo Bio-Activo — se mezcla con un poquito de agua en su comida)\n"
            . "⚡ *Total con descuento (Pago Anticipado):* {$formattedTotal} (ahorraste {$prepaidDiscountFmt} • Envío Gratis SIN RECAUDO)\n"
            . "📍 *Dirección:* " . ($order['address'] ?? '') . ", " . ($order['city'] ?? '') . " (" . ($order['department'] ?? '') . ")\n\n"
            . "Te comparto nuestra *Llave Bre-B / Nequi* para que nos envíes el comprobante y despachar tu paquete con prioridad hoy mismo. 🚚";
    } else {
        $confirmMsg = "Hola *{$name}* 🐾 ¡Gracias por tu pedido en *AVIPET BioLab®*!\n\n"
            . "✅ *Orden:* {$orderCode}\n"
            . "🥄 *Producto:* {$bundleTitle} (Polvo Bio-Activo — se mezcla con un poquito de agua en su comida)\n"
            . "💰 *Total a pagar al recibir en casa:* {$formattedTotal} (Envío Gratis)\n"
            . "📍 *Dirección:* " . ($order['address'] ?? '') . ", " . ($order['city'] ?? '') . " (" . ($order['department'] ?? '') . ")\n"
            . $upsellLine . $prepaidHintLine . "\n"
            . "🎁 *AQUÍ TIENES TU BONO VIP GRATIS (Guía Clínica en PDF):*\n"
            . "https://biolab.avipetapp.com/guias/guia-nutricion-clinica-hipoalergenica-avipet-biolab.pdf\n\n"
            . "Por favor confírmanos con un *SÍ*" . ($isOneBag ? " (y si deseas 1 o 2 bolsas)" : "") . " para despachar tu paquete con prioridad hoy mismo. 🚚";
    }
    $waConfirmUrl = "https://wa.me/57{$phone}?text=" . rawurlencode($confirmMsg);

    $adParam = $order['utm_content'] ?? $order['ad_name'] ?? $order['ad'] ?? '';
    $adsetParam = $order['utm_term'] ?? $order['adset_name'] ?? $order['adset'] ?? '';
    $campParam = $order['utm_campaign'] ?? $order['campaign_name'] ?? '';
    $srcParam = $order['utm_source'] ?? '';
    $channelKey = \App\Http\Controllers\BioLabController::resolveTrafficChannel($order);
    $channelMeta = \App\Http\Controllers\BioLabController::trafficChannelMeta($channelKey);
@endphp

<div class="bg-slate-900 border-2 border-emerald-500/40 rounded-2xl p-4 flex flex-col justify-between gap-4 shadow-lg">
    <div class="space-y-2">
        <div class="flex items-center justify-between gap-2 flex-wrap">
            <div class="flex items-center gap-1.5 flex-wrap">
                <span class="bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 text-xs font-black px-2.5 py-0.5 rounded-full">
                    ✅ ORDEN #{{ $orderCode }}
                </span>
                @if($isPrepaid)
                    <span class="bg-violet-500/25 text-violet-200 border border-violet-400/40 text-[10px] font-black px-2 py-0.5 rounded-full">
                        ⚡ ANTICIPADO (-{{ $prepaidDiscountFmt }}) • SIN RECAUDO
                    </span>
                @endif
            </div>
            <span class="text-xs text-slate-400 font-semibold">
                🕒 {{ $createdAt }}
            </span>
        </div>
        <div class="text-base font-black text-white">
            👤 {{ $name }} — <span class="text-emerald-400">📱 {{ $phone }}</span>
        </div>
        <div class="text-xs text-slate-300 space-y-1 bg-slate-950/80 p-3 rounded-xl border border-slate-800">
            <div>📦 <strong>Kit:</strong> {{ $bundleTitle }}</div>
            @if($isPrepaid)
                <div>⚡ <strong>Total a transferir (Nequi/Bre-B):</strong> <span class="text-violet-300 font-black">{{ $formattedTotal }}</span></div>
            @else
                <div>💰 <strong>Cobrar en casa:</strong> <span class="text-emerald-400 font-black">{{ $formattedTotal }}</span></div>
            @endif
            <div>📍 <strong>Ciudad:</strong> {{ $order['city'] ?? '' }} ({{ $order['department'] ?? '' }})</div>
            <div>🏠 <strong>Dirección:</strong> {{ $order['address'] ?? '' }} {{ !empty($order['neighborhood']) ? '— ' . $order['neighborhood'] : '' }}</div>
            <div>🐾 <strong>Mascota:</strong> {{ $order['pet_type'] ?? 'Perro' }}</div>

            <!-- ORIGIN ATTRIBUTION -->
            <div class="pt-2 mt-2 border-t border-slate-800 flex flex-wrap items-center gap-1.5 text-[11px]">
                <span class="{{ $channelMeta['badge_class'] }} px-2 py-0.5 rounded-md font-extrabold">
                    {{ $channelMeta['emoji'] }} {{ $channelMeta['label'] }}
                </span>
                @if($adParam)
                    <span class="bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 px-2 py-0.5 rounded-md font-bold">
                        🎯 Anuncio: <strong>{{ $adParam }}</strong>
                    </span>
                @elseif($srcParam && !in_array($channelKey, ['google_shopping_free', 'google_organic', 'google_ads', 'seo_blog_interno'], true))
                    <span class="bg-indigo-500/20 text-indigo-300 border border-indigo-500/30 px-2 py-0.5 rounded-md font-bold">
                        📢 Fuente: <strong>{{ $srcParam }}</strong>
                    </span>
                @endif
                @if($adsetParam)
                    <span class="bg-indigo-500/20 text-indigo-200 px-2 py-0.5 rounded-md font-medium">
                        📂 {{ $adsetParam }}
                    </span>
                @endif
                @if($campParam)
                    <span class="text-slate-400 font-medium">
                        • {{ $campParam }}
                    </span>
                @endif
            </div>
        </div>
    </div>

    <div class="space-y-2">
        <a
            href="{{ $waConfirmUrl }}"
            target="_blank"
            rel="noreferrer"
            class="w-full py-3 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-black text-xs sm:text-sm text-center shadow-lg transition flex items-center justify-center gap-2"
        >
            <span>📲 CONFIRMAR DESPACHO Y ENVIAR GUÍA PDF POR WHATSAPP →</span>
        </a>
        @if(($order['capi_status'] ?? null) === 200)
            <div class="w-full py-1.5 px-3 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 font-bold text-[11px] text-center">
                ✅ Enviado automático a Meta CAPI (HTTP 200)
            </div>
        @else
            <button
                type="button"
                onclick="resendOrderToMetaCapi('{{ $orderCode }}', this)"
                class="w-full py-2 px-3 rounded-xl bg-indigo-600/20 hover:bg-indigo-600/35 border border-indigo-400/30 text-indigo-200 font-bold text-[11px] text-center transition"
            >
                📤 Reportar Compra a Meta CAPI
            </button>
        @endif
        <button
            type="button"
            onclick="sendToDropiTelegram('order', '{{ $orderCode }}', this)"
            class="w-full py-2 px-3 rounded-xl bg-violet-600/25 hover:bg-violet-600/40 border border-violet-400/40 text-violet-200 font-bold text-[11px] text-center transition"
        >
            🤖 Evaluar Huella + Montar en Dropi (Telegram)
        </button>
    </div>
</div>
