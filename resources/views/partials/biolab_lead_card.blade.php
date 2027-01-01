@php
    $phone = $lead['customer_phone'] ?? '';
    $name = !empty($lead['customer_name']) ? $lead['customer_name'] : 'Cliente sin nombre';
    $bundleId = $lead['bundle_id'] ?? '1_bolsa';
    $bundleText = $bundleLabels[$bundleId] ?? $bundleId;
    $cityText = trim(($lead['city'] ?? '') . (!empty($lead['department']) ? ' (' . $lead['department'] . ')' : ''));
    $createdAt = !empty($lead['created_at'])
        ? \Carbon\Carbon::parse($lead['created_at'])->timezone('America/Bogota')->format('d/m/Y h:i A')
        : 'Hace un momento';
    $hasAddress = !empty($lead['address']) && !empty($lead['city']);
    $isOneBag = $bundleId === '1_bolsa';
    $upsellLead = $isOneBag
        ? "\n🎁 *(Opcional exclusivo hoy: si quieres llevar el *Pack Dúo de 2 bolsas* en este mismo envío gratis, la 2.ª bolsa te queda en solo *\$40.000* adicionales — total *\$109.900*, ahorras \$29.900).*\n"
        : "";
    if ($hasAddress) {
        $recoveryMsg = "Hola" . (!empty($lead['customer_name']) ? " *{$lead['customer_name']}*" : "") . " 🐾 Te escribimos de *AVIPET BioLab®*.\n\n"
            . "Recibimos tus datos para tu pedido de *DERMO & GUT SUPERBOOST®* ({$bundleText} — Polvo Bio-Activo que se mezcla con un poquito de agua en su comida) con *Envío Gratis + Pago Contraentrega*:\n"
            . "📍 *Dirección:* {$lead['address']}, {$cityText}\n"
            . $upsellLead . "\n"
            . "¿Nos confirmas con un *SÍ*" . ($isOneBag ? " (y si deseas 1 o 2 bolsas)" : "") . " para despacharte con prioridad y enviarte tu Guía Clínica PDF gratis? 🚚🩺";
    } else {
        $recoveryMsg = "Hola" . (!empty($lead['customer_name']) ? " *{$lead['customer_name']}*" : "") . " 🐾 Te escribimos de *AVIPET BioLab®*.\n\n"
            . "Vimos que estabas pidiendo tu *DERMO & GUT SUPERBOOST®* ({$bundleText} — Polvo Bio-Activo que se mezcla con un poquito de agua en su comida) con *Envío Gratis + Pago Contraentrega*, pero faltó confirmar tu dirección de entrega.\n"
            . $upsellLead . "\n"
            . "¿Me regalas por aquí tu *Ciudad y Dirección* para dejarte agendado el despacho hoy mismo y enviarte tu Guía Clínica PDF gratis? 🚚🩺";
    }
    $waUrl = "https://wa.me/57{$phone}?text=" . rawurlencode($recoveryMsg);

    $adParam = $lead['utm_content'] ?? $lead['ad_name'] ?? $lead['ad'] ?? '';
    $adsetParam = $lead['utm_term'] ?? $lead['adset_name'] ?? $lead['adset'] ?? '';
    $campParam = $lead['utm_campaign'] ?? $lead['campaign_name'] ?? '';
    $srcParam = $lead['utm_source'] ?? '';
    $channelKey = \App\Http\Controllers\BioLabController::resolveTrafficChannel($lead);
    $channelMeta = \App\Http\Controllers\BioLabController::trafficChannelMeta($channelKey);
@endphp

<article class="bg-white border border-slate-200 border-l-4 border-l-amber-500 rounded-2xl p-5 flex flex-col justify-between gap-4 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
    <div class="space-y-3">
        <!-- Header -->
        <div class="flex items-center justify-between gap-2 flex-wrap">
            <span class="text-[11px] font-semibold text-[#B45309] bg-amber-50 border border-amber-200 px-2.5 py-0.5 rounded-md">
                Carrito pendiente
            </span>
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
                <dt class="text-[#5C6B85]">Plan elegido</dt>
                <dd class="font-semibold text-[#15213B] text-right">{{ $bundleText }}</dd>
            </div>
            @if($cityText)
                <div class="flex items-baseline justify-between gap-2">
                    <dt class="text-[#5C6B85]">Ciudad</dt>
                    <dd class="font-medium text-[#15213B] text-right">{{ $cityText }}</dd>
                </div>
            @endif
            @if(!empty($lead['address']))
                <div class="flex items-baseline justify-between gap-2">
                    <dt class="text-[#5C6B85] shrink-0">Dirección parcial</dt>
                    <dd class="font-medium text-[#15213B] text-right">{{ $lead['address'] }}</dd>
                </div>
            @endif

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
            href="{{ $waUrl }}"
            target="_blank"
            rel="noreferrer"
            class="w-full py-2.5 px-4 rounded-xl bg-[#6D28D9] hover:bg-[#5B21B6] text-white font-semibold text-xs sm:text-sm text-center transition flex items-center justify-center gap-2"
        >
            <span>Recuperar pedido por WhatsApp</span>
        </a>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
            <button
                type="button"
                onclick="promoteLeadToOrder('{{ $phone }}', this)"
                class="py-2 px-3 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-[#0F766E] font-semibold text-[11px] text-center transition cursor-pointer"
            >
                Convertir en pedido
            </button>
            <button
                type="button"
                onclick="sendToDropiTelegram('lead', '{{ $phone }}', this)"
                class="py-2 px-3 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-[#15213B] font-medium text-[11px] text-center transition cursor-pointer"
            >
                Revisar huella Dropi
            </button>
        </div>
    </div>
</article>
