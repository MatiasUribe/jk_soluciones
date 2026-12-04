<div class="space-y-6 pb-10">
    <!-- Header -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="text-xs font-bold text-blue-600 uppercase tracking-wider flex items-center gap-2">
                <i class="fa-solid fa-sliders"></i><span>Administración Central &amp; Apariencia</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 mt-1">Auditoría Unificada, Parámetros y Criterios MVP</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Bitácora cronológica, identidad fiscal, reglas 48h y selector de tema visual.</p>
        </div>

        <div class="flex flex-wrap gap-1.5 text-xs">
            <?php if (Usuario::tienePermiso($usuarioActual['role'], 'view_audit')): ?>
                <a href="index.php?modulo=configuracion&tab=auditoria" class="px-3.5 py-2 rounded-xl font-bold <?= $tab === 'auditoria' ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-700' ?>">Bitácora Auditoría</a>
                <a href="index.php?modulo=configuracion&tab=parametros" class="px-3.5 py-2 rounded-xl font-bold <?= $tab === 'parametros' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700' ?>">Parámetros y Tema</a>
            <?php endif; ?>
            <a href="index.php?modulo=configuracion&tab=criterios" class="px-3.5 py-2 rounded-xl font-bold <?= $tab === 'criterios' ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-700' ?>">Criterios MVP &amp; Tema</a>
        </div>
    </div>

    <?php if ($tab === 'auditoria' && Usuario::tienePermiso($usuarioActual['role'], 'view_audit')): ?>
        <!-- Filtros Bitácora -->
        <form method="GET" action="index.php" class="bg-white p-4 rounded-2xl border border-slate-200 grid grid-cols-1 sm:grid-cols-6 gap-2.5 text-xs">
            <input type="hidden" name="modulo" value="configuracion">
            <input type="hidden" name="tab" value="auditoria">
            <select name="aud_modulo" class="px-3 py-2 border border-slate-200 rounded-xl">
                <option value="TODOS">Todos los Módulos</option>
                <?php foreach (['Sistema','Clientes','Productos','Cotizaciones','Seguimiento','Pagos','Caja Chica','Facturación','Usuarios','Configuración'] as $m): ?>
                    <option value="<?= $m ?>" <?= $audModulo === $m ? 'selected' : '' ?>><?= $m ?></option>
                <?php endforeach; ?>
            </select>
            <select name="aud_rol" class="px-3 py-2 border border-slate-200 rounded-xl">
                <option value="TODOS">Todos los Roles</option>
                <?php foreach (['ADMINISTRADOR','GERENCIA GENERAL','VENDEDOR','CAJERA'] as $r): ?>
                    <option value="<?= $r ?>" <?= $audRol === $r ? 'selected' : '' ?>><?= $r ?></option>
                <?php endforeach; ?>
            </select>
            <input type="date" name="aud_desde" value="<?= htmlspecialchars($audDesde, ENT_QUOTES, 'UTF-8') ?>" class="px-3 py-2 border border-slate-200 rounded-xl">
            <input type="date" name="aud_hasta" value="<?= htmlspecialchars($audHasta, ENT_QUOTES, 'UTF-8') ?>" class="px-3 py-2 border border-slate-200 rounded-xl">
            <input type="text" name="aud_q" value="<?= htmlspecialchars($audBusqueda, ENT_QUOTES, 'UTF-8') ?>" placeholder="Buscar acción o usuario..." class="px-3 py-2 border border-slate-200 rounded-xl">
            <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 text-white font-bold cursor-pointer">Filtrar</button>
        </form>

        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 uppercase text-[11px] font-bold border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-3">Fecha / Hora</th>
                            <th class="px-4 py-3">Módulo</th>
                            <th class="px-4 py-3">Usuario / Rol</th>
                            <th class="px-4 py-3">Acción</th>
                            <th class="px-4 py-3">Detalle</th>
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
                                <td class="px-4 py-3 font-bold text-slate-900"><?= htmlspecialchars($a['action'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($a['detail'], ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php elseif ($tab === 'parametros' && Usuario::tienePermiso($usuarioActual['role'], 'view_audit')): ?>
        <?php $esAdmin = (Usuario::canonizarRol($usuarioActual['role']) === 'ADMINISTRADOR'); ?>
        <form method="POST" action="index.php?modulo=configuracion&accion=guardar" class="grid grid-cols-1 lg:grid-cols-2 gap-6 text-xs">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
            <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-3">
                <h3 class="text-base font-extrabold text-slate-900 border-b border-slate-100 pb-2">Identidad Fiscal de la Empresa</h3>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Razón Social</label>
                    <input type="text" name="business_name" <?= !$esAdmin ? 'readonly' : '' ?> value="<?= htmlspecialchars($config['business_name'], ENT_QUOTES, 'UTF-8') ?>" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">RUC</label>
                        <input type="text" name="ruc" maxlength="11" data-only-digits <?= !$esAdmin ? 'readonly' : '' ?> value="<?= htmlspecialchars($config['ruc'], ENT_QUOTES, 'UTF-8') ?>" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Teléfonos</label>
                        <input type="text" name="phone" <?= !$esAdmin ? 'readonly' : '' ?> value="<?= htmlspecialchars($config['phone'], ENT_QUOTES, 'UTF-8') ?>" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                    </div>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Dirección Fiscal</label>
                    <input type="text" name="address" <?= !$esAdmin ? 'readonly' : '' ?> value="<?= htmlspecialchars($config['address'], ENT_QUOTES, 'UTF-8') ?>" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Correo Institucional</label>
                        <input type="email" name="email" <?= !$esAdmin ? 'readonly' : '' ?> value="<?= htmlspecialchars($config['email'], ENT_QUOTES, 'UTF-8') ?>" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Sitio Web</label>
                        <input type="text" name="website" <?= !$esAdmin ? 'readonly' : '' ?> value="<?= htmlspecialchars((string)$config['website'], ENT_QUOTES, 'UTF-8') ?>" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
                <h3 class="text-base font-extrabold text-slate-900 border-b border-slate-100 pb-2">Reglas Comerciales &amp; Umbral 48h</h3>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Umbral Alerta (Horas)</label>
                        <input type="number" name="urgent_alert_hours" <?= !$esAdmin ? 'readonly' : '' ?> value="<?= (int)$config['urgent_alert_hours'] ?>" class="w-full px-3 py-2 border border-slate-300 rounded-xl font-bold">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">IGV (%)</label>
                        <input type="number" step="0.01" name="tax_percentage" <?= !$esAdmin ? 'readonly' : '' ?> value="<?= (float)$config['tax_percentage'] ?>" class="w-full px-3 py-2 border border-slate-300 rounded-xl font-bold">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Validez Proforma (Días)</label>
                        <input type="number" name="proforma_validity_days" <?= !$esAdmin ? 'readonly' : '' ?> value="<?= (int)$config['proforma_validity_days'] ?>" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Adelanto Mínimo (%)</label>
                        <input type="number" step="0.01" name="advance_minimum_percentage" <?= !$esAdmin ? 'readonly' : '' ?> value="<?= (float)$config['advance_minimum_percentage'] ?>" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                    </div>
                </div>
                <?php if ($esAdmin): ?>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold cursor-pointer">
                        Guardar Parámetros en MySQL
                    </button>
                <?php endif; ?>
            </div>
        </form>
    <?php endif; ?>

    <!-- Selector de Apariencia Visual (Disponible para todos los roles) -->
    <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
        <h3 class="text-base font-extrabold text-slate-900">Apariencia y Confort Visual</h3>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
            <button type="button" data-theme-btn="light" onclick="aplicarTema('light')" class="p-4 rounded-2xl border border-slate-200 text-left space-y-1 cursor-pointer">
                <div class="font-extrabold text-slate-900"><i class="fa-solid fa-sun text-amber-500 mr-1.5"></i>Modo Claro</div>
                <div class="text-slate-500">Interfaz corporativa limpia para oficinas iluminadas.</div>
            </button>
            <button type="button" data-theme-btn="dark" onclick="aplicarTema('dark')" class="p-4 rounded-2xl border border-slate-200 text-left space-y-1 cursor-pointer">
                <div class="font-extrabold text-slate-900"><i class="fa-solid fa-moon text-indigo-500 mr-1.5"></i>Modo Oscuro</div>
                <div class="text-slate-500">Paleta pizarra suave (#1e293b / #334155) de alto contraste.</div>
            </button>
            <button type="button" data-theme-btn="eyecare" onclick="aplicarTema('eyecare')" class="p-4 rounded-2xl border border-slate-200 text-left space-y-1 cursor-pointer">
                <div class="font-extrabold text-slate-900"><i class="fa-solid fa-eye text-amber-700 mr-1.5"></i>Protector de Vista</div>
                <div class="text-slate-500">Tono cálido sepia de baja emisión azul para jornadas largas.</div>
            </button>
        </div>
    </div>

    <?php if ($tab === 'criterios'): ?>
        <!-- Guía de Criterios MVP -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4 text-xs">
            <h3 class="text-base font-extrabold text-slate-900">Criterios de Aceptación del Sistema (MVP JK Soluciones)</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200">
                    <strong>1. Arquitectura MVC Estricta:</strong> Separación completa en <code>config/</code>, <code>models/</code>, <code>controllers/</code>, <code>views/</code> y <code>public/</code> con consultas parametrizadas.
                </div>
                <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200">
                    <strong>2. Seguridad RBAC y Sesiones:</strong> Autenticación bcrypt, tokens CSRF en formularios POST y control estricto por rol.
                </div>
                <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200">
                    <strong>3. Alertas Comerciales &gt;48h:</strong> Cálculo automático en MySQL de horas sin gestión comercial con reinicio al registrar interacción.
                </div>
                <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200">
                    <strong>4. Cobranzas, Caja y SUNAT:</strong> Pagos transaccionales con voucher, cierre automático al 100%, arqueo de caja chica y XML UBL 2.1.
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
