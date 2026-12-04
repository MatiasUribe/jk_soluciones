<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Cotizacion.php';
require_once __DIR__ . '/../models/Cliente.php';
require_once __DIR__ . '/../models/Producto.php';
require_once __DIR__ . '/../models/Seguimiento.php';
require_once __DIR__ . '/../models/Configuracion.php';
require_once __DIR__ . '/../models/Auditoria.php';

class CotizacionController
{
    private Cotizacion $modelo;

    public function __construct()
    {
        $this->modelo = new Cotizacion();
    }

    public function index(): void
    {
        $usuarioActual = AuthController::requerirAutenticacion();
        $busqueda = trim((string)($_GET['q'] ?? ''));
        $estado = trim((string)($_GET['estado'] ?? 'TODOS'));
        $orden = trim((string)($_GET['orden'] ?? 'reciente'));
        $fechaDesde = trim((string)($_GET['fecha_desde'] ?? ''));
        $fechaHasta = trim((string)($_GET['fecha_hasta'] ?? ''));
        $soloUrgentes = !empty($_GET['urgentes']);

        if ($fechaDesde !== '' && !AuthController::fechaValida($fechaDesde)) {
            $fechaDesde = '';
        }
        if ($fechaHasta !== '' && !AuthController::fechaValida($fechaHasta)) {
            $fechaHasta = '';
        }

        $cotizaciones = $this->modelo->listar([
            'busqueda' => $busqueda,
            'estado' => $estado,
            'orden' => $orden,
            'fecha_desde' => $fechaDesde,
            'fecha_hasta' => $fechaHasta,
            'solo_urgentes' => $soloUrgentes,
        ]);

        $conteos = $this->modelo->contarPorEstado();
        $alertas48hCount = $conteos['urgentes_48h'];

        $cliModelo = new Cliente();
        $clientes = $cliModelo->listar();

        $prodModelo = new Producto();
        $productos = $prodModelo->listar(['solo_activos' => true]);

        $segModelo = new Seguimiento();
        $agenda = $segModelo->obtenerActividadesAgenda();

        $confModelo = new Configuracion();
        $config = $confModelo->obtener();

        $cotizacionDetalle = null;
        if (!empty($_GET['ver_id']) && ctype_digit((string)$_GET['ver_id'])) {
            $cotizacionDetalle = $this->modelo->obtenerPorId((int)$_GET['ver_id']);
        }

        $preselectClienteId = (!empty($_GET['cliente_id']) && ctype_digit((string)$_GET['cliente_id'])) ? (int)$_GET['cliente_id'] : 0;
        $modoCrear = !empty($_GET['crear']) || $preselectClienteId > 0;
        $moduloActivo = 'cotizaciones';

        require __DIR__ . '/../views/layouts/header.php';
        require __DIR__ . '/../views/layouts/sidebar.php';
        require __DIR__ . '/../views/cotizaciones/index.php';
        require __DIR__ . '/../views/layouts/footer.php';
    }

    public function guardar(): void
    {
        $usuarioActual = AuthController::requerirAutenticacion();
        if (!Usuario::tienePermiso($usuarioActual['role'], 'manage_quotations')) {
            AuthController::setFlash('error', 'Acceso Denegado', 'No tiene permiso para crear cotizaciones.');
            header("Location: index.php?modulo=cotizaciones");
            exit;
        }
        AuthController::verificarCsrf();

        $clienteIdRaw = trim((string)($_POST['cliente_id'] ?? ''));
        if (!ctype_digit($clienteIdRaw)) {
            AuthController::setFlash('error', 'Cliente Requerido', 'Seleccione un cliente válido.');
            header("Location: index.php?modulo=cotizaciones&crear=1");
            exit;
        }

        $cliModelo = new Cliente();
        $cliente = $cliModelo->obtenerPorId((int)$clienteIdRaw);
        if (!$cliente) {
            AuthController::setFlash('error', 'Cliente No Encontrado', 'El cliente seleccionado no existe.');
            header("Location: index.php?modulo=cotizaciones&crear=1");
            exit;
        }

        $prodNombres = $_POST['item_nombre'] ?? [];
        $prodCantidades = $_POST['item_cantidad'] ?? [];
        $prodPrecios = $_POST['item_precio'] ?? [];
        $prodCategorias = $_POST['item_categoria'] ?? [];
        $prodIds = $_POST['item_producto_id'] ?? [];
        $prodUnidades = $_POST['item_unidad'] ?? [];

        $items = [];
        for ($i = 0; $i < count($prodNombres); $i++) {
            $nombreItem = trim((string)($prodNombres[$i] ?? ''));
            $cant = (float)($prodCantidades[$i] ?? 0);
            $precio = (float)($prodPrecios[$i] ?? 0);
            if ($nombreItem !== '' && $cant > 0) {
                $items[] = [
                    'producto_id' => ctype_digit((string)($prodIds[$i] ?? '')) ? (int)$prodIds[$i] : null,
                    'product_name' => $nombreItem,
                    'category' => trim((string)($prodCategorias[$i] ?? 'CCTV')),
                    'unit' => trim((string)($prodUnidades[$i] ?? 'Unidad')),
                    'quantity' => $cant,
                    'unit_price' => max(0.0, $precio),
                ];
            }
        }

        if (empty($items)) {
            AuthController::setFlash('error', 'Ítems Vacíos', 'Agregue al menos un producto o servicio a la cotización.');
            header("Location: index.php?modulo=cotizaciones&crear=1");
            exit;
        }

        $confModelo = new Configuracion();
        $config = $confModelo->obtener();

        $serviceAddress = trim((string)($_POST['service_address'] ?? '')) ?: $cliente['address'];
        $serviceDistrict = trim((string)($_POST['service_district'] ?? '')) ?: ($cliente['district'] ?? 'Lima');
        $lat = trim((string)($_POST['service_latitude'] ?? (string)$cliente['latitude']));
        $lng = trim((string)($_POST['service_longitude'] ?? (string)$cliente['longitude']));
        $coords = trim((string)($_POST['service_coordinates'] ?? (string)$cliente['coordinates']));

        $nextFollowUp = trim((string)($_POST['next_follow_up_at'] ?? ''));
        if ($nextFollowUp !== '') {
            $nextFollowUp = str_replace('T', ' ', $nextFollowUp);
            if (strlen($nextFollowUp) === 16) {
                $nextFollowUp .= ':00';
            }
        }

        $cotId = $this->modelo->crear([
            'cliente_id' => (int)$cliente['id'],
            'usuario_id' => $usuarioActual['id'],
            'client_name' => $cliente['name'],
            'client_phone' => $cliente['phone'],
            'client_address' => $cliente['address'],
            'client_document' => $cliente['document_number'],
            'client_type' => $cliente['client_type'],
            'service_address' => $serviceAddress,
            'service_district' => $serviceDistrict,
            'service_latitude' => is_numeric($lat) ? (float)$lat : null,
            'service_longitude' => is_numeric($lng) ? (float)$lng : null,
            'service_coordinates' => $coords,
            'description' => trim((string)($_POST['description'] ?? 'Propuesta técnica de seguridad electrónica')),
            'incluir_igv' => !empty($_POST['incluir_igv']),
            'tax_percentage' => (float)$config['tax_percentage'],
            'validity_days' => (int)($_POST['validity_days'] ?? $config['proforma_validity_days']),
            'delivery_time' => trim((string)($_POST['delivery_time'] ?? '')),
            'warranty_months' => (int)($_POST['warranty_months'] ?? 12),
            'payment_terms' => trim((string)($_POST['payment_terms'] ?? '')),
            'next_follow_up_at' => $nextFollowUp,
            'notes' => trim((string)($_POST['notes'] ?? '')),
            'assigned_salesperson' => $usuarioActual['name'] . ' (' . $usuarioActual['codigo'] . ')',
        ], $items);

        $auditoria = new Auditoria();
        $auditoria->registrar([
            'usuario_id' => $usuarioActual['id'],
            'module' => 'Cotizaciones',
            'category' => $items[0]['category'] ?? 'General',
            'status' => 'Por contactar',
            'entity_id' => 'COT-' . str_pad((string)$cotId, 3, '0', STR_PAD_LEFT),
            'user_code' => $usuarioActual['codigo'],
            'user_name' => $usuarioActual['name'],
            'user_role' => $usuarioActual['role'],
            'action' => 'Nueva Cotización Registrada',
            'detail' => "Cliente: {$cliente['name']} | Ítems: " . count($items),
        ]);

        AuthController::setFlash('success', 'Cotización Creada', 'La nueva proforma comercial fue registrada exitosamente.');
        header("Location: index.php?modulo=cotizaciones&ver_id=" . $cotId);
        exit;
    }

    public function cambiarEstado(): void
    {
        $usuarioActual = AuthController::requerirAutenticacion();
        if (!Usuario::tienePermiso($usuarioActual['role'], 'manage_quotations') && !Usuario::tienePermiso($usuarioActual['role'], 'manage_followup')) {
            AuthController::setFlash('error', 'Acceso Denegado', 'No tiene permiso para cambiar estados.');
            header("Location: index.php?modulo=cotizaciones");
            exit;
        }
        AuthController::verificarCsrf();

        $idRaw = trim((string)($_POST['cotizacion_id'] ?? ''));
        $nuevoEstado = trim((string)($_POST['nuevo_estado'] ?? ''));
        $motivo = trim((string)($_POST['motivo'] ?? ''));
        $retorno = trim((string)($_POST['retorno'] ?? 'cotizaciones'));

        if (!ctype_digit($idRaw) || $nuevoEstado === '') {
            header("Location: index.php?modulo=" . ($retorno === 'seguimiento' ? 'seguimiento' : 'cotizaciones'));
            exit;
        }

        if ($nuevoEstado === 'Excepción' && !Usuario::tienePermiso($usuarioActual['role'], 'approve_exception')) {
            AuthController::setFlash('error', 'Requiere Gerencia', 'Solo Gerencia General o Administración puede aprobar una Excepción.');
            header("Location: index.php?modulo=" . ($retorno === 'seguimiento' ? 'seguimiento&id=' . $idRaw : 'cotizaciones'));
            exit;
        }

        try {
            $res = $this->modelo->actualizarEstado(
                (int)$idRaw,
                $nuevoEstado,
                $usuarioActual['name'] . ' (' . $usuarioActual['role'] . ')',
                $motivo,
                (int)$usuarioActual['id']
            );

            $auditoria = new Auditoria();
            $auditoria->registrar([
                'usuario_id' => $usuarioActual['id'],
                'module' => 'Cotizaciones',
                'category' => 'Flujo Comercial',
                'status' => $res['nuevo'],
                'previous_status' => $res['anterior'],
                'entity_id' => $res['codigo'],
                'user_code' => $usuarioActual['codigo'],
                'user_name' => $usuarioActual['name'],
                'user_role' => $usuarioActual['role'],
                'action' => "Cambio de Estado ({$res['codigo']})",
                'detail' => "De \"{$res['anterior']}\" a \"{$res['nuevo']}\". Motivo: " . ($motivo ?: 'Gestión comercial'),
            ]);

            AuthController::setFlash('success', 'Estado Actualizado', "{$res['codigo']} pasó a {$res['nuevo']}.");
        } catch (Throwable $e) {
            AuthController::setFlash('error', 'Error al Actualizar', $e->getMessage());
        }

        header("Location: index.php?modulo=" . ($retorno === 'seguimiento' ? 'seguimiento&id=' . $idRaw : 'cotizaciones'));
        exit;
    }

    public function imprimir(): void
    {
        $usuarioActual = AuthController::requerirAutenticacion();
        $idRaw = trim((string)($_GET['id'] ?? ''));
        if (!ctype_digit($idRaw)) {
            header("Location: index.php?modulo=cotizaciones");
            exit;
        }
        $cotizacion = $this->modelo->obtenerPorId((int)$idRaw);
        if (!$cotizacion) {
            AuthController::setFlash('error', 'No Encontrada', 'La cotización solicitada no existe.');
            header("Location: index.php?modulo=cotizaciones");
            exit;
        }
        $confModelo = new Configuracion();
        $config = $confModelo->obtener();

        require __DIR__ . '/../views/cotizaciones/imprimir.php';
    }
}
