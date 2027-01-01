@php
    $summarizeOrders = function (array $list): array {
        $counts = ['1_bolsa' => 0, '2_bolsas' => 0, '3_bolsas' => 0];
        $revenue = 0;
        $bags = 0;
        foreach ($list as $o) {
            $bid = $o['bundle_id'] ?? '1_bolsa';
            if (!isset($counts[$bid])) {
                $bid = '1_bolsa';
            }
            $counts[$bid]++;
            $revenue += (int) ($o['total_cop'] ?? 0);
            $bags += $bid === '3_bolsas' ? 3 : ($bid === '2_bolsas' ? 2 : 1);
        }
        return [
            'orders' => count($list),
            'bags' => $bags,
            'revenue' => $revenue,
            'counts' => $counts,
        ];
    };

    $ordersSummary = [
        'today' => $summarizeOrders($todayOrders ?? []),
        'all' => $summarizeOrders($allOrders ?? []),
    ];
@endphp

<!-- VIEW: COSTOS DE PRODUCCIÓN, RENTABILIDAD Y PUNTO DE EQUILIBRIO -->
<div id="view-costos" class="space-y-6 hidden">
    <!-- BARRA DE CONTROL Y GUARDADO -->
    <div class="bg-white border border-slate-200 rounded-2xl p-5 flex flex-wrap items-center justify-between gap-4 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <h2 class="text-base sm:text-lg font-bold tracking-tight text-[#15213B]">
                    Costos de producción, márgenes y punto de equilibrio
                </h2>
                <span id="fin-dirty-badge" class="hidden text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-amber-50 text-[#B45309] border border-amber-200">
                    Cambios sin guardar
                </span>
                <span id="fin-saved-badge" class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-teal-50 text-[#0F766E] border border-teal-200">
                    Sincronizado
                </span>
            </div>
            <p class="text-xs text-[#5C6B85] mt-1">
                Ajusta insumos, empaque, logística contraentrega, tasa de devoluciones, CPA de pauta y gastos fijos. Todo se recalcula al instante.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button
                type="button"
                onclick="copyFinanceSummary()"
                class="px-3.5 py-2 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-[#15213B] font-medium text-xs transition cursor-pointer"
            >
                Copiar resumen
            </button>
            <button
                type="button"
                onclick="resetFinanceConfigServer()"
                class="px-3.5 py-2 rounded-lg bg-white hover:bg-red-50 border border-slate-200 hover:border-red-200 text-[#5C6B85] hover:text-[#B91C1C] font-medium text-xs transition cursor-pointer"
            >
                Restaurar base
            </button>
            <button
                type="button"
                id="fin-save-btn"
                onclick="saveFinanceConfigServer()"
                class="px-4 py-2 rounded-lg bg-[#6D28D9] hover:bg-[#5B21B6] text-white font-semibold text-xs sm:text-sm transition cursor-pointer"
            >
                Guardar configuración
            </button>
        </div>
    </div>

    <!-- KPI RESUMEN EJECUTIVO -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
            <span class="text-xs font-medium text-[#5C6B85]">Costo producción / bolsa</span>
            <div id="kpi-cogs-bag" class="text-2xl font-bold tracking-tight text-[#15213B] mt-1.5 tabular-nums">$0</div>
            <p id="kpi-cogs-sub" class="text-[11px] text-[#5C6B85] mt-1">Materia prima + merma + empaque + M.O.</p>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
            <span class="text-xs font-medium text-[#5C6B85]">Utilidad neta (1 bolsa)</span>
            <div id="kpi-net-1bag" class="text-2xl font-bold tracking-tight text-[#0F766E] mt-1.5 tabular-nums">$0</div>
            <p id="kpi-net-1bag-sub" class="text-[11px] text-[#5C6B85] mt-1">Margen neto: 0% · CPA máx: $0</p>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
            <span class="text-xs font-medium text-[#5C6B85]">Utilidad promedio / pedido</span>
            <div id="kpi-net-blended" class="text-2xl font-bold tracking-tight text-[#6D28D9] mt-1.5 tabular-nums">$0</div>
            <p id="kpi-net-blended-sub" class="text-[11px] text-[#5C6B85] mt-1">Según mezcla de 1, 2 y 3 bolsas</p>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
            <span class="text-xs font-medium text-[#5C6B85]">Punto de equilibrio / mes</span>
            <div id="kpi-be-orders" class="text-2xl font-bold tracking-tight text-[#15213B] mt-1.5 tabular-nums">0 ped.</div>
            <p id="kpi-be-sub" class="text-[11px] text-[#5C6B85] mt-1">0 bolsas/mes · 0 ped/día</p>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
            <span class="text-xs font-medium text-[#5C6B85]">Recuperación bulto 25 kg</span>
            <div id="kpi-batch-payback" class="text-2xl font-bold tracking-tight text-[#0E7490] mt-1.5 tabular-nums">0 bolsas</div>
            <p id="kpi-batch-sub" class="text-[11px] text-[#5C6B85] mt-1">En ganancia neta real (post-envío/Ads)</p>
        </div>
    </div>

    <!-- SECCIÓN 1: FÓRMULA E INGREDIENTES (MATERIA PRIMA) -->
    <section class="bg-white border border-slate-200 rounded-2xl p-5 space-y-4 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
            <div>
                <h3 class="text-sm font-bold text-[#15213B]">1. Fórmula y materia prima por bolsa</h3>
                <p class="text-xs text-[#5C6B85] mt-0.5">
                    Costo de compra por bulto/kilo, flete de entrada y gramaje por bolsa.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <div class="flex items-center gap-1.5 bg-[#F8FAFD] border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs">
                    <span class="text-[#5C6B85] font-medium">Peso bolsa (g):</span>
                    <input type="number" id="fin-target-grams" min="1" step="1" class="w-16 bg-white border border-slate-300 rounded-md px-2 py-0.5 text-right font-semibold text-[#15213B] text-xs tabular-nums" oninput="onFinanceFieldChange()">
                </div>
                <div class="flex items-center gap-1.5 bg-[#F8FAFD] border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs">
                    <span class="text-[#5C6B85] font-medium">Merma (%):</span>
                    <input type="number" id="fin-waste-pct" min="0" max="50" step="0.5" class="w-16 bg-white border border-slate-300 rounded-md px-2 py-0.5 text-right font-semibold text-[#B45309] text-xs tabular-nums" oninput="onFinanceFieldChange()">
                </div>
                <span id="fin-grams-status" class="text-xs font-semibold px-2.5 py-1.5 rounded-lg bg-teal-50 text-[#0F766E] border border-teal-200 tabular-nums">
                    250 g / 250 g
                </span>
            </div>
        </div>

        <div class="overflow-x-auto -mx-2 px-2">
            <table class="w-full text-xs text-left border-collapse min-w-[820px]">
                <thead>
                    <tr class="text-[11px] font-semibold text-[#5C6B85] border-b border-slate-200 bg-[#F8FAFD]">
                        <th class="py-2.5 pl-2 pr-2">Ingrediente / Proveedor</th>
                        <th class="py-2.5 px-2 text-right">Compra (kg)</th>
                        <th class="py-2.5 px-2 text-right">Precio compra (COP)</th>
                        <th class="py-2.5 px-2 text-right">Flete entrada (COP)</th>
                        <th class="py-2.5 px-2 text-right">$/kg puesto</th>
                        <th class="py-2.5 px-2 text-right">g / bolsa</th>
                        <th class="py-2.5 px-2 text-right">Costo / bolsa</th>
                        <th class="py-2.5 px-2 text-right">Rinde</th>
                        <th class="py-2.5 pl-2 text-center">Lote</th>
                        <th class="py-2.5 pl-1 pr-2 text-center"></th>
                    </tr>
                </thead>
                <tbody id="fin-ingredients-tbody" class="divide-y divide-slate-100">
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-slate-100">
            <button
                type="button"
                onclick="addFinanceIngredient()"
                class="px-3 py-1.5 rounded-lg bg-white hover:bg-slate-50 border border-slate-300 text-[#15213B] font-semibold text-xs transition cursor-pointer"
            >
                + Agregar ingrediente
            </button>
            <div class="flex flex-wrap items-center gap-4 text-xs">
                <div class="text-[#5C6B85]">
                    Materia prima pura: <strong id="sum-raw-ingredients" class="text-[#15213B] tabular-nums">$0</strong>
                </div>
                <div class="text-[#5C6B85]">
                    Merma: <strong id="sum-waste-cost" class="text-[#B45309] tabular-nums">$0</strong>
                </div>
                <div class="bg-[#F4F7FC] border border-slate-200 px-3 py-1.5 rounded-lg text-[#15213B] font-bold">
                    Total fórmula / bolsa: <span id="sum-formula-total" class="text-[#6D28D9] tabular-nums">$0</span>
                </div>
            </div>
        </div>
    </section>

    <!-- SECCIÓN 2 Y 3: EMPAQUE/PRODUCCIÓN + LOGÍSTICA CONTRAENTREGA Y PAUTA -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- SECCIÓN 2: EMPAQUE Y MANO DE OBRA POR BOLSA -->
        <section class="bg-white border border-slate-200 rounded-2xl p-5 space-y-4 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
            <div class="border-b border-slate-100 pb-3.5 flex items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm font-bold text-[#15213B]">2. Empaque y mano de obra (por bolsa)</h3>
                    <p class="text-xs text-[#5C6B85] mt-0.5">Costos directos de armado y sellado por unidad de 250 g.</p>
                </div>
                <span id="sum-packaging-badge" class="text-xs font-semibold bg-teal-50 text-[#0F766E] border border-teal-200 px-2.5 py-1 rounded-lg tabular-nums">
                    $0 / bolsa
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                <label class="bg-[#F8FAFD] border border-slate-200/80 rounded-xl p-3 space-y-1">
                    <span class="text-[#5C6B85] font-medium block">Bolsa Doypack 250 g (zipper)</span>
                    <input type="number" id="fin-pkg-doypack" min="0" step="50" class="w-full bg-white border border-slate-300 rounded-lg px-3 py-1.5 font-semibold text-[#15213B] text-sm tabular-nums" oninput="onFinanceFieldChange()">
                </label>
                <label class="bg-[#F8FAFD] border border-slate-200/80 rounded-xl p-3 space-y-1">
                    <span class="text-[#5C6B85] font-medium block">Etiquetas (frente y respaldo)</span>
                    <input type="number" id="fin-pkg-labels" min="0" step="50" class="w-full bg-white border border-slate-300 rounded-lg px-3 py-1.5 font-semibold text-[#15213B] text-sm tabular-nums" oninput="onFinanceFieldChange()">
                </label>
                <label class="bg-[#F8FAFD] border border-slate-200/80 rounded-xl p-3 space-y-1">
                    <span class="text-[#5C6B85] font-medium block">Cuchara dosificadora (5 g)</span>
                    <input type="number" id="fin-pkg-scoop" min="0" step="50" class="w-full bg-white border border-slate-300 rounded-lg px-3 py-1.5 font-semibold text-[#15213B] text-sm tabular-nums" oninput="onFinanceFieldChange()">
                </label>
                <label class="bg-[#F8FAFD] border border-slate-200/80 rounded-xl p-3 space-y-1">
                    <span class="text-[#5C6B85] font-medium block">Mano de obra / sellado</span>
                    <input type="number" id="fin-pkg-labor" min="0" step="100" class="w-full bg-white border border-slate-300 rounded-lg px-3 py-1.5 font-semibold text-[#15213B] text-sm tabular-nums" oninput="onFinanceFieldChange()">
                </label>
                <label class="bg-[#F8FAFD] border border-slate-200/80 rounded-xl p-3 space-y-1 sm:col-span-2">
                    <span class="text-[#5C6B85] font-medium block">Otros por bolsa (sello de seguridad, sílica, sticker de lote)</span>
                    <input type="number" id="fin-pkg-other" min="0" step="50" class="w-full bg-white border border-slate-300 rounded-lg px-3 py-1.5 font-semibold text-[#15213B] text-sm tabular-nums" oninput="onFinanceFieldChange()">
                </label>
            </div>

            <!-- PRECIOS DE VENTA SIMULABLES -->
            <div class="border-t border-slate-100 pt-4 space-y-2.5">
                <h4 class="text-xs font-semibold uppercase tracking-wider text-[#5C6B85]">
                    Precios de venta por presentación
                </h4>
                <div class="grid grid-cols-3 gap-2.5 text-xs">
                    <label class="bg-[#F8FAFD] border border-slate-200 rounded-xl p-2.5 space-y-1">
                        <span class="text-[#5C6B85] font-medium block">1 Bolsa</span>
                        <input type="number" id="fin-price-1" min="1000" step="500" class="w-full bg-white border border-slate-300 rounded-lg px-2.5 py-1.5 font-bold text-[#0F766E] text-sm tabular-nums" oninput="onFinanceFieldChange()">
                    </label>
                    <label class="bg-[#F8FAFD] border border-slate-200 rounded-xl p-2.5 space-y-1">
                        <span class="text-[#5C6B85] font-medium block">Pack Dúo (2)</span>
                        <input type="number" id="fin-price-2" min="1000" step="500" class="w-full bg-white border border-slate-300 rounded-lg px-2.5 py-1.5 font-bold text-[#0F766E] text-sm tabular-nums" oninput="onFinanceFieldChange()">
                    </label>
                    <label class="bg-[#F8FAFD] border border-slate-200 rounded-xl p-2.5 space-y-1">
                        <span class="text-[#5C6B85] font-medium block">Pack Trío (3)</span>
                        <input type="number" id="fin-price-3" min="1000" step="500" class="w-full bg-white border border-slate-300 rounded-lg px-2.5 py-1.5 font-bold text-[#0F766E] text-sm tabular-nums" oninput="onFinanceFieldChange()">
                    </label>
                </div>
            </div>
        </section>

        <!-- SECCIÓN 3: LOGÍSTICA CONTRAENTREGA, DEVOLUCIONES Y PAUTA -->
        <section class="bg-white border border-slate-200 rounded-2xl p-5 space-y-4 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
            <div class="border-b border-slate-100 pb-3.5">
                <h3 class="text-sm font-bold text-[#15213B]">3. Logística contraentrega y pauta (por pedido)</h3>
                <p class="text-xs text-[#5C6B85] mt-0.5">Envío nacional gratuito al cliente, recaudo COD, devoluciones y CPA de adquisición.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                <label class="bg-[#F8FAFD] border border-slate-200/80 rounded-xl p-3 space-y-1">
                    <span class="text-[#5C6B85] font-medium block">Flete nacional promedio (COP)</span>
                    <input type="number" id="fin-logi-shipping" min="0" step="500" class="w-full bg-white border border-slate-300 rounded-lg px-3 py-1.5 font-semibold text-[#15213B] text-sm tabular-nums" oninput="onFinanceFieldChange()">
                </label>
                <label class="bg-[#F8FAFD] border border-slate-200/80 rounded-xl p-3 space-y-1">
                    <span class="text-[#5C6B85] font-medium block">Empaque despacho (vinipel / guía)</span>
                    <input type="number" id="fin-logi-dpack" min="0" step="1" class="w-full bg-white border border-slate-300 rounded-lg px-3 py-1.5 font-semibold text-[#15213B] text-sm tabular-nums" oninput="onFinanceFieldChange()">
                </label>
                <label class="bg-[#F8FAFD] border border-slate-200/80 rounded-xl p-3 space-y-1">
                    <span class="text-[#5C6B85] font-medium block">Comisión recaudo COD (%)</span>
                    <input type="number" id="fin-logi-cod-pct" min="0" max="30" step="0.1" class="w-full bg-white border border-slate-300 rounded-lg px-3 py-1.5 font-semibold text-[#15213B] text-sm tabular-nums" oninput="onFinanceFieldChange()">
                </label>
                <label class="bg-[#F8FAFD] border border-slate-200/80 rounded-xl p-3 space-y-1">
                    <span class="text-[#5C6B85] font-medium block">Tarifa fija recaudo COD (COP)</span>
                    <input type="number" id="fin-logi-cod-fixed" min="0" step="500" class="w-full bg-white border border-slate-300 rounded-lg px-3 py-1.5 font-semibold text-[#15213B] text-sm tabular-nums" oninput="onFinanceFieldChange()">
                </label>
                <label class="bg-red-50/50 border border-red-200/80 rounded-xl p-3 space-y-1">
                    <span class="text-[#B91C1C] font-semibold block">Tasa estimada devoluciones COD (%)</span>
                    <input type="number" id="fin-logi-return-pct" min="0" max="80" step="1" class="w-full bg-white border border-red-200 rounded-lg px-3 py-1.5 font-bold text-[#B91C1C] text-sm tabular-nums" oninput="onFinanceFieldChange()">
                </label>
                <label class="bg-[#F8FAFD] border border-slate-200/80 rounded-xl p-3 space-y-1">
                    <span class="text-[#5C6B85] font-medium block">Multiplicador flete devolución (ej. 1.8x)</span>
                    <input type="number" id="fin-logi-return-mult" min="0" max="4" step="0.1" class="w-full bg-white border border-slate-300 rounded-lg px-3 py-1.5 font-semibold text-[#15213B] text-sm tabular-nums" oninput="onFinanceFieldChange()">
                </label>
                <label class="bg-violet-50/60 border border-violet-200 rounded-xl p-3 space-y-1">
                    <span class="text-[#6D28D9] font-semibold block">CPA pauta por pedido (Meta / Google)</span>
                    <input type="number" id="fin-mkt-cpa" min="0" step="500" class="w-full bg-white border border-violet-300 rounded-lg px-3 py-1.5 font-bold text-[#6D28D9] text-sm tabular-nums" oninput="onFinanceFieldChange()">
                </label>
                <label class="bg-[#F8FAFD] border border-slate-200/80 rounded-xl p-3 space-y-1">
                    <span class="text-[#5C6B85] font-medium block">Pasarela / impuestos / otros (%)</span>
                    <input type="number" id="fin-logi-tax-pct" min="0" max="40" step="0.5" class="w-full bg-white border border-slate-300 rounded-lg px-3 py-1.5 font-semibold text-[#15213B] text-sm tabular-nums" oninput="onFinanceFieldChange()">
                </label>
            </div>
        </section>
    </div>

    <!-- SECCIÓN 4: TABLA COMPARATIVA DE RENTABILIDAD POR PACK -->
    <section class="bg-white border border-slate-200 rounded-2xl p-5 space-y-4 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3.5">
            <div>
                <h3 class="text-sm font-bold text-[#15213B]">4. Rentabilidad unitaria por presentación (Unit Economics)</h3>
                <p class="text-xs text-[#5C6B85] mt-0.5">
                    Incluye el impacto real de devoluciones (logística perdida + CPA diluido entre pedidos efectivamente entregados).
                </p>
            </div>
            <span class="text-xs font-medium bg-[#F4F7FC] text-[#5C6B85] border border-slate-200 px-3 py-1 rounded-lg">
                ROAS de equilibrio = mínimo en pauta para no perder
            </span>
        </div>

        <div class="overflow-x-auto -mx-2 px-2">
            <table class="w-full text-xs text-left border-collapse min-w-[780px]">
                <thead>
                    <tr class="text-[11px] font-semibold text-[#5C6B85] border-b border-slate-200 bg-[#F8FAFD]">
                        <th class="py-2.5 pl-2 pr-3">Presentación</th>
                        <th class="py-2.5 px-2 text-right">Precio venta</th>
                        <th class="py-2.5 px-2 text-right">Producción (COGS)</th>
                        <th class="py-2.5 px-2 text-right">Envío + COD</th>
                        <th class="py-2.5 px-2 text-right">Impacto devol.</th>
                        <th class="py-2.5 px-2 text-right">Pauta (CPA)</th>
                        <th class="py-2.5 px-2 text-right text-[#0F766E]">Utilidad / pedido</th>
                        <th class="py-2.5 px-2 text-right">Utilidad / bolsa</th>
                        <th class="py-2.5 px-2 text-right">Margen</th>
                        <th class="py-2.5 px-2 text-right">CPA máx</th>
                        <th class="py-2.5 pl-2 pr-2 text-right">ROAS equil.</th>
                    </tr>
                </thead>
                <tbody id="fin-packs-tbody" class="divide-y divide-slate-100 tabular-nums">
                </tbody>
            </table>
        </div>
    </section>

    <!-- SECCIÓN 5: COSTOS FIJOS, PUNTO DE EQUILIBRIO Y SIMULADOR DE META -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- IZQUIERDA -->
        <section class="bg-white border border-slate-200 rounded-2xl p-5 space-y-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
            <div class="border-b border-slate-100 pb-3.5 flex items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm font-bold text-[#15213B]">5A. Costos fijos mensuales y mezcla de ventas</h3>
                    <p class="text-xs text-[#5C6B85] mt-0.5">Gastos fijos operativos y participación de cada presentación.</p>
                </div>
                <span id="sum-fixed-badge" class="text-xs font-semibold bg-amber-50 text-[#B45309] border border-amber-200 px-2.5 py-1 rounded-lg tabular-nums">
                    $0 / mes
                </span>
            </div>

            <div class="space-y-2.5">
                <div id="fin-fixed-list" class="space-y-2"></div>
                <button
                    type="button"
                    onclick="addFinanceFixedCost()"
                    class="px-3 py-1.5 rounded-lg bg-white hover:bg-slate-50 border border-slate-300 text-[#15213B] font-semibold text-xs transition cursor-pointer"
                >
                    + Agregar gasto fijo mensual
                </button>
            </div>

            <div class="border-t border-slate-100 pt-4 space-y-2.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h4 class="text-xs font-semibold uppercase tracking-wider text-[#5C6B85]">
                        Mezcla estimada de ventas (%)
                    </h4>
                    <div class="flex items-center gap-2">
                        <span id="fin-mix-sum-badge" class="text-[11px] font-semibold text-[#0F766E]">Suma: 100%</span>
                        @if(($ordersSummary['all']['orders'] ?? 0) > 0)
                            <button
                                type="button"
                                onclick="applyRealOrdersMix()"
                                class="text-[11px] font-semibold px-2.5 py-1 rounded-lg bg-violet-50 hover:bg-violet-100 border border-violet-200 text-[#6D28D9] cursor-pointer"
                            >
                                Usar mezcla real ({{ $ordersSummary['all']['orders'] }} ped.)
                            </button>
                        @endif
                    </div>
                </div>
                <div class="grid grid-cols-3 gap-2.5 text-xs">
                    <label class="bg-[#F8FAFD] border border-slate-200/80 rounded-xl p-2.5 space-y-1">
                        <span class="text-[#5C6B85] font-medium block">% 1 Bolsa</span>
                        <input type="number" id="fin-mix-1" min="0" max="100" step="1" class="w-full bg-white border border-slate-300 rounded-lg px-2.5 py-1.5 font-semibold text-[#15213B] text-sm tabular-nums" oninput="onFinanceFieldChange()">
                    </label>
                    <label class="bg-[#F8FAFD] border border-slate-200/80 rounded-xl p-2.5 space-y-1">
                        <span class="text-[#5C6B85] font-medium block">% Pack Dúo</span>
                        <input type="number" id="fin-mix-2" min="0" max="100" step="1" class="w-full bg-white border border-slate-300 rounded-lg px-2.5 py-1.5 font-semibold text-[#15213B] text-sm tabular-nums" oninput="onFinanceFieldChange()">
                    </label>
                    <label class="bg-[#F8FAFD] border border-slate-200/80 rounded-xl p-2.5 space-y-1">
                        <span class="text-[#5C6B85] font-medium block">% Pack Trío</span>
                        <input type="number" id="fin-mix-3" min="0" max="100" step="1" class="w-full bg-white border border-slate-300 rounded-lg px-2.5 py-1.5 font-semibold text-[#15213B] text-sm tabular-nums" oninput="onFinanceFieldChange()">
                    </label>
                </div>
            </div>

            <div class="border-t border-slate-100 pt-4 space-y-2.5 text-xs">
                <div class="flex items-center justify-between gap-2 flex-wrap">
                    <h4 class="text-xs font-semibold uppercase tracking-wider text-[#5C6B85]">
                        Inversión de lote / bulto y meta mensual
                    </h4>
                    <label class="flex items-center gap-1.5 text-[#5C6B85] font-medium cursor-pointer">
                        <input type="checkbox" id="fin-batch-auto" class="accent-[#6D28D9]" onchange="onFinanceFieldChange()">
                        <span>Usar ingredientes marcados como "Lote"</span>
                    </label>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="bg-[#F8FAFD] border border-slate-200/80 rounded-xl p-3 space-y-1">
                        <span class="text-[#5C6B85] font-medium block">Inversión bulto / lote (COP)</span>
                        <input type="number" id="fin-batch-custom" min="0" step="10000" class="w-full bg-white border border-slate-300 rounded-lg px-3 py-1.5 font-semibold text-[#15213B] text-sm tabular-nums" oninput="onFinanceFieldChange()">
                    </label>
                    <label class="bg-teal-50/50 border border-teal-200 rounded-xl p-3 space-y-1">
                        <span class="text-[#0F766E] font-semibold block">Meta utilidad libre / mes (COP)</span>
                        <input type="number" id="fin-target-profit" min="0" step="250000" class="w-full bg-white border border-teal-300 rounded-lg px-3 py-1.5 font-bold text-[#0F766E] text-sm tabular-nums" oninput="onFinanceFieldChange()">
                    </label>
                </div>
            </div>
        </section>

        <!-- DERECHA -->
        <section class="bg-white border border-slate-200 rounded-2xl p-5 space-y-4 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
            <div class="border-b border-slate-100 pb-3.5">
                <h3 class="text-sm font-bold text-[#15213B]">5B. Punto de equilibrio y proyección de meta</h3>
                <p class="text-xs text-[#5C6B85] mt-0.5">
                    Cálculo real descontando devoluciones, fletes, recaudo COD y adquisición.
                </p>
            </div>

            <div id="fin-negative-alert" class="hidden bg-red-50 border border-red-200 rounded-xl p-3.5 text-xs text-[#B91C1C] font-semibold">
                Con la configuración actual tu utilidad neta promedio por pedido es negativa o cero. Ajusta precios, CPA, tasa de devolución o mezcla hacia Pack Dúo / Trío.
            </div>

            <!-- BLOQUE 1: PUNTO DE EQUILIBRIO -->
            <div class="bg-[#F8FAFD] border border-slate-200/80 rounded-xl p-4 space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-[#15213B]">Punto de equilibrio (cubrir gastos fijos)</span>
                    <span id="be-fixed-label" class="text-xs font-medium text-[#5C6B85] tabular-nums">$0/mes</span>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-center">
                    <div class="bg-white rounded-lg p-2.5 border border-slate-200/80">
                        <div class="text-[11px] text-[#5C6B85]">Pedidos / mes</div>
                        <div id="be-placed-orders" class="text-lg font-bold text-[#15213B] tabular-nums">0</div>
                        <div id="be-delivered-orders" class="text-[10px] text-[#0F766E] font-medium">0 entregados</div>
                    </div>
                    <div class="bg-white rounded-lg p-2.5 border border-slate-200/80">
                        <div class="text-[11px] text-[#5C6B85]">Pedidos / día</div>
                        <div id="be-daily-orders" class="text-lg font-bold text-[#B45309] tabular-nums">0.0</div>
                        <div class="text-[10px] text-[#5C6B85]">promedio 30 d</div>
                    </div>
                    <div class="bg-white rounded-lg p-2.5 border border-slate-200/80">
                        <div class="text-[11px] text-[#5C6B85]">Bolsas / mes</div>
                        <div id="be-bags" class="text-lg font-bold text-[#0E7490] tabular-nums">0</div>
                        <div id="be-ads-budget" class="text-[10px] text-[#5C6B85]">Ads: $0</div>
                    </div>
                    <div class="bg-white rounded-lg p-2.5 border border-slate-200/80">
                        <div class="text-[11px] text-[#5C6B85]">Ventas mín.</div>
                        <div id="be-revenue" class="text-sm font-bold text-[#15213B] tabular-nums mt-0.5">$0</div>
                        <div id="be-roas" class="text-[10px] text-[#6D28D9] font-medium">ROAS mín: 0x</div>
                    </div>
                </div>
            </div>

            <!-- BLOQUE 2: PAYBACK DEL LOTE -->
            <div class="bg-[#F8FAFD] border border-slate-200/80 rounded-xl p-4 space-y-3">
                <div class="flex items-center justify-between flex-wrap gap-1">
                    <span class="text-xs font-semibold text-[#15213B]">Recuperación del lote / bulto principal</span>
                    <span id="batch-investment-label" class="text-xs font-semibold text-[#6D28D9] tabular-nums">$0</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-xs">
                    <div class="bg-white rounded-lg p-2.5 border border-slate-200/80">
                        <div class="text-[11px] text-[#5C6B85]">Recuperas el lote en</div>
                        <div id="batch-payback-net" class="text-base font-bold text-[#15213B] tabular-nums mt-0.5">0 bolsas</div>
                        <div id="batch-payback-gross" class="text-[10px] text-[#5C6B85]">Venta bruta: 0 bolsas</div>
                    </div>
                    <div class="bg-white rounded-lg p-2.5 border border-slate-200/80">
                        <div class="text-[11px] text-[#5C6B85]">Rendimiento total</div>
                        <div id="batch-yield-bags" class="text-base font-bold text-[#0E7490] tabular-nums mt-0.5">0 bolsas</div>
                        <div id="batch-full-cogs" class="text-[10px] text-[#5C6B85]">Costo lote: $0</div>
                    </div>
                    <div class="bg-white rounded-lg p-2.5 border border-teal-200">
                        <div class="text-[11px] text-[#0F766E] font-medium">Utilidad libre del lote</div>
                        <div id="batch-total-profit" class="text-base font-bold text-[#0F766E] tabular-nums mt-0.5">$0</div>
                        <div class="text-[10px] text-[#5C6B85]">al vender las bolsas útiles</div>
                    </div>
                </div>
            </div>

            <!-- BLOQUE 3: SIMULADOR DE META -->
            <div class="bg-teal-50/40 border border-teal-200 rounded-xl p-4 space-y-3">
                <div class="flex items-center justify-between flex-wrap gap-1">
                    <span class="text-xs font-semibold text-[#0F766E]">Proyección para lograr tu meta mensual</span>
                    <span id="goal-profit-label" class="text-xs font-bold text-[#0F766E] tabular-nums">$0 libre</span>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-center">
                    <div class="bg-white rounded-lg p-2.5 border border-teal-100">
                        <div class="text-[11px] text-[#5C6B85]">Pedidos / día</div>
                        <div id="goal-daily-orders" class="text-lg font-bold text-[#0F766E] tabular-nums">0.0</div>
                        <div id="goal-monthly-orders" class="text-[10px] text-[#5C6B85]">0 / mes</div>
                    </div>
                    <div class="bg-white rounded-lg p-2.5 border border-teal-100">
                        <div class="text-[11px] text-[#5C6B85]">Bolsas / mes</div>
                        <div id="goal-bags" class="text-lg font-bold text-[#15213B] tabular-nums">0</div>
                        <div id="goal-batches" class="text-[10px] text-[#6D28D9]">0 bultos/mes</div>
                    </div>
                    <div class="bg-white rounded-lg p-2.5 border border-teal-100">
                        <div class="text-[11px] text-[#5C6B85]">Pauta / día</div>
                        <div id="goal-daily-ads" class="text-sm font-bold text-[#B45309] tabular-nums mt-0.5">$0</div>
                        <div id="goal-monthly-ads" class="text-[10px] text-[#5C6B85]">Mes: $0</div>
                    </div>
                    <div class="bg-white rounded-lg p-2.5 border border-teal-100">
                        <div class="text-[11px] text-[#5C6B85]">Facturación</div>
                        <div id="goal-revenue" class="text-sm font-bold text-[#15213B] tabular-nums mt-0.5">$0</div>
                        <div class="text-[10px] text-[#5C6B85]">entregada</div>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <!-- SECCIÓN 6: UTILIDAD NETA REAL EN VIVO -->
    <section class="bg-white border border-slate-200 rounded-2xl p-5 space-y-4 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
            <div>
                <h3 class="text-sm font-bold text-[#15213B]">6. Utilidad neta estimada sobre pedidos registrados</h3>
                <p class="text-xs text-[#5C6B85] mt-0.5">
                    Cruce automático de los pedidos de AVIPET BioLab® contra los costos configurados arriba.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <label class="flex items-center gap-1.5 bg-[#F8FAFD] border border-slate-200 rounded-lg px-2.5 py-1.5">
                    <span class="text-[#5C6B85] font-medium">Pauta hoy ($):</span>
                    <input type="number" id="fin-adspend-today" min="0" step="5000" placeholder="0 = CPA est." class="w-24 bg-white border border-slate-300 rounded-md px-2 py-0.5 text-right font-semibold text-[#15213B] text-xs tabular-nums" oninput="onFinanceFieldChange()">
                </label>
                <label class="flex items-center gap-1.5 bg-[#F8FAFD] border border-slate-200 rounded-lg px-2.5 py-1.5">
                    <span class="text-[#5C6B85] font-medium">Pauta total ($):</span>
                    <input type="number" id="fin-adspend-total" min="0" step="10000" placeholder="0 = CPA est." class="w-28 bg-white border border-slate-300 rounded-md px-2 py-0.5 text-right font-semibold text-[#15213B] text-xs tabular-nums" oninput="onFinanceFieldChange()">
                </label>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <!-- HOY -->
            <div class="bg-[#F8FAFD] border border-slate-200/80 rounded-xl p-4 space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-[#15213B]">Balance de hoy ({{ $todayDate }})</span>
                    <span id="live-today-counts" class="text-[11px] font-medium text-[#5C6B85]">0 pedidos · 0 bolsas</span>
                </div>
                <div class="grid grid-cols-2 gap-2.5 text-xs tabular-nums">
                    <div class="bg-white rounded-lg p-3 border border-slate-200/80">
                        <div class="text-[#5C6B85]">Recaudo bruto</div>
                        <div id="live-today-rev" class="text-base font-bold text-[#15213B] mt-0.5">$0</div>
                    </div>
                    <div class="bg-white rounded-lg p-3 border border-slate-200/80">
                        <div class="text-[#5C6B85]">Costos totales est.</div>
                        <div id="live-today-costs" class="text-base font-bold text-[#B91C1C] mt-0.5">$0</div>
                    </div>
                </div>
                <div class="flex items-center justify-between bg-white border border-teal-200 rounded-xl px-3.5 py-3">
                    <div>
                        <div class="text-xs font-semibold text-[#15213B]">Utilidad neta estimada hoy</div>
                        <div id="live-today-note" class="text-[11px] text-[#5C6B85]">Usando CPA estimado y tasa de devolución</div>
                    </div>
                    <div id="live-today-profit" class="text-xl font-bold text-[#0F766E] tabular-nums">$0</div>
                </div>
            </div>

            <!-- HISTÓRICO -->
            <div class="bg-[#F8FAFD] border border-slate-200/80 rounded-xl p-4 space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-[#15213B]">Balance histórico acumulado</span>
                    <span id="live-all-counts" class="text-[11px] font-medium text-[#5C6B85]">0 pedidos · 0 bolsas</span>
                </div>
                <div class="grid grid-cols-2 gap-2.5 text-xs tabular-nums">
                    <div class="bg-white rounded-lg p-3 border border-slate-200/80">
                        <div class="text-[#5C6B85]">Recaudo bruto total</div>
                        <div id="live-all-rev" class="text-base font-bold text-[#15213B] mt-0.5">$0</div>
                    </div>
                    <div class="bg-white rounded-lg p-3 border border-slate-200/80">
                        <div class="text-[#5C6B85]">Costos totales est.</div>
                        <div id="live-all-costs" class="text-base font-bold text-[#B91C1C] mt-0.5">$0</div>
                    </div>
                </div>
                <div class="flex items-center justify-between bg-white border border-violet-200 rounded-xl px-3.5 py-3">
                    <div>
                        <div class="text-xs font-semibold text-[#15213B]">Utilidad neta estimada total</div>
                        <div id="live-all-note" class="text-[11px] text-[#5C6B85]">Usando CPA estimado y tasa de devolución</div>
                    </div>
                    <div id="live-all-profit" class="text-xl font-bold text-[#6D28D9] tabular-nums">$0</div>
                </div>
                <div class="space-y-2.5 pt-1">
                    <div class="space-y-1">
                        <div class="flex items-center justify-between text-[11px] font-medium">
                            <span class="text-[#5C6B85]">Avance recuperación del bulto</span>
                            <span id="prog-batch-text" class="text-[#15213B] font-semibold tabular-nums">0%</span>
                        </div>
                        <div class="w-full h-1.5 bg-slate-200 rounded-full overflow-hidden">
                            <div id="prog-batch-bar" class="h-full bg-[#6D28D9] rounded-full transition-all duration-300" style="width: 0%"></div>
                        </div>
                    </div>
                    <div class="space-y-1">
                        <div class="flex items-center justify-between text-[11px] font-medium">
                            <span class="text-[#5C6B85]">Avance punto de equilibrio mensual</span>
                            <span id="prog-be-text" class="text-[#15213B] font-semibold tabular-nums">0%</span>
                        </div>
                        <div class="w-full h-1.5 bg-slate-200 rounded-full overflow-hidden">
                            <div id="prog-be-bar" class="h-full bg-[#0F9F9A] rounded-full transition-all duration-300" style="width: 0%"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<script>
    const BIOLAB_INITIAL_FINANCE = @json($financeConfig ?? []);
    const BIOLAB_ORDERS_SUMMARY = @json($ordersSummary);
    let financeState = JSON.parse(JSON.stringify(BIOLAB_INITIAL_FINANCE || {}));
    let hasUnsavedFinanceChanges = false;
    let lastFinanceComputed = null;

    function fmtCop(val) {
        const n = Math.round(Number(val) || 0);
        const sign = n < 0 ? '-' : '';
        return sign + '$' + Math.abs(n).toLocaleString('es-CO');
    }

    function escapeHtmlAttr(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    }

    function markFinanceDirty(isDirty) {
        hasUnsavedFinanceChanges = isDirty;
        const dirtyBadge = document.getElementById('fin-dirty-badge');
        const savedBadge = document.getElementById('fin-saved-badge');
        if (dirtyBadge) dirtyBadge.classList.toggle('hidden', !isDirty);
        if (savedBadge) savedBadge.classList.toggle('hidden', isDirty);
    }

    function renderFinanceInputsFromState() {
        const s = financeState;
        const setVal = (id, v) => {
            const el = document.getElementById(id);
            if (el) el.value = v ?? 0;
        };

        setVal('fin-target-grams', s.target_bag_grams ?? 250);
        setVal('fin-waste-pct', s.waste_pct ?? 3);

        setVal('fin-pkg-doypack', s.packaging?.doypack_bag ?? 1127);
        setVal('fin-pkg-labels', s.packaging?.labels ?? 2550);
        setVal('fin-pkg-scoop', s.packaging?.scoop ?? 250);
        setVal('fin-pkg-labor', s.packaging?.labor_per_bag ?? 1000);
        setVal('fin-pkg-other', s.packaging?.other_per_bag ?? 0);

        setVal('fin-price-1', s.prices?.['1_bolsa'] ?? 69900);
        setVal('fin-price-2', s.prices?.['2_bolsas'] ?? 109900);
        setVal('fin-price-3', s.prices?.['3_bolsas'] ?? 149900);

        setVal('fin-logi-shipping', s.logistics?.shipping_per_order ?? 14500);
        setVal('fin-logi-dpack', s.logistics?.dispatch_packaging ?? 473);
        setVal('fin-logi-cod-pct', s.logistics?.cod_fee_pct ?? 3.5);
        setVal('fin-logi-cod-fixed', s.logistics?.cod_fee_fixed ?? 0);
        setVal('fin-logi-return-pct', s.logistics?.return_rate_pct ?? 10);
        setVal('fin-logi-return-mult', s.logistics?.return_shipping_multiplier ?? 1.8);
        setVal('fin-logi-tax-pct', s.logistics?.gateway_or_tax_pct ?? 0);

        setVal('fin-mkt-cpa', s.marketing?.cpa_per_order ?? 18000);
        setVal('fin-adspend-today', s.marketing?.ad_spend_today ?? 0);
        setVal('fin-adspend-total', s.marketing?.ad_spend_total ?? 0);

        setVal('fin-mix-1', s.sales_mix?.pct_1_bolsa ?? 55);
        setVal('fin-mix-2', s.sales_mix?.pct_2_bolsas ?? 30);
        setVal('fin-mix-3', s.sales_mix?.pct_3_bolsas ?? 15);

        const autoEl = document.getElementById('fin-batch-auto');
        if (autoEl) autoEl.checked = Boolean(s.batch?.use_auto_main_batch ?? true);
        setVal('fin-batch-custom', s.batch?.custom_batch_investment ?? 700000);
        setVal('fin-target-profit', s.batch?.target_monthly_profit ?? 5000000);

        renderIngredientsTable();
        renderFixedCostsList();
        recalcFinanceUI();

        const savedBadge = document.getElementById('fin-saved-badge');
        if (savedBadge) {
            savedBadge.textContent = s.updated_at ? 'Guardado en servidor' : 'Valores base';
        }
    }

    function renderIngredientsTable() {
        const tbody = document.getElementById('fin-ingredients-tbody');
        if (!tbody) return;
        const rows = financeState.ingredients || [];
        tbody.innerHTML = rows.map((ing, idx) => `
            <tr class="hover:bg-[#F8FAFD] transition">
                <td class="py-2.5 pl-2 pr-2 min-w-[200px]">
                    <input type="text" value="${escapeHtmlAttr(ing.name)}" placeholder="Nombre ingrediente"
                        class="w-full bg-white border border-slate-300 rounded-lg px-2.5 py-1.5 text-[#15213B] font-semibold text-xs"
                        oninput="updateIngredientField(${idx}, 'name', this.value)">
                    <input type="text" value="${escapeHtmlAttr(ing.supplier || '')}" placeholder="Proveedor (opcional)"
                        class="w-full mt-1 bg-[#F8FAFD] border border-slate-200 rounded-lg px-2 py-1 text-[#5C6B85] text-[11px]"
                        oninput="updateIngredientField(${idx}, 'supplier', this.value)">
                </td>
                <td class="py-2.5 px-1.5">
                    <input type="number" min="0.01" step="0.05" value="${Number(ing.purchase_kg) || 0}"
                        class="w-20 bg-white border border-slate-300 rounded-lg px-2 py-1.5 text-right font-semibold text-[#15213B] text-xs tabular-nums"
                        oninput="updateIngredientField(${idx}, 'purchase_kg', this.value)">
                </td>
                <td class="py-2.5 px-1.5">
                    <input type="number" min="0" step="1000" value="${Number(ing.purchase_price) || 0}"
                        class="w-28 bg-white border border-slate-300 rounded-lg px-2 py-1.5 text-right font-semibold text-[#15213B] text-xs tabular-nums"
                        oninput="updateIngredientField(${idx}, 'purchase_price', this.value)">
                </td>
                <td class="py-2.5 px-1.5">
                    <input type="number" min="0" step="1000" value="${Number(ing.inbound_shipping) || 0}"
                        class="w-24 bg-white border border-slate-300 rounded-lg px-2 py-1.5 text-right font-semibold text-[#B45309] text-xs tabular-nums"
                        oninput="updateIngredientField(${idx}, 'inbound_shipping', this.value)">
                </td>
                <td id="ing-kg-cost-${idx}" class="py-2.5 px-2 text-right font-medium text-[#5C6B85] tabular-nums whitespace-nowrap">$0</td>
                <td class="py-2.5 px-1.5">
                    <input type="number" min="0" step="0.25" value="${Number(ing.grams_per_bag) || 0}"
                        class="w-20 bg-white border border-cyan-300 rounded-lg px-2 py-1.5 text-right font-bold text-[#0E7490] text-xs tabular-nums"
                        oninput="updateIngredientField(${idx}, 'grams_per_bag', this.value)">
                </td>
                <td id="ing-bag-cost-${idx}" class="py-2.5 px-2 text-right font-bold text-[#0F766E] tabular-nums whitespace-nowrap">$0</td>
                <td id="ing-yield-${idx}" class="py-2.5 px-2 text-right text-[#5C6B85] tabular-nums whitespace-nowrap">0 bol.</td>
                <td class="py-2.5 pl-2 text-center">
                    <input type="checkbox" ${ing.is_main_batch ? 'checked' : ''} title="Incluir en inversión del lote principal"
                        class="accent-[#6D28D9] cursor-pointer"
                        onchange="updateIngredientField(${idx}, 'is_main_batch', this.checked)">
                </td>
                <td class="py-2.5 pl-1 pr-2 text-center">
                    <button type="button" onclick="removeFinanceIngredient(${idx})" title="Quitar ingrediente"
                        class="text-slate-400 hover:text-[#B91C1C] font-semibold px-1.5 py-1 rounded cursor-pointer">×</button>
                </td>
            </tr>
        `).join('');
    }

    function renderFixedCostsList() {
        const wrap = document.getElementById('fin-fixed-list');
        if (!wrap) return;
        const list = financeState.fixed_costs || [];
        if (list.length === 0) {
            wrap.innerHTML = '<div class="text-xs text-[#5C6B85] bg-[#F8FAFD] border border-slate-200 rounded-xl p-3">Sin gastos fijos registrados ($0/mes).</div>';
            return;
        }
        wrap.innerHTML = list.map((fc, idx) => `
            <div class="flex items-center gap-2 bg-[#F8FAFD] border border-slate-200/80 rounded-xl p-2">
                <input type="text" value="${escapeHtmlAttr(fc.name)}" placeholder="Concepto gasto fijo"
                    class="flex-1 bg-white border border-slate-300 rounded-lg px-2.5 py-1.5 text-xs font-medium text-[#15213B]"
                    oninput="updateFixedCostField(${idx}, 'name', this.value)">
                <input type="number" min="0" step="10000" value="${Number(fc.monthly_cop) || 0}"
                    class="w-32 bg-white border border-slate-300 rounded-lg px-2.5 py-1.5 text-right text-xs font-bold text-[#15213B] tabular-nums"
                    oninput="updateFixedCostField(${idx}, 'monthly_cop', this.value)">
                <button type="button" onclick="removeFinanceFixedCost(${idx})" title="Eliminar gasto"
                    class="text-slate-400 hover:text-[#B91C1C] font-semibold px-2 py-1 cursor-pointer">×</button>
            </div>
        `).join('');
    }

    function updateIngredientField(idx, field, val) {
        if (!financeState.ingredients || !financeState.ingredients[idx]) return;
        if (field === 'name' || field === 'supplier') {
            financeState.ingredients[idx][field] = val;
        } else if (field === 'is_main_batch') {
            financeState.ingredients[idx][field] = Boolean(val);
        } else {
            financeState.ingredients[idx][field] = Math.max(0, Number(val) || 0);
        }
        markFinanceDirty(true);
        recalcFinanceUI();
    }

    function addFinanceIngredient() {
        financeState.ingredients = financeState.ingredients || [];
        financeState.ingredients.push({
            name: 'Nuevo ingrediente',
            supplier: '',
            purchase_kg: 1,
            purchase_price: 25000,
            inbound_shipping: 0,
            grams_per_bag: 0,
            is_main_batch: false,
        });
        markFinanceDirty(true);
        renderIngredientsTable();
        recalcFinanceUI();
    }

    function removeFinanceIngredient(idx) {
        if (!financeState.ingredients || financeState.ingredients.length <= 1) {
            showPwaBanner('Debe quedar al menos un ingrediente en la fórmula.');
            return;
        }
        financeState.ingredients.splice(idx, 1);
        markFinanceDirty(true);
        renderIngredientsTable();
        recalcFinanceUI();
    }

    function updateFixedCostField(idx, field, val) {
        if (!financeState.fixed_costs || !financeState.fixed_costs[idx]) return;
        if (field === 'name') {
            financeState.fixed_costs[idx].name = val;
        } else {
            financeState.fixed_costs[idx].monthly_cop = Math.max(0, Number(val) || 0);
        }
        markFinanceDirty(true);
        recalcFinanceUI();
    }

    function addFinanceFixedCost() {
        financeState.fixed_costs = financeState.fixed_costs || [];
        financeState.fixed_costs.push({ name: 'Nuevo gasto fijo', monthly_cop: 100000 });
        markFinanceDirty(true);
        renderFixedCostsList();
        recalcFinanceUI();
    }

    function removeFinanceFixedCost(idx) {
        if (!financeState.fixed_costs) return;
        financeState.fixed_costs.splice(idx, 1);
        markFinanceDirty(true);
        renderFixedCostsList();
        recalcFinanceUI();
    }

    function applyRealOrdersMix() {
        const total = BIOLAB_ORDERS_SUMMARY?.all?.orders || 0;
        if (total <= 0) return;
        const c = BIOLAB_ORDERS_SUMMARY.all.counts;
        const p1 = Math.round(((c['1_bolsa'] || 0) / total) * 100);
        const p2 = Math.round(((c['2_bolsas'] || 0) / total) * 100);
        const p3 = Math.max(0, 100 - p1 - p2);
        document.getElementById('fin-mix-1').value = p1;
        document.getElementById('fin-mix-2').value = p2;
        document.getElementById('fin-mix-3').value = p3;
        onFinanceFieldChange();
    }

    function syncScalarFieldsToState() {
        const num = (id, fb = 0) => {
            const el = document.getElementById(id);
            const v = el ? parseFloat(el.value) : fb;
            return isNaN(v) ? fb : Math.max(0, v);
        };

        financeState.target_bag_grams = Math.max(1, num('fin-target-grams', 250));
        financeState.waste_pct = Math.min(50, num('fin-waste-pct', 3));

        financeState.packaging = {
            doypack_bag: num('fin-pkg-doypack', 0),
            labels: num('fin-pkg-labels', 0),
            scoop: num('fin-pkg-scoop', 0),
            labor_per_bag: num('fin-pkg-labor', 0),
            other_per_bag: num('fin-pkg-other', 0),
        };

        financeState.prices = {
            '1_bolsa': Math.max(1000, num('fin-price-1', 69900)),
            '2_bolsas': Math.max(1000, num('fin-price-2', 109900)),
            '3_bolsas': Math.max(1000, num('fin-price-3', 149900)),
        };

        financeState.logistics = {
            shipping_per_order: num('fin-logi-shipping', 0),
            dispatch_packaging: num('fin-logi-dpack', 0),
            cod_fee_pct: Math.min(30, num('fin-logi-cod-pct', 0)),
            cod_fee_fixed: num('fin-logi-cod-fixed', 0),
            return_rate_pct: Math.min(80, num('fin-logi-return-pct', 0)),
            return_shipping_multiplier: Math.min(4, num('fin-logi-return-mult', 1.8)),
            gateway_or_tax_pct: Math.min(40, num('fin-logi-tax-pct', 0)),
        };

        financeState.marketing = {
            cpa_per_order: num('fin-mkt-cpa', 0),
            ad_spend_today: num('fin-adspend-today', 0),
            ad_spend_total: num('fin-adspend-total', 0),
        };

        financeState.sales_mix = {
            pct_1_bolsa: Math.min(100, num('fin-mix-1', 55)),
            pct_2_bolsas: Math.min(100, num('fin-mix-2', 30)),
            pct_3_bolsas: Math.min(100, num('fin-mix-3', 15)),
        };

        const autoBatch = Boolean(document.getElementById('fin-batch-auto')?.checked);
        financeState.batch = {
            use_auto_main_batch: autoBatch,
            custom_batch_investment: num('fin-batch-custom', 700000),
            target_monthly_profit: num('fin-target-profit', 5000000),
        };
    }

    function onFinanceFieldChange() {
        syncScalarFieldsToState();
        markFinanceDirty(true);
        recalcFinanceUI();
    }

    function recalcFinanceUI() {
        const s = financeState;
        const ingredients = s.ingredients || [];

        let totalGrams = 0;
        let rawIngredientsPerBag = 0;
        let autoBatchInvestment = 0;
        let autoBatchYields = [];

        ingredients.forEach((ing, idx) => {
            const kg = Math.max(0.001, Number(ing.purchase_kg) || 0.001);
            const totalBuy = (Number(ing.purchase_price) || 0) + (Number(ing.inbound_shipping) || 0);
            const perKg = totalBuy / kg;
            const grams = Math.max(0, Number(ing.grams_per_bag) || 0);
            const perBag = (perKg / 1000) * grams;
            const yieldBags = grams > 0 ? Math.floor((kg * 1000) / grams) : 0;

            totalGrams += grams;
            rawIngredientsPerBag += perBag;

            if (ing.is_main_batch) {
                autoBatchInvestment += totalBuy;
                if (yieldBags > 0) autoBatchYields.push(yieldBags);
            }

            const kgEl = document.getElementById(`ing-kg-cost-${idx}`);
            const bagEl = document.getElementById(`ing-bag-cost-${idx}`);
            const yEl = document.getElementById(`ing-yield-${idx}`);
            if (kgEl) kgEl.textContent = fmtCop(perKg) + '/kg';
            if (bagEl) bagEl.textContent = fmtCop(perBag);
            if (yEl) yEl.textContent = yieldBags > 0 ? `${yieldBags} bol.` : '—';
        });

        const targetGrams = Math.max(1, Number(s.target_bag_grams) || 250);
        const gramsDiff = Math.round((totalGrams - targetGrams) * 10) / 10;
        const gramsBadge = document.getElementById('fin-grams-status');
        if (gramsBadge) {
            if (Math.abs(gramsDiff) < 0.2) {
                gramsBadge.textContent = `${totalGrams} g / ${targetGrams} g · Exacto`;
                gramsBadge.className = 'text-xs font-semibold px-2.5 py-1.5 rounded-lg bg-teal-50 text-[#0F766E] border border-teal-200 tabular-nums';
            } else {
                const sign = gramsDiff > 0 ? '+' : '';
                gramsBadge.textContent = `${totalGrams} g / ${targetGrams} g (${sign}${gramsDiff} g)`;
                gramsBadge.className = 'text-xs font-semibold px-2.5 py-1.5 rounded-lg bg-amber-50 text-[#B45309] border border-amber-200 tabular-nums';
            }
        }

        const wasteCost = rawIngredientsPerBag * ((Number(s.waste_pct) || 0) / 100);
        const totalFormulaPerBag = rawIngredientsPerBag + wasteCost;

        const pkg = s.packaging || {};
        const packagingPerBag = (Number(pkg.doypack_bag) || 0)
            + (Number(pkg.labels) || 0)
            + (Number(pkg.scoop) || 0)
            + (Number(pkg.labor_per_bag) || 0)
            + (Number(pkg.other_per_bag) || 0);

        const cogsPerBag = totalFormulaPerBag + packagingPerBag;

        document.getElementById('sum-raw-ingredients').textContent = fmtCop(rawIngredientsPerBag);
        document.getElementById('sum-waste-cost').textContent = fmtCop(wasteCost);
        document.getElementById('sum-formula-total').textContent = fmtCop(totalFormulaPerBag);
        document.getElementById('sum-packaging-badge').textContent = fmtCop(packagingPerBag) + ' / bolsa';

        const logi = s.logistics || {};
        const ship = Number(logi.shipping_per_order) || 0;
        const dpack = Number(logi.dispatch_packaging) || 0;
        const codPct = (Number(logi.cod_fee_pct) || 0) / 100;
        const codFixed = Number(logi.cod_fee_fixed) || 0;
        const taxPct = (Number(logi.gateway_or_tax_pct) || 0) / 100;
        const retRate = Math.min(0.85, Math.max(0, (Number(logi.return_rate_pct) || 0) / 100));
        const retMult = Number(logi.return_shipping_multiplier) || 1.8;
        const cpa = Number(s.marketing?.cpa_per_order) || 0;

        const deliveryRate = 1 - retRate;
        const returnLogisticsLossPerDelivered = retRate > 0
            ? (retRate / deliveryRate) * (ship * retMult + dpack)
            : 0;
        const effectiveCpa = retRate > 0 ? (cpa / deliveryRate) : cpa;
        const wastedCpaFromReturns = effectiveCpa - cpa;
        const totalReturnImpact = returnLogisticsLossPerDelivered + wastedCpaFromReturns;

        const packDefs = [
            { id: '1_bolsa', label: '1 Bolsa (250 g)', bags: 1, price: Number(s.prices?.['1_bolsa']) || 69900 },
            { id: '2_bolsas', label: 'Pack Dúo (2 Bolsas)', bags: 2, price: Number(s.prices?.['2_bolsas']) || 109900 },
            { id: '3_bolsas', label: 'Pack Trío (3 Bolsas)', bags: 3, price: Number(s.prices?.['3_bolsas']) || 149900 },
        ];

        const packStats = {};
        packDefs.forEach((p) => {
            const cogsOrder = cogsPerBag * p.bags;
            const codFee = p.price * codPct + codFixed;
            const taxFee = p.price * taxPct;
            const shipAndCod = ship + dpack + codFee + taxFee;
            const contributionBeforeAds = p.price - cogsOrder - shipAndCod - returnLogisticsLossPerDelivered;
            const maxCpaPlaced = contributionBeforeAds * deliveryRate;
            const netProfitDelivered = contributionBeforeAds - effectiveCpa;
            const netProfitPerBag = netProfitDelivered / p.bags;
            const netMarginPct = p.price > 0 ? (netProfitDelivered / p.price) * 100 : 0;
            const breakEvenRoas = maxCpaPlaced > 0 ? (p.price / maxCpaPlaced) : null;
            const netProfitPerPlaced = netProfitDelivered * deliveryRate;

            packStats[p.id] = {
                ...p,
                cogsOrder,
                shipAndCod,
                totalReturnImpact,
                cpa,
                effectiveCpa,
                contributionBeforeAds,
                maxCpaPlaced,
                netProfitDelivered,
                netProfitPerPlaced,
                netProfitPerBag,
                netMarginPct,
                breakEvenRoas,
            };
        });

        const packsTbody = document.getElementById('fin-packs-tbody');
        if (packsTbody) {
            packsTbody.innerHTML = packDefs.map((def) => {
                const st = packStats[def.id];
                const profColor = st.netProfitDelivered > 0 ? 'text-[#0F766E]' : 'text-[#B91C1C]';
                const badgeColor = st.netMarginPct >= 30
                    ? 'bg-teal-50 text-[#0F766E] border-teal-200'
                    : (st.netMarginPct > 0
                        ? 'bg-amber-50 text-[#B45309] border-amber-200'
                        : 'bg-red-50 text-[#B91C1C] border-red-200');
                return `
                    <tr class="hover:bg-[#F8FAFD]">
                        <td class="py-3 pl-2 pr-3 font-semibold text-[#15213B] whitespace-nowrap">${st.label}</td>
                        <td class="py-3 px-2 text-right font-semibold text-[#15213B]">${fmtCop(st.price)}</td>
                        <td class="py-3 px-2 text-right text-[#0E7490] font-medium">${fmtCop(st.cogsOrder)}</td>
                        <td class="py-3 px-2 text-right text-[#5C6B85]">${fmtCop(st.shipAndCod)}</td>
                        <td class="py-3 px-2 text-right text-[#B91C1C]">${fmtCop(st.totalReturnImpact)}</td>
                        <td class="py-3 px-2 text-right text-[#6D28D9] font-medium">${fmtCop(st.cpa)}</td>
                        <td class="py-3 px-2 text-right font-bold text-sm ${profColor}">${fmtCop(st.netProfitDelivered)}</td>
                        <td class="py-3 px-2 text-right font-semibold ${profColor}">${fmtCop(st.netProfitPerBag)}</td>
                        <td class="py-3 px-2 text-right">
                            <span class="px-2 py-0.5 rounded-full border font-semibold text-[11px] ${badgeColor}">${st.netMarginPct.toFixed(1)}%</span>
                        </td>
                        <td class="py-3 px-2 text-right font-semibold text-[#B45309]">${st.maxCpaPlaced > 0 ? fmtCop(st.maxCpaPlaced) : 'Negativo'}</td>
                        <td class="py-3 pl-2 pr-2 text-right font-semibold text-[#0E7490]">${st.breakEvenRoas ? st.breakEvenRoas.toFixed(2) + 'x' : '∞'}</td>
                    </tr>
                `;
            }).join('');
        }

        const totalFixed = (s.fixed_costs || []).reduce((acc, fc) => acc + (Number(fc.monthly_cop) || 0), 0);
        document.getElementById('sum-fixed-badge').textContent = fmtCop(totalFixed) + ' / mes';

        const rawM1 = Number(s.sales_mix?.pct_1_bolsa) || 0;
        const rawM2 = Number(s.sales_mix?.pct_2_bolsas) || 0;
        const rawM3 = Number(s.sales_mix?.pct_3_bolsas) || 0;
        const mixSum = rawM1 + rawM2 + rawM3;
        const w1 = mixSum > 0 ? rawM1 / mixSum : 1;
        const w2 = mixSum > 0 ? rawM2 / mixSum : 0;
        const w3 = mixSum > 0 ? rawM3 / mixSum : 0;

        const mixBadge = document.getElementById('fin-mix-sum-badge');
        if (mixBadge) {
            mixBadge.textContent = Math.round(mixSum) === 100
                ? 'Suma: 100%'
                : `Suma: ${Math.round(mixSum)}% (normalizado)`;
            mixBadge.className = Math.round(mixSum) === 100
                ? 'text-[11px] font-semibold text-[#0F766E]'
                : 'text-[11px] font-semibold text-[#B45309]';
        }

        const p1 = packStats['1_bolsa'];
        const p2 = packStats['2_bolsas'];
        const p3 = packStats['3_bolsas'];

        const blendedPrice = w1 * p1.price + w2 * p2.price + w3 * p3.price;
        const blendedBags = w1 * 1 + w2 * 2 + w3 * 3;
        const blendedNetDelivered = w1 * p1.netProfitDelivered + w2 * p2.netProfitDelivered + w3 * p3.netProfitDelivered;
        const blendedNetPerBag = blendedBags > 0 ? blendedNetDelivered / blendedBags : 0;
        const blendedMaxCpa = w1 * p1.maxCpaPlaced + w2 * p2.maxCpaPlaced + w3 * p3.maxCpaPlaced;
        const blendedBeRoas = blendedMaxCpa > 0 ? blendedPrice / blendedMaxCpa : null;

        const useAutoBatch = Boolean(s.batch?.use_auto_main_batch ?? true);
        const batchCustomInput = document.getElementById('fin-batch-custom');
        const batchInvestment = (useAutoBatch && autoBatchInvestment > 0)
            ? autoBatchInvestment
            : (Number(s.batch?.custom_batch_investment) || 0);
        if (batchCustomInput) {
            batchCustomInput.disabled = useAutoBatch && autoBatchInvestment > 0;
            batchCustomInput.classList.toggle('opacity-60', batchCustomInput.disabled);
            if (useAutoBatch && autoBatchInvestment > 0) {
                batchCustomInput.value = Math.round(autoBatchInvestment);
            }
        }
        const mainBatchBagsYield = autoBatchYields.length > 0 ? Math.min(...autoBatchYields) : 140;
        const targetProfit = Number(s.batch?.target_monthly_profit) || 0;

        const isProfitable = blendedNetDelivered > 0;
        document.getElementById('fin-negative-alert')?.classList.toggle('hidden', isProfitable);

        const beDelivered = isProfitable ? Math.ceil(totalFixed / blendedNetDelivered) : 0;
        const bePlaced = isProfitable ? Math.ceil(beDelivered / deliveryRate) : 0;
        const beBags = isProfitable ? Math.ceil(beDelivered * blendedBags) : 0;
        const beRevenue = beDelivered * blendedPrice;
        const beAdsMonthly = bePlaced * cpa;

        const batchPaybackBagsNet = (blendedNetPerBag > 0 && batchInvestment > 0)
            ? Math.ceil(batchInvestment / blendedNetPerBag)
            : 0;
        const batchPaybackBagsGross = (p1.price > 0 && batchInvestment > 0)
            ? Math.ceil(batchInvestment / p1.price)
            : 0;
        const batchTotalProfit = mainBatchBagsYield * blendedNetPerBag;

        const goalDelivered = isProfitable ? Math.ceil((totalFixed + targetProfit) / blendedNetDelivered) : 0;
        const goalPlaced = isProfitable ? Math.ceil(goalDelivered / deliveryRate) : 0;
        const goalBags = isProfitable ? Math.ceil(goalDelivered * blendedBags) : 0;
        const goalAdsMonthly = goalPlaced * cpa;
        const goalRevenue = goalDelivered * blendedPrice;
        const goalBatches = mainBatchBagsYield > 0 ? (goalBags / mainBatchBagsYield) : 0;

        const cogsPctOf1 = p1.price > 0 ? ((cogsPerBag / p1.price) * 100).toFixed(1) : '0';
        document.getElementById('kpi-cogs-bag').textContent = fmtCop(cogsPerBag);
        document.getElementById('kpi-cogs-sub').textContent = `${cogsPctOf1}% del precio de 1 bolsa (${fmtCop(totalFormulaPerBag)} fórm. + ${fmtCop(packagingPerBag)} emp.)`;

        const kpiNet1 = document.getElementById('kpi-net-1bag');
        kpiNet1.textContent = fmtCop(p1.netProfitDelivered);
        kpiNet1.className = 'text-2xl font-bold tracking-tight mt-1.5 tabular-nums ' + (p1.netProfitDelivered >= 0 ? 'text-[#0F766E]' : 'text-[#B91C1C]');
        document.getElementById('kpi-net-1bag-sub').textContent = `Margen: ${p1.netMarginPct.toFixed(1)}% · CPA máx: ${p1.maxCpaPlaced > 0 ? fmtCop(p1.maxCpaPlaced) : '$0'}`;

        const kpiBlend = document.getElementById('kpi-net-blended');
        kpiBlend.textContent = fmtCop(blendedNetDelivered);
        kpiBlend.className = 'text-2xl font-bold tracking-tight mt-1.5 tabular-nums ' + (blendedNetDelivered >= 0 ? 'text-[#6D28D9]' : 'text-[#B91C1C]');
        document.getElementById('kpi-net-blended-sub').textContent = `${fmtCop(blendedNetPerBag)}/bolsa · Ticket prom: ${fmtCop(blendedPrice)}`;

        document.getElementById('kpi-be-orders').textContent = isProfitable ? `${bePlaced} ped.` : 'No alcanza';
        document.getElementById('kpi-be-sub').textContent = isProfitable
            ? `${beBags} bolsas/mes · ${(bePlaced / 30).toFixed(1)} ped/día`
            : 'Ajusta CPA o precios';

        document.getElementById('kpi-batch-payback').textContent = batchPaybackBagsNet > 0 ? `${batchPaybackBagsNet} bolsas` : '—';
        document.getElementById('kpi-batch-sub').textContent = `Inversión ${fmtCop(batchInvestment)} · Bruto: ${batchPaybackBagsGross} bol.`;

        document.getElementById('be-fixed-label').textContent = `Fijos: ${fmtCop(totalFixed)}/mes`;
        document.getElementById('be-placed-orders').textContent = isProfitable ? bePlaced : '—';
        document.getElementById('be-delivered-orders').textContent = isProfitable ? `${beDelivered} entregados` : 'Margen ≤ 0';
        document.getElementById('be-daily-orders').textContent = isProfitable ? (bePlaced / 30).toFixed(1) : '—';
        document.getElementById('be-bags').textContent = isProfitable ? beBags : '—';
        document.getElementById('be-ads-budget').textContent = isProfitable ? `Ads: ${fmtCop(beAdsMonthly)}` : '—';
        document.getElementById('be-revenue').textContent = isProfitable ? fmtCop(beRevenue) : '—';
        document.getElementById('be-roas').textContent = blendedBeRoas ? `ROAS mín: ${blendedBeRoas.toFixed(2)}x` : 'ROAS: ∞';

        document.getElementById('batch-investment-label').textContent = `Lote: ${fmtCop(batchInvestment)}`;
        document.getElementById('batch-payback-net').textContent = batchPaybackBagsNet > 0 ? `${batchPaybackBagsNet} bolsas` : 'No rentable';
        document.getElementById('batch-payback-gross').textContent = `Venta bruta: ${batchPaybackBagsGross} bolsas`;
        document.getElementById('batch-yield-bags').textContent = `${mainBatchBagsYield} bolsas`;
        document.getElementById('batch-full-cogs').textContent = `Prod. total lote: ${fmtCop(mainBatchBagsYield * cogsPerBag)}`;
        const btpEl = document.getElementById('batch-total-profit');
        btpEl.textContent = fmtCop(batchTotalProfit);
        btpEl.className = 'text-base font-bold tabular-nums mt-0.5 ' + (batchTotalProfit >= 0 ? 'text-[#0F766E]' : 'text-[#B91C1C]');

        document.getElementById('goal-profit-label').textContent = `${fmtCop(targetProfit)} libre/mes`;
        document.getElementById('goal-daily-orders').textContent = isProfitable ? (goalPlaced / 30).toFixed(1) : '—';
        document.getElementById('goal-monthly-orders').textContent = isProfitable ? `${goalPlaced} ped/mes` : '—';
        document.getElementById('goal-bags').textContent = isProfitable ? goalBags : '—';
        document.getElementById('goal-batches').textContent = isProfitable ? `${goalBatches.toFixed(1)} bultos/mes` : '—';
        document.getElementById('goal-daily-ads').textContent = isProfitable ? fmtCop(goalAdsMonthly / 30) : '—';
        document.getElementById('goal-monthly-ads').textContent = isProfitable ? `Mes: ${fmtCop(goalAdsMonthly)}` : '—';
        document.getElementById('goal-revenue').textContent = isProfitable ? fmtCop(goalRevenue) : '—';

        const calcRealBucket = (bucket, manualAdSpend) => {
            const ordCount = bucket.orders || 0;
            const c = bucket.counts || {};
            const n1 = c['1_bolsa'] || 0;
            const n2 = c['2_bolsas'] || 0;
            const n3 = c['3_bolsas'] || 0;

            const deliveredFactor = deliveryRate;
            const grossRevPlaced = bucket.revenue || 0;
            const expectedDeliveredRev = grossRevPlaced * deliveredFactor;

            const deliveredCogs = ((n1 * 1) + (n2 * 2) + (n3 * 3)) * cogsPerBag * deliveredFactor;
            const outboundLogi = ordCount * (ship + dpack);
            const returnExtraShip = ordCount * retRate * Math.max(0, retMult - 1) * ship;
            const codAndTax = expectedDeliveredRev * (codPct + taxPct) + (ordCount * deliveredFactor * codFixed);
            const adSpendUsed = manualAdSpend > 0 ? manualAdSpend : (ordCount * cpa);
            const totalCosts = deliveredCogs + outboundLogi + returnExtraShip + codAndTax + adSpendUsed;
            const netProfit = expectedDeliveredRev - totalCosts;

            return {
                ordCount,
                bags: bucket.bags || 0,
                grossRevPlaced,
                expectedDeliveredRev,
                totalCosts,
                netProfit,
                usedManualAds: manualAdSpend > 0,
            };
        };

        const todayLive = calcRealBucket(BIOLAB_ORDERS_SUMMARY.today, Number(s.marketing?.ad_spend_today) || 0);
        const allLive = calcRealBucket(BIOLAB_ORDERS_SUMMARY.all, Number(s.marketing?.ad_spend_total) || 0);

        document.getElementById('live-today-counts').textContent = `${todayLive.ordCount} pedidos · ${todayLive.bags} bolsas`;
        document.getElementById('live-today-rev').textContent = fmtCop(todayLive.grossRevPlaced);
        document.getElementById('live-today-costs').textContent = fmtCop(todayLive.totalCosts);
        const ltpEl = document.getElementById('live-today-profit');
        ltpEl.textContent = fmtCop(todayLive.netProfit);
        ltpEl.className = 'text-xl font-bold tabular-nums ' + (todayLive.netProfit >= 0 ? 'text-[#0F766E]' : 'text-[#B91C1C]');
        document.getElementById('live-today-note').textContent = (todayLive.usedManualAds ? 'Con pauta real ingresada' : 'Con CPA estimado') + ` · descuenta ${Math.round(retRate * 100)}% devol.`;

        document.getElementById('live-all-counts').textContent = `${allLive.ordCount} pedidos · ${allLive.bags} bolsas`;
        document.getElementById('live-all-rev').textContent = fmtCop(allLive.grossRevPlaced);
        document.getElementById('live-all-costs').textContent = fmtCop(allLive.totalCosts);
        const lapEl = document.getElementById('live-all-profit');
        lapEl.textContent = fmtCop(allLive.netProfit);
        lapEl.className = 'text-xl font-bold tabular-nums ' + (allLive.netProfit >= 0 ? 'text-[#6D28D9]' : 'text-[#B91C1C]');
        document.getElementById('live-all-note').textContent = (allLive.usedManualAds ? 'Con pauta real ingresada' : 'Con CPA estimado') + ` · descuenta ${Math.round(retRate * 100)}% devol.`;

        const batchPct = batchInvestment > 0 ? Math.max(0, Math.min(100, Math.round((allLive.netProfit / batchInvestment) * 100))) : 0;
        document.getElementById('prog-batch-text').textContent = `${batchPct}% (${fmtCop(Math.max(0, allLive.netProfit))} / ${fmtCop(batchInvestment)})`;
        document.getElementById('prog-batch-bar').style.width = `${batchPct}%`;

        const bePct = totalFixed > 0 ? Math.max(0, Math.min(100, Math.round((allLive.netProfit / totalFixed) * 100))) : 100;
        document.getElementById('prog-be-text').textContent = `${bePct}% (${fmtCop(Math.max(0, allLive.netProfit))} / ${fmtCop(totalFixed)})`;
        document.getElementById('prog-be-bar').style.width = `${bePct}%`;

        const bannerToday = document.getElementById('today-net-profit-inline');
        if (bannerToday) {
            bannerToday.textContent = fmtCop(todayLive.netProfit);
            bannerToday.className = 'font-semibold tabular-nums ' + (todayLive.netProfit >= 0 ? 'text-[#0F766E]' : 'text-[#B91C1C]');
        }
        const bannerAll = document.getElementById('all-net-profit-inline');
        if (bannerAll) {
            bannerAll.textContent = fmtCop(allLive.netProfit);
            bannerAll.className = 'font-semibold tabular-nums ' + (allLive.netProfit >= 0 ? 'text-[#0F766E]' : 'text-[#B91C1C]');
        }

        lastFinanceComputed = {
            cogsPerBag,
            packStats,
            totalFixed,
            bePlaced,
            beBags,
            batchInvestment,
            batchPaybackBagsNet,
            blendedBeRoas,
            targetProfit,
            goalPlaced,
            goalBags,
        };
    }

    async function saveFinanceConfigServer() {
        syncScalarFieldsToState();
        const btn = document.getElementById('fin-save-btn');
        if (btn) {
            btn.disabled = true;
            btn.textContent = 'Guardando...';
        }
        try {
            const res = await fetch('/biolab/finance-config', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ pin: BIOLAB_PIN, config: financeState }),
            });
            const data = await res.json();
            if (data.ok) {
                financeState = data.config;
                markFinanceDirty(false);
                const savedBadge = document.getElementById('fin-saved-badge');
                if (savedBadge) {
                    const nowStr = new Date().toLocaleTimeString('es-CO', { hour: '2-digit', minute: '2-digit' });
                    savedBadge.textContent = `Guardado ${nowStr}`;
                }
                showPwaBanner('Configuración de costos y punto de equilibrio guardada en el servidor.');
            } else {
                showPwaBanner('No se pudo guardar: ' + (data.error || 'error desconocido'));
            }
        } catch (e) {
            showPwaBanner('Error de red al guardar los precios.');
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.textContent = 'Guardar configuración';
            }
        }
    }

    async function resetFinanceConfigServer() {
        if (!confirm('¿Restaurar todos los precios de producción y gastos fijos a los valores base iniciales?')) {
            return;
        }
        try {
            const res = await fetch('/biolab/finance-config/reset', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ pin: BIOLAB_PIN }),
            });
            const data = await res.json();
            if (data.ok && data.config) {
                financeState = data.config;
                renderFinanceInputsFromState();
                markFinanceDirty(false);
                showPwaBanner('Valores base restaurados correctamente.');
            }
        } catch (e) {
            showPwaBanner('Error restaurando valores base.');
        }
    }

    async function copyFinanceSummary() {
        if (!lastFinanceComputed) return;
        const c = lastFinanceComputed;
        const p1 = c.packStats['1_bolsa'];
        const p2 = c.packStats['2_bolsas'];
        const p3 = c.packStats['3_bolsas'];
        const text = [
            'AVIPET BioLab® — Resumen Costos y Punto de Equilibrio',
            `• Costo Producción / Bolsa (250g): ${fmtCop(c.cogsPerBag)} COP`,
            `• 1 Bolsa (${fmtCop(p1.price)}): Utilidad neta ${fmtCop(p1.netProfitDelivered)} (${p1.netMarginPct.toFixed(1)}%) | CPA máx: ${fmtCop(p1.maxCpaPlaced)} | ROAS mín: ${p1.breakEvenRoas ? p1.breakEvenRoas.toFixed(2) + 'x' : '∞'}`,
            `• Pack Dúo (${fmtCop(p2.price)}): Utilidad neta ${fmtCop(p2.netProfitDelivered)} (${p2.netMarginPct.toFixed(1)}%) | CPA máx: ${fmtCop(p2.maxCpaPlaced)}`,
            `• Pack Trío (${fmtCop(p3.price)}): Utilidad neta ${fmtCop(p3.netProfitDelivered)} (${p3.netMarginPct.toFixed(1)}%) | CPA máx: ${fmtCop(p3.maxCpaPlaced)}`,
            `• Gastos Fijos Mensuales: ${fmtCop(c.totalFixed)}`,
            `• Punto de Equilibrio Mensual: ${c.bePlaced} pedidos/mes (${c.beBags} bolsas)`,
            `• Recuperación Bulto (${fmtCop(c.batchInvestment)}): ${c.batchPaybackBagsNet} bolsas en utilidad neta real`,
            `• Para ganar ${fmtCop(c.targetProfit)}/mes: ${c.goalPlaced} pedidos/mes (${(c.goalPlaced / 30).toFixed(1)}/día · ${c.goalBags} bolsas)`,
        ].join('\n');

        try {
            await navigator.clipboard.writeText(text);
            showPwaBanner('Resumen financiero copiado al portapapeles.');
        } catch (e) {
            showPwaBanner('No se pudo copiar automáticamente en este navegador.');
        }
    }
</script>
