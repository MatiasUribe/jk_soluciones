<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JK Soluciones | Sistema Integral de Ventas y Seguimiento</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
      tailwind.config = { darkMode: 'class' };
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen flex flex-col">
<?php
$badgeRol = Usuario::obtenerBadgeRol($usuarioActual['role']);
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!-- Navbar Superior -->
<header class="sticky top-0 z-30 bg-white border-b border-slate-200 px-4 sm:px-6 h-16 flex items-center justify-between shadow-2xs no-print">
    <div class="flex items-center gap-3">
        <button id="btn-toggle-sidebar" type="button" class="lg:hidden p-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-100 cursor-pointer">
            <i class="fa-solid fa-bars"></i>
        </button>
        <a href="index.php?modulo=dashboard" class="flex items-center gap-2.5">
            <div class="w-9 h-9 rounded-xl bg-blue-600 text-white flex items-center justify-center shadow-sm">
                <i class="fa-solid fa-shield-halved"></i>
            </div>
            <div class="hidden sm:block leading-tight">
                <div class="text-sm font-black text-slate-900 tracking-tight">JK SOLUCIONES</div>
                <div class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider">Seguridad Electrónica</div>
            </div>
        </a>
    </div>

    <div class="flex items-center gap-2 sm:gap-3">
        <!-- Selector Rápido de Tema -->
        <div class="hidden md:flex items-center gap-1 bg-slate-100 p-1 rounded-xl border border-slate-200">
            <button type="button" data-theme-btn="light" onclick="aplicarTema('light')" title="Modo Claro" class="px-2 py-1 rounded-lg text-[11px] font-bold text-slate-600 hover:text-slate-900 cursor-pointer">
                <i class="fa-solid fa-sun text-amber-500"></i>
            </button>
            <button type="button" data-theme-btn="dark" onclick="aplicarTema('dark')" title="Modo Oscuro" class="px-2 py-1 rounded-lg text-[11px] font-bold text-slate-600 hover:text-slate-900 cursor-pointer">
                <i class="fa-solid fa-moon text-indigo-500"></i>
            </button>
            <button type="button" data-theme-btn="eyecare" onclick="aplicarTema('eyecare')" title="Protector de Vista" class="px-2 py-1 rounded-lg text-[11px] font-bold text-slate-600 hover:text-slate-900 cursor-pointer">
                <i class="fa-solid fa-eye text-amber-700"></i>
            </button>
        </div>

        <?php if (!empty($alertas48hCount) && (int)$alertas48hCount > 0): ?>
            <a href="index.php?modulo=seguimiento&urgentes=1" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-amber-100 text-amber-900 border border-amber-300 text-xs font-extrabold animate-pulse">
                <i class="fa-solid fa-triangle-exclamation text-amber-600"></i>
                <span><?= (int)$alertas48hCount ?> &gt;48h</span>
            </a>
        <?php endif; ?>

        <div class="hidden sm:flex items-center gap-2 pl-2 border-l border-slate-200">
            <div class="text-right leading-tight">
                <div class="text-xs font-bold text-slate-900"><?= htmlspecialchars($usuarioActual['name'], ENT_QUOTES, 'UTF-8') ?></div>
                <span class="inline-block text-[10px] font-bold px-2 py-0.5 rounded-md border <?= $badgeRol['bg'] ?> <?= $badgeRol['text'] ?> <?= $badgeRol['border'] ?>">
                    <?= htmlspecialchars($badgeRol['label'], ENT_QUOTES, 'UTF-8') ?>
                </span>
            </div>
        </div>

        <a href="index.php?modulo=auth&accion=logout" class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold flex items-center gap-1.5 transition-colors">
            <i class="fa-solid fa-right-from-bracket"></i>
            <span class="hidden sm:inline">Salir</span>
        </a>
    </div>
</header>

<?php if ($flash): ?>
<?php
$flashColor = match ($flash['type']) {
    'success' => 'bg-emerald-600 border-emerald-700',
    'error' => 'bg-rose-600 border-rose-700',
    'warning' => 'bg-amber-500 border-amber-600 text-slate-950',
    default => 'bg-blue-600 border-blue-700',
};
?>
<div id="jk-flash-toast" class="fixed bottom-5 right-5 z-50 max-w-sm px-4 py-3 rounded-2xl border shadow-xl text-white transition-opacity duration-300 no-print <?= $flashColor ?>">
    <div class="flex items-start gap-3">
        <i class="fa-solid fa-circle-info mt-0.5"></i>
        <div class="text-xs space-y-0.5">
            <div class="font-extrabold"><?= htmlspecialchars($flash['title'], ENT_QUOTES, 'UTF-8') ?></div>
            <?php if (!empty($flash['message'])): ?>
                <div class="opacity-90"><?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="flex flex-1 min-h-0">
