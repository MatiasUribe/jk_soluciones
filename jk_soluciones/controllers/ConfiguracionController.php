<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Configuracion.php';
require_once __DIR__ . '/../models/Auditoria.php';
require_once __DIR__ . '/../models/Cotizacion.php';

class ConfiguracionController
{
    private Configuracion $modelo;

    public function __construct()
    {
        $this->modelo = new Configuracion();
    }

    public function index(string $tabForzada = ''): void
    {
        $usuarioActual = AuthController::requerirAutenticacion();
        $tab = $tabForzada !== '' ? $tabForzada : trim((string)($_GET['tab'] ?? 'auditoria'));
        if (!in_array($tab, ['auditoria', 'parametros', 'criterios'], true)) {
            $tab = 'auditoria';
        }
        if ($tab === 'auditoria' && !Usuario::tienePermiso($usuarioActual['role'], 'view_audit')) {
            $tab = 'criterios';
        }

        $config = $this->modelo->obtener();

        $audModulo = trim((string)($_GET['aud_modulo'] ?? 'TODOS'));
        $audCategoria = trim((string)($_GET['aud_categoria'] ?? 'TODOS'));
        $audEstado = trim((string)($_GET['aud_estado'] ?? 'TODOS'));
        $audRol = trim((string)($_GET['aud_rol'] ?? 'TODOS'));
        $audDesde = trim((string)($_GET['aud_desde'] ?? ''));
        $audHasta = trim((string)($_GET['aud_hasta'] ?? ''));
        $audEsp = trim((string)($_GET['aud_especifica'] ?? ''));
        $audBusqueda = trim((string)($_GET['aud_q'] ?? ''));

        if ($audDesde !== '' && !AuthController::fechaValida($audDesde)) $audDesde = '';
        if ($audHasta !== '' && !AuthController::fechaValida($audHasta)) $audHasta = '';
        if ($audEsp !== '' && !AuthController::fechaValida($audEsp)) $audEsp = '';

        $auditorias = Usuario::tienePermiso($usuarioActual['role'], 'view_audit')
            ? (new Auditoria())->listar([
                'modulo' => $audModulo,
                'categoria' => $audCategoria,
                'estado' => $audEstado,
                'rol' => $audRol,
                'fecha_desde' => $audDesde,
                'fecha_hasta' => $audHasta,
                'fecha_especifica' => $audEsp,
                'busqueda' => $audBusqueda,
            ])
            : [];

        $conteos = (new Cotizacion())->contarPorEstado();
        $alertas48hCount = $conteos['urgentes_48h'];
        $moduloActivo = ($tab === 'criterios' && $tabForzada === 'criterios') ? 'criterios' : 'configuracion';

        require __DIR__ . '/../views/layouts/header.php';
        require __DIR__ . '/../views/layouts/sidebar.php';
        require __DIR__ . '/../views/configuracion/index.php';
        require __DIR__ . '/../views/layouts/footer.php';
    }

    public function guardar(): void
    {
        $usuarioActual = AuthController::requerirAutenticacion();
        if (!Usuario::tienePermiso($usuarioActual['role'], 'manage_config')) {
            AuthController::setFlash('error', 'Acceso Denegado', 'Solo el Administrador puede actualizar parámetros.');
            header("Location: index.php?modulo=configuracion&tab=parametros");
            exit;
        }
        AuthController::verificarCsrf();

        $this->modelo->guardar([
            'business_name' => trim((string)($_POST['business_name'] ?? 'JK Soluciones E.I.R.L.')),
            'ruc' => preg_replace('/\D/', '', trim((string)($_POST['ruc'] ?? '20554891234'))),
            'address' => trim((string)($_POST['address'] ?? '')),
            'phone' => trim((string)($_POST['phone'] ?? '')),
            'email' => trim((string)($_POST['email'] ?? '')),
            'website' => trim((string)($_POST['website'] ?? '')),
            'tax_percentage' => (float)($_POST['tax_percentage'] ?? 18),
            'proforma_validity_days' => (int)($_POST['proforma_validity_days'] ?? 15),
            'advance_minimum_percentage' => (float)($_POST['advance_minimum_percentage'] ?? 50),
            'urgent_alert_hours' => (int)($_POST['urgent_alert_hours'] ?? 48),
        ]);

        $auditoria = new Auditoria();
        $auditoria->registrar([
            'usuario_id' => $usuarioActual['id'],
            'module' => 'Configuración',
            'category' => 'Parámetros',
            'status' => 'Actualizado',
            'entity_id' => 'default',
            'user_code' => $usuarioActual['codigo'],
            'user_name' => $usuarioActual['name'],
            'user_role' => $usuarioActual['role'],
            'action' => 'Actualización de Parámetros del Sistema',
            'detail' => "IGV: " . ($_POST['tax_percentage'] ?? 18) . "% | Alerta SLA: " . ($_POST['urgent_alert_hours'] ?? 48) . "h",
        ]);

        AuthController::setFlash('success', 'Configuración Guardada', 'Los parámetros fiscales y comerciales fueron actualizados.');
        header("Location: index.php?modulo=configuracion&tab=parametros");
        exit;
    }
}
