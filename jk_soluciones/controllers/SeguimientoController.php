<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Seguimiento.php';
require_once __DIR__ . '/../models/Cotizacion.php';
require_once __DIR__ . '/../models/Auditoria.php';

class SeguimientoController
{
    private Seguimiento $modelo;

    public function __construct()
    {
        $this->modelo = new Seguimiento();
    }

    public function index(): void
    {
        $usuarioActual = AuthController::requerirAutenticacion();
        $cotModelo = new Cotizacion();

        $busqueda = trim((string)($_GET['q'] ?? ''));
        $estado = trim((string)($_GET['estado'] ?? 'TODOS'));
        $soloUrgentes = !empty($_GET['urgentes']);

        $cotizaciones = $cotModelo->listar([
            'busqueda' => $busqueda,
            'estado' => $estado,
            'solo_urgentes' => $soloUrgentes,
            'orden' => 'prioridad_48h',
        ]);
        $conteos = $cotModelo->contarPorEstado();
        $alertas48hCount = $conteos['urgentes_48h'];

        $cotizacionActiva = null;
        if (!empty($_GET['id']) && ctype_digit((string)$_GET['id'])) {
            $cotizacionActiva = $cotModelo->obtenerPorId((int)$_GET['id']);
        } elseif (!empty($cotizaciones)) {
            $cotizacionActiva = $cotModelo->obtenerPorId((int)$cotizaciones[0]['id']);
        }

        $moduloActivo = 'seguimiento';
        require __DIR__ . '/../views/layouts/header.php';
        require __DIR__ . '/../views/layouts/sidebar.php';
        require __DIR__ . '/../views/seguimiento/index.php';
        require __DIR__ . '/../views/layouts/footer.php';
    }

    public function registrar(): void
    {
        $usuarioActual = AuthController::requerirAutenticacion();
        if (!Usuario::tienePermiso($usuarioActual['role'], 'manage_followup')) {
            AuthController::setFlash('error', 'Acceso Denegado', 'No tiene permiso para registrar seguimientos.');
            header("Location: index.php?modulo=seguimiento");
            exit;
        }
        AuthController::verificarCsrf();

        $cotIdRaw = trim((string)($_POST['cotizacion_id'] ?? ''));
        $type = trim((string)($_POST['type'] ?? 'Llamada'));
        $notes = trim((string)($_POST['notes'] ?? ''));
        $nextFollowUp = trim((string)($_POST['next_follow_up_date'] ?? ''));
        $retorno = trim((string)($_POST['retorno'] ?? 'seguimiento'));

        if (!ctype_digit($cotIdRaw) || $notes === '') {
            AuthController::setFlash('warning', 'Datos Incompletos', 'Ingrese el detalle de la interacción comercial.');
            header("Location: index.php?modulo=" . ($retorno === 'cotizaciones' ? 'cotizaciones' : 'seguimiento'));
            exit;
        }

        if ($nextFollowUp !== '') {
            $nextFollowUp = str_replace('T', ' ', $nextFollowUp);
            if (strlen($nextFollowUp) === 16) {
                $nextFollowUp .= ':00';
            }
        }

        $this->modelo->registrarInteraccion([
            'cotizacion_id' => (int)$cotIdRaw,
            'usuario_id' => $usuarioActual['id'],
            'user_name' => $usuarioActual['name'],
            'type' => $type,
            'notes' => $notes,
            'next_follow_up_date' => $nextFollowUp ?: null,
        ]);

        $auditoria = new Auditoria();
        $auditoria->registrar([
            'usuario_id' => $usuarioActual['id'],
            'module' => 'Seguimiento',
            'category' => $type,
            'status' => 'En seguimiento',
            'entity_id' => 'COT-' . str_pad($cotIdRaw, 3, '0', STR_PAD_LEFT),
            'user_code' => $usuarioActual['codigo'],
            'user_name' => $usuarioActual['name'],
            'user_role' => $usuarioActual['role'],
            'action' => "Interacción de Seguimiento ({$type})",
            'detail' => $notes,
        ]);

        AuthController::setFlash('success', 'Seguimiento Registrado', 'La actividad comercial fue registrada y el contador de 48h se reinició.');
        if ($retorno === 'cotizaciones') {
            header("Location: index.php?modulo=cotizaciones&ver_id=" . $cotIdRaw);
        } else {
            header("Location: index.php?modulo=seguimiento&id=" . $cotIdRaw);
        }
        exit;
    }

    public function simular48h(): void
    {
        $usuarioActual = AuthController::requerirAutenticacion();
        if (!Usuario::tienePermiso($usuarioActual['role'], 'manage_followup')) {
            header("Location: index.php?modulo=seguimiento");
            exit;
        }
        AuthController::verificarCsrf();

        $cotIdRaw = trim((string)($_POST['cotizacion_id'] ?? ''));
        if (ctype_digit($cotIdRaw)) {
            $cotModelo = new Cotizacion();
            $cotModelo->simular48Horas((int)$cotIdRaw);
            AuthController::setFlash('warning', 'Simulación >48h Activada', 'Se ha simulado el vencimiento de 48 horas sin contacto para pruebas de alerta.');
            header("Location: index.php?modulo=seguimiento&id=" . $cotIdRaw);
            exit;
        }
        header("Location: index.php?modulo=seguimiento");
        exit;
    }
}
