<!DOCTYPE html>
<html lang="es" class="h-full bg-[#F4F7FC] text-[#15213B] antialiased selection:bg-[#6D28D9] selection:text-white scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    @php
        $gaId = config('services.analytics.google_tag_id', 'G-YRPKPVXZ2T');
        $canonicalUrl = "https://avipetapp.com/blog/{$post['slug']}";
        $ogImageUrl = str_starts_with($post['image'], 'http') ? $post['image'] : url($post['image']);
        $postFaqs = $post['faqs'] ?? [];
        $seoTitle = $post['seo_title'] ?? ($post['title'] . ' | AviPetApp');
        $isBioLabPost = ($post['cluster'] ?? 'saas') === 'biolab';
        $biolabWaUrl = 'https://wa.me/573235813942?text=' . rawurlencode("Hola AVIPET BioLab®, estoy leyendo \"{$post['title']}\" y quiero pedir Dermo & Gut Superboost (\$69.900 COP con envío gratis y pago contraentrega).");
    @endphp

    <title>{{ $seoTitle }}</title>
    <meta name="description" content="{{ $post['excerpt'] }}">
    <meta name="keywords" content="{{ implode(', ', $post['keywords']) }}">
    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1">
    <link rel="canonical" href="{{ $canonicalUrl }}">

    <!-- Open Graph / WhatsApp / Facebook -->
    <meta property="og:type" content="article">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $post['excerpt'] }}">
    <meta property="og:image" content="{{ $ogImageUrl }}">
    <meta property="og:site_name" content="AviPetApp">
    <meta property="article:published_time" content="{{ $post['published_at'] }}">
    <meta property="article:modified_time" content="{{ $post['updated_at'] }}">
    <meta property="article:section" content="{{ $post['category'] }}">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seoTitle }}">
    <meta name="twitter:description" content="{{ $post['excerpt'] }}">
    <meta name="twitter:image" content="{{ $ogImageUrl }}">

    <!-- Schema.org JSON-LD Enriquecido para Google Article / BlogPosting + BreadcrumbList + FAQPage -->
    <script type="application/ld+json">
    {
      "@@context": "https://schema.org",
      "@@graph": [
        {
          "@@type": "BlogPosting",
          "@@id": "{{ $canonicalUrl }}#article",
          "mainEntityOfPage": {
            "@@type": "WebPage",
            "@@id": "{{ $canonicalUrl }}"
          },
          "headline": {!! json_encode($post['title'], JSON_UNESCAPED_UNICODE) !!},
          "description": {!! json_encode($post['excerpt'], JSON_UNESCAPED_UNICODE) !!},
          "image": "{{ $ogImageUrl }}",
          "author": {
            "@@type": "Person",
            "name": {!! json_encode($post['author'], JSON_UNESCAPED_UNICODE) !!},
            "jobTitle": {!! json_encode($post['author_role'], JSON_UNESCAPED_UNICODE) !!}
          },
          "publisher": {
            "@@type": "Organization",
            "name": "AviPetApp",
            "url": "https://avipetapp.com",
            "logo": {
              "@@type": "ImageObject",
              "url": "https://avipetapp.com/brand/favicons/favicon-512.png",
              "width": 512,
              "height": 512
            }
          },
          "datePublished": "{{ $post['published_at'] }}",
          "dateModified": "{{ $post['updated_at'] }}"
        },
        {
          "@@type": "BreadcrumbList",
          "@@id": "{{ $canonicalUrl }}#breadcrumb",
          "itemListElement": [
            {
              "@@type": "ListItem",
              "position": 1,
              "name": "AviPetApp",
              "item": "https://avipetapp.com/"
            },
            {
              "@@type": "ListItem",
              "position": 2,
              "name": "Blog para Clínicas Veterinarias",
              "item": "https://avipetapp.com/blog"
            },
            {
              "@@type": "ListItem",
              "position": 3,
              "name": {!! json_encode($post['title'], JSON_UNESCAPED_UNICODE) !!},
              "item": "{{ $canonicalUrl }}"
            }
          ]
        }@if(count($postFaqs) > 0),
        {
          "@@type": "FAQPage",
          "@@id": "{{ $canonicalUrl }}#faq",
          "mainEntity": [
            @foreach($postFaqs as $fIdx => $faq)
            {
              "@@type": "Question",
              "name": {!! json_encode($faq['question'], JSON_UNESCAPED_UNICODE) !!},
              "acceptedAnswer": {
                "@@type": "Answer",
                "text": {!! json_encode($faq['answer'], JSON_UNESCAPED_UNICODE) !!}
              }
            }{{ $fIdx + 1 < count($postFaqs) ? ',' : '' }}
            @endforeach
          ]
        }
        @endif
      ]
    }
    </script>

    <!-- Google Tag (gtag.js) -->
    @if($gaId)
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ $gaId }}"></script>
    <script>
      window.dataLayer = window.dataLayer || [];
      function gtag(){dataLayer.push(arguments);}
      gtag('js', new Date());
      gtag('config', '{{ $gaId }}');
    </script>
    @endif

    <link rel="icon" href="/favicon.ico" sizes="48x48">
    <link rel="icon" type="image/svg+xml" href="/brand/favicons/favicon.svg">
    <link rel="icon" type="image/png" sizes="48x48" href="/brand/favicons/favicon-48.png">
    <link rel="icon" type="image/png" sizes="192x192" href="/brand/favicons/favicon-192.png">
    <link rel="icon" type="image/png" sizes="512x512" href="/brand/favicons/favicon-512.png">
    <link rel="icon" type="image/png" sizes="32x32" href="/brand/favicons/favicon-32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/brand/favicons/favicon-16.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/brand/favicons/favicon-180.png">
    <link rel="manifest" href="/site.webmanifest">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', Arial, sans-serif; }
    </style>
</head>
<body class="min-h-full flex flex-col justify-between bg-[#F4F7FC] text-[#15213B]">

    <!-- Reading Progress Bar -->
    <div id="reading-progress" class="fixed top-0 left-0 h-1 bg-gradient-to-r from-[#6D28D9] via-[#A855F7] to-[#0E7490] z-[100] transition-all duration-75" style="width: 0%"></div>
    <script>
      window.addEventListener('scroll', function() {
        var h = document.documentElement, b = document.body;
        var st = 'scrollTop', sh = 'scrollHeight';
        var percent = (h[st]||b[st]) / ((h[sh]||b[sh]) - h.clientHeight) * 100;
        var bar = document.getElementById('reading-progress');
        if (bar) bar.style.width = percent + '%';
      });
    </script>

    <!-- Header / Navbar Oficial AviPetApp -->
    <header class="sticky top-0 z-40 bg-white/95 backdrop-blur border-b border-[#D9E2F2]">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <a href="/" class="flex items-center gap-2.5">
                <img src="/brand/svg/avipetapp-horizontal-fondo-claro.svg" alt="AviPetApp" class="h-8 w-auto min-w-[140px] object-contain">
            </a>
            <div class="flex items-center gap-2 sm:gap-3">
                <a href="/blog" class="text-xs sm:text-sm font-semibold text-[#5C6B85] hover:text-[#15213B] px-2 sm:px-3 py-1.5 transition whitespace-nowrap">← <span class="hidden sm:inline">Ver más </span>Guías</a>
                @if($isBioLabPost)
                    <a href="/biolab/dermo-gut-superboost" class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-extrabold bg-emerald-600 hover:bg-emerald-500 text-white px-3 sm:px-4 py-2 rounded-xl shadow-sm transition whitespace-nowrap">
                        🚚 Pedir BioLab ($69.900)
                    </a>
                @else
                    <a href="/biolab/dermo-gut-superboost" class="hidden sm:inline-flex items-center gap-1.5 text-xs font-bold bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 px-3 py-2 rounded-xl transition whitespace-nowrap">
                        🧬 AVIPET BioLab®
                    </a>
                    <a href="/registro-clinica" class="text-xs sm:text-sm font-semibold bg-[#6D28D9] hover:bg-[#5B21B6] text-white px-3 sm:px-4 py-2 rounded-xl shadow-sm transition whitespace-nowrap">Crear mi clínica</a>
                @endif
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="max-w-4xl mx-auto px-4 sm:px-6 py-10 flex-1 w-full">
        <!-- Breadcrumbs -->
        <nav class="flex items-center gap-2 text-xs font-semibold text-[#5C6B85] mb-6">
            <a href="/" class="hover:text-[#15213B]">Inicio</a>
            <span>/</span>
            <a href="/blog" class="hover:text-[#15213B]">Blog</a>
            <span>/</span>
            <span class="text-[#15213B] truncate max-w-[200px] sm:max-w-md">{{ $post['category'] }}</span>
        </nav>

        <!-- Article Header -->
        <header class="mb-8">
            <span class="inline-block {{ $isBioLabPost ? 'bg-emerald-100 text-emerald-800 border-emerald-200' : 'bg-[#6D28D9]/10 text-[#6D28D9] border-[#6D28D9]/20' }} border text-xs font-bold px-3 py-1 rounded-full mb-3">
                {{ $post['category'] }}
            </span>
            <h1 class="text-2xl sm:text-4xl lg:text-5xl font-bold text-[#15213B] tracking-tight leading-tight mb-4">
                {{ $post['title'] }}
            </h1>
            <div class="flex flex-wrap items-center gap-4 text-xs sm:text-sm text-[#5C6B85] py-3 border-y border-[#D9E2F2]">
                <div class="flex items-center gap-2.5">
                    <img src="/brand/svg/avipetapp-icono-app.svg" alt="AviPetApp" class="w-8 h-8 rounded-lg object-contain">
                    <div>
                        <div class="font-bold text-[#15213B]">{{ $post['author'] }}</div>
                        <div class="text-xs text-[#5C6B85]">{{ $post['author_role'] }}</div>
                    </div>
                </div>
                <div class="flex items-center gap-3 ml-auto text-xs text-[#5C6B85]">
                    <span>⏱️ {{ $post['read_time'] }}</span>
                    <span>•</span>
                    <time datetime="{{ $post['updated_at'] }}">📅 Actualizado: {{ date('d M, Y', strtotime($post['updated_at'])) }}</time>
                </div>
            </div>
        </header>

        <!-- Featured Image -->
        <div class="rounded-2xl overflow-hidden aspect-[16/9] mb-8 shadow-md border border-[#D9E2F2]">
            <img src="{{ $post['image'] }}" alt="{{ $post['title'] }}" class="w-full h-full object-cover">
        </div>

        @if($isBioLabPost)
        <!-- Banner de Conversión Rápida BioLab® (Above-the-Fold para Tutores de Mascotas) -->
        <div class="mb-8 bg-gradient-to-r from-emerald-950 via-teal-950 to-slate-900 text-white rounded-2xl p-4 sm:p-5 border border-emerald-500/40 shadow-xl flex flex-col sm:flex-row items-center justify-between gap-4">
            <div class="flex items-center gap-3.5 w-full sm:w-auto">
                <img src="/images/biolab/hero-estudio-1-bolsa.webp" alt="AVIPET BioLab Dermo & Gut Superboost" class="w-16 h-16 rounded-xl object-cover border border-emerald-400/40 bg-white shrink-0">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-1.5 mb-1">
                        <span class="text-[10px] font-black uppercase tracking-wider px-2 py-0.5 rounded-full bg-emerald-400/20 text-emerald-300">★ 4.9/5 · Envío Gratis Colombia</span>
                        <span class="text-[10px] font-bold text-amber-300">Pagas al recibir</span>
                    </div>
                    <p class="text-sm sm:text-base font-extrabold text-white leading-tight">
                        AVIPET BioLab® Dermo &amp; Gut (250g · 50 dosis) — <span class="text-emerald-300">$69.900 COP</span>
                    </p>
                    <p class="text-[11px] text-slate-300 mt-0.5">0% Pollo/Res · Ácido Láurico Dermo-Activo + Omega 3-6-9</p>
                </div>
            </div>
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 w-full sm:w-auto shrink-0">
                <a href="/biolab/dermo-gut-superboost" class="px-4 py-2.5 bg-emerald-400 hover:bg-emerald-300 text-slate-950 font-black text-xs rounded-xl shadow text-center transition whitespace-nowrap">
                    🚚 Pedir ($69.900) →
                </a>
                <a href="{{ $biolabWaUrl }}" target="_blank" rel="noopener noreferrer" class="px-4 py-2.5 bg-white/10 hover:bg-white/20 text-emerald-200 border border-emerald-400/40 font-bold text-xs rounded-xl text-center transition whitespace-nowrap">
                    📲 Pedir por WhatsApp
                </a>
            </div>
        </div>
        @endif

        <!-- Article Body -->
        <article class="bg-white rounded-2xl p-5 sm:p-8 md:p-12 border border-[#D9E2F2] shadow-sm text-[#15213B] leading-relaxed text-base sm:text-lg">
            {!! $post['content'] !!}

            @if(count($postFaqs) > 0)
            <div class="mt-12 pt-8 border-t border-[#D9E2F2]">
                <h2 class="text-xl sm:text-2xl font-extrabold text-[#15213B] mb-5">Preguntas Frecuentes</h2>
                <div class="space-y-4">
                    @foreach($postFaqs as $faq)
                    <div class="bg-[#F4F7FC] border border-[#D9E2F2] rounded-xl p-5">
                        <h3 class="text-base font-bold text-[#15213B] mb-2">{{ $faq['question'] }}</h3>
                        <p class="text-sm text-[#5C6B85] leading-relaxed">{{ $faq['answer'] }}</p>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif
        </article>

        <!-- Vitrina Comercial Dual Adaptativa: Prioriza BioLab en artículos de salud canina y SaaS en artículos B2B -->
        <section class="mt-8 grid md:grid-cols-2 gap-5">
            <div class="{{ $isBioLabPost ? 'order-2' : 'order-1' }} bg-gradient-to-br from-[#080B20] to-[#111936] text-white rounded-2xl p-6 border border-[#6D28D9]/40 shadow-lg flex flex-col justify-between">
                <div>
                    <span class="inline-block text-[11px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full bg-[#6D28D9]/30 text-[#C4B5FD] mb-3">
                        🏥 Software con IA para Veterinarias
                    </span>
                    <h3 class="text-lg font-extrabold text-white mb-2">¿Tienes una Clínica Veterinaria?</h3>
                    <p class="text-xs text-[#C9D4F0] leading-relaxed mb-4">
                        Crea tus propios planes de salud preventivos, emite carnets digitales con código QR en WhatsApp y controla el canje en recepción en 1 clic.
                    </p>
                </div>
                <div class="flex flex-wrap gap-2.5">
                    <a href="/registro-clinica" class="px-4 py-2.5 bg-[#6D28D9] hover:bg-[#5B21B6] text-white font-bold text-xs rounded-xl shadow transition">
                        Probar 15 Días Gratis →
                    </a>
                    <a href="https://wa.me/573235813942?text=Hola%20AviPetApp,%20le%C3%AD%20el%20art%C3%ADculo%20{{ urlencode($post['title']) }}%20y%20quiero%20activar%20mi%20cl%C3%ADnica" target="_blank" rel="noopener noreferrer" class="px-4 py-2.5 bg-white/10 hover:bg-white/20 text-white font-semibold text-xs rounded-xl border border-white/15 transition">
                        Hablar por WhatsApp
                    </a>
                </div>
            </div>

            <div class="{{ $isBioLabPost ? 'order-1 ring-2 ring-emerald-400/60' : 'order-2' }} bg-gradient-to-br from-emerald-950 to-teal-900 text-white rounded-2xl p-6 border border-emerald-500/30 shadow-lg flex flex-col justify-between">
                <div>
                    <span class="inline-block text-[11px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full bg-emerald-400/20 text-emerald-300 mb-3">
                        🧬 Biotecnología Dermo-Digestiva · Pago en Casa
                    </span>
                    <h3 class="text-lg font-extrabold text-white mb-2">AVIPET BioLab® — Dermo &amp; Gut Superboost</h3>
                    <p class="text-xs text-emerald-100 leading-relaxed mb-4">
                        Topper funcional hipoalergénico (55% proteína novel, Ácido Láurico y Quitina Prebiótica) para alergias de piel, caída de pelo y digestión firme. Envío gratis a toda Colombia.
                    </p>
                </div>
                <div class="flex flex-wrap gap-2.5">
                    <a href="/biolab/dermo-gut-superboost" class="px-4 py-2.5 bg-emerald-400 hover:bg-emerald-300 text-slate-950 font-black text-xs rounded-xl shadow transition">
                        🚚 Pedir Contraentrega ($69.900) →
                    </a>
                    <a href="{{ $biolabWaUrl }}" target="_blank" rel="noopener noreferrer" class="px-4 py-2.5 bg-white/10 hover:bg-white/20 text-white font-bold text-xs rounded-xl border border-emerald-400/40 transition">
                        📲 Pedir por WhatsApp
                    </a>
                </div>
            </div>
        </section>

        <!-- Share & Author Box -->
        <div class="mt-8 bg-white border border-[#D9E2F2] rounded-2xl p-6 flex flex-col sm:flex-row items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <img src="/brand/svg/avipetapp-icono-app.svg" alt="AviPetApp" class="w-12 h-12 rounded-xl object-contain shrink-0">
                <div>
                    <h4 class="font-bold text-[#15213B] text-sm">Equipo Editorial AviPetApp</h4>
                    <p class="text-xs text-[#5C6B85]">Software con IA para veterinarias · Planes de salud para mascotas, clientes e IA en una sola plataforma.</p>
                </div>
            </div>
            <a href="{{ $isBioLabPost ? $biolabWaUrl : 'https://wa.me/573235813942?text=Hola%20AviPetApp,%20le%C3%AD%20el%20art%C3%ADculo%20sobre%20' . urlencode($post['title']) . '%20y%20quiero%20conocer%20m%C3%A1s' }}" target="_blank" rel="noopener noreferrer" class="px-4 py-2.5 bg-[#0F9F9A] hover:bg-[#0d8a85] text-white font-semibold text-xs rounded-xl shadow transition whitespace-nowrap">
                {{ $isBioLabPost ? '📲 Pedir Contraentrega por WhatsApp' : 'Consultar por WhatsApp' }}
            </a>
        </div>

        <!-- Artículos Relacionados del Mismo Topic Cluster -->
        @if(count($relatedPosts) > 0)
        <section class="mt-16">
            <h3 class="text-xl sm:text-2xl font-bold text-[#15213B] mb-6">
                {{ $isBioLabPost ? 'Más Guías de Salud y Alergias en Perros' : 'Guías Relacionadas para Clínicas Veterinarias' }}
            </h3>
            <div class="grid md:grid-cols-3 gap-5">
                @foreach($relatedPosts as $rel)
                <div class="bg-white border border-[#D9E2F2] rounded-2xl p-5 hover:shadow-md transition flex flex-col justify-between">
                    <div>
                        <span class="text-[11px] font-bold {{ ($rel['cluster'] ?? 'saas') === 'biolab' ? 'text-emerald-700' : 'text-[#6D28D9]' }} uppercase">{{ $rel['category'] }}</span>
                        <h4 class="text-sm sm:text-base font-bold text-[#15213B] mt-1 mb-2 leading-snug">
                            <a href="/blog/{{ $rel['slug'] }}" class="hover:text-[#6D28D9]">
                                {{ $rel['title'] }}
                            </a>
                        </h4>
                        <p class="text-xs text-[#5C6B85] line-clamp-2 mb-3">{{ $rel['excerpt'] }}</p>
                    </div>
                    <a href="/blog/{{ $rel['slug'] }}" class="text-xs font-bold {{ ($rel['cluster'] ?? 'saas') === 'biolab' ? 'text-emerald-700' : 'text-[#6D28D9]' }} flex items-center gap-1">
                        Leer guía completa →
                    </a>
                </div>
                @endforeach
            </div>
        </section>
        @endif

        <!-- Enlazado Dinámico al SEO Programático (Razas / Ciudades BioLab® o Software Veterinario por Ciudad) -->
        @if($isBioLabPost)
            @php
                $progSymptomMap = [
                    'perro-se-lame-las-patas-rojas-pododermatitis-alergia-solucion' => ['symptom' => 'lamido-de-patas', 'city_problem' => 'solucion-lamido-de-patas', 'label' => 'Lamido de Patas y Patas Rojas'],
                    'alergia-al-pollo-en-perros-sintomas-piel-que-darle' => ['symptom' => 'alergia-al-pollo', 'city_problem' => 'suplemento-alergia-picazon', 'label' => 'Alergia al Pollo'],
                    'caida-de-pelo-perros-caspa-pelaje-opaco-vitaminas-colombia' => ['symptom' => 'caida-de-pelo-y-caspa', 'city_problem' => 'vitaminas-caida-de-pelo', 'label' => 'Caída de Pelo y Caspa'],
                    'alergia-dermatitis-picazon-perros-suplemento-hipoalergenico-colombia' => ['symptom' => 'picazon-y-dermatitis', 'city_problem' => 'suplemento-alergia-picazon', 'label' => 'Picazón y Dermatitis'],
                    'dermatitis-atopica-acral-lamido-cheyletiella-perros-guia-tratamiento' => ['symptom' => 'picazon-y-dermatitis', 'city_problem' => 'suplemento-alergia-picazon', 'label' => 'Dermatitis Atópica y Acral'],
                ];
                $progCtx = $progSymptomMap[$post['slug']] ?? ['symptom' => 'picazon-y-dermatitis', 'city_problem' => 'suplemento-alergia-picazon', 'label' => 'Piel y Alergias'];
                $progBreeds = \App\Services\ProgrammaticSeoService::getBreeds();
                $progBioLabCities = \App\Services\ProgrammaticSeoService::getBioLabCities();
            @endphp
            <section class="mt-10 bg-white border border-emerald-200 rounded-2xl p-6 shadow-sm space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="text-[11px] font-black uppercase tracking-wider text-emerald-700">Guías de Dosis Exacta · AVIPET BioLab®</span>
                        <h3 class="text-lg font-extrabold text-[#15213B]">Consulta {{ $progCtx['label'] }} Según la Raza de tu Mascota</h3>
                    </div>
                    <a href="/salud-mascotas" class="text-xs font-bold text-emerald-700 hover:underline">Ver las 100+ guías →</a>
                </div>
                <div class="flex flex-wrap gap-2">
                    @foreach($progBreeds as $breed)
                    <a href="/salud-mascotas/{{ $progCtx['symptom'] }}-en-{{ $breed['slug'] }}" class="text-xs font-bold px-3 py-1.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-900 hover:bg-emerald-100 transition">
                        🐾 {{ $breed['name'] }}
                    </a>
                    @endforeach
                </div>
                <div class="pt-4 border-t border-slate-100 space-y-2.5">
                    <p class="text-xs font-bold text-[#5C6B85]">🚚 Envío Gratis y Pago Contraentrega por Ciudad en Colombia:</p>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach($progBioLabCities as $bCity)
                        <a href="/salud-mascotas/colombia/{{ $progCtx['city_problem'] }}-{{ $bCity['slug'] }}" class="text-[11px] font-semibold px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 hover:bg-emerald-100 hover:text-emerald-900 transition">
                            {{ $bCity['name'] }}
                        </a>
                        @endforeach
                    </div>
                </div>
            </section>
        @else
            <section class="mt-10 bg-white border border-[#D9E2F2] rounded-2xl p-6 shadow-sm space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="text-[11px] font-black uppercase tracking-wider text-[#6D28D9]">Cobertura Nacional · AviPetApp Colombia</span>
                        <h3 class="text-lg font-extrabold text-[#15213B]">Software Veterinario y Planes de Salud por Ciudad</h3>
                    </div>
                    <a href="/salud-mascotas" class="text-xs font-bold text-[#6D28D9] hover:underline">Ver directorio completo →</a>
                </div>
                <div class="flex flex-wrap gap-2">
                    @foreach(\App\Services\ProgrammaticSeoService::getSaasCities() as $sCity)
                    <a href="/software-veterinario/{{ $sCity['slug'] }}" class="text-xs font-semibold px-3 py-1.5 rounded-full bg-[#F4F7FC] border border-[#D9E2F2] text-[#15213B] hover:border-[#6D28D9] hover:text-[#6D28D9] transition">
                        Software Veterinario {{ $sCity['name'] }}
                    </a>
                    @endforeach
                </div>
            </section>
        @endif
    </main>

    <!-- Footer Oficial -->
    <footer class="bg-[#080B20] border-t border-[#111936] py-8 {{ $isBioLabPost ? 'pb-28 sm:pb-24' : '' }} text-center text-xs text-slate-400">
        <div class="max-w-4xl mx-auto px-4 space-y-1">
            <p class="text-white font-semibold">AviPetApp · Software con IA para veterinarias</p>
            <p class="text-[#35DDF5]">Más inteligencia. Más bienestar. Más futuro.</p>
            <div class="pt-3 flex flex-wrap justify-center gap-4 text-[11px] text-slate-300">
                <a href="/" class="hover:text-[#35DDF5]">Inicio</a>
                <a href="/software-planes-salud-veterinaria" class="hover:text-[#35DDF5]">Software Planes de Salud Veterinarios</a>
                <a href="/carnet-vacunacion-digital-mascotas-qr" class="hover:text-[#35DDF5]">Carnet Digital Mascotas QR</a>
                <a href="/crear-clinica-veterinaria-gratis" class="hover:text-[#35DDF5]">Prueba Gratis 15 Días</a>
                <a href="/salud-mascotas" class="hover:text-[#35DDF5]">Guías por Raza y Ciudad</a>
                <a href="/biolab/dermo-gut-superboost" class="hover:text-[#35DDF5]">AVIPET BioLab® ($69.900)</a>
            </div>
        </div>
    </footer>

    @if($isBioLabPost)
    <!-- Barra Flotante Fija de Compra Contraentrega AVIPET BioLab® (Móvil + Escritorio) -->
    <div id="biolab-sticky-cta" class="fixed bottom-0 left-0 right-0 z-50 bg-slate-950/95 backdrop-blur-md border-t-2 border-emerald-400/60 shadow-[0_-10px_30px_rgba(0,0,0,0.35)] px-3 sm:px-6 py-2.5 sm:py-3">
        <div class="max-w-4xl mx-auto flex items-center justify-between gap-2 sm:gap-4">
            <div class="flex items-center gap-2.5 min-w-0">
                <img src="/images/biolab/hero-estudio-1-bolsa.webp" alt="AVIPET BioLab $69.900" class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl object-cover border border-emerald-400/50 bg-white shrink-0">
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5">
                        <span class="text-xs sm:text-sm font-black text-white truncate">AVIPET BioLab®</span>
                        <span class="text-xs sm:text-sm font-black text-emerald-400 whitespace-nowrap">$69.900</span>
                    </div>
                    <p class="text-[10px] sm:text-xs text-slate-300 truncate">🚚 Envío Gratis · Pagas en casa al recibir</p>
                </div>
            </div>
            <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                <a href="/biolab/dermo-gut-superboost" class="px-3 sm:px-4 py-2 sm:py-2.5 bg-emerald-400 hover:bg-emerald-300 text-slate-950 font-black text-[11px] sm:text-xs rounded-xl shadow-md transition whitespace-nowrap">
                    Pedir Hoy →
                </a>
                <a href="{{ $biolabWaUrl }}" target="_blank" rel="noopener noreferrer" class="px-2.5 sm:px-3.5 py-2 sm:py-2.5 bg-emerald-700 hover:bg-emerald-600 text-white font-extrabold text-[11px] sm:text-xs rounded-xl border border-emerald-400/40 transition whitespace-nowrap">
                    📲 <span class="hidden sm:inline">Pedir por </span>WhatsApp
                </a>
                <button type="button" aria-label="Cerrar barra de compra" onclick="document.getElementById('biolab-sticky-cta').remove()" class="p-1.5 text-slate-400 hover:text-white text-sm leading-none ml-0.5 cursor-pointer">
                    ✕
                </button>
            </div>
        </div>
    </div>
    @endif

</body>
</html>
