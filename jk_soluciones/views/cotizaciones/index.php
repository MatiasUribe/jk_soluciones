<div class="space-y-6 pb-10">
    <!-- Header -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="text-xs font-bold text-blue-600 uppercase tracking-wider flex items-center gap-2">
                <i class="fa-solid fa-file-invoice-dollar"></i><span>Gestión de Propuestas Económicas</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 mt-1">Cotizaciones y Proformas Comerciales</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Creación, control de estados, agenda comercial e impresión formal.</p>
        </div>
        <div class="flex gap-2">
            <?php if ($modoCrear): ?>
                <a href="index.php?modulo=cotizaciones" class="px-4 py-2.5 rounded-xl border border-slate-300 text-slate-700 text-xs font-bold">Volver al Listado</a>
            <?php elseif (Usuario::tienePermiso($usuarioActual['role'], 'manage_quotations')): ?>
                <a href="index.php?modulo=cotizaciones&crear=1" class="px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-bold shadow-sm">
                    + Nueva Cotización
                </a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($modoCrear && Usuario::tienePermiso($usuarioActual['role'], 'manage_quotations')): ?>
        <!-- MODO CREACIÓN -->
        <form method="POST" action="index.php?modulo=cotizaciones&accion=guardar" class="bg-white rounded-2xl border border-slate-200 p-6 space-y-6 shadow-xs" data-confirm="¿Confirma la emisión de esta nueva cotización comercial?">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
            <h2 class="text-base font-extrabold text-slate-900 border-b border-slate-100 pb-3">1. Datos del Cliente y Ubicación del Servicio</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Cliente *</label>
                    <select name="cliente_id" required class="w-full px-3 py-2.5 border border-slate-300 rounded-xl">
                        <option value="">-- Seleccione un cliente --</option>
                        <?php foreach ($clientes as $cli): ?>
                            <option value="<?= (int)$cli['id'] ?>" <?= ($preselectClienteId === (int)$cli['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cli['codigo'] . ' — ' . $cli['name'] . ' (' . $cli['document_number'] . ')', ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Descripción General de la Propuesta *</label>
                    <input type="text" name="description" required placeholder="Ej. Instalación integral de sistema CCTV 8 cámaras" class="w-full px-3 py-2.5 border border-slate-300 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Dirección de Instalación / Obra</label>
                    <input type="text" name="service_address" placeholder="Si difiere de la dirección fiscal" class="w-full px-3 py-2.5 border border-slate-300 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Distrito del Servicio</label>
                    <select name="service_district" onchange="seleccionarDistritoPeru(this, 'cot_loc')" class="w-full px-3 py-2.5 border border-slate-300 rounded-xl">
                        <option value="Santiago de Surco, Lima">Santiago de Surco, Lima</option>
                        <option value="San Isidro, Lima">San Isidro, Lima</option>
                        <option value="Miraflores, Lima">Miraflores, Lima</option>
                        <option value="San Borja, Lima">San Borja, Lima</option>
                        <option value="La Molina, Lima">La Molina, Lima</option>
                        <option value="Lima Cercado, Lima">Lima Cercado, Lima</option>
                    </select>
                    <input id="cot_loc_latitude" type="hidden" name="service_latitude" value="-12.112400">
                    <input id="cot_loc_longitude" type="hidden" name="service_longitude" value="-76.989200">
                    <input id="cot_loc_coordinates" type="hidden" name="service_coordinates" value="-12.112400, -76.989200">
                </div>
            </div>

            <h2 class="text-base font-extrabold text-slate-900 border-b border-slate-100 pb-3 pt-2">2. Equipos y Servicios Cotizados</h2>
            <div class="flex flex-wrap gap-2 items-center bg-slate-50 p-3 rounded-xl border border-slate-200">
                <select id="sel-catalogo-cot" class="flex-1 min-w-[240px] px-3 py-2 text-xs border border-slate-300 rounded-xl">
                    <option value="">-- Seleccione equipo o servicio del catálogo --</option>
                    <?php foreach ($productos as $pr): ?>
                        <option value="<?= (int)$pr['id'] ?>"
                                data-name="<?= htmlspecialchars($pr['name'], ENT_QUOTES, 'UTF-8') ?>"
                                data-price="<?= (float)$pr['default_price'] ?>"
                                data-category="<?= htmlspecialchars($pr['category'], ENT_QUOTES, 'UTF-8') ?>"
                                data-unit="<?= htmlspecialchars($pr['unit'], ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($pr['codigo'] . ' — ' . $pr['name'] . ' (S/ ' . number_format((float)$pr['default_price'], 2) . ')', ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="button" onclick="agregarItemCotizacion('sel-catalogo-cot')" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold cursor-pointer">
                    + Agregar Ítem
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 uppercase text-[11px] font-bold">
                        <tr>
                            <th class="py-2 pr-2">Descripción</th>
                            <th class="py-2 px-2 text-center">Cant.</th>
                            <th class="py-2 px-2 text-right">Precio Unit.</th>
                            <th class="py-2 px-2 text-right">Subtotal</th>
                            <th class="py-2 pl-2 text-center">Quitar</th>
                        </tr>
                    </thead>
                    <tbody id="cot-items-tbody"></tbody>
                </table>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-12 gap-4 pt-3 border-t border-slate-100 text-xs">
                <div class="md:col-span-7 grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Validez (Días)</label>
                        <input type="number" name="validity_days" value="<?= (int)($config['proforma_validity_days'] ?? 15) ?>" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Garantía (Meses)</label>
                        <input type="number" name="warranty_months" value="12" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Tiempo de Entrega</label>
                        <input type="text" name="delivery_time" value="48 a 72 horas luego de confirmar adelanto" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Próximo Seguimiento</label>
                        <input type="datetime-local" name="next_follow_up_at" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block font-bold text-slate-700 mb-1">Condiciones de Pago</label>
                        <input type="text" name="payment_terms" value="50% de adelanto al aprobar y 50% al finalizar instalación" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                    </div>
                </div>
                <div class="md:col-span-5 bg-slate-50 rounded-xl border border-slate-200 p-4 space-y-2">
                    <label class="flex items-center gap-2 font-bold text-slate-700 cursor-pointer">
                        <input id="chk-incluir-igv" type="checkbox" name="incluir_igv" value="1" data-tax-rate="<?= (float)($config['tax_percentage'] ?? 18) ?>" onchange="recalcularCotizacion()">
                        <span>Desglosar IGV (<?= (float)($config['tax_percentage'] ?? 18) ?>%)</span>
                    </label>
                    <div class="flex justify-between pt-2"><span>Subtotal:</span><strong id="cot-subtotal-preview">S/ 0.00</strong></div>
                    <div class="flex justify-between"><span>IGV:</span><strong id="cot-igv-preview">S/ 0.00</strong></div>
                    <div class="flex justify-between text-base font-black text-blue-700 border-t border-slate-200 pt-2"><span>TOTAL:</span><span id="cot-total-preview">S/ 0.00</span></div>
                    <button type="submit" class="w-full mt-3 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold cursor-pointer">
                        Emitir Cotización
                    </button>
                </div>
            </div>
        </form>
    <?php else: ?>
        <!-- Filtros de Estado y Búsqueda -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs space-y-3">
            <div class="flex flex-wrap gap-1.5 text-xs">
                <?php
                $estadosTabs = [
                    'TODOS' => "Todas ({$conteos['all']})",
                    'Por contactar' => "Por contactar ({$conteos['por_contactar']})",
                    'En seguimiento' => "En seguimiento ({$conteos['en_seguimiento']})",
                    'Aceptada' => "Aceptadas ({$conteos['aceptadas']})",
                    'Venta Concluida' => "Venta Concluida ({$conteos['venta_concluida']})",
                    'Rechazada' => "Rechazadas ({$conteos['rechazadas']})",
                    'Cancelada' => "Canceladas ({$conteos['canceladas']})",
                    'Excepción' => "Excepción ({$conteos['excepcion']})",
                ];
                foreach ($estadosTabs as $stKey => $stLabel):
                    $sel = ($estado === $stKey);
                ?>
                    <a href="index.php?modulo=cotizaciones&estado=<?= urlencode($stKey) ?>"
                       class="px-3 py-1.5 rounded-xl font-bold transition-colors <?= $sel ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">
                        <?= htmlspecialchars($stLabel, ENT_QUOTES, 'UTF-8') ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <form method="GET" action="index.php" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 text-xs">
                <input type="hidden" name="modulo" value="cotizaciones">
                <input type="hidden" name="estado" value="<?= htmlspecialchars($estado, ENT_QUOTES, 'UTF-8') ?>">
                <input type="text" name="q" value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>" placeholder="Buscar código, cliente o RUC/DNI..." class="sm:col-span-4 px-3 py-2 border border-slate-200 rounded-xl">
                <input type="date" name="fecha_desde" value="<?= htmlspecialchars($fechaDesde, ENT_QUOTES, 'UTF-8') ?>" class="sm:col-span-2 px-3 py-2 border border-slate-200 rounded-xl">
                <input type="date" name="fecha_hasta" value="<?= htmlspecialchars($fechaHasta, ENT_QUOTES, 'UTF-8') ?>" class="sm:col-span-2 px-3 py-2 border border-slate-200 rounded-xl">
                <select name="orden" class="sm:col-span-2 px-3 py-2 border border-slate-200 rounded-xl">
                    <option value="reciente" <?= $orden === 'reciente' ? 'selected' : '' ?>>Más recientes</option>
                    <option value="prioridad_48h" <?= $orden === 'prioridad_48h' ? 'selected' : '' ?>>Prioridad &gt;48h</option>
                    <option value="monto_desc" <?= $orden === 'monto_desc' ? 'selected' : '' ?>>Mayor monto</option>
                    <option value="antigua" <?= $orden === 'antigua' ? 'selected' : '' ?>>Más antiguas</option>
                </select>
                <button type="submit" class="sm:col-span-2 px-4 py-2 rounded-xl bg-blue-600 text-white font-bold cursor-pointer">Filtrar</button>
            </form>
        </div>

        <!-- Tabla -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 uppercase text-[11px] font-bold border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-3">Código</th>
                            <th class="px-4 py-3">Cliente</th>
                            <th class="px-4 py-3">Descripción</th>
                            <th class="px-4 py-3">Estado</th>
                            <th class="px-4 py-3 text-right">Total</th>
                            <th class="px-4 py-3 text-right">Saldo</th>
                            <th class="px-4 py-3 text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($cotizaciones as $q): ?>
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 font-mono font-extrabold text-blue-900">
                                    <?= htmlspecialchars($q['codigo'], ENT_QUOTES, 'UTF-8') ?>
                                    <?php if (!empty($q['is_live_urgent'])): ?>
                                        <span class="ml-1 text-[10px] px-1.5 py-0.5 rounded bg-amber-400 text-slate-950 font-black">&gt;48h</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-900"><?= htmlspecialchars($q['client_name'], ENT_QUOTES, 'UTF-8') ?></div>
                                    <div class="text-[11px] text-slate-500"><?= htmlspecialchars($q['client_document'], ENT_QUOTES, 'UTF-8') ?></div>
                                </td>
                                <td class="px-4 py-3 text-slate-600 max-w-xs truncate"><?= htmlspecialchars($q['description'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="px-4 py-3">
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-800">
                                        <?= htmlspecialchars($q['normalized_status'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right font-bold">S/ <?= number_format((float)$q['total_amount'], 2) ?></td>
                                <td class="px-4 py-3 text-right font-bold text-rose-600">S/ <?= number_format((float)$q['remaining_balance'], 2) ?></td>
                                <td class="px-4 py-3 text-center whitespace-nowrap space-x-2">
                                    <a href="index.php?modulo=cotizaciones&ver_id=<?= (int)$q['id'] ?>" class="text-blue-600 font-bold hover:underline">Detalle</a>
                                    <a href="index.php?modulo=seguimiento&id=<?= (int)$q['id'] ?>" class="text-amber-700 font-bold hover:underline">Seguimiento</a>
                                    <a href="index.php?modulo=cotizaciones&accion=imprimir&id=<?= (int)$q['id'] ?>" target="_blank" class="text-slate-600 font-bold hover:underline">Imprimir</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Detalle Cotización -->
<?php if ($cotizacionDetalle): ?>
<div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 overflow-y-auto">
    <div class="bg-white rounded-2xl border border-slate-200 max-w-3xl w-full p-6 space-y-5 my-8">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div>
                <span class="font-mono text-xs font-extrabold bg-blue-100 text-blue-900 px-2.5 py-1 rounded"><?= htmlspecialchars($cotizacionDetalle['codigo'], ENT_QUOTES, 'UTF-8') ?></span>
                <span class="ml-2 text-xs font-bold text-slate-500"><?= htmlspecialchars($cotizacionDetalle['normalized_status'], ENT_QUOTES, 'UTF-8') ?></span>
                <h3 class="text-lg font-extrabold text-slate-900 mt-1"><?= htmlspecialchars($cotizacionDetalle['client_name'], ENT_QUOTES, 'UTF-8') ?></h3>
            </div>
            <div class="flex items-center gap-2">
                <a href="index.php?modulo=cotizaciones&accion=imprimir&id=<?= (int)$cotizacionDetalle['id'] ?>" target="_blank" class="px-3 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-bold">
                    <i class="fa-solid fa-print mr-1"></i> Imprimir Proforma
                </a>
                <a href="index.php?modulo=cotizaciones" class="px-3 py-1.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600">Cerrar</a>
            </div>
        </div>

        <p class="text-xs text-slate-600"><?= htmlspecialchars($cotizacionDetalle['description'], ENT_QUOTES, 'UTF-8') ?></p>

        <table class="w-full text-left text-xs border border-slate-200 rounded-xl overflow-hidden">
            <thead class="bg-slate-50 text-slate-500 font-bold">
                <tr>
                    <th class="p-2.5">Ítem</th>
                    <th class="p-2.5 text-center">Cant.</th>
                    <th class="p-2.5 text-right">P. Unit</th>
                    <th class="p-2.5 text-right">Subtotal</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($cotizacionDetalle['items'] as $it): ?>
                    <tr>
                        <td class="p-2.5 font-semibold text-slate-800"><?= htmlspecialchars($it['product_name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="p-2.5 text-center"><?= (float)$it['quantity'] ?></td>
                        <td class="p-2.5 text-right">S/ <?= number_format((float)$it['unit_price'], 2) ?></td>
                        <td class="p-2.5 text-right font-bold">S/ <?= number_format((float)$it['subtotal'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="flex justify-between items-center bg-slate-50 p-3.5 rounded-xl border border-slate-200 text-xs">
            <span>Pagado: <strong class="text-emerald-700">S/ <?= number_format((float)$cotizacionDetalle['total_paid'], 2) ?></strong> | Saldo: <strong class="text-rose-600">S/ <?= number_format((float)$cotizacionDetalle['remaining_balance'], 2) ?></strong></span>
            <span class="text-base font-black text-blue-700">TOTAL: S/ <?= number_format((float)$cotizacionDetalle['total_amount'], 2) ?></span>
        </div>

        <?php if ((int)$cotizacionDetalle['is_locked'] === 0 && Usuario::tienePermiso($usuarioActual['role'], 'manage_quotations')): ?>
            <form method="POST" action="index.php?modulo=cotizaciones&accion=cambiar_estado" class="p-4 rounded-xl border border-slate-200 space-y-3 text-xs">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="cotizacion_id" value="<?= (int)$cotizacionDetalle['id'] ?>">
                <input type="hidden" name="retorno" value="cotizaciones">
                <div class="font-bold text-slate-800">Cambiar Estado Comercial</div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                    <select name="nuevo_estado" class="px-3 py-2 border border-slate-300 rounded-xl">
                        <option value="En seguimiento">En seguimiento</option>
                        <option value="Aceptada">Aceptada</option>
                        <option value="Rechazada">Rechazada</option>
                        <option value="Cancelada">Cancelada</option>
                        <?php if (Usuario::tienePermiso($usuarioActual['role'], 'approve_exception')): ?>
                            <option value="Excepción">Excepción (Gerencia)</option>
                        <?php endif; ?>
                    </select>
                    <input type="text" name="motivo" placeholder="Motivo / observación (obligatorio si rechaza)" class="sm:col-span-2 px-3 py-2 border border-slate-300 rounded-xl">
                </div>
                <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 text-white font-bold cursor-pointer">Aplicar Cambio de Estado</button>
            </form>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>
