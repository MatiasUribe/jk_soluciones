<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión | JK Soluciones E.I.R.L.</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body id="login-page-container" class="bg-slate-100 min-h-screen flex items-center justify-center p-4">
<div class="max-w-4xl w-full bg-white rounded-3xl border border-slate-200 shadow-2xl overflow-hidden grid grid-cols-1 md:grid-cols-12">
    <!-- Panel Corporativo -->
    <div class="md:col-span-5 bg-slate-900 text-white p-8 flex flex-col justify-between space-y-6">
        <div class="space-y-4">
            <div class="w-12 h-12 rounded-2xl bg-blue-600 flex items-center justify-center shadow-lg">
                <i class="fa-solid fa-shield-halved text-xl"></i>
            </div>
            <div>
                <h1 class="text-2xl font-black tracking-tight">JK SOLUCIONES</h1>
                <p class="text-xs text-blue-300 font-semibold uppercase tracking-wider mt-0.5">Seguridad Electrónica y Redes</p>
            </div>
            <p class="text-xs text-slate-300 leading-relaxed">
                Plataforma integral de gestión comercial: cotizaciones, seguimiento de alertas &gt;48h, cobranzas, caja chica, facturación electrónica SUNAT y órdenes de servicio.
            </p>
        </div>

        <div class="bg-slate-800/80 rounded-2xl p-4 border border-slate-700 space-y-2 text-[11px]">
            <div class="font-bold text-amber-300 uppercase tracking-wider">Cuentas de Prueba (XAMPP)</div>
            <div class="space-y-1 text-slate-300">
                <div><strong class="text-white">Gerencia:</strong> maria.gerencia / 123400</div>
                <div><strong class="text-white">Admin:</strong> evert.admin / 901200</div>
                <div><strong class="text-white">Vendedor:</strong> anthony.vendedor / 345600</div>
                <div><strong class="text-white">Cajera:</strong> cajera.demo / 432100</div>
            </div>
        </div>
    </div>

    <!-- Formulario de Login -->
    <div class="md:col-span-7 p-8 sm:p-10 space-y-6">
        <div>
            <span class="text-xs font-bold text-blue-600 uppercase tracking-wider">Acceso Seguro</span>
            <h2 class="text-2xl font-black text-slate-900 mt-1">Iniciar Sesión</h2>
            <p class="text-xs text-slate-500 mt-1">Ingrese sus credenciales corporativas asignadas.</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-center gap-2">
                <i class="fa-solid fa-circle-exclamation text-rose-600"></i>
                <span><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="index.php?modulo=auth&accion=login" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">Usuario o Correo Electrónico</label>
                <div class="relative">
                    <i class="fa-solid fa-user text-slate-400 absolute left-3.5 top-3.5 text-xs"></i>
                    <input type="text" name="username" required value="<?= htmlspecialchars($usernameInput ?? '', ENT_QUOTES, 'UTF-8') ?>"
                           placeholder="ej. anthony.vendedor"
                           class="w-full pl-9 pr-4 py-2.5 text-sm border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">Contraseña</label>
                <div class="relative">
                    <i class="fa-solid fa-lock text-slate-400 absolute left-3.5 top-3.5 text-xs"></i>
                    <input type="password" name="password" required placeholder="••••••••"
                           class="w-full pl-9 pr-4 py-2.5 text-sm border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </div>
            </div>

            <button type="submit" class="w-full py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm shadow-lg shadow-blue-600/20 transition-all cursor-pointer">
                Ingresar al Sistema
            </button>
        </form>
    </div>
</div>
<script src="js/app.js"></script>
</body>
</html>
