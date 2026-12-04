<div class="space-y-6 pb-10">
    <!-- Header -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="text-xs font-bold text-blue-600 uppercase tracking-wider flex items-center gap-2">
                <i class="fa-solid fa-file-excel"></i><span>Inteligencia Financiera y Operativa</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 mt-1">Reportes, Liquidación de Caja y Auditoría</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Arqueo diario consolidado, exportación CSV y analítica comercial con filtros SQL preparados.</p>
        </div>
        <div class="flex gap-2 text-xs">
            <a href="index.php?modulo=reportes&tab=liquidacion" class="px-3.5 py-2 rounded-xl font-bold <?= $tab === 'liquidacion' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700' ?>">Liquidación de Caja</a>
            <a href="index.php?modulo=reportes&tab=comercial" class="px-3.5 py-2 rounded-xl font-bold <?= $tab === 'comercial' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700' ?>">Analítica Comercial</a>
            <a href="index.php?modulo=reportes&tab=auditoria" class="px-3.5 py-2 rounded-xl font-bold <?= $tab === 'auditoria' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700' ?>">Auditoría</a>
        </div>
    </div>

    <?php if ($tab === 'liquidacion'): ?>
        <!-- Filtros Liquidación -->
        <form method="GET" action="index.php" class="bg-white p-4 rounded-2xl border border-slate-200 grid grid-cols-1 sm:grid-cols-5 gap-3 text-xs no-print">
            <input type="hidden" name="modulo" value="reportes">
            <input type="hidden" name="tab" value="liquidacion">
            <select name="responsable" class="px-3 py-2 border border-slate-200 rounded-xl">
                <option value="TODOS">Todos los Responsables</option>
                <?php foreach ($responsablesCaja as $r): ?>
                    <option value="<?= htmlspecialchars($r, ENT_QUOTES, 'UTF-8') ?>" <?= $respFiltro === $r ? 'selected' : '' ?>><?= htmlspecialchars($r, ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
            <input type="date" name="fecha" value="<?= htmlspecialchars($fechaLiq, ENT_QUOTES, 'UTF-8') ?>" class="px-3 py-2 border border-slate-200 rounded-xl">
            <select name="turno" class="px-3 py-2 border border-slate-200 rounded-xl">
                <option value="TODOS">Todos los Turnos</option>
                <option value="Mañana" <?= $turnoLiq === 'Mañana' ? 'selected' : '' ?>>Mañana</option>
                <option value="Tarde" <?= $turnoLiq === 'Tarde' ? 'selected' : '' ?>>Tarde</option>
            </select>
            <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 text-white font-bold cursor-pointer">Aplicar Filtros</button>
            <a href="index.php?modulo=reportes&accion=exportar_csv&responsable=<?= urlencode($respFiltro) ?>&fecha=<?= urlencode($fechaLiq) ?>&turno=<?= urlencode($turnoLiq) ?>"
               class="px-4 py-2 rounded-xl bg-emerald-600 text-white font-bold text-center">
                Exportar CSV
            </a>
        </form>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white p-5 rounded-2xl border border-emerald-200">
                <div class="text-xs font-bold text-emerald-700 uppercase">Ingresos Consolidados</div>
                <div class="text-2xl font-black text-emerald-700 mt-1">S/ <?= number_format((float)$liquidacion['total_ingresos'], 2) ?></div>
            </div>
            <div class="bg-white p-5 rounded-2xl border border-rose-200">
                <div class="text-xs font-bold text-rose-700 uppercase">Egresos Operativos</div>
                <div class="text-2xl font-black text-rose-600 mt-1">S/ <?= number_format((float)$liquidacion['total_egresos'], 2) ?></div>
            </div>
            <div class="bg-white p-5 rounded-2xl border border-blue-200">
                <div class="text-xs font-bold text-blue-700 uppercase">Saldo Neto a Liquidar</div>
                <div class="text-2xl font-black text-blue-700 mt-1">S/ <?= number_format((float)$liquidacion['saldo_neto'], 2) ?></div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 uppercase text-[11px] font-bold">
                        <tr>
                            <th class="px-4 py-3">Fecha</th>
                            <th class="px-4 py-3">Turno</th>
                            <th class="px-4 py-3">Tipo</th>
                            <th class="px-4 py-3">Origen / Concepto</th>
                            <th class="px-4 py-3">Responsable</th>
                            <th class="px-4 py-3 text-right">Monto</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($liquidacion['entradas'] as $e): ?>
                            <tr>
                                <td class="px-4 py-3 font-mono"><?= htmlspecialchars($e['fecha_ymd'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="px-4 py-3"><?= htmlspecialchars($e['turno'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $e['tipo'] === 'INGRESO' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' ?>">
                                        <?= htmlspecialchars($e['tipo'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-900"><?= htmlspecialchars($e['origen'], ENT_QUOTES, 'UTF-8') ?></div>
                                    <div class="text-[11px] text-slate-500"><?= htmlspecialchars($e['detalle'], ENT_QUOTES, 'UTF-8') ?></div>
                                </td>
                                <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($e['responsable'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="px-4 py-3 text-right font-extrabold <?= $e['tipo'] === 'INGRESO' ? 'text-emerald-700' : 'text-rose-600' ?>">
                                    <?= $e['tipo'] === 'INGRESO' ? '+' : '-' ?> S/ <?= number_format((float)$e['monto'], 2) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php elseif ($tab === 'comercial'): ?>
        <!-- Filtros Dinámicos por Fecha, Cliente, Estado y Usuario -->
        <form method="GET" action="index.php" class="bg-white p-4 rounded-2xl border border-slate-200 grid grid-cols-1 sm:grid-cols-6 gap-2.5 text-xs">
            <input type="hidden" name="modulo" value="reportes">
            <input type="hidden" name="tab" value="comercial">
            <input type="date" name="fecha_desde" value="<?= htmlspecialchars($fechaDesde, ENT_QUOTES, 'UTF-8') ?>" class="px-3 py-2 border border-slate-200 rounded-xl">
            <input type="date" name="fecha_hasta" value="<?= htmlspecialchars($fechaHasta, ENT_QUOTES, 'UTF-8') ?>" class="px-3 py-2 border border-slate-200 rounded-xl">
            <select name="cliente_id" class="px-3 py-2 border border-slate-200 rounded-xl">
                <option value="TODOS">Todos los Clientes</option>
                <?php foreach ($clientes as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= $clienteIdCom === (string)$c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['name'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
            <select name="estado" class="px-3 py-2 border border-slate-200 rounded-xl">
                <option value="TODOS">Todos los Estados</option>
                <?php foreach (['Por contactar','En seguimiento','Aceptada','Venta Concluida','Cerrada','Rechazada','Cancelada','Excepción'] as $st): ?>
                    <option value="<?= $st ?>" <?= $estadoCom === $st ? 'selected' : '' ?>><?= $st ?></option>
                <?php endforeach; ?>
            </select>
            <select name="usuario_id" class="px-3 py-2 border border-slate-200 rounded-xl">
                <option value="TODOS">Todos los Asesores</option>
                <?php foreach ($usuarios as $u): ?>
                    <option value="<?= (int)$u['id'] ?>" <?= $usuarioIdCom === (string)$u['id'] ? 'selected' : '' ?>><?= htmlspecialchars($u['name'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 text-white font-bold cursor-pointer">Filtrar</button>
        </form>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="bg-white p-5 rounded-2xl border border-slate-200 space-y-3">
                <h3 class="text-sm font-extrabold text-slate-900">Embudo por Estado Comercial</h3>
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 text-slate-500 font-bold">
                        <tr><th class="p-2.5">Estado</th><th class="p-2.5 text-center">Cant.</th><th class="p-2.5 text-right">Cotizado</th><th class="p-2.5 text-right">Cobrado</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($analitica['por_estado'] as $row): ?>
                            <tr>
                                <td class="p-2.5 font-bold"><?= htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="p-2.5 text-center"><?= (int)$row['cantidad'] ?></td>
                                <td class="p-2.5 text-right">S/ <?= number_format((float)$row['monto_total'], 2) ?></td>
                                <td class="p-2.5 text-right text-emerald-700 font-bold">S/ <?= number_format((float)$row['cobrado'], 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200 space-y-3">
                <h3 class="text-sm font-extrabold text-slate-900">Ventas por Línea de Producto / Servicio</h3>
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 text-slate-500 font-bold">
                        <tr><th class="p-2.5">Categoría</th><th class="p-2.5 text-center">Ítems</th><th class="p-2.5 text-right">Monto Total</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($analitica['por_categoria'] as $cat): ?>
                            <tr>
                                <td class="p-2.5 font-bold"><?= htmlspecialchars($cat['category'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="p-2.5 text-center"><?= (int)$cat['items_count'] ?></td>
                                <td class="p-2.5 text-right font-bold text-blue-700">S/ <?= number_format((float)$cat['monto'], 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php else: ?>
        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
            <div class="p-4 border-b border-slate-100 font-extrabold text-sm text-slate-900">Bitácora de Auditoría Reciente</div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 uppercase text-[11px] font-bold">
                        <tr>
                            <th class="px-4 py-3">Fecha/Hora</th>
                            <th class="px-4 py-3">Módulo</th>
                            <th class="px-4 py-3">Usuario / Rol</th>
                            <th class="px-4 py-3">Acción y Detalle</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($auditorias as $a): ?>
                            <tr>
                                <td class="px-4 py-3 font-mono text-[11px] whitespace-nowrap"><?= htmlspecialchars($a['timestamp'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="px-4 py-3 font-bold"><?= htmlspecialchars($a['module'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="px-4 py-3">
                                    <div class="font-bold"><?= htmlspecialchars($a['user_name'], ENT_QUOTES, 'UTF-8') ?></div>
                                    <div class="text-[10px] text-slate-500"><?= htmlspecialchars($a['user_role'], ENT_QUOTES, 'UTF-8') ?></div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-900"><?= htmlspecialchars($a['action'], ENT_QUOTES, 'UTF-8') ?></div>
                                    <div class="text-[11px] text-slate-500"><?= htmlspecialchars($a['detail'], ENT_QUOTES, 'UTF-8') ?></div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>
