<div class="space-y-6 pb-10">
    <!-- Banner Superior -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="text-xs font-bold text-blue-600 uppercase tracking-wider flex items-center gap-2">
                <i class="fa-solid fa-chart-line"></i>
                <span>Panel de Control Ejecutivo &bull; JK Soluciones E.I.R.L.</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 mt-1">Resumen Comercial y Operativo</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Métricas calculadas en tiempo real desde la base de datos MySQL.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <?php if (Usuario::tienePermiso($usuarioActual['role'], 'manage_quotations')): ?>
                <a href="index.php?modulo=cotizaciones&crear=1" class="px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold flex items-center gap-2 shadow-sm">
                    <i class="fa-solid fa-plus"></i> Nueva Cotización
                </a>
            <?php endif; ?>
            <a href="index.php?modulo=seguimiento" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold flex items-center gap-2">
                <i class="fa-solid fa-phone-volume"></i> Ir a Seguimiento
            </a>
        </div>
    </div>

    <!-- 4 Tarjetas KPI -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-2xs space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase">En Negociación</span>
                <span class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center"><i class="fa-solid fa-briefcase"></i></span>
            </div>
            <div class="text-2xl font-black text-slate-900"><?= (int)($kpis['en_negociacion'] ?? 0) ?> <span class="text-xs font-semibold text-slate-500">cotizaciones</span></div>
            <div class="text-xs font-bold text-blue-600">S/ <?= number_format((float)($kpis['monto_negociacion'] ?? 0), 2) ?></div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-2xs space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase">Ventas Concretadas</span>
                <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center"><i class="fa-solid fa-circle-check"></i></span>
            </div>
            <div class="text-2xl font-black text-slate-900"><?= (int)($kpis['ventas_concretadas'] ?? 0) ?> <span class="text-xs font-semibold text-slate-500">cerradas</span></div>
            <div class="text-xs font-bold text-emerald-600">S/ <?= number_format((float)($kpis['monto_concretado'] ?? 0), 2) ?></div>
        </div>

        <div class="bg-white p-5 rounded-2xl border <?= ((int)($kpis['alertas_48h'] ?? 0) > 0) ? 'border-amber-300 bg-amber-50/40' : 'border-slate-200' ?> shadow-2xs space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-amber-800 uppercase">Alertas &gt;48h</span>
                <span class="w-9 h-9 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center"><i class="fa-solid fa-triangle-exclamation"></i></span>
            </div>
            <div class="text-2xl font-black text-amber-900"><?= (int)($kpis['alertas_48h'] ?? 0) ?> <span class="text-xs font-semibold text-amber-700">sin contacto</span></div>
            <a href="index.php?modulo=seguimiento&urgentes=1" class="text-xs font-bold text-amber-800 hover:underline inline-block">Atender alertas prioritarias &rarr;</a>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-2xs space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase">Total Cobrado</span>
                <span class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center"><i class="fa-solid fa-sack-dollar"></i></span>
            </div>
            <div class="text-2xl font-black text-slate-900">S/ <?= number_format((float)($kpis['total_cobrado'] ?? 0), 2) ?></div>
            <div class="text-xs text-slate-500 font-semibold">Ingresos conciliados en caja</div>
        </div>
    </div>

    <!-- Alertas Prioritarias y Agenda Comercial -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-6 bg-white rounded-2xl border border-slate-200 p-5 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h2 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-bell text-amber-500"></i> Alertas Prioritarias (&gt;48h sin contacto)
                </h2>
                <span class="text-xs font-bold px-2 py-0.5 rounded-full bg-amber-100 text-amber-800"><?= count($alertasUrgentes) ?></span>
            </div>
            <?php if (empty($alertasUrgentes)): ?>
                <p class="text-xs text-slate-500 py-4 text-center">No existen cotizaciones pendientes de contacto mayores a 48 horas.</p>
            <?php else: ?>
                <div class="space-y-2.5">
                    <?php foreach (array_slice($alertasUrgentes, 0, 5) as $alerta): ?>
                        <div class="p-3 rounded-xl border border-amber-200 bg-amber-50/50 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-xs font-extrabold text-blue-900 bg-blue-100 px-2 py-0.5 rounded"><?= htmlspecialchars($alerta['codigo'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="text-[11px] font-bold text-amber-800"><?= (int)$alerta['horas_transcurridas'] ?>h sin gestión</span>
                                </div>
                                <div class="text-xs font-bold text-slate-900 truncate mt-1"><?= htmlspecialchars($alerta['client_name'], ENT_QUOTES, 'UTF-8') ?></div>
                            </div>
                            <a href="index.php?modulo=seguimiento&id=<?= (int)$alerta['id'] ?>" class="px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-slate-950 text-xs font-bold shrink-0">
                                Contactar
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="lg:col-span-6 bg-white rounded-2xl border border-slate-200 p-5 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h2 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-calendar-check text-blue-600"></i> Próximas Actividades Programadas
                </h2>
                <span class="text-xs font-bold px-2 py-0.5 rounded-full bg-blue-100 text-blue-800"><?= count($actividadesHoy) ?></span>
            </div>
            <?php if (empty($actividadesHoy)): ?>
                <p class="text-xs text-slate-500 py-4 text-center">No hay próximos seguimientos agendados.</p>
            <?php else: ?>
                <div class="space-y-2.5">
                    <?php foreach (array_slice($actividadesHoy, 0, 5) as $act): ?>
                        <div class="p-3 rounded-xl border border-slate-200 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-slate-900 truncate">
                                    <?= htmlspecialchars($act['codigo'], ENT_QUOTES, 'UTF-8') ?> &bull; <?= htmlspecialchars($act['client_name'], ENT_QUOTES, 'UTF-8') ?>
                                </div>
                                <div class="text-[11px] text-slate-500 mt-0.5">
                                    <i class="fa-regular fa-clock mr-1"></i> <?= htmlspecialchars((string)$act['next_follow_up_at'], ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            </div>
                            <a href="index.php?modulo=seguimiento&id=<?= (int)$act['id'] ?>" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold shrink-0">
                                Ver
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Tabla de Cotizaciones Recientes -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="text-sm font-extrabold text-slate-900">Cotizaciones Recientes</h2>
            <a href="index.php?modulo=cotizaciones" class="text-xs font-bold text-blue-600 hover:underline">Ver todas &rarr;</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase text-[11px] font-bold border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">Código</th>
                        <th class="px-4 py-3">Cliente</th>
                        <th class="px-4 py-3">Estado</th>
                        <th class="px-4 py-3 text-right">Total</th>
                        <th class="px-4 py-3 text-right">Pagado</th>
                        <th class="px-4 py-3 text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach (array_slice($cotizaciones, 0, 8) as $cot): ?>
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3 font-mono font-bold text-blue-900"><?= htmlspecialchars($cot['codigo'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="px-4 py-3 font-semibold text-slate-800"><?= htmlspecialchars($cot['client_name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="px-4 py-3">
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-700">
                                    <?= htmlspecialchars($cot['normalized_status'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right font-bold">S/ <?= number_format((float)$cot['total_amount'], 2) ?></td>
                            <td class="px-4 py-3 text-right font-bold text-emerald-700">S/ <?= number_format((float)$cot['total_paid'], 2) ?></td>
                            <td class="px-4 py-3 text-center space-x-2">
                                <a href="index.php?modulo=cotizaciones&ver_id=<?= (int)$cot['id'] ?>" class="text-blue-600 hover:underline font-bold">Detalle</a>
                                <a href="index.php?modulo=cotizaciones&accion=imprimir&id=<?= (int)$cot['id'] ?>" target="_blank" class="text-slate-600 hover:underline font-bold">Imprimir</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
