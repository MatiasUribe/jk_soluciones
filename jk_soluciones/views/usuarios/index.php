<div class="space-y-6 pb-10">
    <!-- Header -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="text-xs font-bold text-purple-700 uppercase tracking-wider flex items-center gap-2">
                <i class="fa-solid fa-user-shield"></i><span>Módulo Exclusivo de Administración</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 mt-1">Gestión de Usuarios, Roles y Permisos</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Control de cuentas de acceso, perfiles RBAC y estado Activo/Inactivo.</p>
        </div>
        <button type="button" onclick="abrirModal('modal-nuevo-usuario')" class="px-4 py-2.5 rounded-xl bg-purple-600 hover:bg-purple-700 text-white text-xs sm:text-sm font-bold cursor-pointer">
            + Registrar Nuevo Usuario
        </button>
    </div>

    <div class="flex gap-2 text-xs">
        <a href="index.php?modulo=usuarios&tab=lista" class="px-4 py-2 rounded-xl font-bold <?= $tab === 'lista' ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-700' ?>">
            Cuentas de Usuarios (<?= count($usuarios) ?>)
        </a>
        <a href="index.php?modulo=usuarios&tab=matriz" class="px-4 py-2 rounded-xl font-bold <?= $tab === 'matriz' ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-700' ?>">
            Matriz de Roles y Permisos
        </a>
    </div>

    <?php if ($tab === 'lista'): ?>
        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-2xs">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 uppercase text-[11px] font-bold border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-3">Usuario / Identidad</th>
                            <th class="px-4 py-3">Rol</th>
                            <th class="px-4 py-3">Estado</th>
                            <th class="px-4 py-3">Cambiar Rol</th>
                            <th class="px-4 py-3 text-center">Acción</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($usuarios as $u): ?>
                            <?php $badge = Usuario::obtenerBadgeRol($u['role']); ?>
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-900"><?= htmlspecialchars($u['name'], ENT_QUOTES, 'UTF-8') ?> <span class="font-mono text-[10px] text-slate-400">(<?= htmlspecialchars($u['codigo'], ENT_QUOTES, 'UTF-8') ?>)</span></div>
                                    <div class="text-[11px] text-slate-500"><?= htmlspecialchars($u['username'] . ' • ' . $u['email'], ENT_QUOTES, 'UTF-8') ?></div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 rounded-md border text-[10px] font-bold <?= $badge['bg'] ?> <?= $badge['text'] ?> <?= $badge['border'] ?>">
                                        <?= htmlspecialchars($badge['label'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $u['status'] === 'Activo' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' ?>">
                                        <?= htmlspecialchars($u['status'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <form method="POST" action="index.php?modulo=usuarios&accion=cambiar_rol" class="flex items-center gap-1.5">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="usuario_id" value="<?= (int)$u['id'] ?>">
                                        <select name="role" class="px-2 py-1 border border-slate-300 rounded-lg text-xs">
                                            <?php foreach (['ADMINISTRADOR','GERENCIA GENERAL','VENDEDOR','CAJERA'] as $rolOpt): ?>
                                                <option value="<?= $rolOpt ?>" <?= Usuario::canonizarRol($u['role']) === $rolOpt ? 'selected' : '' ?>><?= $rolOpt ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-900 text-white font-bold cursor-pointer">OK</button>
                                    </form>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <?php if ((int)$u['id'] !== (int)$usuarioActual['id']): ?>
                                        <form method="POST" action="index.php?modulo=usuarios&accion=alternar_estado" data-confirm="¿Desea cambiar el estado Activo/Inactivo de este usuario?">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="usuario_id" value="<?= (int)$u['id'] ?>">
                                            <button type="submit" class="px-3 py-1 rounded-lg border border-slate-200 font-bold text-slate-700 hover:bg-slate-50 cursor-pointer">
                                                <?= $u['status'] === 'Activo' ? 'Desactivar' : 'Activar' ?>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-[11px] text-slate-400 font-semibold">Sesión actual</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <?php foreach ($matrizPermisos as $rol => $permisos): ?>
                <div class="bg-white p-5 rounded-2xl border border-slate-200 space-y-3">
                    <h3 class="text-sm font-extrabold text-slate-900"><?= htmlspecialchars($rol, ENT_QUOTES, 'UTF-8') ?></h3>
                    <div class="flex flex-wrap gap-1.5">
                        <?php foreach ($permisos as $p): ?>
                            <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-[11px] font-semibold"><?= htmlspecialchars($p, ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Nuevo Usuario -->
<div id="modal-nuevo-usuario" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4 bg-slate-950/60">
    <div class="bg-white rounded-2xl border border-slate-200 max-w-lg w-full p-6 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="text-base font-extrabold text-slate-900">Registrar Nuevo Usuario</h3>
            <button type="button" onclick="cerrarModal('modal-nuevo-usuario')" class="text-slate-400 hover:text-slate-700 cursor-pointer"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" action="index.php?modulo=usuarios&accion=guardar" class="space-y-3 text-xs">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
            <input type="text" name="name" required placeholder="Nombre completo *" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
            <div class="grid grid-cols-2 gap-3">
                <input type="email" name="email" required placeholder="Correo corporativo *" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                <input type="text" name="username" required placeholder="Usuario (ej. luis.ventas) *" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <input type="password" name="password" required minlength="6" placeholder="Contraseña (mín. 6) *" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                <select name="role" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                    <option value="VENDEDOR">VENDEDOR</option>
                    <option value="CAJERA">CAJERA</option>
                    <option value="ADMINISTRADOR">ADMINISTRADOR</option>
                    <option value="GERENCIA GENERAL">GERENCIA GENERAL</option>
                </select>
            </div>
            <input type="text" name="phone" maxlength="9" data-only-digits placeholder="Teléfono (9 dígitos)" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="cerrarModal('modal-nuevo-usuario')" class="px-4 py-2 rounded-xl border border-slate-200 font-bold text-slate-600 cursor-pointer">Cancelar</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-purple-600 text-white font-bold cursor-pointer">Crear Cuenta</button>
            </div>
        </form>
    </div>
</div>
