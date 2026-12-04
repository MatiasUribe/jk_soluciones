<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Reporte.php';
require_once __DIR__ . '/../models/Cotizacion.php';
require_once __DIR__ . '/../models/Cliente.php';
require_once __DIR__ . '/../models/Usuario.php';
require_once __DIR__ . '/../models/Auditoria.php';

class ReporteController
{
    private Reporte $modelo;

    public function __construct()
    {
        $this->modelo = new Reporte();
    }

    public function index(): void
    {
        $usuarioActual = AuthController::requerirAutenticacion();
        $tab = trim((string)($_GET['tab'] ?? 'liquidacion'));
        if (!in_array($tab, ['liquidacion', 'comercial', 'auditoria'], true)) {
            $tab = 'liquidacion';
        }

        $respFiltro = trim((string)($_GET['responsable'] ?? 'TODOS'));
        $fechaLiq = trim((string)($_GET['fecha'] ?? ''));
        $turnoLiq = trim((string)($_GET['turno'] ?? 'TODOS'));
        if ($fechaLiq !== '' && !AuthController::fechaValida($fechaLiq)) {
            $fechaLiq = '';
        }

        $liquidacion = $this->modelo->obtenerLiquidacionCaja([
            'responsable' => $respFiltro,
            'fecha' => $fechaLiq,
            'turno' => $turnoLiq,
        ]);
        $responsablesCaja = $this->modelo->obtenerResponsablesCaja();

        $fechaDesde = trim((string)($_GET['fecha_desde'] ?? ''));
        $fechaHasta = trim((string)($_GET['fecha_hasta'] ?? ''));
        $estadoCom = trim((string)($_GET['estado'] ?? 'TODOS'));
        $clienteIdCom = trim((string)($_GET['cliente_id'] ?? 'TODOS'));
        $usuarioIdCom = trim((string)($_GET['usuario_id'] ?? 'TODOS'));
        if ($fechaDesde !== '' && !AuthController::fechaValida($fechaDesde)) $fechaDesde = '';
        if ($fechaHasta !== '' && !AuthController::fechaValida($fechaHasta)) $fechaHasta = '';

        $analitica = $this->modelo->obtenerAnaliticaComercial([
            'fecha_desde' => $fechaDesde,
            'fecha_hasta' => $fechaHasta,
            'estado' => $estadoCom,
            'cliente_id' => $clienteIdCom,
            'usuario_id' => $usuarioIdCom,
        ]);

        $clientes = (new Cliente())->listar();
        $usuarios = (new Usuario())->listar();

        $audModelo = new Auditoria();
        $auditorias = $audModelo->listar([
            'modulo' => trim((string)($_GET['aud_modulo'] ?? 'TODOS')),
            'rol' => trim((string)($_GET['aud_rol'] ?? 'TODOS')),
            'busqueda' => trim((string)($_GET['aud_q'] ?? '')),
        ]);

        $conteos = (new Cotizacion())->contarPorEstado();
        $alertas48hCount = $conteos['urgentes_48h'];
        $moduloActivo = 'reportes';

        require __DIR__ . '/../views/layouts/header.php';
        require __DIR__ . '/../views/layouts/sidebar.php';
        require __DIR__ . '/../views/reportes/index.php';
        require __DIR__ . '/../views/layouts/footer.php';
    }

    public function exportarCsv(): void
    {
        AuthController::requerirAutenticacion();
        $respFiltro = trim((string)($_GET['responsable'] ?? 'TODOS'));
        $fechaLiq = trim((string)($_GET['fecha'] ?? ''));
        $turnoLiq = trim((string)($_GET['turno'] ?? 'TODOS'));
        if ($fechaLiq !== '' && !AuthController::fechaValida($fechaLiq)) {
            $fechaLiq = '';
        }

        $liquidacion = $this->modelo->obtenerLiquidacionCaja([
            'responsable' => $respFiltro,
            'fecha' => $fechaLiq,
            'turno' => $turnoLiq,
        ]);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="Liquidacion_Caja_JK_' . date('Y-m-d') . '.csv"');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Código', 'Fecha', 'Turno', 'Tipo', 'Origen', 'Categoría', 'Detalle', 'Responsable', 'Referencia', 'Método', 'Monto (S/)']);
        foreach ($liquidacion['entradas'] as $row) {
            $monto = ($row['tipo'] === 'EGRESO') ? -(float)$row['monto'] : (float)$row['monto'];
            fputcsv($out, [
                $row['codigo'],
                $row['fecha_ymd'],
                $row['turno'],
                $row['tipo'],
                $row['origen'],
                $row['categoria'],
                $row['detalle'],
                $row['responsable'],
                $row['referencia'],
                $row['metodo_pago'],
                number_format($monto, 2, '.', ''),
            ]);
        }
        fclose($out);
        exit;
    }
}
