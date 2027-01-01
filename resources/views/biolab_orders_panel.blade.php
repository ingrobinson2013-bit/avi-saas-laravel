<!DOCTYPE html>
<html lang="es-CO">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#FFFFFF">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="AVIPET BioLab">
    <link rel="manifest" href="/biolab/manifest.webmanifest">
    <link rel="apple-touch-icon" href="/brand/favicons/favicon-180.png">
    <link rel="icon" type="image/webp" href="/images/biolab/logo-avipet-biolab.webp?v=3">
    <title>Operación y Pedidos — AVIPET BioLab®</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, Arial, sans-serif;
            background-color: #F4F7FC;
            color: #15213B;
        }
    </style>
</head>
<body class="min-h-screen bg-[#F4F7FC] text-[#15213B] antialiased">
    @if(!$authorized)
        <div class="min-h-screen flex flex-col items-center justify-center p-4">
            <form method="GET" action="{{ $panelActionPath ?? '/biolab/pedidos' }}" class="w-full max-w-sm bg-white border border-slate-200 rounded-2xl p-8 shadow-sm space-y-6">
                <div class="flex flex-col items-center text-center space-y-3">
                    <img src="/images/biolab/logo-avipet-biolab.webp?v=3" alt="AVIPET BioLab®" class="h-12 w-12 rounded-xl object-cover border border-slate-200">
                    <div>
                        <h1 class="text-lg font-bold tracking-tight text-[#15213B]">AVIPET BioLab®</h1>
                        <p class="text-xs text-[#5C6B85] mt-1">Centro de operación, pedidos y rentabilidad</p>
                    </div>
                </div>
                <div class="space-y-2">
                    <label for="pin-input" class="block text-xs font-semibold text-[#15213B]">Código de acceso</label>
                    <input
                        id="pin-input"
                        type="password"
                        name="pin"
                        placeholder="Ingresa el PIN"
                        required
                        autofocus
                        class="w-full rounded-xl bg-white border border-slate-300 px-4 py-2.5 text-center text-sm font-semibold text-[#15213B] tracking-widest focus:outline-none focus:ring-2 focus:ring-[#6D28D9]/20 focus:border-[#6D28D9]"
                    >
                </div>
                <button
                    type="submit"
                    class="w-full py-2.5 rounded-xl bg-[#6D28D9] hover:bg-[#5B21B6] text-white font-semibold text-sm transition cursor-pointer"
                >
                    Ingresar al panel
                </button>
            </form>
            <p class="text-xs text-[#5C6B85] mt-6">AviPetApp · RN NODIA AI S.A.S.</p>
        </div>
    @else
        @php
            $todayRevenue = collect($todayOrders)->sum(fn($o) => (int) ($o['total_cop'] ?? 0));
            $allRevenue = collect($allOrders)->sum(fn($o) => (int) ($o['total_cop'] ?? 0));
            $bundleLabels = [
                '1_bolsa' => '1 Bolsa (250 g) — $69.900',
                '2_bolsas' => 'Pack Dúo 2 Bolsas (500 g) — $109.900',
                '3_bolsas' => 'Tratamiento 3 Bolsas (750 g) — $149.900',
            ];
            $sectionsMap = [
                'hero_gallery' => '1. Galería principal y propuesta de valor',
                'plan_selector' => '2. Selector de presentaciones (1, 2 y 3 bolsas)',
                'demo_gif' => '3. Demostración de uso en 3 pasos',
                'problem_agitation' => '4. Diagnóstico del problema dermatológico',
                'formula_ingredients' => '5. Doble matriz bio-activa e ingredientes',
                'dosage_calculator' => '6. Calculadora de dosis por peso',
                'reviews_social' => '7. Reseñas verificadas en Colombia',
                'faq_guarantee' => '8. Preguntas frecuentes y garantía',
            ];
            $modalFunnelMap = [
                'cta_open_modal' => 'Paso 1 · Abrió formulario de pedido',
                'modal_focus_phone' => 'Paso 2 · Ingresó WhatsApp / celular',
                'modal_focus_name' => 'Paso 3 · Ingresó nombre y apellido',
                'modal_focus_dept_city' => 'Paso 4 · Seleccionó ciudad / departamento',
                'modal_focus_address' => 'Paso 5 · Ingresó dirección de entrega',
                'modal_pay_cod' => 'Pago · Seleccionó contraentrega',
                'modal_pay_prepaid' => 'Pago · Seleccionó anticipado Nequi / Bre-B',
                'modal_submit_attempt' => 'Paso 6A · Confirmó pedido en formulario',
                'modal_click_whatsapp' => 'Paso 6B · Solicitó atención por WhatsApp',
            ];
        @endphp

        <!-- TOP NAVIGATION BAR -->
        <header class="bg-white border-b border-slate-200 sticky top-0 z-30">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    <img src="/images/biolab/logo-avipet-biolab.webp?v=3" alt="AVIPET BioLab®" class="h-9 w-9 rounded-xl object-cover border border-slate-200 shrink-0">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <h1 class="text-sm sm:text-base font-bold tracking-tight text-[#15213B] truncate">
                                AVIPET BioLab®
                            </h1>
                            <span class="hidden sm:inline-block text-slate-300">/</span>
                            <span class="hidden sm:inline-block text-xs font-medium text-[#5C6B85]">Operación y Pedidos</span>
                        </div>
                        <div class="flex items-center gap-1.5 text-[11px] text-[#5C6B85]">
                            <span class="inline-block h-1.5 w-1.5 rounded-full bg-[#0F9F9A]"></span>
                            <span>En vivo · Actualizado {{ now()->timezone('America/Bogota')->format('h:i A') }}</span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <button
                        id="pwa-install-btn"
                        type="button"
                        onclick="installPwaApp()"
                        class="hidden items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-[#15213B] font-medium text-xs transition cursor-pointer"
                    >
                        <svg class="w-3.5 h-3.5 text-[#5C6B85]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                        <span>Instalar app</span>
                    </button>
                    <button
                        id="push-enable-btn"
                        type="button"
                        onclick="enableBiolabPush()"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#6D28D9] hover:bg-[#5B21B6] text-white font-semibold text-xs transition cursor-pointer"
                    >
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                        <span>Activar alertas</span>
                    </button>
                    <button
                        id="push-test-btn"
                        type="button"
                        onclick="sendTestBiolabPush()"
                        class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-[#5C6B85] hover:text-[#15213B] font-medium text-xs transition cursor-pointer"
                        title="Enviar notificación de prueba"
                    >
                        Probar
                    </button>
                    <a
                        href="/biolab/pedidos?pin=2026"
                        class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-[#15213B] font-medium text-xs transition"
                        title="Actualizar datos"
                    >
                        <svg class="w-3.5 h-3.5 text-[#5C6B85]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
                        <span class="hidden sm:inline">Actualizar</span>
                    </a>
                    <a
                        href="/biolab/dermo-gut-superboost"
                        target="_blank"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-[#15213B] font-semibold text-xs transition"
                    >
                        <span>Ver tienda</span>
                        <svg class="w-3.5 h-3.5 text-[#5C6B85]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                    </a>
                </div>
            </div>
            <div id="pwa-status-banner" class="hidden max-w-7xl mx-auto px-4 sm:px-6 pb-3">
                <div class="px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs text-[#15213B] flex items-center justify-between gap-2">
                    <span id="pwa-status-text" class="font-medium"></span>
                    <button type="button" onclick="document.getElementById('pwa-status-banner').classList.add('hidden')" class="text-[#5C6B85] hover:text-[#15213B] font-semibold px-1 cursor-pointer">Cerrar</button>
                </div>
            </div>
        </header>

        <main class="max-w-7xl mx-auto px-4 sm:px-6 py-6 space-y-6">
            <!-- TAB BAR -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="inline-flex flex-wrap items-center gap-1 bg-white border border-slate-200 p-1 rounded-xl shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
                    <button
                        type="button"
                        onclick="switchTab('today')"
                        id="tab-btn-today"
                        class="px-3.5 py-2 rounded-lg font-semibold text-xs sm:text-sm transition flex items-center gap-2 bg-[#15213B] text-white cursor-pointer"
                    >
                        <span>Hoy ({{ $todayDate }})</span>
                        <span class="bg-white/15 text-white text-[11px] px-1.5 py-0.5 rounded-md font-semibold tabular-nums">
                            {{ count($todayOrders) }}
                        </span>
                    </button>
                    <button
                        type="button"
                        onclick="switchTab('all')"
                        id="tab-btn-all"
                        class="px-3.5 py-2 rounded-lg font-medium text-xs sm:text-sm transition flex items-center gap-2 text-[#5C6B85] hover:text-[#15213B] hover:bg-slate-50 cursor-pointer"
                    >
                        <span>Histórico total</span>
                        <span class="bg-slate-100 text-[#5C6B85] text-[11px] px-1.5 py-0.5 rounded-md font-semibold tabular-nums">
                            {{ count($allOrders) }}
                        </span>
                    </button>
                    <button
                        type="button"
                        onclick="switchTab('recompra')"
                        id="tab-btn-recompra"
                        class="px-3.5 py-2 rounded-lg font-medium text-xs sm:text-sm transition flex items-center gap-2 text-[#5C6B85] hover:text-[#15213B] hover:bg-slate-50 cursor-pointer"
                    >
                        <span>Recompra Dropi</span>
                        <span class="bg-teal-50 text-[#0F766E] border border-teal-200 text-[11px] px-1.5 py-0.5 rounded-md font-semibold tabular-nums">
                            {{ $recompraData['stats']['ready_count'] ?? 0 }}
                        </span>
                    </button>
                    <button
                        type="button"
                        onclick="switchTab('costos')"
                        id="tab-btn-costos"
                        class="px-3.5 py-2 rounded-lg font-medium text-xs sm:text-sm transition flex items-center gap-2 text-[#5C6B85] hover:text-[#15213B] hover:bg-slate-50 cursor-pointer"
                    >
                        <span>Costos y equilibrio</span>
                    </button>
                </div>
                <p id="tab-indicator-text" class="text-xs text-[#5C6B85] font-medium">
                    Resumen operativo de las últimas 24 horas
                </p>
            </div>

            <!-- VIEW: TODAY (DEFAULT) -->
            <div id="view-today" class="space-y-6">
                <!-- KPI SUMMARY TODAY -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-medium text-[#5C6B85]">Visitantes hoy</span>
                            <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-[#0F766E] bg-teal-50 border border-teal-200/80 px-2 py-0.5 rounded-full tabular-nums">
                                {{ $todayHeatmap['active_now'] ?? 0 }} activos
                            </span>
                        </div>
                        <div class="text-3xl font-bold tracking-tight text-[#15213B] mt-2 tabular-nums">
                            {{ $todayHeatmap['total_sessions'] ?? 0 }}
                        </div>
                        <p class="text-xs text-[#5C6B85] mt-1.5">
                            Profundidad de lectura: <strong class="text-[#15213B] tabular-nums">{{ $todayHeatmap['avg_scroll_pct'] ?? 0 }}%</strong>
                        </p>
                    </div>

                    <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-medium text-[#5C6B85]">Carritos iniciados hoy</span>
                            <span class="h-2 w-2 rounded-full bg-amber-500"></span>
                        </div>
                        <div class="text-3xl font-bold tracking-tight text-[#15213B] mt-2 tabular-nums">
                            {{ count($todayLeads) }}
                        </div>
                        <p class="text-xs text-[#5C6B85] mt-1.5">
                            Clientes con WhatsApp por recuperar
                        </p>
                    </div>

                    <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-medium text-[#5C6B85]">Pedidos confirmados hoy</span>
                            <span class="h-2 w-2 rounded-full bg-[#0F9F9A]"></span>
                        </div>
                        <div class="text-3xl font-bold tracking-tight text-[#15213B] mt-2 tabular-nums">
                            {{ count($todayOrders) }}
                        </div>
                        <p class="text-xs text-[#5C6B85] mt-1.5">
                            Órdenes listas para despacho
                        </p>
                    </div>

                    <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-medium text-[#5C6B85]">Recaudo bruto hoy</span>
                            <button type="button" onclick="switchTab('costos')" class="text-[11px] font-semibold text-[#6D28D9] hover:underline cursor-pointer">Ver costos</button>
                        </div>
                        <div class="text-2xl sm:text-3xl font-bold tracking-tight text-[#15213B] mt-2 tabular-nums">
                            ${{ number_format($todayRevenue, 0, ',', '.') }} <span class="text-xs font-semibold text-[#5C6B85]">COP</span>
                        </div>
                        <p class="text-xs text-[#5C6B85] mt-1.5">
                            Utilidad neta est.: <strong id="today-net-profit-inline" class="text-[#0F766E] font-semibold tabular-nums">$0</strong>
                        </p>
                    </div>
                </div>

                <!-- CHANNEL ATTRIBUTION TODAY -->
                <section class="bg-white border border-slate-200 rounded-2xl p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-4 border-b border-slate-100">
                        <div>
                            <h2 class="text-sm font-bold text-[#15213B]">Atribución por canal (Hoy)</h2>
                            <p class="text-xs text-[#5C6B85] mt-0.5">Clasificación automática entre Google Shopping Gratis, SEO, Google Ads y Meta Ads</p>
                        </div>
                        <span class="text-[11px] font-medium text-[#5C6B85] bg-slate-50 border border-slate-200 px-2.5 py-1 rounded-lg">
                            Detección automática · srsltid / gclid / fbclid
                        </span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 pt-4">
                        <div class="rounded-xl bg-[#F8FAFD] border border-slate-200/80 p-3.5">
                            <div class="flex items-center gap-2 text-xs font-semibold text-[#15213B]">
                                <span class="h-2 w-2 rounded-full bg-emerald-600"></span>
                                <span>Google Shopping Gratis</span>
                            </div>
                            <div class="mt-2 flex items-baseline justify-between gap-2 tabular-nums">
                                <span class="text-lg font-bold text-[#15213B]">${{ number_format($todayChannels['google_shopping_free']['revenue'] ?? 0, 0, ',', '.') }}</span>
                                <span class="text-xs font-semibold text-[#5C6B85]">{{ $todayChannels['google_shopping_free']['orders'] ?? 0 }} ped.</span>
                            </div>
                            <p class="text-[11px] text-[#5C6B85] mt-1 tabular-nums">{{ $todayChannels['google_shopping_free']['leads'] ?? 0 }} carritos iniciados</p>
                        </div>

                        <div class="rounded-xl bg-[#F8FAFD] border border-slate-200/80 p-3.5">
                            <div class="flex items-center gap-2 text-xs font-semibold text-[#15213B]">
                                <span class="h-2 w-2 rounded-full bg-[#0E7490]"></span>
                                <span>Google SEO y Guías</span>
                            </div>
                            <div class="mt-2 flex items-baseline justify-between gap-2 tabular-nums">
                                <span class="text-lg font-bold text-[#15213B]">${{ number_format($todayChannels['google_seo']['revenue'] ?? 0, 0, ',', '.') }}</span>
                                <span class="text-xs font-semibold text-[#5C6B85]">{{ $todayChannels['google_seo']['orders'] ?? 0 }} ped.</span>
                            </div>
                            <p class="text-[11px] text-[#5C6B85] mt-1 tabular-nums">{{ $todayChannels['google_seo']['leads'] ?? 0 }} carritos iniciados</p>
                        </div>

                        <div class="rounded-xl bg-[#F8FAFD] border border-slate-200/80 p-3.5">
                            <div class="flex items-center gap-2 text-xs font-semibold text-[#15213B]">
                                <span class="h-2 w-2 rounded-full bg-sky-600"></span>
                                <span>Google Ads</span>
                            </div>
                            <div class="mt-2 flex items-baseline justify-between gap-2 tabular-nums">
                                <span class="text-lg font-bold text-[#15213B]">${{ number_format($todayChannels['google_ads']['revenue'] ?? 0, 0, ',', '.') }}</span>
                                <span class="text-xs font-semibold text-[#5C6B85]">{{ $todayChannels['google_ads']['orders'] ?? 0 }} ped.</span>
                            </div>
                            <p class="text-[11px] text-[#5C6B85] mt-1 tabular-nums">{{ $todayChannels['google_ads']['leads'] ?? 0 }} carritos iniciados</p>
                        </div>

                        <div class="rounded-xl bg-[#F8FAFD] border border-slate-200/80 p-3.5">
                            <div class="flex items-center gap-2 text-xs font-semibold text-[#15213B]">
                                <span class="h-2 w-2 rounded-full bg-[#6D28D9]"></span>
                                <span>Meta Ads / Directo</span>
                            </div>
                            <div class="mt-2 flex items-baseline justify-between gap-2 tabular-nums">
                                <span class="text-lg font-bold text-[#15213B]">${{ number_format($todayChannels['meta_direct']['revenue'] ?? 0, 0, ',', '.') }}</span>
                                <span class="text-xs font-semibold text-[#5C6B85]">{{ $todayChannels['meta_direct']['orders'] ?? 0 }} ped.</span>
                            </div>
                            <p class="text-[11px] text-[#5C6B85] mt-1 tabular-nums">{{ $todayChannels['meta_direct']['leads'] ?? 0 }} carritos iniciados</p>
                        </div>
                    </div>
                </section>

                <!-- HEATMAP TODAY -->
                <section class="bg-white border border-slate-200 rounded-2xl p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)] space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-4 border-b border-slate-100">
                        <div>
                            <h2 class="text-sm font-bold text-[#15213B]">Comportamiento y embudo de compra ({{ $todayDate }})</h2>
                            <p class="text-xs text-[#5C6B85] mt-0.5">Lectura por sección de la página de producto e interacción dentro del checkout</p>
                        </div>
                        <span class="text-xs font-semibold text-[#0E7490] bg-cyan-50 border border-cyan-200/80 px-2.5 py-1 rounded-lg tabular-nums">
                            {{ $todayHeatmap['total_sessions'] ?? 0 }} sesiones hoy
                        </span>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <div class="space-y-3">
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-[#5C6B85]">
                                Alcance por sección
                            </h3>
                            <div class="space-y-3">
                                @php
                                    $todayTot = max(1, $todayHeatmap['total_sessions'] ?? 1);
                                @endphp
                                @foreach($sectionsMap as $secKey => $secTitle)
                                    @php
                                        $cnt = $todayHeatmap['sections'][$secKey] ?? 0;
                                        $pct = round(($cnt / $todayTot) * 100);
                                    @endphp
                                    <div class="space-y-1.5">
                                        <div class="flex items-center justify-between text-xs">
                                            <span class="font-medium text-[#15213B]">{{ $secTitle }}</span>
                                            <span class="font-semibold text-[#5C6B85] tabular-nums">{{ $cnt }} <span class="text-[#15213B]">({{ $pct }}%)</span></span>
                                        </div>
                                        <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                            <div class="h-full bg-[#6D28D9] rounded-full transition-all" style="width: {{ $pct }}%"></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="space-y-3">
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-[#5C6B85]">
                                Embudo dentro del formulario
                            </h3>
                            <div class="divide-y divide-slate-100 border border-slate-200/80 rounded-xl overflow-hidden bg-[#F8FAFD]">
                                @foreach($modalFunnelMap as $fKey => $fTitle)
                                    @php
                                        $fCnt = $todayHeatmap['clicks'][$fKey] ?? 0;
                                    @endphp
                                    <div class="px-3.5 py-2.5 flex items-center justify-between text-xs">
                                        <span class="font-medium text-[#15213B]">{{ $fTitle }}</span>
                                        <span class="font-semibold text-[#15213B] tabular-nums">{{ $fCnt }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </section>

                <!-- SECTION 1: TODAY LEADS -->
                <section class="space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-bold text-[#15213B]">
                            Carritos iniciados hoy
                            <span class="ml-1.5 text-xs font-semibold text-[#B45309] bg-amber-50 border border-amber-200 px-2 py-0.5 rounded-full tabular-nums">{{ count($todayLeads) }}</span>
                        </h2>
                    </div>
                    @if(count($todayLeads) === 0)
                        <div class="bg-white border border-slate-200 rounded-2xl p-8 text-center text-[#5C6B85] text-sm">
                            No hay carritos pendientes por recuperar hoy.
                        </div>
                    @else
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @foreach($todayLeads as $lead)
                                @include('partials.biolab_lead_card', ['lead' => $lead, 'bundleLabels' => $bundleLabels])
                            @endforeach
                        </div>
                    @endif
                </section>

                <!-- SECTION 2: TODAY ORDERS -->
                <section class="space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-bold text-[#15213B]">
                            Pedidos confirmados hoy
                            <span class="ml-1.5 text-xs font-semibold text-[#0F766E] bg-teal-50 border border-teal-200 px-2 py-0.5 rounded-full tabular-nums">{{ count($todayOrders) }}</span>
                        </h2>
                    </div>
                    @if(count($todayOrders) === 0)
                        <div class="bg-white border border-slate-200 rounded-2xl p-8 text-center text-[#5C6B85] text-sm">
                            Aún no se registran pedidos confirmados hoy. Cuando ingrese una orden aparecerá aquí automáticamente.
                        </div>
                    @else
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @foreach($todayOrders as $order)
                                @include('partials.biolab_order_card', ['order' => $order])
                            @endforeach
                        </div>
                    @endif
                </section>
            </div>

            <!-- VIEW: ALL-TIME (HIDDEN BY DEFAULT) -->
            <div id="view-all" class="space-y-6 hidden">
                <!-- KPI SUMMARY ALL -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
                        <span class="text-xs font-medium text-[#5C6B85]">Visitantes acumulados</span>
                        <div class="text-3xl font-bold tracking-tight text-[#15213B] mt-2 tabular-nums">
                            {{ $allHeatmap['total_sessions'] ?? 0 }}
                        </div>
                        <p class="text-xs text-[#5C6B85] mt-1.5">
                            Lectura promedio: <strong class="text-[#15213B] tabular-nums">{{ $allHeatmap['avg_scroll_pct'] ?? 0 }}%</strong>
                        </p>
                    </div>

                    <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
                        <span class="text-xs font-medium text-[#5C6B85]">Carritos registrados</span>
                        <div class="text-3xl font-bold tracking-tight text-[#15213B] mt-2 tabular-nums">
                            {{ count($allLeads) }}
                        </div>
                        <p class="text-xs text-[#5C6B85] mt-1.5">Base recuperable por WhatsApp</p>
                    </div>

                    <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
                        <span class="text-xs font-medium text-[#5C6B85]">Pedidos confirmados totales</span>
                        <div class="text-3xl font-bold tracking-tight text-[#15213B] mt-2 tabular-nums">
                            {{ count($allOrders) }}
                        </div>
                        <p class="text-xs text-[#5C6B85] mt-1.5">Histórico consolidado</p>
                    </div>

                    <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-medium text-[#5C6B85]">Recaudo bruto total</span>
                            <button type="button" onclick="switchTab('costos')" class="text-[11px] font-semibold text-[#6D28D9] hover:underline cursor-pointer">Ver costos</button>
                        </div>
                        <div class="text-2xl sm:text-3xl font-bold tracking-tight text-[#15213B] mt-2 tabular-nums">
                            ${{ number_format($allRevenue, 0, ',', '.') }} <span class="text-xs font-semibold text-[#5C6B85]">COP</span>
                        </div>
                        <p class="text-xs text-[#5C6B85] mt-1.5">
                            Utilidad neta est.: <strong id="all-net-profit-inline" class="text-[#0F766E] font-semibold tabular-nums">$0</strong>
                        </p>
                    </div>
                </div>

                <!-- CHANNEL ATTRIBUTION ALL -->
                <section class="bg-white border border-slate-200 rounded-2xl p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-4 border-b border-slate-100">
                        <div>
                            <h2 class="text-sm font-bold text-[#15213B]">Atribución por canal (Histórico total)</h2>
                            <p class="text-xs text-[#5C6B85] mt-0.5">Distribución acumulada de pedidos, recaudo y carritos iniciados</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 pt-4">
                        <div class="rounded-xl bg-[#F8FAFD] border border-slate-200/80 p-3.5">
                            <div class="flex items-center gap-2 text-xs font-semibold text-[#15213B]">
                                <span class="h-2 w-2 rounded-full bg-emerald-600"></span>
                                <span>Google Shopping Gratis</span>
                            </div>
                            <div class="mt-2 flex items-baseline justify-between gap-2 tabular-nums">
                                <span class="text-lg font-bold text-[#15213B]">${{ number_format($allChannels['google_shopping_free']['revenue'] ?? 0, 0, ',', '.') }}</span>
                                <span class="text-xs font-semibold text-[#5C6B85]">{{ $allChannels['google_shopping_free']['orders'] ?? 0 }} ped.</span>
                            </div>
                            <p class="text-[11px] text-[#5C6B85] mt-1 tabular-nums">{{ $allChannels['google_shopping_free']['leads'] ?? 0 }} carritos iniciados</p>
                        </div>

                        <div class="rounded-xl bg-[#F8FAFD] border border-slate-200/80 p-3.5">
                            <div class="flex items-center gap-2 text-xs font-semibold text-[#15213B]">
                                <span class="h-2 w-2 rounded-full bg-[#0E7490]"></span>
                                <span>Google SEO y Guías</span>
                            </div>
                            <div class="mt-2 flex items-baseline justify-between gap-2 tabular-nums">
                                <span class="text-lg font-bold text-[#15213B]">${{ number_format($allChannels['google_seo']['revenue'] ?? 0, 0, ',', '.') }}</span>
                                <span class="text-xs font-semibold text-[#5C6B85]">{{ $allChannels['google_seo']['orders'] ?? 0 }} ped.</span>
                            </div>
                            <p class="text-[11px] text-[#5C6B85] mt-1 tabular-nums">{{ $allChannels['google_seo']['leads'] ?? 0 }} carritos iniciados</p>
                        </div>

                        <div class="rounded-xl bg-[#F8FAFD] border border-slate-200/80 p-3.5">
                            <div class="flex items-center gap-2 text-xs font-semibold text-[#15213B]">
                                <span class="h-2 w-2 rounded-full bg-sky-600"></span>
                                <span>Google Ads</span>
                            </div>
                            <div class="mt-2 flex items-baseline justify-between gap-2 tabular-nums">
                                <span class="text-lg font-bold text-[#15213B]">${{ number_format($allChannels['google_ads']['revenue'] ?? 0, 0, ',', '.') }}</span>
                                <span class="text-xs font-semibold text-[#5C6B85]">{{ $allChannels['google_ads']['orders'] ?? 0 }} ped.</span>
                            </div>
                            <p class="text-[11px] text-[#5C6B85] mt-1 tabular-nums">{{ $allChannels['google_ads']['leads'] ?? 0 }} carritos iniciados</p>
                        </div>

                        <div class="rounded-xl bg-[#F8FAFD] border border-slate-200/80 p-3.5">
                            <div class="flex items-center gap-2 text-xs font-semibold text-[#15213B]">
                                <span class="h-2 w-2 rounded-full bg-[#6D28D9]"></span>
                                <span>Meta Ads / Directo</span>
                            </div>
                            <div class="mt-2 flex items-baseline justify-between gap-2 tabular-nums">
                                <span class="text-lg font-bold text-[#15213B]">${{ number_format($allChannels['meta_direct']['revenue'] ?? 0, 0, ',', '.') }}</span>
                                <span class="text-xs font-semibold text-[#5C6B85]">{{ $allChannels['meta_direct']['orders'] ?? 0 }} ped.</span>
                            </div>
                            <p class="text-[11px] text-[#5C6B85] mt-1 tabular-nums">{{ $allChannels['meta_direct']['leads'] ?? 0 }} carritos iniciados</p>
                        </div>
                    </div>
                </section>

                <!-- HEATMAP ALL -->
                <section class="bg-white border border-slate-200 rounded-2xl p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)] space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-4 border-b border-slate-100">
                        <h2 class="text-sm font-bold text-[#15213B]">Comportamiento y embudo acumulado</h2>
                        <span class="text-xs font-semibold text-[#0E7490] bg-cyan-50 border border-cyan-200/80 px-2.5 py-1 rounded-lg tabular-nums">
                            {{ $allHeatmap['total_sessions'] ?? 0 }} sesiones totales
                        </span>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <div class="space-y-3">
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-[#5C6B85]">
                                Alcance por sección (histórico)
                            </h3>
                            <div class="space-y-3">
                                @php
                                    $allTot = max(1, $allHeatmap['total_sessions'] ?? 1);
                                @endphp
                                @foreach($sectionsMap as $secKey => $secTitle)
                                    @php
                                        $cnt = $allHeatmap['sections'][$secKey] ?? 0;
                                        $pct = round(($cnt / $allTot) * 100);
                                    @endphp
                                    <div class="space-y-1.5">
                                        <div class="flex items-center justify-between text-xs">
                                            <span class="font-medium text-[#15213B]">{{ $secTitle }}</span>
                                            <span class="font-semibold text-[#5C6B85] tabular-nums">{{ $cnt }} <span class="text-[#15213B]">({{ $pct }}%)</span></span>
                                        </div>
                                        <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                            <div class="h-full bg-[#0E7490] rounded-full transition-all" style="width: {{ $pct }}%"></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="space-y-3">
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-[#5C6B85]">
                                Embudo dentro del formulario (histórico)
                            </h3>
                            <div class="divide-y divide-slate-100 border border-slate-200/80 rounded-xl overflow-hidden bg-[#F8FAFD]">
                                @foreach($modalFunnelMap as $fKey => $fTitle)
                                    @php
                                        $fCnt = $allHeatmap['clicks'][$fKey] ?? 0;
                                    @endphp
                                    <div class="px-3.5 py-2.5 flex items-center justify-between text-xs">
                                        <span class="font-medium text-[#15213B]">{{ $fTitle }}</span>
                                        <span class="font-semibold text-[#15213B] tabular-nums">{{ $fCnt }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </section>

                <!-- SECTION: ALL LEADS -->
                <section class="space-y-3">
                    <h2 class="text-sm font-bold text-[#15213B]">
                        Todos los carritos iniciados
                        <span class="ml-1.5 text-xs font-semibold text-[#B45309] bg-amber-50 border border-amber-200 px-2 py-0.5 rounded-full tabular-nums">{{ count($allLeads) }}</span>
                    </h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($allLeads as $lead)
                            @include('partials.biolab_lead_card', ['lead' => $lead, 'bundleLabels' => $bundleLabels])
                        @endforeach
                    </div>
                </section>

                <!-- SECTION: ALL ORDERS -->
                <section class="space-y-3">
                    <h2 class="text-sm font-bold text-[#15213B]">
                        Todos los pedidos confirmados
                        <span class="ml-1.5 text-xs font-semibold text-[#0F766E] bg-teal-50 border border-teal-200 px-2 py-0.5 rounded-full tabular-nums">{{ count($allOrders) }}</span>
                    </h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($allOrders as $order)
                            @include('partials.biolab_order_card', ['order' => $order])
                        @endforeach
                    </div>
                </section>
            </div>

            @include('partials.biolab_recompra_panel')
            @include('partials.biolab_finance_panel')
        </main>

        <footer class="max-w-7xl mx-auto px-4 sm:px-6 py-8 border-t border-slate-200/80 mt-8 flex flex-wrap items-center justify-between gap-2 text-xs text-[#5C6B85]">
            <div class="flex items-center gap-2">
                <img src="/brand/svg/avipetapp-isotipo-fondo-claro.svg" alt="AviPetApp" class="h-4 w-4">
                <span><strong class="text-[#15213B]">AVIPET BioLab®</strong> · División de biotecnología nutricional de AviPetApp</span>
            </div>
            <span>RN NODIA AI S.A.S. · Colombia</span>
        </footer>

        <script>
            let currentActiveTab = 'today';

            function switchTab(mode) {
                const todayView = document.getElementById('view-today');
                const allView = document.getElementById('view-all');
                const recompraView = document.getElementById('view-recompra');
                const costosView = document.getElementById('view-costos');
                const btnToday = document.getElementById('tab-btn-today');
                const btnAll = document.getElementById('tab-btn-all');
                const btnRecompra = document.getElementById('tab-btn-recompra');
                const btnCostos = document.getElementById('tab-btn-costos');
                const indicator = document.getElementById('tab-indicator-text');

                const inactiveCls = 'px-3.5 py-2 rounded-lg font-medium text-xs sm:text-sm transition flex items-center gap-2 text-[#5C6B85] hover:text-[#15213B] hover:bg-slate-50 cursor-pointer';
                const activeCls = 'px-3.5 py-2 rounded-lg font-semibold text-xs sm:text-sm transition flex items-center gap-2 bg-[#15213B] text-white cursor-pointer';
                const activeRecompraCls = 'px-3.5 py-2 rounded-lg font-semibold text-xs sm:text-sm transition flex items-center gap-2 bg-[#0F9F9A] text-white cursor-pointer';
                const activeCostosCls = 'px-3.5 py-2 rounded-lg font-semibold text-xs sm:text-sm transition flex items-center gap-2 bg-[#6D28D9] text-white cursor-pointer';

                todayView?.classList.add('hidden');
                allView?.classList.add('hidden');
                recompraView?.classList.add('hidden');
                costosView?.classList.add('hidden');

                if (btnToday) btnToday.className = inactiveCls;
                if (btnAll) btnAll.className = inactiveCls;
                if (btnRecompra) btnRecompra.className = inactiveCls;
                if (btnCostos) btnCostos.className = inactiveCls;

                currentActiveTab = mode;

                if (mode === 'today') {
                    todayView?.classList.remove('hidden');
                    if (btnToday) btnToday.className = activeCls;
                    if (indicator) indicator.textContent = 'Resumen operativo de las últimas 24 horas';
                    localStorage.setItem('biolab_panel_tab', 'today');
                } else if (mode === 'all') {
                    allView?.classList.remove('hidden');
                    if (btnAll) btnAll.className = activeCls;
                    if (indicator) indicator.textContent = 'Histórico consolidado de todas las campañas y canales';
                    localStorage.setItem('biolab_panel_tab', 'all');
                } else if (mode === 'recompra') {
                    recompraView?.classList.remove('hidden');
                    if (btnRecompra) btnRecompra.className = activeRecompraCls;
                    if (indicator) indicator.textContent = 'Clientes entregados en Dropi listos para recompra con 10% OFF';
                    localStorage.setItem('biolab_panel_tab', 'recompra');
                } else {
                    costosView?.classList.remove('hidden');
                    if (btnCostos) btnCostos.className = activeCostosCls;
                    if (indicator) indicator.textContent = 'Estructura de costos de producción, márgenes y punto de equilibrio';
                    localStorage.setItem('biolab_panel_tab', 'costos');
                }
            }

            const BIOTAB_VAPID_KEY = @json($vapidPublicKey ?? '');
            const BIOLAB_PIN = '2026';
            let deferredInstallPrompt = null;
            let swRegistration = null;

            let knownOrderCount = {{ count($allOrders) }};
            let knownTopOrderCode = @json($allOrders[0]['order_code'] ?? '');
            let knownLeadCount = {{ count($allLeads) }};
            let knownTopLeadKey = @json(($allLeads[0]['customer_phone'] ?? '') . '|' . ($allLeads[0]['created_at'] ?? ''));

            function showPwaBanner(msg) {
                const banner = document.getElementById('pwa-status-banner');
                const text = document.getElementById('pwa-status-text');
                if (banner && text) {
                    text.textContent = msg;
                    banner.classList.remove('hidden');
                }
            }

            function playAlertChime() {
                try {
                    const AudioCtx = window.AudioContext || window.webkitAudioContext;
                    if (!AudioCtx) return;
                    const ctx = new AudioCtx();
                    if (ctx.state === 'suspended') {
                        ctx.resume();
                    }
                    const now = ctx.currentTime;

                    const bufferSize = Math.floor(ctx.sampleRate * 0.08);
                    const noiseBuffer = ctx.createBuffer(1, bufferSize, ctx.sampleRate);
                    const output = noiseBuffer.getChannelData(0);
                    for (let i = 0; i < bufferSize; i++) {
                        output[i] = (Math.random() * 2 - 1) * Math.exp(-i / (bufferSize * 0.35));
                    }
                    const noise = ctx.createBufferSource();
                    noise.buffer = noiseBuffer;
                    const filter = ctx.createBiquadFilter();
                    filter.type = 'bandpass';
                    filter.frequency.setValueAtTime(3400, now);
                    filter.Q.value = 2.2;
                    const noiseGain = ctx.createGain();
                    noiseGain.gain.setValueAtTime(0.28, now);
                    noiseGain.gain.exponentialRampToValueAtTime(0.001, now + 0.08);
                    noise.connect(filter);
                    filter.connect(noiseGain);
                    noiseGain.connect(ctx.destination);
                    noise.start(now);

                    const coin = ctx.createOscillator();
                    const coinGain = ctx.createGain();
                    coin.type = 'triangle';
                    coin.frequency.setValueAtTime(987.77, now);
                    coin.frequency.exponentialRampToValueAtTime(1318.51, now + 0.06);
                    coinGain.gain.setValueAtTime(0.16, now);
                    coinGain.gain.exponentialRampToValueAtTime(0.001, now + 0.09);
                    coin.connect(coinGain);
                    coinGain.connect(ctx.destination);
                    coin.start(now);
                    coin.stop(now + 0.095);

                    const bellStart = now + 0.105;
                    const partials = [
                        { freq: 1318.51, gain: 0.24, dur: 0.85 },
                        { freq: 1975.53, gain: 0.14, dur: 0.75 },
                        { freq: 2637.02, gain: 0.16, dur: 0.65 },
                        { freq: 3322.44, gain: 0.09, dur: 0.50 },
                        { freq: 4186.01, gain: 0.05, dur: 0.35 },
                    ];
                    partials.forEach((p) => {
                        const osc = ctx.createOscillator();
                        const gain = ctx.createGain();
                        osc.type = 'sine';
                        osc.frequency.setValueAtTime(p.freq, bellStart);
                        gain.gain.setValueAtTime(0.001, bellStart);
                        gain.gain.exponentialRampToValueAtTime(p.gain, bellStart + 0.012);
                        gain.gain.exponentialRampToValueAtTime(0.0008, bellStart + p.dur);
                        osc.connect(gain);
                        gain.connect(ctx.destination);
                        osc.start(bellStart);
                        osc.stop(bellStart + p.dur + 0.02);
                    });
                } catch (e) {}
                if (navigator.vibrate) {
                    navigator.vibrate([120, 60, 220]);
                }
            }

            function urlBase64ToUint8Array(base64String) {
                const padding = '='.repeat((4 - base64String.length % 4) % 4);
                const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
                const rawData = window.atob(base64);
                const outputArray = new Uint8Array(rawData.length);
                for (let i = 0; i < rawData.length; ++i) {
                    outputArray[i] = rawData.charCodeAt(i);
                }
                return outputArray;
            }

            function updatePushButtonUI(active) {
                const btn = document.getElementById('push-enable-btn');
                if (!btn) return;
                if (active) {
                    btn.textContent = 'Alertas activas';
                    btn.className = 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-teal-50 border border-teal-200 text-[#0F766E] font-semibold text-xs transition cursor-pointer';
                } else {
                    btn.textContent = 'Activar alertas';
                    btn.className = 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#6D28D9] hover:bg-[#5B21B6] text-white font-semibold text-xs transition cursor-pointer';
                }
            }

            async function syncPushSubscription(reg) {
                if (!reg || !reg.pushManager || !BIOTAB_VAPID_KEY) return false;
                let sub = await reg.pushManager.getSubscription();
                if (!sub) {
                    sub = await reg.pushManager.subscribe({
                        userVisibleOnly: true,
                        applicationServerKey: urlBase64ToUint8Array(BIOTAB_VAPID_KEY),
                    });
                }
                const res = await fetch('/biolab/push/subscribe', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({ pin: BIOLAB_PIN, subscription: sub.toJSON() }),
                });
                return res.ok;
            }

            async function enableBiolabPush() {
                playAlertChime();
                const isIos = /iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream;
                const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;

                if (isIos && !isStandalone) {
                    showPwaBanner('En iPhone: abre Compartir → "Agregar a inicio", abre la app desde tu pantalla y vuelve a pulsar "Activar alertas".');
                    return;
                }

                if (!('Notification' in window) || !('serviceWorker' in navigator) || !('PushManager' in window)) {
                    showPwaBanner('Este navegador no soporta notificaciones en segundo plano. Mantén el panel abierto para recibir alertas con sonido.');
                    return;
                }

                try {
                    const permission = await Notification.requestPermission();
                    if (permission !== 'granted') {
                        showPwaBanner('Permiso de notificaciones denegado. Habilítalo en la configuración del navegador para recibir alertas.');
                        updatePushButtonUI(false);
                        return;
                    }
                    const reg = swRegistration || await navigator.serviceWorker.ready;
                    const ok = await syncPushSubscription(reg);
                    updatePushButtonUI(ok);
                    if (ok) {
                        showPwaBanner('Alertas activadas. Recibirás notificaciones en tiempo real por cada pedido o carrito iniciado.');
                    } else {
                        showPwaBanner('No se pudo registrar el dispositivo en el servidor. Intenta recargar la página.');
                    }
                } catch (err) {
                    showPwaBanner('Error activando alertas: ' + (err && err.message ? err.message : 'desconocido'));
                }
            }

            async function promoteLeadToOrder(phone, btn) {
                if (btn) {
                    btn.disabled = true;
                    btn.textContent = 'Convirtiendo y reportando a Meta CAPI...';
                }
                try {
                    const res = await fetch('/biolab/lead/promote', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                        body: JSON.stringify({ pin: BIOLAB_PIN, customer_phone: phone }),
                    });
                    const data = await res.json();
                    if (data.ok) {
                        playAlertChime();
                        showPwaBanner('Carrito convertido en orden ' + data.order_code + ' y reportado a Meta CAPI.');
                        setTimeout(() => window.location.reload(), 1000);
                    } else {
                        if (btn) {
                            btn.disabled = false;
                            btn.textContent = 'Reintentar conversión';
                        }
                        showPwaBanner('No se pudo convertir el carrito: ' + (data.error || 'error desconocido'));
                    }
                } catch (e) {
                    if (btn) {
                        btn.disabled = false;
                        btn.textContent = 'Reintentar conversión';
                    }
                    showPwaBanner('Error de red al convertir el carrito.');
                }
            }

            async function resendOrderToMetaCapi(orderCode, btn) {
                if (btn) {
                    btn.disabled = true;
                    btn.textContent = 'Enviando a Meta CAPI...';
                }
                try {
                    const res = await fetch('/biolab/capi-resend', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                        body: JSON.stringify({ pin: BIOLAB_PIN, order_code: orderCode }),
                    });
                    const data = await res.json();
                    if (data.ok) {
                        if (btn) btn.textContent = 'Reportado a Meta CAPI (HTTP ' + data.status + ')';
                        showPwaBanner('Orden ' + orderCode + ' enviada a Meta CAPI (eventos recibidos: ' + (data.meta_response?.events_received ?? 1) + ').');
                    } else {
                        if (btn) {
                            btn.disabled = false;
                            btn.textContent = 'Reintentar envío a Meta CAPI';
                        }
                        showPwaBanner('Error en Meta CAPI (' + orderCode + '): ' + (data.error || JSON.stringify(data.meta_response || {})));
                    }
                } catch (e) {
                    if (btn) {
                        btn.disabled = false;
                        btn.textContent = 'Reintentar envío a Meta CAPI';
                    }
                    showPwaBanner('Error de red al enviar a Meta CAPI.');
                }
            }

            async function sendToDropiTelegram(type, ref, btn) {
                const originalText = btn ? btn.textContent : '';
                if (btn) {
                    btn.disabled = true;
                    btn.textContent = type === 'lead' ? 'Consultando historial Dropi...' : 'Cotizando despacho en Dropi...';
                }
                try {
                    const payload = type === 'lead'
                        ? { pin: BIOLAB_PIN, type: 'lead', customer_phone: ref }
                        : { pin: BIOLAB_PIN, type: 'order', order_code: ref };
                    const res = await fetch('/biolab/n8n/send', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                        body: JSON.stringify(payload),
                    });
                    const data = await res.json();
                    if (data.ok) {
                        playAlertChime();
                        if (btn) btn.textContent = 'Enviado a Telegram';
                        showPwaBanner(type === 'lead'
                            ? 'Historial Dropi del lead enviado a Telegram (@SalvaOrdenMcpBot).'
                            : 'Análisis y cotización de ' + ref + ' enviados a Telegram (@SalvaOrdenMcpBot).');
                        setTimeout(() => {
                            if (btn) {
                                btn.disabled = false;
                                btn.textContent = originalText;
                            }
                        }, 4500);
                    } else {
                        if (btn) {
                            btn.disabled = false;
                            btn.textContent = 'Reintentar envío a Telegram';
                        }
                        showPwaBanner('Error enviando a n8n: ' + (data.error || ('HTTP ' + data.status)));
                    }
                } catch (e) {
                    if (btn) {
                        btn.disabled = false;
                        btn.textContent = 'Reintentar envío a Telegram';
                    }
                    showPwaBanner('Error de red al conectar con SalvaOrden.');
                }
            }

            async function sendTestBiolabPush() {
                playAlertChime();
                try {
                    const res = await fetch('/biolab/push/test', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                        body: JSON.stringify({ pin: BIOLAB_PIN }),
                    });
                    const data = await res.json();
                    if (data.ok && data.result && data.result.sent > 0) {
                        showPwaBanner('Notificación de prueba enviada a ' + data.result.sent + ' dispositivo(s).');
                    } else {
                        showPwaBanner('No hay dispositivos suscritos todavía. Pulsa primero "Activar alertas".');
                    }
                } catch (e) {
                    showPwaBanner('Error al enviar notificación de prueba.');
                }
            }

            async function installPwaApp() {
                if (deferredInstallPrompt) {
                    deferredInstallPrompt.prompt();
                    await deferredInstallPrompt.userChoice;
                    deferredInstallPrompt = null;
                    document.getElementById('pwa-install-btn')?.classList.add('hidden');
                } else {
                    showPwaBanner('En Android Chrome: menú → "Instalar aplicación". En iPhone Safari: Compartir → "Agregar a inicio".');
                }
            }

            window.addEventListener('beforeinstallprompt', (e) => {
                e.preventDefault();
                deferredInstallPrompt = e;
                const installBtn = document.getElementById('pwa-install-btn');
                if (installBtn) {
                    installBtn.classList.remove('hidden');
                    installBtn.classList.add('inline-flex');
                }
            });

            async function pollBiolabUpdates() {
                try {
                    const res = await fetch('/biolab/pedidos?pin=' + BIOLAB_PIN + '&format=json', { cache: 'no-store' });
                    if (!res.ok) return;
                    const data = await res.json();
                    const newOrderCount = data.total_orders ?? knownOrderCount;
                    const newTopOrderCode = (data.orders && data.orders[0] && data.orders[0].order_code) ? data.orders[0].order_code : '';
                    const newLeadCount = data.total_abandoned_checkouts ?? knownLeadCount;
                    const topLead = (data.abandoned_checkouts && data.abandoned_checkouts[0]) ? data.abandoned_checkouts[0] : null;
                    const newTopLeadKey = topLead ? ((topLead.customer_phone || '') + '|' + (topLead.created_at || '')) : '';

                    const hasNewOrder = newOrderCount > knownOrderCount || (newTopOrderCode && newTopOrderCode !== knownTopOrderCode);
                    const hasNewLead = newLeadCount > knownLeadCount || (newTopLeadKey && newTopLeadKey !== knownTopLeadKey);

                    if (hasNewOrder || hasNewLead) {
                        knownOrderCount = newOrderCount;
                        knownTopOrderCode = newTopOrderCode;
                        knownLeadCount = newLeadCount;
                        knownTopLeadKey = newTopLeadKey;
                        playAlertChime();
                        if (currentActiveTab === 'costos' || (typeof hasUnsavedFinanceChanges !== 'undefined' && hasUnsavedFinanceChanges)) {
                            showPwaBanner('Ingresó un nuevo pedido o carrito. Guarda tus cambios de costos si corresponde y pulsa "Actualizar".');
                        } else {
                            setTimeout(() => window.location.reload(), 900);
                        }
                    }
                } catch (e) {}
            }

            window.addEventListener('beforeunload', (e) => {
                if (typeof hasUnsavedFinanceChanges !== 'undefined' && hasUnsavedFinanceChanges) {
                    e.preventDefault();
                    e.returnValue = '';
                }
            });

            document.addEventListener('DOMContentLoaded', async function() {
                if (typeof renderFinanceInputsFromState === 'function') {
                    renderFinanceInputsFromState();
                }

                const forcedDefaultTab = @json($defaultTab ?? 'today');
                const saved = localStorage.getItem('biolab_panel_tab');
                if (forcedDefaultTab === 'costos') {
                    switchTab('costos');
                } else if (forcedDefaultTab === 'all') {
                    switchTab('all');
                } else if (saved === 'all' || saved === 'costos' || saved === 'recompra') {
                    switchTab(saved);
                } else {
                    switchTab('today');
                }

                const isIos = /iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream;
                const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
                if (isIos && !isStandalone) {
                    const installBtn = document.getElementById('pwa-install-btn');
                    if (installBtn) {
                        installBtn.classList.remove('hidden');
                        installBtn.classList.add('inline-flex');
                    }
                }

                if ('serviceWorker' in navigator) {
                    try {
                        swRegistration = await navigator.serviceWorker.register('/biolab-sw.js', { scope: '/biolab/' });
                        if ('Notification' in window && Notification.permission === 'granted') {
                            const ok = await syncPushSubscription(swRegistration);
                            updatePushButtonUI(ok);
                        }
                    } catch (e) {}
                }

                setInterval(pollBiolabUpdates, 15000);
            });
        </script>
    @endif
</body>
</html>
