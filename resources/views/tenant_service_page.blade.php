@php
    $waUrl = !empty($ctx['clean_phone_formatted'])
        ? 'https://wa.me/' . $ctx['clean_phone_formatted'] . '?text=' . rawurlencode($service['wa_message'])
        : null;

    $primaryRgb = implode(', ', sscanf(ltrim($ctx['primary_color'], '#'), "%02x%02x%02x") ?: [13, 148, 136]);
    $secondaryRgb = implode(', ', sscanf(ltrim($ctx['secondary_color'], '#'), "%02x%02x%02x") ?: [11, 17, 32]);

    $vetNode = [
        '@type' => 'VeterinaryCare',
        '@id' => $ctx['canonical_root'] . '#veterinary',
        'name' => $ctx['brand_name'],
        'url' => $ctx['canonical_root'],
        'image' => $ctx['fav_icon'],
        'telephone' => $ctx['clean_phone_formatted'] ? '+' . $ctx['clean_phone_formatted'] : '+573235813942',
        'priceRange' => '$$',
        'address' => [
            '@type' => 'PostalAddress',
            'streetAddress' => $ctx['address'],
            'addressLocality' => $ctx['city_full'],
            'addressRegion' => $ctx['region'],
            'addressCountry' => 'CO',
        ],
        'areaServed' => array_map(fn ($area) => ['@type' => 'AdministrativeArea', 'name' => $area], $ctx['area_served']),
        'openingHoursSpecification' => [[
            '@type' => 'OpeningHoursSpecification',
            'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
            'opens' => '08:00',
            'closes' => '19:00',
        ]],
    ];
    if ($ctx['is_pilot']) {
        $vetNode['geo'] = [
            '@type' => 'GeoCoordinates',
            'latitude' => 4.9186,
            'longitude' => -74.0278,
        ];
        $vetNode['aggregateRating'] = [
            '@type' => 'AggregateRating',
            'ratingValue' => '4.8',
            'reviewCount' => '245',
            'bestRating' => '5',
        ];
    }

    $schemaGraph = [
        '@context' => 'https://schema.org',
        '@graph' => [
            $vetNode,
            [
                '@type' => 'Service',
                '@id' => $canonicalUrl . '#service',
                'name' => $service['h1'],
                'serviceType' => $service['short_name'],
                'description' => $service['meta_description'],
                'url' => $canonicalUrl,
                'provider' => ['@id' => $ctx['canonical_root'] . '#veterinary'],
                'areaServed' => array_map(fn ($area) => ['@type' => 'AdministrativeArea', 'name' => $area], $ctx['area_served']),
            ],
            [
                '@type' => 'BreadcrumbList',
                '@id' => $canonicalUrl . '#breadcrumb',
                'itemListElement' => [
                    [
                        '@type' => 'ListItem',
                        'position' => 1,
                        'name' => $ctx['short_brand'] . ($ctx['city_short'] ? " ({$ctx['city_short']})" : ''),
                        'item' => $ctx['canonical_root'],
                    ],
                    [
                        '@type' => 'ListItem',
                        'position' => 2,
                        'name' => $service['short_name'] . ($ctx['city_short'] ? " en {$ctx['city_short']}" : ''),
                        'item' => $canonicalUrl,
                    ],
                ],
            ],
            [
                '@type' => 'FAQPage',
                '@id' => $canonicalUrl . '#faq',
                'mainEntity' => array_map(fn ($f) => [
                    '@type' => 'Question',
                    'name' => $f['q'],
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => $f['a'],
                    ],
                ], $service['faqs']),
            ],
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="es-CO" class="h-full bg-white text-slate-900 antialiased scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <title>{{ $service['seo_title'] }}</title>
    <meta name="description" content="{{ $service['meta_description'] }}">
    <meta name="keywords" content="{{ $service['keywords'] }}">
    <meta name="robots" content="{{ ($isIndexable ?? true) ? 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1' : 'noindex, nofollow' }}">
    <meta name="application-name" content="{{ $ctx['short_brand'] }}">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <link rel="icon" type="image/webp" sizes="192x192" href="{{ $ctx['fav_icon'] }}">
    <link rel="icon" type="image/webp" sizes="48x48" href="{{ $ctx['fav_icon'] }}">
    <link rel="shortcut icon" href="{{ $ctx['fav_icon'] }}">
    <link rel="apple-touch-icon" href="{{ $ctx['fav_icon'] }}">

    <!-- Open Graph -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:title" content="{{ $service['seo_title'] }}">
    <meta property="og:description" content="{{ $service['meta_description'] }}">
    <meta property="og:image" content="{{ $ctx['fav_icon'] }}">
    <meta property="og:site_name" content="{{ $ctx['short_brand'] }}">
    <meta property="og:locale" content="es_CO">

    <!-- Twitter -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $service['seo_title'] }}">
    <meta name="twitter:description" content="{{ $service['meta_description'] }}">
    <meta name="twitter:image" content="{{ $ctx['fav_icon'] }}">

    <!-- Schema.org JSON-LD: VeterinaryCare + Service + BreadcrumbList + FAQPage -->
    <script type="application/ld+json">
    {!! json_encode($schemaGraph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>

    @if(!empty($ctx['google_tag_id']))
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ $ctx['google_tag_id'] }}"></script>
    <script>
      window.dataLayer = window.dataLayer || [];
      function gtag(){dataLayer.push(arguments);}
      gtag('js', new Date());
      gtag('config', '{{ $ctx['google_tag_id'] }}');
      function trackClinicWa(serviceKey, placement) {
        if (typeof gtag === 'function') {
          gtag('event', 'whatsapp_lead_click', {
            clinic_slug: '{{ $tenant->slug }}',
            service_key: serviceKey,
            placement: placement
          });
        }
      }
    </script>
    @endif

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --brand-primary: {{ $ctx['primary_color'] }};
            --brand-secondary: {{ $ctx['secondary_color'] }};
            --brand-primary-rgb: {{ $primaryRgb }};
            --brand-secondary-rgb: {{ $secondaryRgb }};
        }
        body { font-family: 'Inter', Arial, sans-serif; }
        .bg-brand-primary { background-color: var(--brand-primary) !important; }
        .text-brand-primary { color: var(--brand-primary) !important; }
        .border-brand-primary { border-color: var(--brand-primary) !important; }
        .hero-tint {
            background: radial-gradient(circle at 80% 15%, rgba(var(--brand-primary-rgb), 0.14) 0%, rgba(var(--brand-secondary-rgb), 0.06) 45%, rgba(255,255,255,0) 78%);
        }
    </style>
</head>
<body class="min-h-full flex flex-col justify-between bg-white text-slate-900 pb-20 lg:pb-0">

    <!-- Topbar Clínica -->
    <div class="bg-slate-950 text-white text-[11px] sm:text-xs font-semibold py-2 px-4 border-b border-slate-800">
        <div class="max-w-6xl mx-auto flex flex-wrap items-center justify-between gap-2">
            <span class="text-teal-200">📍 {{ $ctx['address'] }}{{ $ctx['city_short'] ? ', ' . $ctx['city_short'] : '' }} · {{ $ctx['hours_label'] }}</span>
            @if($waUrl)
            <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" onclick="trackClinicWa('{{ $service['key'] }}', 'topbar')" class="text-emerald-300 hover:text-emerald-200 font-bold">
                📲 WhatsApp: {{ $ctx['phone_display'] }}
            </a>
            @endif
        </div>
    </div>

    <!-- Header Marca Blanca -->
    <header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-slate-100 shadow-xs">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-3 flex items-center justify-between gap-3">
            <a href="/" class="flex items-center gap-3 min-w-0">
                @if(!empty($ctx['logo_url']))
                    <img src="{{ $ctx['logo_url'] }}" alt="{{ $ctx['brand_name'] }}" class="h-10 sm:h-11 w-auto object-contain rounded-xl shrink-0">
                @else
                    <div class="w-10 h-10 rounded-xl bg-brand-primary text-white flex items-center justify-center text-lg font-black shrink-0">🐾</div>
                @endif
                <div class="min-w-0">
                    <span class="block text-sm sm:text-base font-black text-slate-900 truncate">{{ $ctx['brand_name'] }}</span>
                    <span class="block text-[11px] font-bold text-teal-700 truncate">📍 {{ $ctx['city_full'] }}</span>
                </div>
            </a>

            <div class="flex items-center gap-2 shrink-0">
                <a href="/" class="hidden sm:inline-flex px-3.5 py-2 rounded-full border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-50 transition">
                    ← Inicio Clínica
                </a>
                @if($waUrl)
                <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" onclick="trackClinicWa('{{ $service['key'] }}', 'header')" class="px-4 py-2 rounded-full bg-emerald-600 hover:bg-emerald-500 text-white font-black text-xs shadow-sm transition whitespace-nowrap">
                    📲 Agendar Hoy
                </a>
                @endif
            </div>
        </div>
    </header>

    <main class="flex-grow">
        <!-- Hero del Servicio Local -->
        <section class="hero-tint pt-8 pb-12 sm:pt-12 sm:pb-16 border-b border-slate-100">
            <div class="max-w-6xl mx-auto px-4 sm:px-6">
                <!-- Migas de Pan -->
                <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-1.5 text-xs font-semibold text-slate-500 mb-6">
                    <a href="/" class="hover:text-brand-primary">Inicio ({{ $ctx['short_brand'] }})</a>
                    <span>/</span>
                    <a href="/#servicios-clinicos" class="hover:text-brand-primary">Servicios{{ $ctx['city_short'] ? ' en ' . $ctx['city_short'] : '' }}</a>
                    <span>/</span>
                    <span class="text-slate-900 font-bold">{{ $service['short_name'] }}</span>
                </nav>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                    <div class="lg:col-span-8 space-y-5">
                        <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white border border-slate-200 shadow-2xs text-xs font-extrabold text-slate-800">
                            <span>{{ $service['icon'] }}</span>
                            <span>{{ $service['hero_badge'] }}</span>
                        </span>

                        <h1 class="text-3xl sm:text-4xl lg:text-5xl font-black text-slate-900 tracking-tight leading-tight">
                            {{ $service['h1'] }}
                        </h1>

                        <p class="text-base sm:text-lg text-slate-600 leading-relaxed max-w-2xl">
                            {{ $service['intro'] }}
                        </p>

                        <div class="flex flex-wrap items-center gap-2 text-xs font-bold text-slate-700 pt-1">
                            @if($ctx['is_pilot'])
                            <span class="px-3 py-1.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900">★★★★★ 4.8 (245 reseñas)</span>
                            @endif
                            <span class="px-3 py-1.5 rounded-xl bg-white border border-slate-200">📍 {{ $ctx['address'] }}{{ $ctx['city_short'] ? ', ' . $ctx['city_short'] : '' }}</span>
                            <span class="px-3 py-1.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900">🕒 {{ $ctx['hours_label'] }}</span>
                        </div>

                        <div class="pt-2 flex flex-col sm:flex-row gap-3">
                            @if($waUrl)
                            <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" onclick="trackClinicWa('{{ $service['key'] }}', 'hero')" class="px-7 py-4 rounded-full bg-emerald-600 hover:bg-emerald-500 text-white font-black text-sm shadow-lg transition text-center">
                                📲 Solicitar {{ $service['short_name'] }} por WhatsApp
                            </a>
                            @endif
                            <a href="/#planes" class="px-6 py-4 rounded-full bg-brand-primary hover:opacity-90 text-white font-extrabold text-sm shadow-md transition text-center">
                                💳 Ver Planes de Salud Preventiva ›
                            </a>
                        </div>
                    </div>

                    <div class="lg:col-span-4">
                        <div class="bg-white rounded-3xl border border-slate-200 shadow-xl p-6 space-y-4">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 rounded-2xl bg-slate-100 flex items-center justify-center text-2xl shrink-0">
                                    {{ $service['icon'] }}
                                </div>
                                <div>
                                    <p class="text-xs font-bold uppercase tracking-wider text-teal-700">Atención Inmediata</p>
                                    <h2 class="text-base font-black text-slate-900">{{ $ctx['short_brand'] }}</h2>
                                </div>
                            </div>
                            <ul class="space-y-2 text-xs text-slate-600 border-y border-slate-100 py-4">
                                <li class="flex items-center gap-2"><span class="text-emerald-600 font-black">✓</span> Médicos veterinarios titulados</li>
                                <li class="flex items-center gap-2"><span class="text-emerald-600 font-black">✓</span> Atención para perros y gatos</li>
                                <li class="flex items-center gap-2"><span class="text-emerald-600 font-black">✓</span> Carnet Digital con código QR</li>
                                <li class="flex items-center gap-2"><span class="text-emerald-600 font-black">✓</span> Sede física: {{ $ctx['address'] }}</li>
                            </ul>
                            @if($waUrl)
                            <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" onclick="trackClinicWa('{{ $service['key'] }}', 'sidebar_card')" class="block w-full py-3 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-emerald-300 font-black text-xs text-center transition">
                                💬 Consultar Disponibilidad Hoy →
                            </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Qué Incluye el Servicio -->
        <section class="py-12 sm:py-16 max-w-6xl mx-auto px-4 sm:px-6">
            <div class="max-w-2xl mb-8">
                <span class="text-xs font-black uppercase tracking-wider text-teal-700">Cuidado Clínico Profesional</span>
                <h2 class="text-2xl sm:text-3xl font-black text-slate-900 mt-1">
                    ¿Qué incluye {{ strtolower($service['short_name']) }}{{ $ctx['city_short'] ? ' en ' . $ctx['city_short'] : '' }}?
                </h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                @foreach($service['highlights'] as $item)
                <article class="bg-slate-50 border border-slate-200 rounded-2xl p-6 space-y-2 hover:border-teal-400 transition">
                    <div class="text-2xl">{{ $item['icon'] }}</div>
                    <h3 class="text-base sm:text-lg font-extrabold text-slate-900">{{ $item['title'] }}</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">{{ $item['desc'] }}</p>
                </article>
                @endforeach
            </div>
        </section>

        <!-- Cómo Funciona en 3 Pasos + Cobertura Local -->
        <section class="py-12 bg-slate-50 border-y border-slate-200">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 space-y-10">
                <div>
                    <h2 class="text-2xl font-black text-slate-900 mb-6">¿Cómo agendar tu atención en {{ $ctx['short_brand'] }}?</h2>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                        @foreach($service['steps'] as $step)
                        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-2xs">
                            <span class="inline-flex w-9 h-9 rounded-xl bg-brand-primary text-white font-black text-xs items-center justify-center mb-3">{{ $step['num'] }}</span>
                            <h3 class="text-base font-extrabold text-slate-900 mb-1.5">{{ $step['title'] }}</h3>
                            <p class="text-sm text-slate-600 leading-relaxed">{{ $step['desc'] }}</p>
                        </div>
                        @endforeach
                    </div>
                </div>

                <!-- Cobertura Geográfica Local -->
                <div class="bg-white rounded-2xl border border-slate-200 p-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="space-y-2">
                        <h3 class="text-base font-black text-slate-900">📍 Zonas de Cobertura y Atención{{ $ctx['city_short'] ? ' en ' . $ctx['city_short'] : '' }}</h3>
                        <div class="flex flex-wrap gap-2">
                            @foreach($ctx['zones'] as $zone)
                            <span class="px-3 py-1 rounded-full bg-teal-50 border border-teal-200 text-teal-900 text-xs font-bold">{{ $zone }}</span>
                            @endforeach
                        </div>
                    </div>
                    @if($waUrl)
                    <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" onclick="trackClinicWa('{{ $service['key'] }}', 'coverage')" class="px-5 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-black text-xs text-center whitespace-nowrap shadow-sm transition">
                        📲 Confirmar mi Zona →
                    </a>
                    @endif
                </div>
            </div>
        </section>

        <!-- Conexión con Planes de Salud Preventiva de la Clínica -->
        @if($plans->count() > 0)
        <section class="py-12 sm:py-16 max-w-6xl mx-auto px-4 sm:px-6 space-y-6">
            <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-teal-950 text-white rounded-3xl p-6 sm:p-10 space-y-6 shadow-xl">
                <div class="max-w-3xl space-y-2">
                    <span class="inline-block px-3 py-1 rounded-full bg-teal-400/20 text-teal-300 text-xs font-black uppercase">Membresías de Medicina Preventiva · {{ $ctx['short_brand'] }}</span>
                    <h2 class="text-2xl sm:text-3xl font-black">Ahorra todo el año con nuestros Planes de Salud para Mascotas</h2>
                    <p class="text-sm text-slate-300 leading-relaxed">{{ $service['plan_note'] }}</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-{{ min($plans->count(), 3) }} gap-4">
                    @foreach($plans->take(3) as $plan)
                    <div class="bg-white/10 border border-white/15 rounded-2xl p-5 flex flex-col justify-between gap-4">
                        <div>
                            <h3 class="text-base font-black text-white">{{ $plan->name }}</h3>
                            <p class="text-2xl font-black text-teal-300 mt-1">
                                ${{ number_format((float) ($plan->price_cop ?? $plan->price ?? 0), 0, ',', '.') }}
                                <span class="text-xs font-semibold text-slate-300">/ {{ ($plan->billing_interval ?? 'monthly') === 'annual' ? 'año' : 'mes' }}</span>
                            </p>
                            <p class="text-xs text-slate-300 mt-2 line-clamp-2">{{ $plan->description ?: 'Consultas, vacunas, desparasitación y carnet digital QR.' }}</p>
                        </div>
                        <a href="/#planes" class="block w-full py-2.5 px-4 rounded-xl bg-teal-400 hover:bg-teal-300 text-slate-950 font-black text-xs text-center transition">
                            Ver Beneficios e Inscribirme →
                        </a>
                    </div>
                    @endforeach
                </div>
            </div>
        </section>
        @endif

        <!-- Preguntas Frecuentes (FAQPage Schema) -->
        <section class="py-12 bg-slate-50 border-t border-slate-200">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 space-y-5">
                <h2 class="text-2xl font-black text-slate-900">
                    Preguntas Frecuentes sobre {{ $service['short_name'] }}{{ $ctx['city_short'] ? ' en ' . $ctx['city_short'] : '' }}
                </h2>
                <div class="space-y-3">
                    @foreach($service['faqs'] as $faq)
                    <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-2xs">
                        <h3 class="text-sm sm:text-base font-extrabold text-slate-900 mb-1.5">{{ $faq['q'] }}</h3>
                        <p class="text-sm text-slate-600 leading-relaxed">{{ $faq['a'] }}</p>
                    </div>
                    @endforeach
                </div>
            </div>
        </section>

        <!-- Otros Servicios de la Clínica (Enlazado Interno Local) -->
        <section class="py-12 max-w-6xl mx-auto px-4 sm:px-6 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-xl sm:text-2xl font-black text-slate-900">
                    Más Servicios Veterinarios de {{ $ctx['short_brand'] }}{{ $ctx['city_short'] ? ' en ' . $ctx['city_short'] : '' }}
                </h2>
                <a href="/" class="text-xs font-extrabold text-brand-primary hover:underline">
                    Clínica Veterinaria{{ $ctx['city_short'] ? ' en ' . $ctx['city_short'] : '' }} — {{ $ctx['brand_name'] }} →
                </a>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach($otherServices as $other)
                <a href="{{ $other['url'] }}" class="block bg-white border border-slate-200 hover:border-teal-500 rounded-2xl p-5 shadow-2xs hover:shadow-md transition">
                    <span class="text-2xl block mb-2">{{ $other['icon'] }}</span>
                    <h3 class="font-extrabold text-slate-900 text-sm mb-1">{{ $other['short_name'] }}</h3>
                    <p class="text-xs text-slate-600 line-clamp-2 mb-2">{{ $other['card_summary'] }}</p>
                    <span class="text-xs font-bold text-teal-700">Ver información →</span>
                </a>
                @endforeach
            </div>
        </section>
    </main>

    <!-- Footer White-Label -->
    <footer class="bg-slate-950 text-slate-400 py-10 text-xs border-t border-slate-800">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
            <div class="space-y-1">
                <p class="text-white font-black text-sm">{{ $ctx['brand_name'] }}</p>
                <p>📍 {{ $ctx['address'] }}, {{ $ctx['city_full'] }} · {{ $ctx['hours_label'] }}</p>
                @if(!empty($ctx['phone']))
                <p>📲 WhatsApp: <strong class="text-teal-400">{{ $ctx['phone_display'] }}</strong></p>
                @endif
            </div>
            <div class="flex flex-wrap gap-4 text-[11px] text-slate-300">
                <a href="/" class="hover:text-teal-300 font-semibold">Inicio Clínica</a>
                <a href="/#planes" class="hover:text-teal-300">Planes de Salud</a>
                @foreach($otherServices as $other)
                <a href="{{ $other['url'] }}" class="hover:text-teal-300">{{ $other['short_name'] }}</a>
                @endforeach
            </div>
        </div>
    </footer>

    <!-- Barra Fija Móvil de Conversión WhatsApp -->
    <div class="lg:hidden fixed bottom-0 left-0 right-0 z-40 bg-white/95 backdrop-blur-md border-t border-slate-200 p-2.5 px-3 flex items-center gap-2 shadow-2xl">
        @if($waUrl)
        <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" onclick="trackClinicWa('{{ $service['key'] }}', 'mobile_sticky')" class="flex-1 py-3 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-black text-xs text-center shadow-md">
            📲 Agendar {{ $service['short_name'] }} por WhatsApp
        </a>
        @endif
        <a href="/#planes" class="shrink-0 py-3 px-3.5 rounded-xl bg-brand-primary text-white font-black text-xs text-center shadow-md">
            Planes ›
        </a>
    </div>

</body>
</html>
