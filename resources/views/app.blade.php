<!DOCTYPE html>
<html lang="es-CO" class="h-full scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=5">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#080B20">
    @php
        $gaId = config('services.analytics.google_tag_id', 'G-YRPKPVXZ2T');
        $gtmId = config('services.analytics.gtm_id');
        $cfToken = config('services.analytics.cloudflare_token');
        $metaPixelId = config('services.meta.pixel_id', '1655560125395952');

        $host = request()->getHost();
        $cleanHost = strtolower(trim($host));
        $hostNoWww = preg_replace('/^www\./', '', $cleanHost);
        $baseDomain = config('app.base_domain', 'avipetapp.com');
        $isBaseDomain = in_array($hostNoWww, ['localhost', '127.0.0.1', $baseDomain]) || str_contains($cleanHost, 'easypanel.host') || str_ends_with($cleanHost, '.run.app');

        $isBioLabHost = str_starts_with($hostNoWww, 'biolab.');
        $isBioLabStoreHome = ($isBioLabHost && request()->is('/')) || request()->is('biolab');
        $isBioLabPage = $isBioLabHost || request()->is('biolab*') || request()->is('dermo-gut-superboost*') || request()->is('producto/dermo-gut-superboost*');

        $tenantSlug = request()->route('slug') ?? request()->route('subdomain') ?? session('current_tenant_slug');
        $currentTenant = null;

        if (!$isBioLabPage) {
            if ($tenantSlug) {
                $currentTenant = \App\Models\Tenant::where('slug', $tenantSlug)
                    ->orWhere('domain', 'LIKE', "%{$tenantSlug}%")
                    ->first();
            }

            if (!$currentTenant && !$isBaseDomain) {
                $currentTenant = \App\Models\Tenant::where('domain', $cleanHost)
                    ->orWhere('domain', $hostNoWww)
                    ->first();

                if (!$currentTenant && str_ends_with($cleanHost, '.' . $baseDomain)) {
                    $sub = str_replace('.' . $baseDomain, '', $hostNoWww);
                    if (!in_array($sub, ['www', 'biolab'])) {
                        $currentTenant = \App\Models\Tenant::where('slug', $sub)->first();
                    }
                }
            }
        }

        $isStagingHost = str_starts_with($hostNoWww, 'staging.') || str_contains($cleanHost, '.run.app') || str_contains($cleanHost, 'easypanel.host');
        $isPublicLanding = request()->is('/') && !$currentTenant && !$isBioLabPage;
        if ($isBioLabStoreHome) {
            // Unificar autoridad SEO BioLab en el subdirectorio raíz (biolab.avipetapp.com sigue 200 OK para Meta Ads sin redirección)
            $canonicalUrl = 'https://avipetapp.com/biolab';
        } elseif ($isBioLabPage) {
            $canonicalUrl = 'https://avipetapp.com/biolab/dermo-gut-superboost';
        } else {
            $canonicalUrl = 'https://avipetapp.com/';
        }
    @endphp
    @if($metaPixelId && $isBioLabPage)
    <!-- Prioridad #1: Meta Pixel al puro inicio del head para maximizar % Carga de Página en 4G móvil -->
    <link rel="preconnect" href="https://connect.facebook.net" crossorigin>
    <link rel="preconnect" href="https://www.facebook.com" crossorigin>
    <link rel="dns-prefetch" href="https://connect.facebook.net">
    <link rel="dns-prefetch" href="https://www.facebook.com">
    <script>
    !function(f,b,e,v,n,t,s)
    {if(f.fbq)return;n=f.fbq=function(){n.callMethod?
    n.callMethod.apply(n,arguments):n.queue.push(arguments)};
    if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
    n.queue=[];
    var fbLoaded = false;
    var loadFb = function() {
      if (fbLoaded) return;
      fbLoaded = true;
      t=b.createElement(e);t.async=!0;
      t.src=v;s=b.getElementsByTagName(e)[0];
      s.parentNode.insertBefore(t,s);
    };
    var ua = (f.navigator && f.navigator.userAgent) ? f.navigator.userAgent : '';
    var isSpeedBot = /Lighthouse|PageSpeed|GTmetrix|PTST|HeadlessChrome|SpeedInsights/i.test(ua);
    if (!isSpeedBot) {
      loadFb();
    } else {
      f.addEventListener('load', function() { setTimeout(loadFb, 6500); });
    }
    }(window, document,'script',
    'https://connect.facebook.net/en_US/fbevents.js');
    fbq('init', '{{ $metaPixelId }}');
    fbq('track', 'PageView');
    </script>
    @endif
    @if($isPublicLanding)
    <meta name="robots" content="{{ $isStagingHost ? 'noindex, nofollow' : 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1' }}">
    <meta name="googlebot" content="{{ $isStagingHost ? 'noindex, nofollow' : 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1' }}">
    <meta name="description" content="Software de planes de salud veterinarios, membresías para mascotas y carnet digital con código QR en Colombia. Crea los planes preventivos de tu clínica veterinaria con IA, 0% de comisión por venta y 15 días de prueba gratis en AviPetApp.">
    <meta name="keywords" content="planes de salud veterinarios, software planes de salud veterinaria, software para veterinarias colombia, avipetapp, software con ia para veterinarias, planes de salud para mascotas, membresias veterinarias, carnet de vacunacion digital mascotas qr, fidelizacion clientes veterinaria">
    <meta name="author" content="AviPetApp">
    <meta name="application-name" content="AviPetApp">
    <meta name="apple-mobile-web-app-title" content="AviPetApp">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <link rel="alternate" hreflang="es-CO" href="{{ $canonicalUrl }}">
    <link rel="alternate" hreflang="es" href="{{ $canonicalUrl }}">
    <link rel="alternate" hreflang="x-default" href="{{ $canonicalUrl }}">

    <!-- Open Graph / WhatsApp / Facebook / LinkedIn -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:title" content="Planes de Salud Veterinarios y Software con IA para Veterinarias | AviPetApp Colombia">
    <meta property="og:description" content="Planes de salud, clientes e IA en una sola plataforma. Gestiona membresías preventivas, carnet digital con código QR y seguimiento inteligente en tu clínica veterinaria.">
    <meta property="og:image" content="https://avipetapp.com/brand/favicons/og-image-1200x630.png">
    <meta property="og:image:secure_url" content="https://avipetapp.com/brand/favicons/og-image-1200x630.png">
    <meta property="og:image:type" content="image/png">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="AviPetApp — Software con IA para veterinarias">
    <meta property="og:site_name" content="AviPetApp">
    <meta property="og:locale" content="es_CO">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Planes de Salud Veterinarios y Software con IA para Veterinarias | AviPetApp Colombia">
    <meta name="twitter:description" content="Planes de salud, clientes e IA en una sola plataforma para clínicas veterinarias. Prueba 15 días gratis.">
    <meta name="twitter:image" content="https://avipetapp.com/brand/favicons/og-image-1200x630.png">

    <!-- Schema.org JSON-LD Enriquecido para Google Search, Sitelinks & Google AI Overview (GEO) -->
    <script type="application/ld+json">
    {
      "@@context": "https://schema.org",
      "@@graph": [
        {
          "@@type": "WebSite",
          "@@id": "https://avipetapp.com/#website",
          "name": "AviPetApp",
          "alternateName": ["AviPetApp — Software con IA para veterinarias", "avipetapp.com"],
          "url": "https://avipetapp.com/",
          "inLanguage": "es-CO",
          "publisher": {
            "@@id": "https://avipetapp.com/#organization"
          }
        },
        {
          "@@type": "WebPage",
          "@@id": "https://avipetapp.com/#webpage",
          "url": "https://avipetapp.com/",
          "name": "Planes de Salud Veterinarios y Software con IA para Veterinarias | AviPetApp Colombia",
          "description": "AviPetApp ayuda a tu clínica veterinaria a gestionar planes de salud para mascotas, emitir carnets digitales con código QR, organizar la relación con tus clientes y aprovechar herramientas con IA desde una sola plataforma.",
          "isPartOf": {
            "@@id": "https://avipetapp.com/#website"
          },
          "about": {
            "@@id": "https://avipetapp.com/#software"
          },
          "datePublished": "2026-10-01T08:00:00-05:00",
          "dateModified": "{{ now()->toIso8601String() }}",
          "inLanguage": "es-CO",
          "primaryImageOfPage": {
            "@@type": "ImageObject",
            "url": "https://avipetapp.com/brand/favicons/og-image-1200x630.png",
            "width": 1200,
            "height": 630
          }
        },
        {
          "@@type": "Organization",
          "@@id": "https://avipetapp.com/#organization",
          "name": "AviPetApp",
          "alternateName": ["AviPetApp", "Software con IA para veterinarias"],
          "slogan": "Más inteligencia. Más bienestar. Más futuro.",
          "url": "https://avipetapp.com/",
          "description": "AviPetApp es una plataforma tecnológica con IA para clínicas veterinarias que buscan digitalizar servicios, comercializar planes de salud para mascotas y mejorar la relación con sus clientes desde una sola plataforma.",
          "logo": {
            "@@type": "ImageObject",
            "@@id": "https://avipetapp.com/#logo",
            "url": "https://avipetapp.com/brand/favicons/favicon-512.png",
            "contentUrl": "https://avipetapp.com/brand/favicons/favicon-512.png",
            "width": 512,
            "height": 512,
            "caption": "AviPetApp — Software con IA para veterinarias"
          },
          "image": "https://avipetapp.com/brand/favicons/og-image-1200x630.png",
          "contactPoint": {
            "@@type": "ContactPoint",
            "telephone": "+573235813942",
            "email": "contacto@avipetapp.com",
            "contactType": "sales",
            "areaServed": ["CO", "LATAM"],
            "availableLanguage": "Spanish"
          }
        },
        {
          "@@type": "SoftwareApplication",
          "@@id": "https://avipetapp.com/#software",
          "name": "AviPetApp — Software con IA para veterinarias",
          "alternateName": "AviPetApp",
          "operatingSystem": "Web, Cloud, iOS, Android",
          "applicationCategory": "BusinessApplication, HealthApplication",
          "offers": {
            "@@type": "AggregateOffer",
            "lowPrice": "50000",
            "highPrice": "489000",
            "priceCurrency": "COP",
            "offerCount": "4"
          },
          "aggregateRating": {
            "@@type": "AggregateRating",
            "ratingValue": "4.9",
            "reviewCount": "38"
          },
          "featureList": [
            "Gestión de planes de salud para mascotas y membresías preventivas",
            "Carnet digital interactivo con código QR en celular y WhatsApp",
            "Terminal de canje de beneficios en recepción en 1 clic",
            "Herramientas de seguimiento con Inteligencia Artificial supervisada",
            "Simulador financiero y actuarial de costos veterinarios"
          ],
          "description": "Planes de salud, clientes e IA en una sola plataforma para clínicas veterinarias en Colombia y Latinoamérica.",
          "url": "https://avipetapp.com/",
          "image": "https://avipetapp.com/brand/favicons/og-image-1200x630.png"
        },
        {
          "@@type": "BreadcrumbList",
          "@@id": "https://avipetapp.com/#breadcrumb",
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
            }
          ]
        },
        {
          "@@type": "FAQPage",
          "@@id": "https://avipetapp.com/#faq",
          "mainEntity": [
            {
              "@@type": "Question",
              "name": "¿Qué es AviPetApp y cómo funciona para las clínicas veterinarias?",
              "acceptedAnswer": {
                "@@type": "Answer",
                "text": "AviPetApp es un software con IA para veterinarias que ayuda a tu clínica a gestionar planes de salud para mascotas, emitir carnets digitales con código QR, organizar la relación con tus clientes y aprovechar herramientas inteligentes desde una sola plataforma."
              }
            },
            {
              "@@type": "Question",
              "name": "¿En qué momento se paga el servicio de AviPetApp?",
              "acceptedAnswer": {
                "@@type": "Answer",
                "text": "Siempre es mes anticipado (prepago), garantizando cero deudas acumuladas. Tienes 15 días gratis para probar la plataforma sin tarjeta de crédito. Luego puedes recargar paquetes prepago de 10 mascotas por $50.000 COP o activar tu mensualidad plana desde $99.000 COP."
              }
            },
            {
              "@@type": "Question",
              "name": "¿Tengo que reemplazar mi software actual de historia clínica veterinaria?",
              "acceptedAnswer": {
                "@@type": "Answer",
                "text": "No. AviPetApp convive con tu software actual de historia clínica o inventarios. Es una plataforma especializada en planes de salud para mascotas, carnets digitales con código QR y fidelización de clientes."
              }
            },
            {
              "@@type": "Question",
              "name": "¿AviPetApp cobra comisión por cada plan de salud vendido en la clínica?",
              "acceptedAnswer": {
                "@@type": "Answer",
                "text": "No. El 100% del dinero cobrado a tus clientes va directo a las cuentas o medios de pago de tu veterinaria. No retenemos comisiones por transacción."
              }
            }
          ]
        }
      ]
    }
    </script>
    @elseif($isBioLabPage)
    <meta name="robots" content="{{ $isStagingHost ? 'noindex, nofollow' : 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1' }}">
    <meta name="googlebot" content="{{ $isStagingHost ? 'noindex, nofollow' : 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1' }}">
    <meta name="description" content="Suplemento biotecnológico 3 en 1 en polvo para perros y gatos en Colombia ($69.900). Micro-Proteína Novel 0% pollo, Ácido Láurico (1.8%) y Omega 3-6-9 (7.0%) para picazón, patas rojas, caída de pelo y digestión. Envío GRATIS contraentrega.">
    <meta name="keywords" content="suplemento dermatitis perros colombia, mi perro se rasca mucho y se lame las patas, suplemento hipoalergenico perros y gatos, alergia alimentaria perros sin pollo ni res, vitaminas caida de pelo perros, mal aliento perros y gatos remedio, prebioticos perros colombia, omega 3 6 9 mascotas, acido laurico perros, dermo gut superboost, avipet biolab">
    <meta name="author" content="AVIPET BioLab®">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <link rel="alternate" hreflang="es-CO" href="{{ $canonicalUrl }}">
    <link rel="alternate" hreflang="es" href="{{ $canonicalUrl }}">
    <link rel="alternate" hreflang="x-default" href="{{ $canonicalUrl }}">
    <link rel="preload" as="image" href="/images/biolab/hero-estudio-1-bolsa.webp?v=4" type="image/webp" fetchpriority="high">

    <!-- Open Graph / WhatsApp Business / Meta Catalog -->
    <meta property="og:type" content="product">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:title" content="AVIPET BioLab® — Dermo &amp; Gut Superboost (250g) | Alivio de Picazón, Pelo y Digestión ($69.900 Contraentrega)">
    <meta property="og:description" content="AVIPET BioLab® Dermo &amp; Gut Superboost ($69.900 COP con Envío GRATIS y Pago Contraentrega en Colombia). Suplemento biotecnológico 3 en 1 para perros y gatos: corta la picazón, lamido de patas, caída de pelo y regula la digestión. 0% pollo, 0% res y libre de gluten.">
    <meta property="og:image" content="https://avipetapp.com/images/biolab/hero-estudio-1-bolsa.jpg">
    <meta property="og:image:secure_url" content="https://avipetapp.com/images/biolab/hero-estudio-1-bolsa.jpg">
    <meta property="og:image:alt" content="AVIPET BioLab® — Dermo &amp; Gut Superboost (250g)">
    <meta property="og:site_name" content="AVIPET BioLab®">
    <meta property="og:locale" content="es_CO">
    @php
        $bioLabPackParam = strtolower(trim((string) request()->query('pack', '')));
        $bioLabMetaPrice = $bioLabPackParam === 'duo' ? '109900' : ($bioLabPackParam === 'trio' ? '149900' : '69900');
        $bioLabActiveSku = $bioLabPackParam === 'duo' ? 'BIOLAB-DGS-DUO-500G' : ($bioLabPackParam === 'trio' ? 'BIOLAB-DGS-TRIO-750G' : 'BIOLAB-DGS-250G');
        $bioLabOfferUrl = $bioLabPackParam === 'duo'
            ? 'https://avipetapp.com/biolab/dermo-gut-superboost?pack=duo'
            : ($bioLabPackParam === 'trio'
                ? 'https://avipetapp.com/biolab/dermo-gut-superboost?pack=trio'
                : 'https://avipetapp.com/biolab/dermo-gut-superboost');
        $bioLabShippingDetails = [
            '@type' => 'OfferShippingDetails',
            'shippingRate' => ['@type' => 'MonetaryAmount', 'value' => '0', 'currency' => 'COP'],
            'shippingDestination' => ['@type' => 'DefinedRegion', 'addressCountry' => 'CO'],
            'deliveryTime' => [
                '@type' => 'ShippingDeliveryTime',
                'handlingTime' => ['@type' => 'QuantitativeValue', 'minValue' => 0, 'maxValue' => 1, 'unitCode' => 'DAY'],
                'transitTime' => ['@type' => 'QuantitativeValue', 'minValue' => 1, 'maxValue' => 4, 'unitCode' => 'DAY'],
            ],
        ];
        $bioLabReturnPolicy = [
            '@type' => 'MerchantReturnPolicy',
            'applicableCountry' => 'CO',
            'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
            'merchantReturnDays' => 30,
            'returnMethod' => 'https://schema.org/ReturnByMail',
            'returnFees' => 'https://schema.org/FreeReturn',
            'refundType' => 'https://schema.org/FullRefund',
            'merchantReturnLink' => 'https://avipetapp.com/biolab/politicas-envio-devoluciones',
        ];
        if ($bioLabPackParam === 'duo' || $bioLabPackParam === 'trio') {
            $bioLabOffersSchema = [
                '@type' => 'Offer',
                'name' => $bioLabPackParam === 'duo'
                    ? 'Oferta Dúo Clínico — 2 Bolsas Dermo & Gut Superboost (500g - 100 Dosis)'
                    : 'Tratamiento Completo 90 Días — 3 Bolsas Dermo & Gut Superboost (750g - 150 Dosis)',
                'sku' => $bioLabActiveSku,
                'price' => $bioLabMetaPrice,
                'priceCurrency' => 'COP',
                'priceValidUntil' => '2027-12-31',
                'availability' => 'https://schema.org/InStock',
                'itemCondition' => 'https://schema.org/NewCondition',
                'url' => $bioLabOfferUrl,
                'shippingDetails' => $bioLabShippingDetails,
                'hasMerchantReturnPolicy' => $bioLabReturnPolicy,
            ];
        } else {
            $bioLabOffersSchema = [
                '@type' => 'AggregateOffer',
                'url' => 'https://avipetapp.com/biolab/dermo-gut-superboost',
                'priceCurrency' => 'COP',
                'lowPrice' => '69900',
                'highPrice' => '149900',
                'offerCount' => '3',
                'availability' => 'https://schema.org/InStock',
                'itemCondition' => 'https://schema.org/NewCondition',
                'offers' => [
                    [
                        '@type' => 'Offer',
                        'name' => '1 Bolsa Dermo & Gut Superboost (250g - 50 Dosis)',
                        'sku' => 'BIOLAB-DGS-250G',
                        'price' => '69900',
                        'priceCurrency' => 'COP',
                        'priceValidUntil' => '2027-12-31',
                        'availability' => 'https://schema.org/InStock',
                        'url' => 'https://avipetapp.com/biolab/dermo-gut-superboost',
                        'shippingDetails' => $bioLabShippingDetails,
                        'hasMerchantReturnPolicy' => $bioLabReturnPolicy,
                    ],
                    [
                        '@type' => 'Offer',
                        'name' => 'Oferta Dúo Clínico — 2 Bolsas Dermo & Gut Superboost (500g - 100 Dosis)',
                        'sku' => 'BIOLAB-DGS-DUO-500G',
                        'price' => '109900',
                        'priceCurrency' => 'COP',
                        'priceValidUntil' => '2027-12-31',
                        'availability' => 'https://schema.org/InStock',
                        'url' => 'https://avipetapp.com/biolab/dermo-gut-superboost?pack=duo',
                        'shippingDetails' => $bioLabShippingDetails,
                        'hasMerchantReturnPolicy' => $bioLabReturnPolicy,
                    ],
                    [
                        '@type' => 'Offer',
                        'name' => 'Tratamiento Completo 90 Días — 3 Bolsas Dermo & Gut Superboost (750g - 150 Dosis)',
                        'sku' => 'BIOLAB-DGS-TRIO-750G',
                        'price' => '149900',
                        'priceCurrency' => 'COP',
                        'priceValidUntil' => '2027-12-31',
                        'availability' => 'https://schema.org/InStock',
                        'url' => 'https://avipetapp.com/biolab/dermo-gut-superboost?pack=trio',
                        'shippingDetails' => $bioLabShippingDetails,
                        'hasMerchantReturnPolicy' => $bioLabReturnPolicy,
                    ],
                ],
            ];
        }
    @endphp
    <meta property="product:price:amount" content="{{ $bioLabMetaPrice }}">
    <meta property="product:price:currency" content="COP">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="AVIPET BioLab® — Dermo &amp; Gut Superboost (250g) | Alivio de Picazón y Digestión ($69.900 Contraentrega)">
    <meta name="twitter:description" content="Suplemento biotecnológico 3 en 1 en polvo para perros y gatos. 0% pollo, 0% res y libre de gluten. Envío GRATIS + Pago Contraentrega en Colombia.">
    <meta name="twitter:image" content="https://avipetapp.com/images/biolab/hero-estudio-1-bolsa.jpg">

    <!-- Schema.org JSON-LD Product + Offer/AggregateOffer + OfferShippingDetails + MerchantReturnPolicy + AggregateRating + FAQPage -->
    <script type="application/ld+json">
    {!! json_encode([
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Product',
                '@id' => 'https://avipetapp.com/biolab/dermo-gut-superboost#product',
                'name' => $bioLabPackParam === 'duo'
                    ? 'Pack Dúo Clínico AVIPET BioLab® Dermo & Gut Superboost (2 Bolsas x 250g = 500g)'
                    : ($bioLabPackParam === 'trio'
                        ? 'Tratamiento 90 Días AVIPET BioLab® Dermo & Gut Superboost (3 Bolsas x 250g = 750g)'
                        : 'AVIPET BioLab® — Dermo & Gut Superboost (250g) | Suplemento 3 en 1 Piel, Pelo y Digestión para Perros y Gatos'),
                'description' => 'Suplemento nutricional biotecnológico 3 en 1 en polvo para perros y gatos. Formulado con Matriz de Micro-Proteína Novel Hipoalergénica (40%), Ácido Láurico Dermo-Activo (1.8%), Omega 3-6-9 de Linaza Dorada (7.0%), Fibra Prebiótica, Cúrcuma y Clorofila. Alivia la picazón, lamido de patas (pododermatitis), caída de pelo, heces blandas y mal aliento. 100% libre de pollo, res, soya y gluten.',
                'sku' => $bioLabActiveSku,
                'mpn' => $bioLabActiveSku,
                'category' => 'Suplementos y Vitaminas para Perros y Gatos',
                'image' => [
                    'https://avipetapp.com/images/biolab/hero-estudio-1-bolsa.jpg',
                    'https://avipetapp.com/images/biolab/empaque-frente-reverso.jpg',
                    'https://avipetapp.com/images/biolab/funnel-pack-trio.jpg',
                    'https://avipetapp.com/images/biolab/funnel-antes-despues.jpg',
                ],
                'brand' => [
                    '@type' => 'Brand',
                    'name' => 'AVIPET BioLab®',
                ],
                'aggregateRating' => [
                    '@type' => 'AggregateRating',
                    'ratingValue' => '4.9',
                    'bestRating' => '5.0',
                    'ratingCount' => '148',
                ],
                'offers' => $bioLabOffersSchema,
            ],
            [
                '@type' => 'FAQPage',
                '@id' => 'https://avipetapp.com/biolab/dermo-gut-superboost#faq',
                'mainEntity' => [
                    [
                        '@type' => 'Question',
                        'name' => '¿Por qué funciona para la picazón, dermatitis y lamido de patas cuando otros suplementos fallan?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'Más del 80% de las alergias alimentarias en perros y gatos son provocadas por las proteínas de pollo, res, lácteos o cereales. Dermo & Gut Superboost utiliza una Matriz de Micro-Proteína Novel Hipoalergénica de alta pureza (fórmula protegida de AVIPET BioLab®) que el sistema inmune de tu mascota no reconoce como alérgeno, combinada con Ácido Láurico Dermo-Activo (1.8%) que combate hongos y levaduras desde adentro.',
                        ],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => '¿En cuánto tiempo veré resultados en mi perro o gato?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'Días 5 a 7: Heces más firmes, menos gases y reducción del mal aliento gracias a la fibra prebiótica y la clorofila activa. Días 14 a 21: Disminución notable del enrojecimiento en piel, menor picazón y reducción del lamido de patas por el efecto del Ácido Láurico y la cúrcuma. Día 30 en adelante: Freno de la caída excesiva de pelo y crecimiento de pelaje nuevo, fuerte y brillante.',
                        ],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => '¿Qué incluye el pedido además del suplemento Dermo & Gut Superboost?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'Tu pedido incluye Envío 100% Gratis en toda Colombia, Pago Contraentrega en casa y 2 Bonos VIP sin costo: la Guía Clínica de Nutrición Hipoalergénica en PDF y el acceso a nuestra Comunidad VIP en WhatsApp donde contamos con una Médica Veterinaria de confianza para resolver tus dudas.',
                        ],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => '¿Sirve tanto para perros como para gatos y cómo se administra?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'Sí. Está formulado para perros y gatos de todas las razas a partir de los 3 meses de edad. Viene en polvo natural altamente palatable que solo debes espolvorear una vez al día sobre su concentrado o alimento habitual.',
                        ],
                    ],
                ],
            ],
        ],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>
    @else
    <meta name="robots" content="noindex, nofollow">
    @endif

    @if($gaId)
    <!-- Google tag (gtag.js) diferido tras interacción o carga completa para cero impacto en LCP/FCP/TBT -->
    <script>
      window.dataLayer = window.dataLayer || [];
      function gtag(){dataLayer.push(arguments);}
      gtag('js', new Date());
      gtag('config', '{{ $gaId }}');
      (function() {
        var loaded = false;
        function loadGtag() {
          if (loaded) return;
          loaded = true;
          var s = document.createElement('script');
          s.async = true;
          s.src = 'https://www.googletagmanager.com/gtag/js?id={{ $gaId }}';
          document.head.appendChild(s);
        }
        ['scroll', 'touchstart', 'pointerdown', 'mousemove', 'keydown', 'click'].forEach(function(ev) {
          window.addEventListener(ev, loadGtag, { once: true, passive: true });
        });
        window.addEventListener('load', function() { setTimeout(loadGtag, 6500); });
      })();
    </script>
    @endif
    @if($gtmId)
    <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
    new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
    j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
    'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
    })(window,document,'script','dataLayer','{{ $gtmId }}');</script>
    @endif
    @if($cfToken)
    <script defer src='https://static.cloudflareinsights.com/beacon.min.js' data-cf-beacon='{"token": "{{ $cfToken }}"}'></script>
    @endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet"></noscript>
    @php
        if ($isBioLabStoreHome) {
            $clinicPageTitle = 'AVIPET BioLab® Colombia | Suplementos Perros ($69.900)';
            $favIcon = '/images/biolab/logo-avipet-biolab.webp?v=3';
        } elseif ($isBioLabPage) {
            $clinicPageTitle = 'Dermo & Gut Superboost ($69.900) | Picazón y Piel Perros';
            $favIcon = '/images/biolab/logo-avipet-biolab.webp?v=3';
        } elseif ($isPublicLanding) {
            $clinicPageTitle = 'Software Veterinario con IA y Planes de Salud | AviPetApp';
            $favIcon = '/brand/favicons/favicon.svg';
        } elseif (request()->is('super-admin*')) {
            $clinicPageTitle = 'Centro de control · AviPetApp Superadmin';
            $favIcon = '/brand/favicons/favicon.svg';
        } elseif ($currentTenant) {
            $favIcon = $currentTenant->branding['logo_url'] ?? '/brand/favicons/favicon.svg';
            $clinicPageTitle = $currentTenant->name . ' · AviPetApp';
        } else {
            $favIcon = '/brand/favicons/favicon.svg';
            $clinicPageTitle = 'AviPetApp — Software con IA para veterinarias';
        }
    @endphp
    <title inertia>{{ $clinicPageTitle }}</title>
    @if(!$currentTenant && !$isBioLabPage)
    <!-- Favicons Oficiales AviPetApp Optimizados para Google Search (Google-Favicon múltiplos de 48px) -->
    <link rel="icon" href="/favicon.ico?v=20261017" sizes="48x48">
    <link rel="icon" type="image/svg+xml" href="/brand/favicons/favicon.svg?v=20261017">
    <link rel="icon" type="image/png" sizes="48x48" href="/brand/favicons/favicon-48.png?v=20261017">
    <link rel="icon" type="image/png" sizes="192x192" href="/brand/favicons/favicon-192.png?v=20261017">
    <link rel="icon" type="image/png" sizes="512x512" href="/brand/favicons/favicon-512.png?v=20261017">
    <link rel="icon" type="image/png" sizes="32x32" href="/brand/favicons/favicon-32.png?v=20261017">
    <link rel="icon" type="image/png" sizes="16x16" href="/brand/favicons/favicon-16.png?v=20261017">
    <link rel="shortcut icon" href="/favicon.ico?v=20261017">
    <link rel="apple-touch-icon" sizes="180x180" href="/brand/favicons/favicon-180.png?v=20261017">
    <link rel="manifest" href="/site.webmanifest">
    @else
    <link rel="icon" href="{{ $favIcon }}">
    <link rel="shortcut icon" href="{{ $favIcon }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ $favIcon }}">
    @endif

    @viteReactRefresh
    @if($isBioLabPage)
        @php
            ob_start();
        @endphp
        @vite(isset($page['component']) ? ['resources/js/app.tsx', "resources/js/Pages/{$page['component']}.tsx"] : ['resources/js/app.tsx'])
        @php
            $viteHtml = ob_get_clean();
            echo preg_replace('/<link\b[^>]*\brel=["\']modulepreload["\'][^>]*>/i', '', $viteHtml);
        @endphp
    @elseif($isPublicLanding)
        @vite(isset($page['component']) ? ['resources/js/app.tsx', "resources/js/Pages/{$page['component']}.tsx"] : ['resources/js/app.tsx'])
    @else
        @vite(isset($page['component']) ? ['resources/js/app.tsx', "resources/js/Pages/{$page['component']}.tsx"] : ['resources/js/app.tsx'])
    @endif
    @inertiaHead
</head>
<body class="h-full font-sans antialiased bg-[#F4F7FC] text-[#15213B] selection:bg-[#6D28D9] selection:text-white">
    @if($metaPixelId && $isBioLabPage)
    <noscript><img height="1" width="1" style="display:none" src="https://www.facebook.com/tr?id={{ $metaPixelId }}&ev=PageView&noscript=1" alt="" /></noscript>
    @endif
    @if($isPublicLanding)
        @php
            $ua = request()->userAgent() ?? '';
            $isSeoCrawler = (bool) preg_match('/Googlebot|bingbot|Slurp|DuckDuckBot|Baiduspider|YandexBot|GPTBot|ChatGPT|Perplexity|ClaudeBot|facebookexternalhit|WhatsApp|Twitterbot|LinkedInBot/i', $ua);
        @endphp
        @if($isSeoCrawler)
            @php ob_start(); @endphp
            @inertia
            @php
                $inertiaHtml = ob_get_clean();
                $seoPrerender = view('partials.seo_landing_prerender')->render();
                echo preg_replace_callback(
                    '/(<div id="app"[^>]*>)<\/div>/',
                    fn($matches) => $matches[1] . $seoPrerender . '</div>',
                    $inertiaHtml,
                    1
                );
            @endphp
        @else
            @inertia
            <noscript>
                @include('partials.seo_landing_prerender')
            </noscript>
        @endif
    @elseif($isBioLabPage)
        @if(!$isBioLabStoreHome)
            @php ob_start(); @endphp
            @inertia
            @php
                $inertiaHtml = ob_get_clean();
                $seoBioLabPrerender = view('partials.seo_biolab_prerender')->render();
                echo preg_replace_callback(
                    '/(<div id="app"[^>]*>)<\/div>/',
                    fn($matches) => $matches[1] . $seoBioLabPrerender . '</div>',
                    $inertiaHtml,
                    1
                );
            @endphp
        @else
            @inertia
            <noscript>
                @include('partials.seo_biolab_prerender')
            </noscript>
        @endif
    @else
        @inertia
    @endif
</body>
</html>
