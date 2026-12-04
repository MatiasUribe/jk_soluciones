<div class="space-y-6 pb-10">
    <!-- Header -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="text-xs font-bold text-blue-600 uppercase tracking-wider flex items-center gap-2">
                <i class="fa-solid fa-users"></i><span>Directorio Comercial y Georreferenciación</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 mt-1">Gestión de Clientes</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Registro validado de DNI/RUC, contacto directo y ubicación de servicio en Perú.</p>
        </div>
        <?php if (Usuario::tienePermiso($usuarioActual['role'], 'manage_clients')): ?>
            <button type="button" onclick="abrirModal('modal-nuevo-cliente')" class="px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-bold flex items-center gap-2 shadow-sm cursor-pointer">
                <i class="fa-solid fa-user-plus"></i><span>+ Nuevo Cliente</span>
            </button>
        <?php endif; ?>
    </div>

    <!-- Buscador -->
    <form method="GET" action="index.php" class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs flex flex-col sm:flex-row gap-3">
        <input type="hidden" name="modulo" value="clientes">
        <div class="relative flex-1">
            <i class="fa-solid fa-magnifying-glass text-slate-400 absolute left-3.5 top-3 text-xs"></i>
            <input type="text" name="q" value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>" placeholder="Buscar por razón social, DNI/RUC, distrito o código..."
                   class="w-full pl-9 pr-4 py-2 text-xs sm:text-sm border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
        </div>
        <select name="tipo" class="px-3 py-2 text-xs sm:text-sm border border-slate-200 rounded-xl">
            <option value="">Todos los tipos</option>
            <option value="Empresa / Jurídica" <?= $tipo === 'Empresa / Jurídica' ? 'selected' : '' ?>>Empresa / Jurídica</option>
            <option value="Persona Natural" <?= $tipo === 'Persona Natural' ? 'selected' : '' ?>>Persona Natural</option>
            <option value="Institución / Condominio" <?= $tipo === 'Institución / Condominio' ? 'selected' : '' ?>>Institución / Condominio</option>
        </select>
        <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold cursor-pointer">Filtrar</button>
    </form>

    <!-- Grid Principal -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Lista -->
        <div class="lg:col-span-5 space-y-2.5 max-h-[680px] overflow-y-auto pr-1">
            <?php if (empty($clientes)): ?>
                <div class="bg-white p-8 rounded-2xl border border-slate-200 text-center text-xs text-slate-500">No se encontraron clientes.</div>
            <?php else: ?>
                <?php foreach ($clientes as $cli): ?>
                    <?php $activo = $clienteSeleccionado && (int)$clienteSeleccionado['id'] === (int)$cli['id']; ?>
                    <a href="index.php?modulo=clientes&id=<?= (int)$cli['id'] ?>&q=<?= urlencode($busqueda) ?>&tipo=<?= urlencode($tipo) ?>"
                       class="block p-4 rounded-2xl border transition-all <?= $activo ? 'bg-blue-50/70 border-blue-500 ring-2 ring-blue-500/20' : 'bg-white border-slate-200 hover:border-slate-300' ?>">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono text-[11px] font-bold text-blue-900 bg-blue-100 px-2 py-0.5 rounded"><?= htmlspecialchars($cli['codigo'], ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-700"><?= htmlspecialchars($cli['client_type'], ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <h3 class="text-sm font-bold text-slate-900 mt-2"><?= htmlspecialchars($cli['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                        <div class="text-xs text-slate-500 mt-1 flex items-center justify-between">
                            <span><?= htmlspecialchars($cli['document_type'], ENT_QUOTES, 'UTF-8') ?>: <?= htmlspecialchars($cli['document_number'], ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="font-bold text-blue-700"><?= (int)$cli['total_cotizaciones'] ?> cot.</span>
                        </div>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Ficha Detalle -->
        <div class="lg:col-span-7">
            <?php if ($clienteSeleccionado): ?>
                <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-5 shadow-xs">
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3 border-b border-slate-100 pb-4">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-xs font-extrabold text-blue-900 bg-blue-100 px-2.5 py-1 rounded"><?= htmlspecialchars($clienteSeleccionado['codigo'], ENT_QUOTES, 'UTF-8') ?></span>
                                <?php if ((int)$clienteSeleccionado['is_locked'] === 1): ?>
                                    <span class="text-[10px] font-bold bg-amber-100 text-amber-800 px-2 py-0.5 rounded border border-amber-300"><i class="fa-solid fa-lock mr-1"></i>Bloqueado</span>
                                <?php endif; ?>
                            </div>
                            <h2 class="text-lg font-extrabold text-slate-900 mt-2"><?= htmlspecialchars($clienteSeleccionado['name'], ENT_QUOTES, 'UTF-8') ?></h2>
                            <p class="text-xs text-slate-500"><?= htmlspecialchars($clienteSeleccionado['document_type'], ENT_QUOTES, 'UTF-8') ?>: <?= htmlspecialchars($clienteSeleccionado['document_number'], ENT_QUOTES, 'UTF-8') ?> &bull; Tel: <?= htmlspecialchars($clienteSeleccionado['phone'], ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <?php if (Usuario::tienePermiso($usuarioActual['role'], 'manage_quotations')): ?>
                                <a href="index.php?modulo=cotizaciones&crear=1&cliente_id=<?= (int)$clienteSeleccionado['id'] ?>" class="px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold">
                                    + Cotizar Cliente
                                </a>
                            <?php endif; ?>
                            <?php if (Usuario::tienePermiso($usuarioActual['role'], 'manage_clients')): ?>
                                <form method="POST" action="index.php?modulo=clientes&accion=alternar_bloqueo" data-confirm="¿Desea cambiar el estado de bloqueo de este cliente?">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="cliente_id" value="<?= (int)$clienteSeleccionado['id'] ?>">
                                    <button type="submit" class="px-3 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-50 cursor-pointer">
                                        <?= ((int)$clienteSeleccionado['is_locked'] === 1) ? 'Desbloquear' : 'Bloquear' ?>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-1">
                            <div class="font-bold text-slate-500 uppercase text-[10px]">Dirección Fiscal / Servicio</div>
                            <div class="font-semibold text-slate-800"><?= htmlspecialchars($clienteSeleccionado['address'], ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="text-slate-500"><?= htmlspecialchars((string)$clienteSeleccionado['district'], ENT_QUOTES, 'UTF-8') ?></div>
                        </div>
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-1">
                            <div class="font-bold text-slate-500 uppercase text-[10px]">Contacto y Coordenadas</div>
                            <div class="font-semibold text-slate-800"><?= htmlspecialchars((string)($clienteSeleccionado['contact_person'] ?: 'Titular directo'), ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="font-mono text-[11px] text-blue-700"><?= htmlspecialchars((string)($clienteSeleccionado['coordinates'] ?: '-12.0464, -77.0428'), ENT_QUOTES, 'UTF-8') ?></div>
                        </div>
                    </div>

                    <!-- Mapa OpenStreetMap sin dependencias externas pagadas -->
                    <?php
                    $lat = (float)($clienteSeleccionado['latitude'] ?? -12.0464);
                    $lng = (float)($clienteSeleccionado['longitude'] ?? -77.0428);
                    ?>
                    <div class="rounded-xl overflow-hidden border border-slate-200">
                        <iframe class="w-full h-48" frameborder="0" loading="lazy"
                                src="https://www.openstreetmap.org/export/embed.html?bbox=<?= ($lng - 0.015) ?>,<?= ($lat - 0.015) ?>,<?= ($lng + 0.015) ?>,<?= ($lat + 0.015) ?>&layer=mapnik&marker=<?= $lat ?>,<?= $lng ?>"></iframe>
                    </div>

                    <?php if (Usuario::tienePermiso($usuarioActual['role'], 'manage_clients') && (int)$clienteSeleccionado['is_locked'] === 0): ?>
                        <form method="POST" action="index.php?modulo=clientes&accion=actualizar_ubicacion" class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="cliente_id" value="<?= (int)$clienteSeleccionado['id'] ?>">
                            <div class="text-xs font-bold text-slate-800">Actualizar Ubicación / Distrito</div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <input type="text" name="address" value="<?= htmlspecialchars($clienteSeleccionado['address'], ENT_QUOTES, 'UTF-8') ?>" required class="px-3 py-2 text-xs border border-slate-300 rounded-xl">
                                <select name="district" onchange="seleccionarDistritoPeru(this, 'cli_edit')" class="px-3 py-2 text-xs border border-slate-300 rounded-xl">
                                    <?php foreach (['Santiago de Surco, Lima','San Isidro, Lima','Miraflores, Lima','San Borja, Lima','La Molina, Lima','Lima Cercado, Lima','Los Olivos, Lima','Chorrillos, Lima','Callao, Callao'] as $d): ?>
                                        <option value="<?= $d ?>" <?= ($clienteSeleccionado['district'] === $d) ? 'selected' : '' ?>><?= $d ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <input id="cli_edit_latitude" type="text" name="latitude" value="<?= htmlspecialchars((string)$lat, ENT_QUOTES, 'UTF-8') ?>" class="px-3 py-2 text-xs border border-slate-300 rounded-xl font-mono">
                                <input id="cli_edit_longitude" type="text" name="longitude" value="<?= htmlspecialchars((string)$lng, ENT_QUOTES, 'UTF-8') ?>" class="px-3 py-2 text-xs border border-slate-300 rounded-xl font-mono">
                            </div>
                            <input id="cli_edit_coordinates" type="hidden" name="coordinates" value="<?= htmlspecialchars((string)$clienteSeleccionado['coordinates'], ENT_QUOTES, 'UTF-8') ?>">
                            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold cursor-pointer">Guardar Ubicación</button>
                        </form>
                    <?php endif; ?>

                    <!-- Historial de Cotizaciones -->
                    <div class="space-y-2">
                        <h3 class="text-xs font-bold text-slate-700 uppercase">Historial de Cotizaciones</h3>
                        <?php if (empty($cotizacionesCliente)): ?>
                            <p class="text-xs text-slate-500">Sin cotizaciones registradas aún.</p>
                        <?php else: ?>
                            <div class="space-y-1.5">
                                <?php foreach ($cotizacionesCliente as $q): ?>
                                    <div class="p-3 rounded-xl border border-slate-200 flex items-center justify-between text-xs">
                                        <div>
                                            <span class="font-mono font-bold text-blue-900"><?= htmlspecialchars($q['codigo'], ENT_QUOTES, 'UTF-8') ?></span>
                                            <span class="text-slate-600 ml-2"><?= htmlspecialchars($q['description'], ENT_QUOTES, 'UTF-8') ?></span>
                                        </div>
                                        <div class="flex items-center gap-3 shrink-0">
                                            <span class="font-bold">S/ <?= number_format((float)$q['total_amount'], 2) ?></span>
                                            <a href="index.php?modulo=cotizaciones&ver_id=<?= (int)$q['id'] ?>" class="text-blue-600 font-bold hover:underline">Ver</a>
                                        </div>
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

<!-- Modal Nuevo Cliente -->
<div id="modal-nuevo-cliente" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4 bg-slate-950/60 overflow-y-auto">
    <div class="bg-white rounded-2xl border border-slate-200 max-w-2xl w-full p-6 space-y-4 my-8">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="text-base font-extrabold text-slate-900">Registrar Nuevo Cliente</h3>
            <button type="button" onclick="cerrarModal('modal-nuevo-cliente')" class="text-slate-400 hover:text-slate-700 cursor-pointer"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" action="index.php?modulo=clientes&accion=guardar" class="space-y-4 text-xs" data-confirm="¿Confirma el registro del nuevo cliente en la base de datos?">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Tipo de Cliente</label>
                    <select name="client_type" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                        <option value="Empresa / Jurídica">Empresa / Jurídica</option>
                        <option value="Persona Natural">Persona Natural</option>
                        <option value="Institución / Condominio">Institución / Condominio</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Documento</label>
                    <select name="document_type" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                        <option value="RUC">RUC (11 dígitos)</option>
                        <option value="DNI">DNI (8 dígitos)</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">N.° Documento *</label>
                    <input type="text" name="document_number" required maxlength="11" data-only-digits placeholder="Ej. 20601234567" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Nombre / Razón Social *</label>
                    <input type="text" name="name" required class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Teléfono / Celular (9 dígitos) *</label>
                    <input type="text" name="phone" required maxlength="9" data-only-digits placeholder="987654321" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Correo Electrónico</label>
                    <input type="email" name="email" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Persona de Contacto</label>
                    <input type="text" name="contact_person" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Dirección Exacta *</label>
                    <input type="text" name="address" required class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Distrito (Perú)</label>
                    <select name="district" onchange="seleccionarDistritoPeru(this, 'cli_new')" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                        <option value="Santiago de Surco, Lima">Santiago de Surco, Lima</option>
                        <option value="San Isidro, Lima">San Isidro, Lima</option>
                        <option value="Miraflores, Lima">Miraflores, Lima</option>
                        <option value="San Borja, Lima">San Borja, Lima</option>
                        <option value="La Molina, Lima">La Molina, Lima</option>
                        <option value="Lima Cercado, Lima">Lima Cercado, Lima</option>
                        <option value="Los Olivos, Lima">Los Olivos, Lima</option>
                    </select>
                </div>
            </div>

            <input id="cli_new_latitude" type="hidden" name="latitude" value="-12.112400">
            <input id="cli_new_longitude" type="hidden" name="longitude" value="-76.989200">
            <input id="cli_new_coordinates" type="hidden" name="coordinates" value="-12.112400, -76.989200">

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="cerrarModal('modal-nuevo-cliente')" class="px-4 py-2 rounded-xl border border-slate-200 font-bold text-slate-600 cursor-pointer">Cancelar</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold cursor-pointer">Guardar Cliente</button>
            </div>
        </form>
    </div>
</div>
