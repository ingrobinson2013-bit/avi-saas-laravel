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
    $dropiStatus = strtoupper(trim((string) ($order['dropi_status'] ?? '')));
    $dropiTracking = trim((string) ($order['dropi_tracking_code'] ?? ''));
    $dropiBadgeCls = match (true) {
        $dropiStatus === 'ENTREGADO' => 'bg-teal-50 text-[#0F766E] border-teal-200',
        in_array($dropiStatus, ['NOVEDAD', 'RECHAZADO', 'DEVOLUCION', 'CANCELADO'], true) => 'bg-red-50 text-[#B91C1C] border-red-200',
        $dropiStatus !== '' => 'bg-cyan-50 text-[#0E7490] border-cyan-200',
        default => '',
    };
    $couponCode = $order['coupon_code'] ?? null;
@endphp

<article class="bg-white border border-slate-200 border-l-4 border-l-[#0F9F9A] rounded-2xl p-5 flex flex-col justify-between gap-4 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
    <div class="space-y-3">
        <!-- Header -->
        <div class="flex items-start justify-between gap-2 flex-wrap">
            <div class="flex items-center gap-2 flex-wrap">
                <span class="text-xs font-bold text-[#0F766E] bg-teal-50 border border-teal-200 px-2.5 py-0.5 rounded-md tabular-nums">
                    #{{ $orderCode }}
                </span>
                @if($isPrepaid)
                    <span class="text-[11px] font-semibold text-[#6D28D9] bg-violet-50 border border-violet-200 px-2 py-0.5 rounded-md">
                        Anticipado (-{{ $prepaidDiscountFmt }}) · Sin recaudo
                    </span>
                @else
                    <span class="text-[11px] font-medium text-[#5C6B85] bg-slate-100 border border-slate-200 px-2 py-0.5 rounded-md">
                        Contraentrega
                    </span>
                @endif
                @if($dropiStatus !== '')
                    <span class="text-[11px] font-semibold px-2 py-0.5 rounded-md border {{ $dropiBadgeCls }}">
                        Dropi: {{ $dropiStatus }}{{ $dropiTracking !== '' ? ' · ' . $dropiTracking : '' }}
                    </span>
                @endif
                @if($couponCode)
                    <span class="text-[11px] font-semibold text-[#0F766E] bg-teal-50 border border-teal-200 px-2 py-0.5 rounded-md">
                        Cupón {{ $couponCode }}
                    </span>
                @endif
            </div>
            <span class="text-xs text-[#5C6B85] tabular-nums">{{ $createdAt }}</span>
        </div>

        <!-- Customer -->
        <div class="flex items-baseline justify-between gap-2 flex-wrap">
            <h3 class="text-base font-bold text-[#15213B]">{{ $name }}</h3>
            <span class="text-sm font-semibold text-[#0E7490] tabular-nums">{{ $phone }}</span>
        </div>

        <!-- Details -->
        <dl class="text-xs bg-[#F8FAFD] border border-slate-200/80 rounded-xl p-3.5 space-y-1.5">
            <div class="flex items-baseline justify-between gap-2">
                <dt class="text-[#5C6B85]">Presentación</dt>
                <dd class="font-semibold text-[#15213B] text-right">{{ $bundleTitle }}</dd>
            </div>
            <div class="flex items-baseline justify-between gap-2">
                <dt class="text-[#5C6B85]">{{ $isPrepaid ? 'Total a transferir' : 'Total contraentrega' }}</dt>
                <dd class="font-bold text-sm {{ $isPrepaid ? 'text-[#6D28D9]' : 'text-[#0F766E]' }} tabular-nums">{{ $formattedTotal }}</dd>
            </div>
            <div class="flex items-baseline justify-between gap-2">
                <dt class="text-[#5C6B85]">Ciudad</dt>
                <dd class="font-medium text-[#15213B] text-right">{{ $order['city'] ?? '' }} ({{ $order['department'] ?? '' }})</dd>
            </div>
            <div class="flex items-baseline justify-between gap-2">
                <dt class="text-[#5C6B85] shrink-0">Dirección</dt>
                <dd class="font-medium text-[#15213B] text-right">{{ $order['address'] ?? '' }} {{ !empty($order['neighborhood']) ? '— ' . $order['neighborhood'] : '' }}</dd>
            </div>
            <div class="flex items-baseline justify-between gap-2">
                <dt class="text-[#5C6B85]">Mascota</dt>
                <dd class="font-medium text-[#15213B]">{{ $order['pet_type'] ?? 'Perro' }}</dd>
            </div>

            <!-- Attribution -->
            <div class="pt-2.5 mt-2.5 border-t border-slate-200/80 flex flex-wrap items-center gap-1.5 text-[11px]">
                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md font-semibold {{ $channelMeta['badge_class'] }}">
                    <span class="h-1.5 w-1.5 rounded-full {{ $channelMeta['dot_class'] ?? 'bg-slate-400' }}"></span>
                    <span>{{ $channelMeta['label'] }}</span>
                </span>
                @if($adParam)
                    <span class="bg-slate-100 text-[#15213B] border border-slate-200 px-2 py-0.5 rounded-md font-medium">
                        Anuncio: {{ $adParam }}
                    </span>
                @elseif($srcParam && !in_array($channelKey, ['google_shopping_free', 'google_organic', 'google_ads', 'seo_blog_interno'], true))
                    <span class="bg-slate-100 text-[#5C6B85] border border-slate-200 px-2 py-0.5 rounded-md font-medium">
                        {{ $srcParam }}
                    </span>
                @endif
                @if($adsetParam)
                    <span class="text-[#5C6B85]">· {{ $adsetParam }}</span>
                @endif
                @if($campParam)
                    <span class="text-[#5C6B85]">· {{ $campParam }}</span>
                @endif
            </div>
        </dl>
    </div>

    <!-- Actions -->
    <div class="space-y-2">
        <a
            href="{{ $waConfirmUrl }}"
            target="_blank"
            rel="noreferrer"
            class="w-full py-2.5 px-4 rounded-xl bg-[#0F9F9A] hover:bg-[#0D8984] text-white font-semibold text-xs sm:text-sm text-center transition flex items-center justify-center gap-2"
        >
            <span>Confirmar despacho por WhatsApp</span>
        </a>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
            @if(($order['capi_status'] ?? null) === 200)
                <div class="py-2 px-3 rounded-lg bg-teal-50 border border-teal-200 text-[#0F766E] font-semibold text-[11px] text-center">
                    Meta CAPI confirmado
                </div>
            @else
                <button
                    type="button"
                    onclick="resendOrderToMetaCapi('{{ $orderCode }}', this)"
                    class="py-2 px-3 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-[#15213B] font-medium text-[11px] text-center transition cursor-pointer"
                >
                    Reportar a Meta CAPI
                </button>
            @endif
            <button
                type="button"
                onclick="sendToDropiTelegram('order', '{{ $orderCode }}', this)"
                class="py-2 px-3 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-[#15213B] font-medium text-[11px] text-center transition cursor-pointer"
            >
                Evaluar en Dropi (Telegram)
            </button>
        </div>
    </div>
</article>
