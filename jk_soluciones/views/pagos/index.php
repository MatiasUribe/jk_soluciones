<div class="space-y-6 pb-10">
    <!-- Header -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="text-xs font-bold text-emerald-700 uppercase tracking-wider flex items-center gap-2">
                <i class="fa-solid fa-credit-card"></i><span>Gestión de Caja, Facturación Electrónica y O/S</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 mt-1">Pagos, Caja Chica, SUNAT y Órdenes de Servicio</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Cobranzas con voucher, arqueo de caja chica, emisión UBL 2.1 y control técnico de instalaciones.</p>
        </div>
        <span class="px-3 py-1.5 rounded-xl bg-emerald-50 border border-emerald-200 text-xs font-bold text-emerald-800">
            Rol Activo: <?= htmlspecialchars($usuarioActual['role'], ENT_QUOTES, 'UTF-8') ?>
        </span>
    </div>

    <!-- Navegación 4 Submódulos -->
    <div class="bg-white p-2 rounded-2xl border border-slate-200 flex flex-wrap gap-2 text-xs">
        <?php
        $subTabs = [
            'cobranzas' => ['1. Cobranzas de Cotizaciones', 'bg-emerald-600 text-white'],
            'caja_chica' => ['2. Caja Chica (' . count($movimientosCaja) . ')', 'bg-blue-600 text-white'],
            'facturacion' => ['3. Facturación SUNAT (' . count($comprobantes) . ')', 'bg-indigo-600 text-white'],
            'ordenes_servicio' => ['4. Órdenes de Servicio (' . count($ordenesServicio) . ')', 'bg-amber-500 text-slate-950'],
        ];
        foreach ($subTabs as $k => [$label, $cls]):
            $act = ($tab === $k);
        ?>
            <a href="index.php?modulo=pagos&tab=<?= $k ?>"
               class="px-4 py-2.5 rounded-xl font-bold transition-all <?= $act ? $cls : 'text-slate-600 hover:bg-slate-100' ?>">
                <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if ($tab === 'cobranzas'): ?>
        <!-- TAB 1: COBRANZAS -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-5 space-y-2.5 max-h-[660px] overflow-y-auto pr-1">
                <?php foreach ($cotizaciones as $q): ?>
                    <?php
                    $sel = $cotizacionActiva && (int)$cotizacionActiva['id'] === (int)$q['id'];
                    $pct = ((float)$q['total_amount'] > 0) ? round(((float)$q['total_paid'] / (float)$q['total_amount']) * 100) : 0;
                    ?>
                    <a href="index.php?modulo=pagos&tab=cobranzas&cotizacion_id=<?= (int)$q['id'] ?>"
                       class="block p-4 rounded-2xl border transition-all text-xs space-y-2 <?= $sel ? 'bg-emerald-50/60 border-emerald-500 ring-2 ring-emerald-500/20' : 'bg-white border-slate-200' ?>">
                        <div class="flex justify-between items-center">
                            <span class="font-mono font-extrabold text-blue-900 bg-blue-100 px-2 py-0.5 rounded"><?= htmlspecialchars($q['codigo'], ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="font-bold text-slate-900">S/ <?= number_format((float)$q['total_amount'], 2) ?></span>
                        </div>
                        <div class="font-bold text-sm text-slate-900"><?= htmlspecialchars($q['client_name'], ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="flex justify-between text-[11px]">
                            <span>Pagado: <strong class="text-emerald-700">S/ <?= number_format((float)$q['total_paid'], 2) ?></strong> (<?= $pct ?>%)</span>
                            <span>Saldo: <strong class="text-rose-600">S/ <?= number_format((float)$q['remaining_balance'], 2) ?></strong></span>
                        </div>
                        <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                            <div class="h-full <?= $pct >= 100 ? 'bg-emerald-500' : 'bg-blue-600' ?>" style="width: <?= min(100, $pct) ?>%"></div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>

            <div class="lg:col-span-7">
                <?php if ($cotizacionActiva): ?>
                    <?php
                    $bloqueada = ((int)$cotizacionActiva['is_locked'] === 1 || (float)$cotizacionActiva['remaining_balance'] <= 0.01);
                    $saldo = (float)$cotizacionActiva['remaining_balance'];
                    $totalCot = (float)$cotizacionActiva['total_amount'];
                    ?>
                    <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-6">
                        <div class="flex justify-between items-start border-b border-slate-100 pb-4">
                            <div>
                                <span class="font-mono text-xs font-extrabold bg-blue-100 text-blue-900 px-2.5 py-1 rounded"><?= htmlspecialchars($cotizacionActiva['codigo'], ENT_QUOTES, 'UTF-8') ?></span>
                                <h2 class="text-lg font-extrabold text-slate-900 mt-2"><?= htmlspecialchars($cotizacionActiva['client_name'], ENT_QUOTES, 'UTF-8') ?></h2>
                                <p class="text-xs text-slate-500">Estado: <strong><?= htmlspecialchars($cotizacionActiva['normalized_status'], ENT_QUOTES, 'UTF-8') ?></strong> &bull; Saldo Pendiente: <strong class="text-rose-600">S/ <?= number_format($saldo, 2) ?></strong></p>
                            </div>
                            <?php if ((int)$cotizacionActiva['is_locked'] === 0 && Usuario::tienePermiso($usuarioActual['role'], 'CAN_MANAGE_PAYMENTS')): ?>
                                <form method="POST" action="index.php?modulo=pagos&accion=cerrar_venta" data-confirm="¿Desea cerrar definitivamente esta operación como Venta Concluida?">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="cotizacion_id" value="<?= (int)$cotizacionActiva['id'] ?>">
                                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold cursor-pointer">
                                        Cerrar Venta
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>

                        <?php if (!$bloqueada && Usuario::tienePermiso($usuarioActual['role'], 'CAN_MANAGE_PAYMENTS')): ?>
                            <form method="POST" action="index.php?modulo=pagos&accion=registrar_pago" enctype="multipart/form-data" class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-4 text-xs" data-confirm="¿Confirma el registro inmutable de este abono?">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="cotizacion_id" value="<?= (int)$cotizacionActiva['id'] ?>">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="font-extrabold text-slate-800">Registrar Nuevo Abono</span>
                                    <div class="flex gap-1.5">
                                        <button type="button" onclick="document.getElementById('inp-pago-monto').value='<?= number_format(min($saldo, $totalCot * 0.5), 2, '.', '') ?>'" class="px-2.5 py-1 rounded-lg bg-blue-100 text-blue-800 font-bold cursor-pointer">50%</button>
                                        <button type="button" onclick="document.getElementById('inp-pago-monto').value='<?= number_format(min($saldo, $totalCot * 0.6), 2, '.', '') ?>'" class="px-2.5 py-1 rounded-lg bg-blue-100 text-blue-800 font-bold cursor-pointer">60%</button>
                                        <button type="button" onclick="document.getElementById('inp-pago-monto').value='<?= number_format($saldo, 2, '.', '') ?>'" class="px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-800 font-bold cursor-pointer">100% Saldo</button>
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div>
                                        <label class="block font-bold text-slate-700 mb-1">Monto (S/) *</label>
                                        <input id="inp-pago-monto" type="number" step="0.01" min="0.01" max="<?= number_format($saldo, 2, '.', '') ?>" name="amount" value="<?= number_format($saldo, 2, '.', '') ?>" required class="w-full px-3 py-2 border border-slate-300 rounded-xl font-bold">
                                    </div>
                                    <div>
                                        <label class="block font-bold text-slate-700 mb-1">Método de Pago</label>
                                        <select name="payment_method" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                                            <option value="Transferencia BCP">Transferencia BCP</option>
                                            <option value="Transferencia BBVA">Transferencia BBVA</option>
                                            <option value="Yape / Plin">Yape / Plin</option>
                                            <option value="Efectivo">Efectivo en Caja</option>
                                            <option value="POS Tarjeta">POS Tarjeta</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block font-bold text-slate-700 mb-1">N.° Operación *</label>
                                        <input type="text" name="reference_number" value="OP-<?= rand(100000, 999999) ?>" required class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block font-bold text-slate-700 mb-1">Adjuntar Voucher (JPG/PNG/PDF)</label>
                                        <input type="file" name="voucher" accept="image/png,image/jpeg,application/pdf" class="w-full text-xs">
                                    </div>
                                    <div>
                                        <label class="block font-bold text-slate-700 mb-1">Notas</label>
                                        <input type="text" name="notes" placeholder="Ej. Adelanto inicial" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                                    </div>
                                </div>
                                <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold cursor-pointer">
                                    Confirmar y Registrar Pago
                                </button>
                            </form>
                        <?php endif; ?>

                        <!-- Historial de Pagos -->
                        <div class="space-y-2.5">
                            <h3 class="text-xs font-extrabold text-slate-700 uppercase">Abonos Conciliados (<?= count($cotizacionActiva['payments']) ?>)</h3>
                            <?php if (empty($cotizacionActiva['payments'])): ?>
                                <p class="text-xs text-slate-500">Sin pagos registrados aún.</p>
                            <?php else: ?>
                                <?php foreach ($cotizacionActiva['payments'] as $p): ?>
                                    <div class="p-3.5 rounded-xl border border-slate-200 flex items-center justify-between text-xs">
                                        <div>
                                            <div class="font-bold text-slate-900">S/ <?= number_format((float)$p['amount'], 2) ?> &bull; <?= htmlspecialchars($p['payment_method'], ENT_QUOTES, 'UTF-8') ?></div>
                                            <div class="text-[11px] text-slate-500">Ref: <?= htmlspecialchars($p['reference_number'], ENT_QUOTES, 'UTF-8') ?> &bull; <?= htmlspecialchars($p['registered_by'], ENT_QUOTES, 'UTF-8') ?></div>
                                        </div>
                                        <?php if (!empty($p['voucher_url'])): ?>
                                            <a href="<?= htmlspecialchars($p['voucher_url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="px-3 py-1.5 rounded-lg bg-blue-50 text-blue-700 font-bold">Ver Voucher</a>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    <?php elseif ($tab === 'caja_chica'): ?>
        <!-- TAB 2: CAJA CHICA -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white p-4 rounded-2xl border border-emerald-200">
                <div class="text-xs font-bold text-emerald-700 uppercase">Total Ingresos</div>
                <div class="text-2xl font-black text-emerald-700 mt-1">S/ <?= number_format($totalIngresosCaja, 2) ?></div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-rose-200">
                <div class="text-xs font-bold text-rose-700 uppercase">Total Egresos</div>
                <div class="text-2xl font-black text-rose-600 mt-1">S/ <?= number_format($totalEgresosCaja, 2) ?></div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-blue-200">
                <div class="text-xs font-bold text-blue-700 uppercase">Saldo Neto Caja Chica</div>
                <div class="text-2xl font-black text-blue-700 mt-1">S/ <?= number_format($totalIngresosCaja - $totalEgresosCaja, 2) ?></div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <form method="POST" action="index.php?modulo=pagos&accion=registrar_caja" class="lg:col-span-4 bg-white p-5 rounded-2xl border border-slate-200 space-y-3 text-xs h-fit">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                <h3 class="text-sm font-extrabold text-slate-900">Registrar Movimiento</h3>
                <select name="type" class="w-full px-3 py-2 border border-slate-300 rounded-xl font-bold">
                    <option value="INGRESO">INGRESO (+)</option>
                    <option value="EGRESO">EGRESO (-)</option>
                </select>
                <input type="text" name="category" required placeholder="Categoría (ej. Movilidad técnica)" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                <div class="grid grid-cols-2 gap-2">
                    <input type="number" step="0.01" min="0.1" name="amount" required placeholder="Monto S/" class="px-3 py-2 border border-slate-300 rounded-xl">
                    <select name="shift" class="px-3 py-2 border border-slate-300 rounded-xl">
                        <option value="Mañana">Turno Mañana</option>
                        <option value="Tarde">Turno Tarde</option>
                    </select>
                </div>
                <input type="text" name="voucher_ref" placeholder="N.° Vale / Recibo" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                <textarea name="description" rows="2" required placeholder="Concepto detallado..." class="w-full px-3 py-2 border border-slate-300 rounded-xl"></textarea>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-blue-600 text-white font-bold cursor-pointer">Registrar en Caja</button>
            </form>

            <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200 overflow-hidden">
                <div class="p-4 border-b border-slate-100 flex flex-wrap justify-between items-center gap-2 text-xs">
                    <span class="font-extrabold text-slate-900">Movimientos de Caja Chica</span>
                    <form method="GET" action="index.php" class="flex flex-wrap gap-2">
                        <input type="hidden" name="modulo" value="pagos">
                        <input type="hidden" name="tab" value="caja_chica">
                        <select name="caja_tipo" class="px-2.5 py-1.5 border border-slate-200 rounded-lg">
                            <option value="TODOS">Todos</option>
                            <option value="INGRESO" <?= $filtroTipoCaja === 'INGRESO' ? 'selected' : '' ?>>Ingresos</option>
                            <option value="EGRESO" <?= $filtroTipoCaja === 'EGRESO' ? 'selected' : '' ?>>Egresos</option>
                        </select>
                        <input type="date" name="caja_fecha" value="<?= htmlspecialchars($filtroFechaCaja, ENT_QUOTES, 'UTF-8') ?>" class="px-2.5 py-1.5 border border-slate-200 rounded-lg">
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-900 text-white font-bold cursor-pointer">Filtrar</button>
                    </form>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-slate-500 uppercase text-[11px] font-bold">
                            <tr>
                                <th class="px-4 py-3">Código</th>
                                <th class="px-4 py-3">Tipo</th>
                                <th class="px-4 py-3">Concepto</th>
                                <th class="px-4 py-3">Turno</th>
                                <th class="px-4 py-3 text-right">Monto</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($movimientosCaja as $m): ?>
                                <tr>
                                    <td class="px-4 py-3 font-mono font-bold"><?= htmlspecialchars($m['codigo'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="px-4 py-3">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $m['type'] === 'INGRESO' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' ?>">
                                            <?= htmlspecialchars($m['type'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-slate-900"><?= htmlspecialchars($m['category'], ENT_QUOTES, 'UTF-8') ?></div>
                                        <div class="text-[11px] text-slate-500"><?= htmlspecialchars($m['description'], ENT_QUOTES, 'UTF-8') ?></div>
                                    </td>
                                    <td class="px-4 py-3"><?= htmlspecialchars($m['shift'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="px-4 py-3 text-right font-extrabold <?= $m['type'] === 'INGRESO' ? 'text-emerald-700' : 'text-rose-600' ?>">
                                        <?= $m['type'] === 'INGRESO' ? '+' : '-' ?> S/ <?= number_format((float)$m['amount'], 2) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    <?php elseif ($tab === 'facturacion'): ?>
        <!-- TAB 3: FACTURACIÓN ELECTRÓNICA SUNAT -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <?php if (Usuario::tienePermiso($usuarioActual['role'], 'manage_billing')): ?>
                <form method="POST" action="index.php?modulo=pagos&accion=generar_comprobante" class="lg:col-span-4 bg-white p-5 rounded-2xl border border-slate-200 space-y-3 text-xs h-fit">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                    <h3 class="text-sm font-extrabold text-slate-900">Emitir Comprobante SUNAT (UBL 2.1)</h3>
                    <select name="cotizacion_id" required class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                        <?php foreach ($cotizaciones as $q): ?>
                            <option value="<?= (int)$q['id'] ?>"><?= htmlspecialchars($q['codigo'] . ' — ' . $q['client_name'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="document_type" class="w-full px-3 py-2 border border-slate-300 rounded-xl font-bold">
                        <option value="FACTURA">Factura Electrónica (F001)</option>
                        <option value="BOLETA">Boleta de Venta (B001)</option>
                        <option value="GUIA_REMISION">Guía de Remisión (T001)</option>
                    </select>
                    <input type="text" name="client_document" required maxlength="11" data-only-digits placeholder="RUC (11) o DNI (8)" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                    <input type="text" name="client_name" required placeholder="Razón Social o Nombre" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                    <input type="text" name="client_address" placeholder="Dirección del receptor" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                    <input type="text" name="observations" placeholder="Observaciones" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-indigo-600 text-white font-bold cursor-pointer">Generar XML UBL 2.1</button>
                </form>
            <?php endif; ?>

            <div class="<?= Usuario::tienePermiso($usuarioActual['role'], 'manage_billing') ? 'lg:col-span-8' : 'lg:col-span-12' ?> bg-white rounded-2xl border border-slate-200 overflow-hidden">
                <div class="p-4 border-b border-slate-100 font-extrabold text-sm text-slate-900">Comprobantes Electrónicos Emitidos</div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-slate-500 uppercase text-[11px] font-bold">
                            <tr>
                                <th class="px-4 py-3">Serie-Número</th>
                                <th class="px-4 py-3">Receptor</th>
                                <th class="px-4 py-3">Estado SUNAT</th>
                                <th class="px-4 py-3 text-right">Total</th>
                                <th class="px-4 py-3 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($comprobantes as $comp): ?>
                                <tr>
                                    <td class="px-4 py-3 font-mono font-bold text-indigo-800">
                                        <?= htmlspecialchars($comp['document_number'], ENT_QUOTES, 'UTF-8') ?>
                                        <div class="text-[10px] text-slate-400"><?= htmlspecialchars($comp['document_type'], ENT_QUOTES, 'UTF-8') ?> &bull; <?= htmlspecialchars($comp['cotizacion_codigo'], ENT_QUOTES, 'UTF-8') ?></div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-slate-900"><?= htmlspecialchars($comp['client_name'], ENT_QUOTES, 'UTF-8') ?></div>
                                        <div class="text-[11px] text-slate-500">Doc: <?= htmlspecialchars($comp['client_document'], ENT_QUOTES, 'UTF-8') ?></div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $comp['status'] === 'Aceptado' ? 'bg-emerald-100 text-emerald-800' : ($comp['status'] === 'ANULADO' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') ?>">
                                            <?= htmlspecialchars($comp['status'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right font-bold">S/ <?= number_format((float)$comp['total_amount'], 2) ?></td>
                                    <td class="px-4 py-3 text-center space-x-1.5 whitespace-nowrap">
                                        <a href="index.php?modulo=pagos&accion=descargar_xml&id=<?= (int)$comp['id'] ?>" class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 font-bold">XML</a>
                                        <?php if ($comp['status'] === 'Pendiente de envío' && Usuario::tienePermiso($usuarioActual['role'], 'manage_billing')): ?>
                                            <form method="POST" action="index.php?modulo=pagos&accion=enviar_sunat" class="inline">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="hidden" name="comprobante_id" value="<?= (int)$comp['id'] ?>">
                                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-indigo-600 text-white font-bold cursor-pointer">Enviar SUNAT</button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    <?php else: ?>
        <!-- TAB 4: ÓRDENES DE SERVICIO -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <?php if (Usuario::tienePermiso($usuarioActual['role'], 'manage_service_orders')): ?>
                <form method="POST" action="index.php?modulo=pagos&accion=crear_orden" class="lg:col-span-4 bg-white p-5 rounded-2xl border border-slate-200 space-y-3 text-xs h-fit">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                    <h3 class="text-sm font-extrabold text-slate-900">Nueva Orden de Servicio (O/S)</h3>
                    <select name="cotizacion_id" required class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                        <?php foreach ($cotizaciones as $q): ?>
                            <option value="<?= (int)$q['id'] ?>"><?= htmlspecialchars($q['codigo'] . ' — ' . $q['client_name'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="text" name="technician_name" required placeholder="Técnico asignado" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                    <input type="date" name="scheduled_date" value="<?= date('Y-m-d') ?>" required class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-amber-500 text-slate-950 font-extrabold cursor-pointer">Programar Instalación</button>
                </form>
            <?php endif; ?>

            <div class="<?= Usuario::tienePermiso($usuarioActual['role'], 'manage_service_orders') ? 'lg:col-span-8' : 'lg:col-span-12' ?> space-y-3">
                <?php foreach ($ordenesServicio as $os): ?>
                    <div class="bg-white p-5 rounded-2xl border border-slate-200 space-y-3 text-xs">
                        <div class="flex justify-between items-center">
                            <div>
                                <span class="font-mono font-extrabold bg-amber-100 text-amber-900 px-2.5 py-0.5 rounded"><?= htmlspecialchars($os['codigo'], ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="ml-2 font-bold text-slate-900"><?= htmlspecialchars($os['client_name'], ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full font-bold <?= $os['status'] === 'COMPLETADO' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' ?>">
                                <?= htmlspecialchars($os['status'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>
                        <div class="text-slate-600">
                            <strong>Técnico:</strong> <?= htmlspecialchars($os['technician_name'], ENT_QUOTES, 'UTF-8') ?> &bull;
                            <strong>Fecha:</strong> <?= htmlspecialchars($os['scheduled_date'], ENT_QUOTES, 'UTF-8') ?> &bull;
                            <strong>Lugar:</strong> <?= htmlspecialchars($os['address'], ENT_QUOTES, 'UTF-8') ?>
                        </div>
                        <?php if (!empty($os['technical_report'])): ?>
                            <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900">
                                <strong>Informe Técnico:</strong> <?= htmlspecialchars($os['technical_report'], ENT_QUOTES, 'UTF-8') ?>
                            </div>
                        <?php elseif (Usuario::tienePermiso($usuarioActual['role'], 'manage_service_orders')): ?>
                            <form method="POST" action="index.php?modulo=pagos&accion=completar_orden" class="flex gap-2">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="orden_id" value="<?= (int)$os['id'] ?>">
                                <input type="text" name="technical_report" required placeholder="Registrar informe técnico de conformidad..." class="flex-1 px-3 py-2 border border-slate-300 rounded-xl">
                                <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 text-white font-bold cursor-pointer">Completar O/S</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
