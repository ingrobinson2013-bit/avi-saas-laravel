@php
    $recStats = $recompraData['stats'] ?? [];
    $recCustomers = $recompraData['customers'] ?? [];
    $recSyncedLabel = $recompraData['synced_at_label'] ?? null;
    $recNeedsSync = (bool) ($recompraData['needs_sync'] ?? true);
@endphp

<!-- VIEW: MOTOR DE RECOMPRA DROPI (ENTREGADOS VERIFICADOS) -->
<div id="view-recompra" class="space-y-6 hidden">
    <!-- BARRA DE CONTROL Y SINCRONIZACIÓN DROPI -->
    <div class="bg-white border border-slate-200 rounded-2xl p-5 flex flex-wrap items-center justify-between gap-4 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <h2 class="text-base sm:text-lg font-bold tracking-tight text-[#15213B]">
                    Motor de recompra automática (Dropi verificado)
                </h2>
                <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-teal-50 text-[#0F766E] border border-teal-200">
                    Solo clientes ENTREGADOS · CPA $0
                </span>
            </div>
            <p class="text-xs text-[#5C6B85] mt-1">
                Cruza automáticamente las entregas reales de Dropi y calcula el momento exacto en que se agota el suplemento (día 27+ para 1 bolsa, día 50+ para Pack Dúo, día 75+ para Trío).
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <span id="dropi-sync-label" class="text-xs text-[#5C6B85] tabular-nums">
                @if($recSyncedLabel)
                    Última sync Dropi: <strong class="text-[#15213B]">{{ $recSyncedLabel }}</strong>
                @else
                    Sin sincronizar aún
                @endif
            </span>
            <button
                type="button"
                id="btn-sync-dropi"
                onclick="syncDropiOrdersNow(false)"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#6D28D9] hover:bg-[#5B21B6] text-white font-semibold text-xs sm:text-sm transition cursor-pointer"
            >
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
                <span>Sincronizar Dropi ahora</span>
            </button>
        </div>
    </div>

    <!-- KPI RESUMEN RECOMPRA -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
            <span class="text-xs font-medium text-[#5C6B85]">Entregados en Dropi (90 d)</span>
            <div class="text-3xl font-bold tracking-tight text-[#15213B] mt-2 tabular-nums">
                {{ $recStats['delivered_orders'] ?? 0 }}
            </div>
            <p class="text-xs text-[#5C6B85] mt-1.5 tabular-nums">
                {{ $recStats['unique_customers'] ?? 0 }} clientes únicos · Tasa entrega: <strong class="text-[#0F766E]">{{ $recStats['delivered_rate_pct'] ?? 0 }}%</strong>
            </p>
        </div>

        <div class="bg-white border border-slate-200 border-l-4 border-l-[#0F9F9A] rounded-2xl p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
            <span class="text-xs font-medium text-[#5C6B85]">Listos para recompra hoy</span>
            <div class="text-3xl font-bold tracking-tight text-[#0F766E] mt-2 tabular-nums">
                {{ $recStats['ready_count'] ?? 0 }}
            </div>
            <p class="text-xs text-[#5C6B85] mt-1.5">
                En ventana ideal con cupón <strong class="text-[#15213B]">VIP10 (10% OFF)</strong>
            </p>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
            <span class="text-xs font-medium text-[#5C6B85]">Próximos 7 días</span>
            <div class="text-3xl font-bold tracking-tight text-[#B45309] mt-2 tabular-nums">
                {{ $recStats['upcoming_count'] ?? 0 }}
            </div>
            <p class="text-xs text-[#5C6B85] mt-1.5 tabular-nums">
                Contactados ya: <strong class="text-[#15213B]">{{ $recStats['contacted_count'] ?? 0 }}</strong>
            </p>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
            <span class="text-xs font-medium text-[#5C6B85]">Ingreso potencial (CPA $0)</span>
            <div class="text-2xl sm:text-3xl font-bold tracking-tight text-[#6D28D9] mt-2 tabular-nums">
                ${{ number_format($recStats['potential_revenue_cop'] ?? 0, 0, ',', '.') }}
            </div>
            <p class="text-xs text-[#5C6B85] mt-1.5">
                Estimado al 40% conversión en Pack Dúo VIP
            </p>
        </div>
    </div>

    <!-- FILTROS Y BUSCADOR -->
    <div class="flex flex-wrap items-center justify-between gap-3 bg-white border border-slate-200 rounded-2xl p-3.5 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
        <div class="flex flex-wrap items-center gap-1.5" id="recompra-filter-bar">
            <button type="button" data-filter="ready" onclick="filterRecompraCards('ready')" class="rec-filter-btn px-3 py-1.5 rounded-lg text-xs font-semibold bg-[#15213B] text-white cursor-pointer">
                Listos hoy ({{ $recStats['ready_count'] ?? 0 }})
            </button>
            <button type="button" data-filter="upcoming" onclick="filterRecompraCards('upcoming')" class="rec-filter-btn px-3 py-1.5 rounded-lg text-xs font-medium bg-slate-100 text-[#5C6B85] hover:text-[#15213B] cursor-pointer">
                Próximos 7 d ({{ $recStats['upcoming_count'] ?? 0 }})
            </button>
            <button type="button" data-filter="all" onclick="filterRecompraCards('all')" class="rec-filter-btn px-3 py-1.5 rounded-lg text-xs font-medium bg-slate-100 text-[#5C6B85] hover:text-[#15213B] cursor-pointer">
                Todos entregados ({{ $recStats['unique_customers'] ?? 0 }})
            </button>
            <button type="button" data-filter="contacted" onclick="filterRecompraCards('contacted')" class="rec-filter-btn px-3 py-1.5 rounded-lg text-xs font-medium bg-slate-100 text-[#5C6B85] hover:text-[#15213B] cursor-pointer">
                Contactados ({{ $recStats['contacted_count'] ?? 0 }})
            </button>
        </div>
        <div class="w-full sm:w-64">
            <input
                type="search"
                id="recompra-search-input"
                oninput="applyRecompraFilters()"
                placeholder="Buscar nombre, celular o ciudad..."
                class="w-full rounded-lg bg-[#F8FAFD] border border-slate-200 px-3 py-1.5 text-xs text-[#15213B] focus:outline-none focus:border-[#6D28D9] focus:bg-white"
            >
        </div>
    </div>

    <!-- LISTADO DE CLIENTES ENTREGADOS -->
    @if(count($recCustomers) === 0)
        <div class="bg-white border border-slate-200 rounded-2xl p-10 text-center space-y-3">
            <p class="text-sm font-semibold text-[#15213B]">Aún no se han cargado las entregas desde Dropi.</p>
            <p class="text-xs text-[#5C6B85]">Pulsa <strong>Sincronizar Dropi ahora</strong> para traer todos los pedidos en estado ENTREGADO y activar los enlaces de recompra.</p>
            <button
                type="button"
                onclick="syncDropiOrdersNow(false)"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#6D28D9] hover:bg-[#5B21B6] text-white font-semibold text-xs transition cursor-pointer"
            >
                Sincronizar Dropi ahora
            </button>
        </div>
    @else
        <div id="recompra-empty-filter" class="hidden bg-white border border-slate-200 rounded-2xl p-8 text-center text-xs text-[#5C6B85]">
            No hay clientes en esta categoría con el filtro actual. Prueba la pestaña <strong>Todos entregados</strong>.
        </div>
        <div id="recompra-cards-grid" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach($recCustomers as $rc)
                @php
                    $stageBadge = match($rc['stage']) {
                        'ready' => ['label' => 'Listo para recompra', 'cls' => 'bg-teal-50 text-[#0F766E] border-teal-200', 'border' => 'border-l-[#0F9F9A]'],
                        'upcoming' => ['label' => 'Próximo a recompra', 'cls' => 'bg-amber-50 text-[#B45309] border-amber-200', 'border' => 'border-l-amber-500'],
                        'contacted' => ['label' => 'Contactado', 'cls' => 'bg-violet-50 text-[#6D28D9] border-violet-200', 'border' => 'border-l-[#6D28D9]'],
                        default => ['label' => 'En uso reciente', 'cls' => 'bg-slate-100 text-[#5C6B85] border-slate-200', 'border' => 'border-l-slate-300'],
                    };
                    $searchIndex = strtolower($rc['customer_name'] . ' ' . $rc['customer_phone'] . ' ' . $rc['city'] . ' ' . $rc['latest_order_id']);
                @endphp
                <article
                    class="recompra-card bg-white border border-slate-200 border-l-4 {{ $stageBadge['border'] }} rounded-2xl p-5 flex flex-col justify-between gap-4 shadow-[0_1px_2px_rgba(15,23,42,0.03)]"
                    data-stage="{{ $rc['stage'] }}"
                    data-search="{{ $searchIndex }}"
                    data-phone="{{ $rc['customer_phone'] }}"
                >
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-md border {{ $stageBadge['cls'] }}">
                                    {{ $stageBadge['label'] }}
                                </span>
                                <span class="text-[11px] font-semibold px-2 py-0.5 rounded-md bg-slate-100 text-[#15213B] border border-slate-200 tabular-nums">
                                    Día {{ $rc['days_since_delivery'] }} post-entrega
                                </span>
                                @if(($rc['delivered_orders_count'] ?? 1) > 1)
                                    <span class="text-[11px] font-semibold px-2 py-0.5 rounded-md bg-violet-50 text-[#6D28D9] border border-violet-200">
                                        Recurrente · {{ $rc['delivered_orders_count'] }}x
                                    </span>
                                @endif
                            </div>
                            <span class="text-xs text-[#5C6B85] tabular-nums">Dropi #{{ $rc['latest_order_id'] }}</span>
                        </div>

                        <div class="flex items-baseline justify-between gap-2 flex-wrap">
                            <h3 class="text-base font-bold text-[#15213B]">{{ $rc['customer_name'] }}</h3>
                            <span class="text-sm font-semibold text-[#0E7490] tabular-nums">{{ $rc['customer_phone'] }}</span>
                        </div>

                        <dl class="text-xs bg-[#F8FAFD] border border-slate-200/80 rounded-xl p-3.5 space-y-1.5">
                            <div class="flex items-baseline justify-between gap-2">
                                <dt class="text-[#5C6B85]">Última compra entregada</dt>
                                <dd class="font-semibold text-[#15213B] tabular-nums">{{ $rc['bag_label'] }} · ${{ number_format($rc['latest_total'], 0, ',', '.') }}</dd>
                            </div>
                            <div class="flex items-baseline justify-between gap-2">
                                <dt class="text-[#5C6B85]">Ciudad y transportadora</dt>
                                <dd class="font-medium text-[#15213B]">{{ $rc['city'] ?: 'Colombia' }} · {{ $rc['latest_carrier'] ?: 'Dropi' }}</dd>
                            </div>
                            <div class="flex items-baseline justify-between gap-2">
                                <dt class="text-[#5C6B85]">Despacho / entrega est.</dt>
                                <dd class="font-medium text-[#15213B] tabular-nums">{{ $rc['dispatch_date'] }} → {{ $rc['est_delivery_date'] }}</dd>
                            </div>
                            @if(!empty($rc['latest_tracking_code']))
                                <div class="flex items-baseline justify-between gap-2">
                                    <dt class="text-[#5C6B85]">Guía entregada</dt>
                                    <dd class="font-mono text-[11px] font-semibold text-[#0F766E]">{{ $rc['latest_tracking_code'] }}</dd>
                                </div>
                            @endif
                            @if($rc['is_contacted'] && $rc['contacted_at_label'])
                                <div class="pt-2 mt-2 border-t border-slate-200/80 flex items-center justify-between text-[11px] text-[#6D28D9] font-semibold">
                                    <span>Contactado vía {{ ucfirst($rc['contacted_channel'] ?? 'WhatsApp') }}</span>
                                    <span class="tabular-nums">{{ $rc['contacted_at_label'] }}</span>
                                </div>
                            @endif
                        </dl>
                    </div>

                    <div class="space-y-2">
                        <a
                            href="{{ $rc['wa_url'] }}"
                            target="_blank"
                            rel="noreferrer"
                            onclick="markRecompraContacted('{{ $rc['customer_phone'] }}', 'whatsapp', '{{ $rc['latest_order_id'] }}', false, null)"
                            class="w-full py-2.5 px-4 rounded-xl bg-[#0F9F9A] hover:bg-[#0D8984] text-white font-semibold text-xs sm:text-sm text-center transition flex items-center justify-center gap-2"
                        >
                            <span>Enviar recompra por WhatsApp (10% OFF)</span>
                        </a>
                        <div class="grid grid-cols-2 {{ !empty($rc['customer_email']) ? 'sm:grid-cols-3' : '' }} gap-2">
                            <button
                                type="button"
                                onclick="copyRecompraLink(@js($rc['reorder_url']), this)"
                                class="py-2 px-3 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-[#15213B] font-medium text-[11px] text-center transition cursor-pointer"
                            >
                                Copiar link 10% OFF
                            </button>
                            @if(!empty($rc['customer_email']))
                                <button
                                    type="button"
                                    onclick="sendRecompraEmailToCustomer(@js($rc['customer_email']), @js($rc['customer_phone']), @js($rc['customer_name']), @js($rc['city']), @js($rc['reorder_url']), @js($rc['latest_order_id']), this)"
                                    class="py-2 px-3 rounded-lg bg-white hover:bg-violet-50 border border-violet-200 text-[#6D28D9] font-semibold text-[11px] text-center transition cursor-pointer"
                                >
                                    Enviar correo VIP
                                </button>
                            @endif
                            <button
                                type="button"
                                onclick="markRecompraContacted('{{ $rc['customer_phone'] }}', 'manual', '{{ $rc['latest_order_id'] }}', {{ $rc['is_contacted'] ? 'true' : 'false' }}, this)"
                                class="py-2 px-3 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-[#5C6B85] font-medium text-[11px] text-center transition cursor-pointer"
                            >
                                {{ $rc['is_contacted'] ? 'Desmarcar' : 'Marcar contactado' }}
                            </button>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>

<script>
    let currentRecompraFilter = {{ ($recStats['ready_count'] ?? 0) > 0 ? "'ready'" : "'all'" }};
    const DROPI_NEEDS_AUTO_SYNC = @json($recNeedsSync);

    function filterRecompraCards(stage) {
        currentRecompraFilter = stage;
        document.querySelectorAll('.rec-filter-btn').forEach((btn) => {
            const active = btn.getAttribute('data-filter') === stage;
            btn.className = active
                ? 'rec-filter-btn px-3 py-1.5 rounded-lg text-xs font-semibold bg-[#15213B] text-white cursor-pointer'
                : 'rec-filter-btn px-3 py-1.5 rounded-lg text-xs font-medium bg-slate-100 text-[#5C6B85] hover:text-[#15213B] cursor-pointer';
        });
        applyRecompraFilters();
    }

    function applyRecompraFilters() {
        const q = (document.getElementById('recompra-search-input')?.value || '').trim().toLowerCase();
        const cards = document.querySelectorAll('.recompra-card');
        let visible = 0;
        cards.forEach((card) => {
            const st = card.getAttribute('data-stage') || '';
            const hay = card.getAttribute('data-search') || '';
            const matchStage = currentRecompraFilter === 'all' || st === currentRecompraFilter;
            const matchQuery = !q || hay.includes(q);
            const show = matchStage && matchQuery;
            card.classList.toggle('hidden', !show);
            if (show) visible++;
        });
        const emptyEl = document.getElementById('recompra-empty-filter');
        if (emptyEl) emptyEl.classList.toggle('hidden', visible > 0 || cards.length === 0);
    }

    async function syncDropiOrdersNow(silent) {
        const btn = document.getElementById('btn-sync-dropi');
        if (btn && !silent) {
            btn.disabled = true;
            btn.textContent = 'Sincronizando con Dropi...';
        }
        try {
            const res = await fetch('/biolab/dropi/sync', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ pin: BIOLAB_PIN, days: 89 }),
            });
            const data = await res.json();
            if (data.ok) {
                if (!silent) {
                    showPwaBanner('Dropi sincronizado: ' + data.delivered_orders + ' pedidos ENTREGADOS de ' + data.total_orders + ' órdenes recientes. Actualizando...');
                    setTimeout(() => window.location.reload(), 700);
                } else if (data.delivered_orders > 0 && {{ count($recCustomers) }} === 0) {
                    window.location.reload();
                }
            } else if (!silent) {
                showPwaBanner('Error sincronizando Dropi: ' + (data.error || 'intenta de nuevo'));
            }
        } catch (e) {
            if (!silent) showPwaBanner('Error de red al conectar con Dropi.');
        } finally {
            if (btn && !silent) {
                btn.disabled = false;
                btn.textContent = 'Sincronizar Dropi ahora';
            }
        }
    }

    async function markRecompraContacted(phone, channel, dropiOrderId, unmark, btn) {
        if (btn) {
            btn.disabled = true;
            btn.textContent = 'Actualizando...';
        }
        try {
            const res = await fetch('/biolab/recompra/mark', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({
                    pin: BIOLAB_PIN,
                    customer_phone: phone,
                    channel: channel,
                    dropi_order_id: dropiOrderId,
                    unmark: Boolean(unmark),
                }),
            });
            const data = await res.json();
            if (data.ok) {
                if (btn) {
                    showPwaBanner(unmark ? 'Cliente movido nuevamente a pendientes.' : 'Cliente marcado como contactado.');
                    setTimeout(() => window.location.reload(), 500);
                } else {
                    const card = document.querySelector(`.recompra-card[data-phone="${phone}"]`);
                    if (card) card.setAttribute('data-stage', 'contacted');
                }
            }
        } catch (e) {
            if (btn) btn.disabled = false;
        }
    }

    async function copyRecompraLink(url, btn) {
        try {
            await navigator.clipboard.writeText(url);
            const old = btn ? btn.textContent : '';
            if (btn) btn.textContent = 'Link copiado';
            showPwaBanner('Enlace VIP prellenado con 10% OFF copiado al portapapeles.');
            setTimeout(() => { if (btn) btn.textContent = old; }, 2200);
        } catch (e) {
            showPwaBanner('No se pudo copiar automáticamente.');
        }
    }

    async function sendRecompraEmailToCustomer(email, phone, name, city, reorderUrl, dropiOrderId, btn) {
        if (btn) {
            btn.disabled = true;
            btn.textContent = 'Enviando correo...';
        }
        try {
            const res = await fetch('/biolab/recompra/send-email', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({
                    pin: BIOLAB_PIN,
                    customer_email: email,
                    customer_phone: phone,
                    customer_name: name,
                    city: city,
                    reorder_url: reorderUrl,
                    dropi_order_id: dropiOrderId,
                }),
            });
            const data = await res.json();
            if (data.ok) {
                showPwaBanner('Correo VIP con 10% OFF enviado a ' + email + '.');
                setTimeout(() => window.location.reload(), 900);
            } else {
                if (btn) {
                    btn.disabled = false;
                    btn.textContent = 'Reintentar correo';
                }
                showPwaBanner('Error enviando correo: ' + (data.error || 'desconocido'));
            }
        } catch (e) {
            if (btn) {
                btn.disabled = false;
                btn.textContent = 'Reintentar correo';
            }
            showPwaBanner('Error de red al enviar el correo.');
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        filterRecompraCards(currentRecompraFilter);
        if (DROPI_NEEDS_AUTO_SYNC) {
            syncDropiOrdersNow(true);
        }
    });
</script>
