@php
    $gaId = config('services.analytics.google_tag_id', 'G-YRPKPVXZ2T');
    $canonicalUrl = 'https://avipetapp.com/biolab/politicas-envio-devoluciones';
@endphp
<!DOCTYPE html>
<html lang="es-CO" class="h-full bg-[#F8FAFC] text-slate-900 antialiased scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <title>Política de Envíos, Devoluciones y Reembolsos | AVIPET BioLab®</title>
    <meta name="description" content="Política oficial de envíos gratis en Colombia (1 a 4 días hábiles), devoluciones y cambios hasta 30 días, reembolsos 100%, garantía y contacto de AVIPET BioLab® (RN NODIA AI S.A.S.).">
    <meta name="robots" content="index, follow, max-snippet:-1, max-image-preview:large">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <link rel="icon" href="/images/biolab/logo-avipet-biolab.webp?v=3">

    <!-- Open Graph -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:title" content="Política de Envíos, Devoluciones y Reembolsos | AVIPET BioLab® Colombia">
    <meta property="og:description" content="Envío gratis a toda Colombia (1–4 días hábiles), pago contraentrega o anticipado, devoluciones hasta 30 días y reembolsos garantizados.">
    <meta property="og:site_name" content="AVIPET BioLab®">
    <meta property="og:locale" content="es_CO">

    <!-- Schema.org JSON-LD: WebPage + Organization + MerchantReturnPolicy + BreadcrumbList -->
    <script type="application/ld+json">
    {!! json_encode([
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'WebPage',
                '@id' => $canonicalUrl . '#webpage',
                'url' => $canonicalUrl,
                'name' => 'Política de Envíos, Devoluciones, Reembolsos y Garantía | AVIPET BioLab® Colombia',
                'inLanguage' => 'es-CO',
                'dateModified' => '2027-01-01',
            ],
            [
                '@type' => 'Organization',
                '@id' => 'https://avipetapp.com/biolab#organization',
                'name' => 'AVIPET BioLab® — RN NODIA AI S.A.S.',
                'url' => 'https://avipetapp.com/biolab',
                'email' => 'contacto@avipetapp.com',
                'telephone' => '+573235813942',
                'address' => [
                    '@type' => 'PostalAddress',
                    'addressLocality' => 'Cajicá / Bogotá',
                    'addressRegion' => 'Cundinamarca',
                    'addressCountry' => 'CO',
                ],
                'hasMerchantReturnPolicy' => [
                    '@type' => 'MerchantReturnPolicy',
                    'applicableCountry' => 'CO',
                    'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
                    'merchantReturnDays' => 30,
                    'returnMethod' => 'https://schema.org/ReturnByMail',
                    'returnFees' => 'https://schema.org/FreeReturn',
                    'refundType' => 'https://schema.org/FullRefund',
                    'merchantReturnLink' => $canonicalUrl,
                ],
            ],
            [
                '@type' => 'BreadcrumbList',
                '@id' => $canonicalUrl . '#breadcrumb',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'AVIPET BioLab®', 'item' => 'https://avipetapp.com/biolab'],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Política de Envíos, Devoluciones y Reembolsos', 'item' => $canonicalUrl],
                ],
            ],
        ],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>

    @if($gaId)
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ $gaId }}"></script>
    <script>
      window.dataLayer = window.dataLayer || [];
      function gtag(){dataLayer.push(arguments);}
      gtag('js', new Date());
      gtag('config', '{{ $gaId }}');
    </script>
    @endif

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', Arial, sans-serif; }
    </style>
</head>
<body class="min-h-full flex flex-col justify-between bg-[#F8FAFC] text-slate-900">

    <!-- Topbar -->
    <div class="bg-[#1E1446] text-white text-center py-2 px-4 text-xs font-bold">
        🇨🇴 AVIPET BioLab® Colombia · Envío Gratis ($0 COP) · Devoluciones hasta 30 Días · Soporte: +57 323 581 3942
    </div>

    <!-- Header -->
    <header class="sticky top-0 z-40 bg-white/95 backdrop-blur border-b border-slate-200">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-3">
            <a href="/biolab" class="flex items-center gap-2.5">
                <img src="/images/biolab/logo-avipet-biolab.webp?v=3" alt="AVIPET BioLab®" class="h-9 w-9 rounded-xl object-cover border border-slate-200">
                <div>
                    <span class="font-black text-base text-[#1E1446]">AVIPET <span class="text-cyan-700">BioLab®</span></span>
                    <span class="block text-[10px] font-semibold text-slate-500 -mt-1">Políticas Oficiales de Tienda</span>
                </div>
            </a>
            <div class="flex items-center gap-2">
                <a href="/biolab/dermo-gut-superboost" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-black text-xs shadow-sm transition">
                    🚚 Volver al Producto ($69.900)
                </a>
            </div>
        </div>
    </header>

    <main class="max-w-4xl mx-auto px-4 sm:px-6 py-10 flex-1 w-full space-y-8">
        <!-- Breadcrumb & Header -->
        <div>
            <nav class="text-xs font-semibold text-slate-500 flex items-center gap-1.5 mb-3">
                <a href="/biolab" class="hover:text-[#1E1446]">Tienda AVIPET BioLab®</a>
                <span>/</span>
                <span class="text-slate-900">Política de Envíos, Devoluciones y Reembolsos</span>
            </nav>
            <h1 class="text-2xl sm:text-4xl font-black text-[#1E1446] tracking-tight">
                Política de Envíos, Devoluciones, Reembolsos y Garantía
            </h1>
            <p class="text-sm text-slate-600 mt-2">
                Última actualización: <strong>1 de enero de 2027</strong> · Aplica para todas las compras realizadas en <strong>AVIPET BioLab®</strong> (<code>avipetapp.com/biolab</code> y <code>biolab.avipetapp.com</code>) en territorio de la República de Colombia.
            </p>
            <div class="flex flex-wrap gap-2 mt-4 text-xs font-bold">
                <a href="#envios" class="px-3 py-1.5 rounded-full bg-indigo-50 text-indigo-800 hover:bg-indigo-100">1. Envíos y Tiempos</a>
                <a href="#pagos" class="px-3 py-1.5 rounded-full bg-indigo-50 text-indigo-800 hover:bg-indigo-100">2. Métodos de Pago</a>
                <a href="#devoluciones" class="px-3 py-1.5 rounded-full bg-emerald-50 text-emerald-800 hover:bg-emerald-100">3. Devoluciones (30 Días)</a>
                <a href="#reembolsos" class="px-3 py-1.5 rounded-full bg-emerald-50 text-emerald-800 hover:bg-emerald-100">4. Reembolsos y Garantía</a>
                <a href="#contacto" class="px-3 py-1.5 rounded-full bg-slate-100 text-slate-800 hover:bg-slate-200">5. Contacto Oficial</a>
            </div>
        </div>

        <!-- Resumen Rápido Verificable -->
        <section class="grid grid-cols-1 sm:grid-cols-4 gap-3">
            <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
                <p class="text-[11px] font-bold uppercase text-emerald-700">Costo de Envío</p>
                <p class="text-lg font-black text-slate-900 mt-0.5">$0 COP (Gratis)</p>
                <p class="text-xs text-slate-500 mt-1">Toda Colombia sin mínimo.</p>
            </div>
            <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
                <p class="text-[11px] font-bold uppercase text-indigo-700">Tiempo de Entrega</p>
                <p class="text-lg font-black text-slate-900 mt-0.5">1 a 4 días hábiles</p>
                <p class="text-xs text-slate-500 mt-1">Despacho en 0 a 1 día hábil.</p>
            </div>
            <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
                <p class="text-[11px] font-bold uppercase text-emerald-700">Plazo Devoluciones</p>
                <p class="text-lg font-black text-slate-900 mt-0.5">30 días calendario</p>
                <p class="text-xs text-slate-500 mt-1">$0 tarifa de reposición.</p>
            </div>
            <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
                <p class="text-[11px] font-bold uppercase text-indigo-700">Reembolsos</p>
                <p class="text-lg font-black text-slate-900 mt-0.5">5 a 10 días hábiles</p>
                <p class="text-xs text-slate-500 mt-1">100% del valor pagado.</p>
            </div>
        </section>

        <!-- Cuerpo Legal Claro y Completo -->
        <article class="bg-white border border-slate-200 rounded-3xl p-6 sm:p-10 shadow-sm space-y-8 text-sm sm:text-base text-slate-700 leading-relaxed">

            <!-- 1. Envíos -->
            <section id="envios" class="space-y-3 scroll-mt-24">
                <h2 class="text-xl sm:text-2xl font-black text-[#1E1446]">1. Política de Envíos en Colombia</h2>
                <p>
                    En <strong>AVIPET BioLab®</strong> ofrecemos <strong>Envío Gratis ($0 COP)</strong> a todo el territorio nacional de Colombia (ciudades principales, áreas metropolitanas y municipios con cobertura de mensajería) a través de transportadoras aliadas certificadas (Coordinadora, Interrapidísimo, Servientrega y Envía).
                </p>
                <ul class="list-disc pl-6 space-y-1.5">
                    <li><strong>Tiempo de preparación y despacho (Handling Time):</strong> 0 a 1 día hábil. Los pedidos confirmados de lunes a viernes antes de las 3:00 p.m. (hora Colombia) se alistan y despachan el mismo día hábil; pedidos confirmados después de las 3:00 p.m., fines de semana o festivos salen el siguiente día hábil.</li>
                    <li><strong>Tiempo estimado de entrega (Transit Time):</strong>
                        <ul class="list-disc pl-6 mt-1 space-y-1">
                            <li><strong>Bogotá, Chía, Cajicá y Sabana Norte:</strong> 1 a 2 días hábiles.</li>
                            <li><strong>Medellín, Cali, Barranquilla, Bucaramanga, Pereira, Manizales y Cartagena:</strong> 2 a 3 días hábiles.</li>
                            <li><strong>Otros municipios y destinos intermedios de Colombia:</strong> 3 a 4 días hábiles.</li>
                        </ul>
                    </li>
                    <li><strong>Confirmación y rastreo:</strong> Una vez despachado tu paquete, te compartimos el número de guía y seguimiento directo a tu WhatsApp registrado.</li>
                </ul>
            </section>

            <!-- 2. Métodos de Pago -->
            <section id="pagos" class="space-y-3 pt-6 border-t border-slate-200 scroll-mt-24">
                <h2 class="text-xl sm:text-2xl font-black text-[#1E1446]">2. Métodos de Pago y Facturación</h2>
                <p>
                    Todos los precios publicados en nuestra tienda están expresados en <strong>Pesos Colombianos (COP)</strong> e incluyen envío gratis nacional:
                </p>
                <ul class="list-disc pl-6 space-y-1.5">
                    <li><strong>Pago Contraentrega (Pago al Recibir):</strong> Pagas el valor exacto de tu orden ($69.900 COP 1 bolsa, $109.900 COP Pack Dúo o $149.900 COP Pack Trío) en efectivo o transferencia directamente al mensajero cuando recibes el paquete en tu domicilio.</li>
                    <li><strong>Pago Anticipado Opcional (Nequi / Llave Bre-B / Transferencia Bancaria):</strong> Si prefieres pagar antes del despacho, puedes seleccionar esta opción al confirmar tu pedido y recibir despacho prioritario con descuento promocional vigente.</li>
                </ul>
            </section>

            <!-- 3. Devoluciones -->
            <section id="devoluciones" class="space-y-3 pt-6 border-t border-slate-200 scroll-mt-24">
                <h2 class="text-xl sm:text-2xl font-black text-[#1E1446]">3. Política de Devoluciones y Cambios (30 Días)</h2>
                <p>
                    Respaldamos la calidad de nuestros suplementos nutricionales y cumplimos íntegramente con el <strong>Estatuto del Consumidor de Colombia (Ley 1480 de 2011)</strong>. Aceptamos devoluciones y cambios dentro de los <strong>30 días calendario</strong> siguientes a la fecha de entrega del pedido:
                </p>
                <ul class="list-disc pl-6 space-y-1.5">
                    <li><strong>Producto dañado, defectuoso o error en el despacho (Garantía de Calidad):</strong> Si recibes un empaque roto, abierto, con el sello de seguridad vulnerado o un producto diferente al ordenado, realizamos el <strong>cambio inmediato o devolución del 100% sin ningún costo de envío para ti ($0 COP)</strong>.</li>
                    <li><strong>Devolución voluntaria / Derecho de Retracto:</strong> Puedes solicitar la devolución dentro de los 30 días calendario posteriores a la entrega siempre que el empaque Doypack conserve su <strong>sello hermético original sin abrir</strong> y en óptimas condiciones de conservación (por tratarse de un suplemento nutricional perecedero de consumo animal).</li>
                    <li><strong>Tarifa de reposición (Restocking fee):</strong> <strong>$0 COP</strong>. Nunca cobramos penalidades ni tarifas ocultas por procesar devoluciones.</li>
                    <li><strong>Costo de envío de retorno:</strong> <strong>Gratis ($0 COP)</strong> — coordinamos la recolección en tu domicilio o te enviamos una guía prepagada para que devuelvas el paquete sin costo.</li>
                </ul>

                <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-5 mt-4 space-y-2">
                    <h3 class="font-black text-emerald-950 text-base">¿Cómo solicitar una devolución o cambio paso a paso?</h3>
                    <ol class="list-decimal pl-5 space-y-1 text-sm text-emerald-900">
                        <li>Envía un correo a <a href="mailto:contacto@avipetapp.com" class="font-bold underline">contacto@avipetapp.com</a> o un mensaje a nuestro WhatsApp oficial <a href="https://wa.me/573235813942?text=Hola%20AVIPET%20BioLab,%20necesito%20ayuda%20con%20una%20devoluci%C3%B3n%20o%20garant%C3%ADa." target="_blank" rel="noopener noreferrer" class="font-bold underline">+57 323 581 3942</a>.</li>
                        <li>Indica tu <strong>código de orden</strong> (ej. <code>BIO-...</code>), nombre completo, motivo de la solicitud y (en caso de daño o error) una foto del empaque recibido.</li>
                        <li>En menos de <strong>24 horas hábiles</strong> confirmaremos tu solicitud y te enviaremos la guía de retorno prepagada o coordinaremos la recolección con la transportadora en tu dirección.</li>
                    </ol>
                </div>
            </section>

            <!-- 4. Reembolsos y Garantía -->
            <section id="reembolsos" class="space-y-3 pt-6 border-t border-slate-200 scroll-mt-24">
                <h2 class="text-xl sm:text-2xl font-black text-[#1E1446]">4. Política de Reembolsos y Garantía de Satisfacción</h2>
                <ul class="list-disc pl-6 space-y-1.5">
                    <li><strong>Procesamiento del reembolso:</strong> Una vez recibimos y verificamos el producto devuelto en nuestra bodega (o validamos evidencia en caso de daño en tránsito), procesamos el <strong>reembolso del 100% del dinero pagado</strong> en un plazo de <strong>5 a 10 días hábiles</strong> (y en ningún caso superior a 30 días calendario conforme a la Ley 1480 de 2011).</li>
                    <li><strong>Medio de reembolso:</strong> Transferencia directa a tu cuenta bancaria en Colombia (Bancolombia, Davivienda, Banco de Bogotá, entre otros), Nequi o Daviplata, a elección del cliente.</li>
                    <li><strong>Acompañamiento veterinario en caso de palatabilidad:</strong> Si tu mascota es exigente al probar el suplemento por primera vez, nuestro equipo y la Médica Veterinaria de nuestra comunidad te guían paso a paso con el protocolo de transición gradual con agua tibia o caldo sin sal para asegurar su aceptación.</li>
                </ul>
            </section>

            <!-- 5. Datos Oficiales de Empresa y Contacto -->
            <section id="contacto" class="space-y-4 pt-6 border-t border-slate-200 scroll-mt-24">
                <h2 class="text-xl sm:text-2xl font-black text-[#1E1446]">5. Información Legal y Canales Oficiales de Contacto</h2>
                <p>
                    <strong>AVIPET BioLab®</strong> es la división oficial de biotecnología nutricional de <strong>AviPetApp</strong>, operada legalmente en Colombia por <strong>RN NODIA AI S.A.S.</strong>
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 bg-slate-50 border border-slate-200 rounded-2xl p-5 text-sm">
                    <div class="space-y-1.5">
                        <p><strong>Empresa operadora:</strong> RN NODIA AI S.A.S.</p>
                        <p><strong>Marca comercial:</strong> AVIPET BioLab® / AviPetApp</p>
                        <p><strong>Ubicación operativa:</strong> Cajicá / Bogotá D.C., Cundinamarca, Colombia</p>
                    </div>
                    <div class="space-y-1.5">
                        <p><strong>Correo de soporte y devoluciones:</strong> <a href="mailto:contacto@avipetapp.com" class="text-indigo-700 font-bold underline">contacto@avipetapp.com</a></p>
                        <p><strong>Teléfono / WhatsApp oficial:</strong> <a href="https://wa.me/573235813942" target="_blank" rel="noopener noreferrer" class="text-emerald-700 font-bold underline">+57 323 581 3942</a></p>
                        <p><strong>Horario de atención:</strong> Lunes a Sábado, 8:00 a.m. – 6:00 p.m. (COT)</p>
                    </div>
                </div>
            </section>
        </article>
    </main>

    <footer class="bg-[#1E1446] text-indigo-200 py-8 text-xs text-center border-t border-white/10">
        <div class="max-w-4xl mx-auto px-4 space-y-2">
            <p class="text-white font-bold">© {{ date('Y') }} AVIPET BioLab® · Operado por RN NODIA AI S.A.S. · Colombia</p>
            <div class="flex flex-wrap justify-center gap-4 text-[11px]">
                <a href="/biolab" class="hover:text-white">Tienda BioLab®</a>
                <a href="/biolab/dermo-gut-superboost" class="hover:text-white">Dermo &amp; Gut Superboost ($69.900)</a>
                <a href="/biolab/politicas-envio-devoluciones" class="text-emerald-300 font-bold">Política de Envíos y Devoluciones</a>
                <a href="mailto:contacto@avipetapp.com" class="hover:text-white">contacto@avipetapp.com</a>
                <a href="/" class="hover:text-white">AviPetApp</a>
            </div>
        </div>
    </footer>
</body>
</html>
