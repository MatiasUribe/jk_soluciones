<?php
$modulosSidebar = [
    ['id' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'fa-chart-pie', 'badge' => 0],
    ['id' => 'clientes', 'label' => 'Clientes', 'icon' => 'fa-users', 'badge' => 0],
    ['id' => 'productos', 'label' => 'Productos', 'icon' => 'fa-boxes-stacked', 'badge' => 0],
    ['id' => 'cotizaciones', 'label' => 'Cotizaciones', 'icon' => 'fa-file-invoice-dollar', 'badge' => 0],
    ['id' => 'seguimiento', 'label' => 'Seguimiento Comercial', 'icon' => 'fa-phone-volume', 'badge' => (int)($alertas48hCount ?? 0)],
    ['id' => 'pagos', 'label' => 'Pagos, Caja y SUNAT', 'icon' => 'fa-credit-card', 'badge' => 0],
    ['id' => 'reportes', 'label' => 'Reportes y Liquidación', 'icon' => 'fa-file-excel', 'badge' => 0],
    ['id' => 'usuarios', 'label' => 'Usuarios y Permisos', 'icon' => 'fa-user-shield', 'badge' => 0],
    ['id' => 'configuracion', 'label' => 'Auditoría y Config.', 'icon' => 'fa-sliders', 'badge' => 0],
    ['id' => 'criterios', 'label' => 'Criterios MVP', 'icon' => 'fa-circle-check', 'badge' => 0],
];
?>
<div id="jk-sidebar-backdrop" class="fixed inset-0 bg-slate-950/50 z-30 hidden lg:hidden no-print"></div>

<aside id="jk-sidebar" class="fixed lg:static inset-y-0 left-0 z-40 w-64 bg-slate-900 text-slate-200 flex flex-col shrink-0 transform -translate-x-full lg:translate-x-0 transition-transform duration-200 no-print">
    <div class="p-4 border-b border-slate-800">
        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Navegación del Sistema</div>
        <div class="text-xs text-slate-300 mt-1 font-semibold truncate"><?= htmlspecialchars($usuarioActual['email'], ENT_QUOTES, 'UTF-8') ?></div>
    </div>

    <nav class="flex-1 p-3 space-y-1 overflow-y-auto">
        <?php foreach ($modulosSidebar as $item): ?>
            <?php if (!Usuario::moduloPermitido($usuarioActual['role'], $item['id'])) continue; ?>
            <?php $activo = ($moduloActivo ?? '') === $item['id']; ?>
            <a href="index.php?modulo=<?= htmlspecialchars($item['id'], ENT_QUOTES, 'UTF-8') ?>"
               class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-semibold transition-all <?= $activo ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' ?>">
                <span class="flex items-center gap-3">
                    <i class="fa-solid <?= htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8') ?> w-4 text-center"></i>
                    <span><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></span>
                </span>
                <?php if ($item['badge'] > 0): ?>
                    <span class="px-2 py-0.5 text-[10px] font-black rounded-full bg-amber-400 text-slate-950">
                        <?= (int)$item['badge'] ?>
                    </span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="p-4 border-t border-slate-800 text-[11px] text-slate-400 space-y-1">
        <div class="font-bold text-slate-300">JK Soluciones E.I.R.L.</div>
        <div>RUC: 20554891234 &bull; PHP 8 + MySQL</div>
    </div>
</aside>

<main class="flex-1 min-w-0 p-4 sm:p-6 lg:p-8 overflow-y-auto">
