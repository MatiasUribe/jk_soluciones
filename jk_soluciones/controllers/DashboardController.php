<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Reporte.php';
require_once __DIR__ . '/../models/Cotizacion.php';
require_once __DIR__ . '/../models/Seguimiento.php';

class DashboardController
{
    private Reporte $modelo;

    public function __construct()
    {
        $this->modelo = new Reporte();
    }

    public function index(): void
    {
        $usuarioActual = AuthController::requerirAutenticacion();
        $kpis = $this->modelo->obtenerKpisDashboard();

        $cotModelo = new Cotizacion();
        $cotizaciones = $cotModelo->listar(['orden' => 'reciente']);
        $alertasUrgentes = $cotModelo->listar(['solo_urgentes' => true, 'orden' => 'prioridad_48h']);

        $segModelo = new Seguimiento();
        $actividadesHoy = $segModelo->obtenerActividadesAgenda();

        $detalleCotizacion = null;
        if (!empty($_GET['ver_id']) && ctype_digit((string)$_GET['ver_id'])) {
            $detalleCotizacion = $cotModelo->obtenerPorId((int)$_GET['ver_id']);
        }

        $moduloActivo = 'dashboard';
        $alertas48hCount = (int)($kpis['alertas_48h'] ?? 0);
        require __DIR__ . '/../views/layouts/header.php';
        require __DIR__ . '/../views/layouts/sidebar.php';
        require __DIR__ . '/../views/dashboard/index.php';
        require __DIR__ . '/../views/layouts/footer.php';
    }
}
