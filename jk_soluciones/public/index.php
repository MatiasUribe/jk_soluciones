<?php
declare(strict_types=1);

date_default_timezone_set('America/Lima');

require_once __DIR__ . '/../controllers/AuthController.php';
require_once __DIR__ . '/../controllers/DashboardController.php';
require_once __DIR__ . '/../controllers/ClienteController.php';
require_once __DIR__ . '/../controllers/ProductoController.php';
require_once __DIR__ . '/../controllers/CotizacionController.php';
require_once __DIR__ . '/../controllers/SeguimientoController.php';
require_once __DIR__ . '/../controllers/PagoController.php';
require_once __DIR__ . '/../controllers/ReporteController.php';
require_once __DIR__ . '/../controllers/UsuarioController.php';
require_once __DIR__ . '/../controllers/ConfiguracionController.php';

AuthController::iniciarSesionSegura();

$modulo = trim((string)($_GET['modulo'] ?? ''));
$accion = trim((string)($_GET['accion'] ?? 'index'));

if ($modulo === '') {
    $modulo = AuthController::usuarioActual() ? 'dashboard' : 'auth';
    if ($modulo === 'auth') {
        $accion = 'login';
    }
}

if ($modulo === 'auth') {
    $auth = new AuthController();
    if ($accion === 'logout') {
        $auth->logout();
    } else {
        $auth->login();
    }
    exit;
}

$usuarioActual = AuthController::requerirAutenticacion();

if (!Usuario::moduloPermitido($usuarioActual['role'], $modulo)) {
    http_response_code(403);
    $moduloActivo = $modulo;
    $alertas48hCount = 0;
    require __DIR__ . '/../views/layouts/header.php';
    require __DIR__ . '/../views/layouts/sidebar.php';
    ?>
    <div class="max-w-xl mx-auto mt-12 bg-white rounded-2xl border border-rose-200 shadow-sm p-8 text-center space-y-4">
        <div class="w-16 h-16 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center mx-auto">
            <i class="fa-solid fa-shield-halved text-2xl"></i>
        </div>
        <h1 class="text-xl font-extrabold text-slate-900">Acceso Restringido por Rol</h1>
        <p class="text-sm text-slate-600">
            Tu perfil actual (<strong><?= htmlspecialchars($usuarioActual['role'], ENT_QUOTES, 'UTF-8') ?></strong>) no cuenta con autorización para acceder al módulo <strong><?= htmlspecialchars($modulo, ENT_QUOTES, 'UTF-8') ?></strong>.
        </p>
        <a href="index.php?modulo=dashboard" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-blue-600 text-white text-sm font-bold hover:bg-blue-700 transition-colors">
            <i class="fa-solid fa-arrow-left"></i> Volver al Panel Principal
        </a>
    </div>
    <?php
    require __DIR__ . '/../views/layouts/footer.php';
    exit;
}

switch ($modulo) {
    case 'dashboard':
        (new DashboardController())->index();
        break;

    case 'clientes':
        $ctrl = new ClienteController();
        if ($accion === 'guardar') $ctrl->guardar();
        elseif ($accion === 'actualizar_ubicacion') $ctrl->actualizarUbicacion();
        elseif ($accion === 'alternar_bloqueo') $ctrl->alternarBloqueo();
        else $ctrl->index();
        break;

    case 'productos':
        $ctrl = new ProductoController();
        if ($accion === 'guardar') $ctrl->guardar();
        elseif ($accion === 'subir_imagen') $ctrl->subirImagen();
        else $ctrl->index();
        break;

    case 'cotizaciones':
        $ctrl = new CotizacionController();
        if ($accion === 'guardar') $ctrl->guardar();
        elseif ($accion === 'cambiar_estado') $ctrl->cambiarEstado();
        elseif ($accion === 'imprimir') $ctrl->imprimir();
        else $ctrl->index();
        break;

    case 'seguimiento':
        $ctrl = new SeguimientoController();
        if ($accion === 'registrar') $ctrl->registrar();
        elseif ($accion === 'simular48h') $ctrl->simular48h();
        else $ctrl->index();
        break;

    case 'pagos':
        $ctrl = new PagoController();
        if ($accion === 'registrar_pago') $ctrl->registrarPago();
        elseif ($accion === 'cerrar_venta') $ctrl->cerrarVenta();
        elseif ($accion === 'registrar_caja') $ctrl->registrarCaja();
        elseif ($accion === 'generar_comprobante') $ctrl->generarComprobante();
        elseif ($accion === 'enviar_sunat') $ctrl->enviarSunat();
        elseif ($accion === 'anular_comprobante') $ctrl->anularComprobante();
        elseif ($accion === 'descargar_xml') $ctrl->descargarXml();
        elseif ($accion === 'crear_orden') $ctrl->crearOrdenServicio();
        elseif ($accion === 'completar_orden') $ctrl->completarOrdenServicio();
        else $ctrl->index();
        break;

    case 'reportes':
        $ctrl = new ReporteController();
        if ($accion === 'exportar_csv') $ctrl->exportarCsv();
        else $ctrl->index();
        break;

    case 'usuarios':
        $ctrl = new UsuarioController();
        if ($accion === 'guardar') $ctrl->guardar();
        elseif ($accion === 'cambiar_rol') $ctrl->cambiarRol();
        elseif ($accion === 'alternar_estado') $ctrl->alternarEstado();
        else $ctrl->index();
        break;

    case 'configuracion':
        $ctrl = new ConfiguracionController();
        if ($accion === 'guardar') $ctrl->guardar();
        else $ctrl->index();
        break;

    case 'criterios':
        (new ConfiguracionController())->index('criterios');
        break;

    default:
        (new DashboardController())->index();
        break;
}
