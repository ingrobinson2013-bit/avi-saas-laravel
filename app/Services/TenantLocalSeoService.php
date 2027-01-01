<?php

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Support\Str;

class TenantLocalSeoService
{
    /**
     * Determina si un tenant puede indexarse en Google.
     * Bloquea automáticamente subdominios/tenants de prueba, demo, staging o inactivos
     * para evitar dilución de calidad del dominio raíz avipetapp.com.
     */
    public static function isIndexableTenant(Tenant $tenant, ?string $host = null): bool
    {
        if (!$tenant->is_active) {
            return false;
        }

        $cleanHost = strtolower(trim((string) ($host ?? request()->getHost())));
        if (
            str_starts_with($cleanHost, 'staging.')
            || str_starts_with($cleanHost, 'test.')
            || str_starts_with($cleanHost, 'demo.')
            || str_contains($cleanHost, 'easypanel.host')
            || str_contains($cleanHost, '.run.app')
        ) {
            return false;
        }

        $slug = strtolower(trim((string) $tenant->slug));
        $name = strtolower(trim((string) $tenant->name));

        if (
            preg_match('/^(test|demo|staging|prueba|pruebas|ejemplo|sandbox|qa|dev|temp)([-_0-9].*)?$/i', $slug)
            || preg_match('/[-_](test|demo|staging|prueba|sandbox)$/i', $slug)
            || in_array($name, ['test', 'demo', 'prueba', 'pruebas', 'clinica prueba', 'test clinic'], true)
        ) {
            return false;
        }

        return true;
    }

    /**
     * Extrae contexto de marca blanca y ubicación real de la clínica (con soporte piloto y aislamiento multi-tenant).
     */
    public static function getTenantContext(Tenant $tenant): array
    {
        $isPilot = ($tenant->slug === 'vet-pet-patitas');
        $canonicalRoot = rtrim($tenant->base_url, '/') . '/';
        $rawCity = trim((string) ($tenant->branding['city'] ?? ($isPilot ? 'Cajicá, Cundinamarca' : '')));
        $cityParts = array_values(array_filter(array_map('trim', explode(',', $rawCity))));
        $cityShort = $cityParts[0] ?? '';
        $region = $cityParts[1] ?? ($isPilot ? 'Cundinamarca' : 'Colombia');
        $citySlug = $cityShort !== '' ? Str::slug($cityShort) : '';

        $brandName = trim((string) ($tenant->branding['brand_name'] ?? $tenant->name ?? 'Clínica Veterinaria'));
        $shortBrand = $isPilot ? 'Vet-Pet Patitas' : Str::limit($brandName, 24, '');
        $address = trim((string) ($tenant->branding['address'] ?? ($isPilot ? 'Calle 7 # 4-73 Este' : 'Sede Principal')));
        $phone = trim((string) ($tenant->branding['phone'] ?? ($isPilot ? '3508742543' : '')));
        $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
        $cleanPhoneFormatted = $cleanPhone !== ''
            ? (str_starts_with($cleanPhone, '57') ? $cleanPhone : '57' . $cleanPhone)
            : '';

        $phoneDisplay = $cleanPhone !== '' && strlen($cleanPhone) === 10
            ? substr($cleanPhone, 0, 3) . ' ' . substr($cleanPhone, 3, 3) . ' ' . substr($cleanPhone, 6)
            : ($phone ?: 'WhatsApp');

        $zones = $isPilot
            ? ['Centro de Cajicá', 'Capellanía', 'Calahorra', 'El Canelón', 'Gran Colombia', 'Chuntame', 'Río Frío', 'Chía', 'Sabana Norte']
            : ($cityShort !== '' ? [$cityShort, "Sectores cercanos a {$cityShort}", 'Atención en consultorio y a domicilio'] : ['Atención en consultorio y a domicilio']);

        $areaServed = $isPilot
            ? ['Cajicá', 'Chía', 'Sabana Norte', 'Cundinamarca']
            : array_values(array_filter([$cityShort, $region]));

        return [
            'is_pilot' => $isPilot,
            'canonical_root' => $canonicalRoot,
            'fav_icon' => $canonicalRoot . 'clinic-favicon.webp',
            'brand_name' => $brandName,
            'short_brand' => $shortBrand,
            'city_full' => $rawCity ?: 'Colombia',
            'city_short' => $cityShort,
            'city_slug' => $citySlug,
            'region' => $region,
            'address' => $address,
            'phone' => $phone,
            'phone_display' => $phoneDisplay,
            'clean_phone' => $cleanPhone,
            'clean_phone_formatted' => $cleanPhoneFormatted,
            'primary_color' => $tenant->branding['primary_color'] ?? ($isPilot ? '#0080ff' : '#0D9488'),
            'secondary_color' => $tenant->branding['secondary_color'] ?? ($isPilot ? '#d437b5' : '#0B1120'),
            'logo_url' => $tenant->branding['logo_url'] ?? ($isPilot ? 'https://pub-9b11349c37334765ad3e31861c78458f.r2.dev/tenants/logos/01M1WM7VP4PYQVQ7P0GBWK1RPW.webp' : null),
            'hero_image' => $tenant->branding['hero_image_url'] ?? ($isPilot ? 'https://pub-9b11349c37334765ad3e31861c78458f.r2.dev/tenants/heroes/01M1FEY7TJ5HDAE20YXX3X46G4.webp' : 'https://images.unsplash.com/photo-1548767797-d8c844163c4c?w=900&auto=format&fit=crop&q=80'),
            'zones' => $zones,
            'area_served' => $areaServed,
            'hours_label' => $tenant->branding['hours'] ?? 'Lunes a Sábado: 8:00 a.m. – 7:00 p.m.',
            'email' => $tenant->branding['email'] ?? ($isPilot ? 'contacto@vetpetpatitas.com' : 'contacto@avipetapp.com'),
            'google_tag_id' => $tenant->branding['google_tag_id'] ?? config('services.analytics.google_tag_id', 'G-YRPKPVXZ2T'),
        ];
    }

    /**
     * Catálogo dinámico de 5 páginas de servicios locales SEO por clínica.
     */
    public static function getServicesForTenant(Tenant $tenant): array
    {
        $ctx = self::getTenantContext($tenant);
        $c = $ctx['city_short'];
        $inCity = $c !== '' ? " en {$c}" : '';
        $citySuffix = $ctx['city_slug'] !== '' ? "-{$ctx['city_slug']}" : '';
        $brand = $ctx['brand_name'];
        $short = $ctx['short_brand'];
        $addr = $ctx['address'];
        $waLabel = $ctx['phone_display'];
        $pilotExtra = $ctx['is_pilot'] ? ' y Chía' : '';

        return [
            'veterinaria-a-domicilio' => [
                'key' => 'veterinaria-a-domicilio',
                'slug' => 'veterinaria-a-domicilio' . $citySuffix,
                'url' => '/servicios/veterinaria-a-domicilio' . $citySuffix,
                'icon' => '🚗',
                'short_name' => 'Veterinaria a Domicilio',
                'card_summary' => "Atención médica veterinaria en tu hogar{$inCity}{$pilotExtra} sin estrés de traslado para perros y gatos.",
                'seo_title' => "Veterinaria a Domicilio{$inCity} | {$short}",
                'meta_description' => "★ 4.8 · Veterinaria a domicilio{$inCity}{$pilotExtra} con {$short} ({$addr}). Consultas, vacunas, desparasitación y toma de muestras en casa. WhatsApp {$waLabel}.",
                'keywords' => "veterinaria a domicilio {$c}, veterinario a domicilio cerca de mi, consulta veterinaria en casa {$c}, vacunas a domicilio perros gatos {$c}, {$brand}",
                'hero_badge' => "Atención Médica en Tu Hogar{$inCity}{$pilotExtra}",
                'h1' => "Veterinaria a Domicilio{$inCity}{$pilotExtra} — {$brand}",
                'intro' => "En {$brand} llevamos la consulta médica veterinaria directamente a la puerta de tu casa{$inCity}{$pilotExtra}. Ideal para gatos que se estresan en el guacal, cachorros sin esquema completo de vacunas, perros mayores con movilidad reducida o familias con varias mascotas.",
                'highlights' => [
                    ['icon' => '🩺', 'title' => 'Consulta Médica General en Casa', 'desc' => "Examen físico completo, auscultación cardiopulmonar, control de temperatura, valoración dermatológica y formulación profesional sin salir de casa{$inCity}."],
                    ['icon' => '💉', 'title' => 'Vacunación y Desparasitación a Domicilio', 'desc' => 'Aplicación con cadena de frío verificada para perros y gatos (Séxtuple, Rabia, KC, Triple Felina y Leucemia) con actualización inmediata en su Carnet Digital QR.'],
                    ['icon' => '🧪', 'title' => 'Toma de Muestras y Laboratorio', 'desc' => 'Recolección de muestras de sangre, coprológico y raspados de piel en la tranquilidad de tu hogar para diagnósticos rápidos y confiables.'],
                    ['icon' => '🐱', 'title' => 'Manejo Cat-Friendly Sin Estrés', 'desc' => 'Evita el trauma del transporte en felinos y perros ansiosos atendiendo a tu mascota en su ambiente seguro junto a su familia.'],
                ],
                'steps' => [
                    ['num' => '01', 'title' => 'Escríbenos por WhatsApp', 'desc' => "Indícanos tu dirección{$inCity}{$pilotExtra}, especie (perro o gato) y motivo de consulta."],
                    ['num' => '02', 'title' => 'Confirmamos Hora de Llegada', 'desc' => 'Coordinamos la franja horaria de visita el mismo día o programada según disponibilidad médica.'],
                    ['num' => '03', 'title' => 'Atención y Carnet Digital QR', 'desc' => 'El médico veterinario atiende a tu mascota en casa y actualiza su historial y carnet digital en tu celular.'],
                ],
                'plan_note' => "Si tu mascota está afiliada a los Planes de Salud Preventiva de {$brand}, puedes acceder a controles médicos, vacunas incluidas y tarifas preferenciales en visitas programadas.",
                'wa_message' => "Hola {$brand}, quiero solicitar servicio de veterinaria a domicilio{$inCity}{$pilotExtra} para mi mascota.",
                'faqs' => [
                    [
                        'q' => "¿En qué zonas prestan servicio de veterinaria a domicilio{$inCity}?",
                        'a' => "Atendemos en " . implode(', ', $ctx['zones']) . ". Puedes confirmar cobertura exacta y disponibilidad hoy mismo escribiendo a nuestro WhatsApp {$waLabel}.",
                    ],
                    [
                        'q' => '¿Qué procedimientos puede realizar el veterinario a domicilio?',
                        'a' => 'Realizamos consulta médica general, vacunación con cadena de frío, desparasitación interna y externa, curaciones menores, aplicación de medicamentos, certificados médicos y toma de muestras de laboratorio.',
                    ],
                    [
                        'q' => '¿También atienden gatos a domicilio?',
                        'a' => 'Sí. El servicio a domicilio es especialmente recomendado para gatos, ya que evita el estrés del guacal y el traslado en vehículo, permitiendo un examen más tranquilo y preciso.',
                    ],
                    [
                        'q' => "¿Cuál es el horario y sede principal de {$short}{$inCity}?",
                        'a' => "Nuestra sede está en {$addr}" . ($c !== '' ? ", {$c}" : '') . ". Atendemos {$ctx['hours_label']}. Agenda domicilio o cita en consultorio al WhatsApp {$waLabel}.",
                    ],
                ],
            ],

            'vacunacion-perros-gatos' => [
                'key' => 'vacunacion-perros-gatos',
                'slug' => 'vacunacion-perros-gatos' . $citySuffix,
                'url' => '/servicios/vacunacion-perros-gatos' . $citySuffix,
                'icon' => '💉',
                'short_name' => 'Vacunación y Desparasitación',
                'card_summary' => "Esquemas completos de vacunación para cachorros, perros adultos y gatos{$inCity} con Carnet Digital QR.",
                'seo_title' => "Vacunación Perros y Gatos{$inCity} | {$short}",
                'meta_description' => "★ 4.8 · Vacunación para perros y gatos{$inCity} en {$short} ({$addr}). Séxtuple, Rabia, KC, Triple Felina, desparasitación y Carnet Digital QR. WhatsApp {$waLabel}.",
                'keywords' => "vacunacion perros {$c}, vacunacion para gatos {$c}, vacunas cachorros {$c}, desparasitacion mascotas {$c}, carnet de vacunacion digital, {$brand}",
                'hero_badge' => "Biológicos Certificados · Cadena de Frío{$inCity}",
                'h1' => "Vacunación para Perros y Gatos{$inCity} — {$brand}",
                'intro' => "Mantén protegido a tu perro o gato contra enfermedades virales prevenibles con el esquema médico de vacunación y desparasitación de {$brand}{$inCity}. Cada dosis aplicada se registra en su Carnet Digital QR con recordatorios automáticos para que nunca se te pase un refuerzo.",
                'highlights' => [
                    ['icon' => '🐶', 'title' => 'Esquema Completo Canino', 'desc' => 'Parvovirus, Moquillo, Hepatitis, Leptospira (Polivalente / Séxtuple), Antirrábica y Tos de las Perreras (KC) para cachorros y refuerzo anual de adultos.'],
                    ['icon' => '🐱', 'title' => 'Esquema Completo Felino', 'desc' => 'Triple Felina (Panleucopenia, Rinotraqueitis, Calicivirus), Leucemia Felina (previa prueba) y Rabia para gatos indoor y outdoor.'],
                    ['icon' => '🛡️', 'title' => 'Desparasitación Interna y Externa', 'desc' => 'Protocolos trimestrales ajustados al peso exacto de tu mascota contra parásitos gastrointestinales, pulgas, garrapatas y ácaros.'],
                    ['icon' => '📱', 'title' => 'Carnet de Vacunación Digital con Código QR', 'desc' => 'Olvídate del carnet de papel perdido: lleva el certificado de vacunas con lote, fecha y firma médica siempre disponible en tu celular y WhatsApp.'],
                ],
                'steps' => [
                    ['num' => '01', 'title' => 'Valoración Pre-Vacunal', 'desc' => 'Revisamos temperatura, estado general y desparasitación previa antes de aplicar cualquier biológico.'],
                    ['num' => '02', 'title' => 'Aplicación Segura', 'desc' => "Usamos biológicos de laboratorios certificados con cadena de frío controlada en consultorio{$inCity} o a domicilio."],
                    ['num' => '03', 'title' => 'Registro QR + Recordatorio', 'desc' => 'Actualizamos su Carnet Digital QR y te avisamos por WhatsApp antes de la próxima fecha de refuerzo.'],
                ],
                'plan_note' => "Todas las vacunas anuales esenciales y desparasitaciones periódicas pueden quedar cubiertas dentro de los Planes de Salud Preventiva de {$brand} con una cuota mensual fija.",
                'wa_message' => "Hola {$brand}, quiero consultar precios y agendar vacunación o desparasitación{$inCity} para mi mascota.",
                'faqs' => [
                    [
                        'q' => '¿A qué edad se debe iniciar la vacunación de un cachorro o gatito?',
                        'a' => 'Generalmente la primera desparasitación se realiza desde los 30–45 días y la primera vacuna entre las 6 y 8 semanas de vida, siguiendo refuerzos cada 21 días hasta completar el esquema inicial.',
                    ],
                    [
                        'q' => "¿Puedo vacunar a mi perro o gato a domicilio{$inCity}?",
                        'a' => "Sí. Llevamos los biológicos en nevera médica certificada hasta tu hogar{$inCity}{$pilotExtra} para evitar que los cachorros sin vacunas se expongan en la calle.",
                    ],
                    [
                        'q' => '¿Qué pasa si perdí el carnet de vacunación de cartón de mi mascota?',
                        'a' => "En {$brand} evaluamos su historial y creamos su Carnet Digital QR en tu WhatsApp para que nunca vuelvas a perder sus fechas de vacunación ni al viajar ni al entrar a guarderías.",
                    ],
                    [
                        'q' => '¿Los Planes de Salud incluyen el esquema anual de vacunas?',
                        'a' => "Sí. Nuestros planes de salud preventiva (membresías mensuales) incluyen las vacunas anuales esenciales, desparasitación y controles médicos programados en {$brand}.",
                    ],
                ],
            ],

            'profilaxis-dental' => [
                'key' => 'profilaxis-dental',
                'slug' => 'profilaxis-dental' . $citySuffix,
                'url' => '/servicios/profilaxis-dental' . $citySuffix,
                'icon' => '🦷',
                'short_name' => 'Odontología y Profilaxis Dental',
                'card_summary' => "Limpieza dental con ultrasonido para perros y gatos{$inCity}: elimina sarro, gingivitis y mal aliento.",
                'seo_title' => "Profilaxis Dental Perros{$inCity} | {$short}",
                'meta_description' => "★ 4.8 · Profilaxis y odontología veterinaria para perros y gatos{$inCity} en {$short} ({$addr}). Limpieza dental con ultrasonido y protocolo seguro. WhatsApp {$waLabel}.",
                'keywords' => "profilaxis perros {$c}, limpieza dental perros {$c}, odontologia para perros {$c}, profilaxis para gatos {$c}, mal aliento perros sarro, {$brand}",
                'hero_badge' => "Odontología Veterinaria con Ultrasonido{$inCity}",
                'h1' => "Profilaxis Dental y Odontología para Perros y Gatos{$inCity} — {$brand}",
                'intro' => "El mal aliento y el sarro amarillo en los dientes de tu perro o gato no son solo un problema estético: las bacterias de la enfermedad periodontal pueden afectar corazón, riñones e hígado. En {$brand}{$inCity} realizamos profilaxis dental veterinaria con ultrasonido bajo protocolo médico seguro.",
                'highlights' => [
                    ['icon' => '✨', 'title' => 'Detartraje con Ultrasonido Profesional', 'desc' => 'Remoción profunda de placa bacteriana y cálculo dental (sarro) supra y subgingival sin dañar el esmalte dental.'],
                    ['icon' => '🔬', 'title' => 'Valoración Pre-Anestésica Responsable', 'desc' => 'Evaluación clínica previa y recomendación de exámenes de laboratorio en pacientes adultos o senior para máxima seguridad durante el procedimiento.'],
                    ['icon' => '🌬️', 'title' => 'Alivio de Halitosis y Gingivitis', 'desc' => 'Pulido dental final que deja la superficie lisa para retardar la formación de nueva placa y eliminar el mal aliento de raíz.'],
                    ['icon' => '🐱', 'title' => 'Odontología Canina y Felina', 'desc' => 'Atención especializada para razas pequeñas propensas al sarro (Poodle, Shih Tzu, Yorkshire, Pinscher) y gatos con gingivoestomatitis.'],
                ],
                'steps' => [
                    ['num' => '01', 'title' => 'Valoración Oral en Consulta', 'desc' => 'Evaluamos el grado de sarro (Grado I a IV), salud de encías y piezas móviles para entregarte un presupuesto claro.'],
                    ['num' => '02', 'title' => 'Protocolo Seguro con Ultrasonido', 'desc' => 'Realizamos la profilaxis dental bajo monitoreo continuo de signos vitales y pulido protector.'],
                    ['num' => '03', 'title' => 'Plan de Cuidado en Casa', 'desc' => 'Te entregamos recomendaciones de higiene oral y seguimiento para mantener sus dientes limpios por más tiempo.'],
                ],
                'plan_note' => "Con las membresías y Planes de Salud Preventiva de {$brand} accedes a valoraciones odontológicas de control y descuentos exclusivos en profilaxis dental anual.",
                'wa_message' => "Hola {$brand}, quiero agendar una valoración para profilaxis dental{$inCity} para mi mascota.",
                'faqs' => [
                    [
                        'q' => '¿Cada cuánto tiempo necesita profilaxis dental un perro o gato?',
                        'a' => 'En razas pequeñas y medianas suele recomendarse una profilaxis cada 12 meses; en razas grandes cada 12 a 18 meses, según la acumulación de sarro evaluada en consulta veterinaria.',
                    ],
                    [
                        'q' => '¿La profilaxis dental veterinaria requiere anestesia?',
                        'a' => 'Sí, para limpiar de forma indolora debajo de la encía (donde vive la bacteria que causa pérdida dental) y proteger la vía aérea del agua del ultrasonido. Siempre realizamos valoración médica previa.',
                    ],
                    [
                        'q' => '¿Qué señales indican que mi perro o gato necesita limpieza dental urgente?',
                        'a' => 'Mal aliento persistente, encías muy rojas o sangrantes, sarro café o amarillo pegado a las muelas, babeo excesivo o dificultad para masticar croquetas duras.',
                    ],
                    [
                        'q' => "¿Dónde puedo cotizar una profilaxis para perro o gato{$inCity}?",
                        'a' => "En {$brand} ({$addr}" . ($c !== '' ? ", {$c}" : '') . "). Escríbenos por WhatsApp al {$waLabel} indicando raza y edad de tu mascota para orientarte.",
                    ],
                ],
            ],

            'bano-peluqueria-mascotas' => [
                'key' => 'bano-peluqueria-mascotas',
                'slug' => 'bano-peluqueria-mascotas' . $citySuffix,
                'url' => '/servicios/bano-peluqueria-mascotas' . $citySuffix,
                'icon' => '🛁',
                'short_name' => 'Baño y Peluquería Veterinaria',
                'card_summary' => "Baño medicado, hipoalergénico, peluquería canina y baño para gatos{$inCity} supervisado en clínica.",
                'seo_title' => "Baño y Peluquería Mascotas{$inCity} | {$short}",
                'meta_description' => "★ 4.8 · Baño para perros y gatos, baño medicado e hipoalergénico y peluquería canina{$inCity} en {$short} ({$addr}). Citas WhatsApp {$waLabel}.",
                'keywords' => "bano para perros {$c}, bano para gatos veterinaria {$c}, peluqueria canina {$c}, bano medicado perros {$c}, grooming veterinario {$c}, {$brand}",
                'hero_badge' => "Estética y Dermatología Veterinaria{$inCity}",
                'h1' => "Baño y Peluquería para Perros y Gatos{$inCity} — {$brand}",
                'intro' => "Un buen baño no solo deja a tu mascota oliendo delicioso: protege su barrera dérmica. En {$brand}{$inCity} ofrecemos baño cosmético, baño medicado dermatológico, peluquería por raza y baño especializado para gatos en un entorno clínico higiénico y libre de maltrato.",
                'highlights' => [
                    ['icon' => '🧴', 'title' => 'Baño Hipoalergénico y Medicado', 'desc' => 'Champús dermatológicos para perros con alergias, picazón, caspa, seborrea o piel sensible, siguiendo tiempos de acción clínicos.'],
                    ['icon' => '✂️', 'title' => 'Peluquería Profesional por Raza', 'desc' => 'Cortes higiénicos y estéticos a tijera o máquina para Poodle, Shih Tzu, Schnauzer, Yorkshire, Pomerania, Golden y razas mestizas.'],
                    ['icon' => '🐱', 'title' => 'Baño Especializado para Gatos', 'desc' => 'Manejo paciente y respetuoso con agua temperada y secado de bajo ruido para felinos de pelo largo o corto.'],
                    ['icon' => '🐾', 'title' => 'Higiene Completa Incluida', 'desc' => 'Limpieza de oídos, corte y limado de uñas, despeje de almohadillas plantares y drenaje preventivo según necesidad clínica.'],
                ],
                'steps' => [
                    ['num' => '01', 'title' => 'Reserva tu Turno por WhatsApp', 'desc' => "Cuéntanos la raza, peso y si tu mascota tiene piel sensible para asignarle el tiempo adecuado{$inCity}."],
                    ['num' => '02', 'title' => 'Revisión de Piel y Manto', 'desc' => 'Verificamos nudos, oídos, pulgas o irritaciones cutáneas antes del baño para usar el producto exacto.'],
                    ['num' => '03', 'title' => 'Entrega Limpia, Seca y Feliz', 'desc' => 'Te avisamos por WhatsApp apenas esté lista para recoger (o consulta disponibilidad de ruta).'],
                ],
                'plan_note' => "Los clientes con Plan de Salud Preventiva en {$brand} disfrutan de beneficios y descuentos exclusivos en baño, estética y tratamientos dermatológicos durante todo el año.",
                'wa_message' => "Hola {$brand}, quiero agendar turno de baño o peluquería{$inCity} para mi mascota.",
                'faqs' => [
                    [
                        'q' => "¿Hacen baño para gatos en clínica veterinaria{$inCity}?",
                        'a' => "Sí. Realizamos baño higiénico y desenredado para gatos en {$brand} con protocolo tranquilo, agua tibia y productos 100% seguros para felinos.",
                    ],
                    [
                        'q' => '¿Cada cuánto se recomienda bañar a un perro?',
                        'a' => 'En perros sanos cada 20 a 30 días para no barrer los aceites naturales de su piel. En perros con dermatitis o tratamientos medicados seguimos la frecuencia indicada por el médico veterinario.',
                    ],
                    [
                        'q' => '¿Qué incluye el servicio de baño completo?',
                        'a' => 'Incluye baño con champú adecuado al tipo de piel y pelaje, secado, cepillado, corte de uñas, limpieza de oídos y despeje higiénico.',
                    ],
                    [
                        'q' => "¿Cómo reservo cita de peluquería canina{$inCity}?",
                        'a' => "Escríbenos directo al WhatsApp {$waLabel} indicando raza, tamaño y el día que prefieres venir a nuestra sede en {$addr}.",
                    ],
                ],
            ],

            'planes-salud-mascotas' => [
                'key' => 'planes-salud-mascotas',
                'slug' => 'planes-salud-mascotas' . $citySuffix,
                'url' => '/servicios/planes-salud-mascotas' . $citySuffix,
                'icon' => '💳',
                'short_name' => 'Planes de Salud Preventiva',
                'card_summary' => "Membresías mensuales para perros y gatos{$inCity} con consultas, vacunas, desparasitación y Carnet Digital QR.",
                'seo_title' => "Planes de Salud Mascotas{$inCity} | {$short}",
                'meta_description' => "★ 4.8 · Planes de salud preventiva para perros y gatos{$inCity} en {$short}. Consultas médicas, vacunas anuales, desparasitación y Carnet Digital QR. WhatsApp {$waLabel}.",
                'keywords' => "planes de salud mascotas {$c}, membresia veterinaria {$c}, plan preventivo perros gatos {$c}, carnet digital mascotas {$c}, {$brand}",
                'hero_badge' => "Cuidado Todo el Año · Carnet Digital QR{$inCity}",
                'h1' => "Planes de Salud Preventiva para Mascotas{$inCity} — {$brand}",
                'intro' => "Con los planes de salud para mascotas de {$brand}{$inCity} conviertes gastos veterinarios imprevistos en una cuota mensual predecible. Tu perro o gato recibe medicina preventiva todo el año —consultas, vacunas, desparasitación y descuentos preferenciales— administrada desde tu celular con Carnet Digital QR.",
                'highlights' => [
                    ['icon' => '🩺', 'title' => 'Consultas Médicas y Controles', 'desc' => 'Atención oportuna ante cualquier síntoma y chequeos preventivos periódicos sin postergar visitas por presupuesto.'],
                    ['icon' => '💉', 'title' => 'Esquema Preventivo al Día', 'desc' => 'Vacunación anual y desparasitaciones periódicas programadas con recordatorios automáticos a tu WhatsApp.'],
                    ['icon' => '📱', 'title' => 'Carnet Digital Interactivo con QR', 'desc' => 'Consulta en tiempo real tus beneficios disponibles, historial de atenciones y vigencia de tu membresía desde tu smartphone.'],
                    ['icon' => '💰', 'title' => 'Descuentos Preferenciales en Clínica', 'desc' => 'Tarifas especiales en profilaxis dental, laboratorio clínico, exámenes y baño para familias afiliadas.'],
                ],
                'steps' => [
                    ['num' => '01', 'title' => 'Elige tu Plan Preventivo', 'desc' => 'Compara nuestros planes mensuales o anuales según la edad y necesidades de tu perro o gato.'],
                    ['num' => '02', 'title' => 'Afiliación Digital en 2 Minutos', 'desc' => "Registra a tu mascota en línea desde nuestra vitrina de {$short} sin papeleos complejos."],
                    ['num' => '03', 'title' => 'Recibe tu Carnet QR al Instante', 'desc' => 'Presenta tu código QR en recepción o en visitas a domicilio para canjear tus beneficios en 1 clic.'],
                ],
                'plan_note' => "Los planes de salud de {$brand} son programas de bienestar y medicina preventiva administrados directamente por nuestra clínica veterinaria (no son seguros financieros).",
                'wa_message' => "Hola {$brand}, quiero información sobre los Planes de Salud Preventiva para mi mascota{$inCity}.",
                'faqs' => [
                    [
                        'q' => "¿Qué diferencia hay entre un plan de salud de {$short} y una póliza de accidentes?",
                        'a' => "Nuestros planes son membresías directas de medicina preventiva y bienestar en {$brand}: están diseñados para usarse todos los meses (vacunas, desparasitación, consultas de control y descuentos) sin reembolsos lentos ni intermediarios.",
                    ],
                    [
                        'q' => '¿Puedo afiliar perros y gatos de cualquier raza?',
                        'a' => 'Sí. Contamos con planes pensados tanto para cachorros y gatitos como para adultos y mascotas mayores de cualquier raza.',
                    ],
                    [
                        'q' => '¿Cómo verifico qué beneficios me quedan disponibles cada mes?',
                        'a' => 'Cada mascota afiliada recibe su Carnet Digital con código QR en WhatsApp donde puedes ver en vivo tus beneficios disponibles y el historial de servicios canjeados.',
                    ],
                    [
                        'q' => "¿Cómo activo el plan de salud para mi mascota{$inCity}?",
                        'a' => "Puedes afiliarla directamente desde nuestra página principal o escribiendo al WhatsApp {$waLabel} para ayudarte a elegir el plan ideal.",
                    ],
                ],
            ],
        ];
    }

    /**
     * Resuelve cualquier slug de servicio (exacto o sin sufijo de ciudad) para evitar 404 si la clínica edita su ciudad.
     */
    public static function resolveService(Tenant $tenant, string $requestedSlug): ?array
    {
        $services = self::getServicesForTenant($tenant);
        $cleanReq = strtolower(trim($requestedSlug));

        foreach ($services as $service) {
            if ($service['slug'] === $cleanReq) {
                return [
                    'service' => $service,
                    'needs_redirect' => false,
                    'all_services' => $services,
                    'context' => self::getTenantContext($tenant),
                ];
            }
        }

        // Fallback amigable si falta o cambió el sufijo de ciudad (redirige 301 al slug canónico actual)
        foreach ($services as $key => $service) {
            if ($cleanReq === $key || str_starts_with($cleanReq, $key . '-')) {
                return [
                    'service' => $service,
                    'needs_redirect' => ($service['slug'] !== $cleanReq),
                    'all_services' => $services,
                    'context' => self::getTenantContext($tenant),
                ];
            }
        }

        return null;
    }
}
