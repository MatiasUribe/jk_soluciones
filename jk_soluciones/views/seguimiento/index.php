<div class="space-y-6 pb-10">
    <!-- Header -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="text-xs font-bold text-amber-600 uppercase tracking-wider flex items-center gap-2">
                <i class="fa-solid fa-phone-volume"></i><span>Mesa de Control Comercial &amp; Alertas 48h</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 mt-1">Seguimiento de Cotizaciones</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Gestión de llamadas, WhatsApp, visitas técnicas y control automático de inactividad &gt;48 horas.</p>
        </div>

        <a href="index.php?modulo=seguimiento<?= $soloUrgentes ? '' : '&urgentes=1' ?>"
           class="px-4 py-2.5 rounded-xl text-xs font-extrabold flex items-center gap-2 border <?= $soloUrgentes ? 'bg-amber-500 text-slate-950 border-amber-600' : 'bg-amber-50 text-amber-900 border-amber-300' ?>">
            <i class="fa-solid fa-triangle-exclamation"></i>
            <span><?= $soloUrgentes ? 'Mostrando Solo Urgentes (>48h)' : "Alertas >48h ({$conteos['urgentes_48h']})" ?></span>
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Columna Izquierda: Filtros + Lista -->
        <div class="lg:col-span-5 space-y-3">
            <div class="bg-white p-3 rounded-2xl border border-slate-200 grid grid-cols-2 sm:grid-cols-3 gap-1.5 text-[11px]">
                <?php
                $etapas = [
                    'TODOS' => "Todas ({$conteos['all']})",
                    'Por contactar' => "Por contactar ({$conteos['por_contactar']})",
                    'En seguimiento' => "En seg. ({$conteos['en_seguimiento']})",
                    'Aceptada' => "Aceptadas ({$conteos['aceptadas']})",
                    'Venta Concluida' => "Concluidas ({$conteos['venta_concluida']})",
                    'Rechazada' => "Rechazadas ({$conteos['rechazadas']})",
                    'Cancelada' => "Canceladas ({$conteos['canceladas']})",
                ];
                foreach ($etapas as $k => $lbl):
                    $act = ($estado === $k && !$soloUrgentes);
                ?>
                    <a href="index.php?modulo=seguimiento&estado=<?= urlencode($k) ?>"
                       class="px-2.5 py-2 rounded-xl font-bold text-center transition-colors <?= $act ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' ?>">
                        <?= htmlspecialchars($lbl, ENT_QUOTES, 'UTF-8') ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <form method="GET" action="index.php" class="bg-white p-2.5 rounded-xl border border-slate-200 flex gap-2">
                <input type="hidden" name="modulo" value="seguimiento">
                <input type="text" name="q" value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>" placeholder="Buscar código o cliente..." class="flex-1 px-3 py-1.5 text-xs border border-slate-200 rounded-lg">
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-bold cursor-pointer">Buscar</button>
            </form>

            <div class="space-y-2.5 max-h-[620px] overflow-y-auto pr-1">
                <?php foreach ($cotizaciones as $q): ?>
                    <?php $sel = $cotizacionActiva && (int)$cotizacionActiva['id'] === (int)$q['id']; ?>
                    <a href="index.php?modulo=seguimiento&id=<?= (int)$q['id'] ?>&estado=<?= urlencode($estado) ?>"
                       class="block p-4 rounded-2xl border transition-all text-xs space-y-2 <?= $sel ? 'bg-blue-50/70 border-blue-500 ring-2 ring-blue-500/20' : 'bg-white border-slate-200 hover:border-slate-300' ?>">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono font-extrabold text-blue-900 bg-blue-100 px-2 py-0.5 rounded"><?= htmlspecialchars($q['codigo'], ENT_QUOTES, 'UTF-8') ?></span>
                            <?php if (!empty($q['is_live_urgent'])): ?>
                                <span class="text-[10px] font-black bg-amber-400 text-slate-950 px-2 py-0.5 rounded-full">&gt;48h (<?= (int)$q['horas_transcurridas'] ?>h)</span>
                            <?php else: ?>
                                <span class="text-[10px] font-bold bg-slate-100 text-slate-700 px-2 py-0.5 rounded-full"><?= htmlspecialchars($q['normalized_status'], ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="font-bold text-slate-900 text-sm"><?= htmlspecialchars($q['client_name'], ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="flex justify-between text-slate-500 pt-1 border-t border-slate-100">
                            <span class="font-bold text-blue-700">S/ <?= number_format((float)$q['total_amount'], 2) ?></span>
                            <span><?= htmlspecialchars((string)$q['service_district'], ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Columna Derecha: Mesa de Trabajo -->
        <div class="lg:col-span-7">
            <?php if ($cotizacionActiva): ?>
                <?php $bloqueada = ((int)$cotizacionActiva['is_locked'] === 1 || in_array($cotizacionActiva['normalized_status'], ['Venta Concluida', 'Rechazada'], true)); ?>
                <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-6 shadow-xs">
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3 border-b border-slate-100 pb-4">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-sm font-extrabold bg-blue-100 text-blue-900 px-2.5 py-1 rounded"><?= htmlspecialchars($cotizacionActiva['codigo'], ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-800"><?= htmlspecialchars($cotizacionActiva['normalized_status'], ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <h2 class="text-lg font-extrabold text-slate-900 mt-2"><?= htmlspecialchars($cotizacionActiva['client_name'], ENT_QUOTES, 'UTF-8') ?></h2>
                            <p class="text-xs text-slate-500">Tel: <?= htmlspecialchars($cotizacionActiva['client_phone'], ENT_QUOTES, 'UTF-8') ?> &bull; Total: S/ <?= number_format((float)$cotizacionActiva['total_amount'], 2) ?></p>
                        </div>

                        <?php if (!$bloqueada && in_array($cotizacionActiva['normalized_status'], ['Por contactar', 'En seguimiento'], true)): ?>
                            <form method="POST" action="index.php?modulo=seguimiento&accion=simular48h">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="cotizacion_id" value="<?= (int)$cotizacionActiva['id'] ?>">
                                <button type="submit" class="px-3 py-1.5 rounded-xl bg-amber-100 hover:bg-amber-200 text-amber-900 border border-amber-300 text-[11px] font-bold cursor-pointer">
                                    Simular &gt;48h sin contacto
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>

                    <?php if (!$bloqueada && Usuario::tienePermiso($usuarioActual['role'], 'manage_followup')): ?>
                        <!-- Formulario Registrar Interacción -->
                        <form method="POST" action="index.php?modulo=seguimiento&accion=registrar" class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3 text-xs">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="cotizacion_id" value="<?= (int)$cotizacionActiva['id'] ?>">
                            <input type="hidden" name="retorno" value="seguimiento">
                            <div class="font-extrabold text-slate-800">Registrar Nueva Interacción Comercial</div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block font-bold text-slate-600 mb-1">Canal de Contacto</label>
                                    <select name="type" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                                        <option value="Llamada">Llamada Telefónica</option>
                                        <option value="WhatsApp">Mensaje WhatsApp</option>
                                        <option value="Correo">Correo Electrónico</option>
                                        <option value="Visita Técnica">Visita Técnica</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-600 mb-1">Próximo Seguimiento (Opcional)</label>
                                    <input type="datetime-local" name="next_follow_up_date" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                                </div>
                            </div>
                            <textarea name="notes" rows="2" required placeholder="Detalle del acuerdo o respuesta del cliente..." class="w-full px-3 py-2 border border-slate-300 rounded-xl"></textarea>
                            <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold cursor-pointer">
                                Guardar Interacción y Reiniciar Alerta 48h
                            </button>
                        </form>

                        <!-- Cambio de Estado -->
                        <form method="POST" action="index.php?modulo=cotizaciones&accion=cambiar_estado" class="p-4 rounded-xl border border-slate-200 space-y-3 text-xs" data-confirm="¿Confirma el cambio de estado comercial para esta cotización?">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="cotizacion_id" value="<?= (int)$cotizacionActiva['id'] ?>">
                            <input type="hidden" name="retorno" value="seguimiento">
                            <div class="font-extrabold text-slate-800">Actualizar Etapa del Flujo Comercial</div>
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
                                <input type="text" name="motivo" placeholder="Motivo (obligatorio si rechaza o cancela)" class="sm:col-span-2 px-3 py-2 border border-slate-300 rounded-xl">
                            </div>
                            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white font-bold cursor-pointer">Actualizar Estado</button>
                        </form>
                    <?php else: ?>
                        <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs font-bold">
                            <i class="fa-solid fa-lock mr-1.5"></i> Expediente cerrado o en solo lectura.
                        </div>
                    <?php endif; ?>

                    <!-- Línea de Tiempo -->
                    <div class="space-y-3">
                        <h3 class="text-xs font-extrabold text-slate-700 uppercase">Historial de Seguimientos y Estados</h3>
                        <?php if (empty($cotizacionActiva['interactions'])): ?>
                            <p class="text-xs text-slate-500">Sin interacciones registradas aún.</p>
                        <?php else: ?>
                            <div class="space-y-2.5">
                                <?php foreach ($cotizacionActiva['interactions'] as $int): ?>
                                    <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/60 text-xs space-y-1">
                                        <div class="flex items-center justify-between">
                                            <span class="font-extrabold text-blue-800"><?= htmlspecialchars($int['type'], ENT_QUOTES, 'UTF-8') ?></span>
                                            <span class="text-[11px] text-slate-400"><?= htmlspecialchars($int['date'], ENT_QUOTES, 'UTF-8') ?></span>
                                        </div>
                                        <p class="text-slate-700"><?= htmlspecialchars($int['notes'], ENT_QUOTES, 'UTF-8') ?></p>
                                        <div class="text-[11px] text-slate-500 font-semibold">Por: <?= htmlspecialchars($int['user_name'], ENT_QUOTES, 'UTF-8') ?></div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
