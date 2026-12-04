<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Pago.php';
require_once __DIR__ . '/../models/Cotizacion.php';
require_once __DIR__ . '/../models/Configuracion.php';
require_once __DIR__ . '/../models/Usuario.php';
require_once __DIR__ . '/../models/Auditoria.php';

class PagoController
{
    private Pago $modelo;

    public function __construct()
    {
        $this->modelo = new Pago();
    }

    public function index(): void
    {
        $usuarioActual = AuthController::requerirAutenticacion();
        $tab = trim((string)($_GET['tab'] ?? 'cobranzas'));
        if (!in_array($tab, ['cobranzas', 'caja_chica', 'facturacion', 'ordenes_servicio'], true)) {
            $tab = 'cobranzas';
        }

        $cotModelo = new Cotizacion();
        $cotizaciones = $cotModelo->listar(['orden' => 'reciente']);
        $conteos = $cotModelo->contarPorEstado();
        $alertas48hCount = $conteos['urgentes_48h'];

        $cotizacionActiva = null;
        if (!empty($_GET['cotizacion_id']) && ctype_digit((string)$_GET['cotizacion_id'])) {
            $cotizacionActiva = $cotModelo->obtenerPorId((int)$_GET['cotizacion_id']);
        } elseif (!empty($cotizaciones)) {
            $cotizacionActiva = $cotModelo->obtenerPorId((int)$cotizaciones[0]['id']);
        }

        $rolCanon = Usuario::canonizarRol($usuarioActual['role']);
        $esAdminOGerencia = in_array($rolCanon, ['ADMINISTRADOR', 'GERENCIA GENERAL'], true);

        $filtroUsuarioCaja = $esAdminOGerencia ? trim((string)($_GET['caja_usuario'] ?? 'TODOS')) : (string)$usuarioActual['id'];
        $filtroTipoCaja = trim((string)($_GET['caja_tipo'] ?? 'TODOS'));
        $filtroFechaCaja = trim((string)($_GET['caja_fecha'] ?? ''));
        if ($filtroFechaCaja !== '' && !AuthController::fechaValida($filtroFechaCaja)) {
            $filtroFechaCaja = '';
        }

        $movimientosCaja = $this->modelo->listarCajaChica([
            'usuario_id' => $filtroUsuarioCaja,
            'tipo' => $filtroTipoCaja,
            'fecha' => $filtroFechaCaja,
        ]);

        $totalIngresosCaja = 0.0;
        $totalEgresosCaja = 0.0;
        foreach ($movimientosCaja as $m) {
            if ($m['type'] === 'INGRESO') $totalIngresosCaja += (float)$m['amount'];
            else $totalEgresosCaja += (float)$m['amount'];
        }

        $filtroTipoDoc = trim((string)($_GET['doc_tipo'] ?? 'TODOS'));
        $filtroEstadoDoc = trim((string)($_GET['doc_estado'] ?? 'TODOS'));
        $comprobantes = $this->modelo->listarComprobantes([
            'tipo' => $filtroTipoDoc,
            'estado' => $filtroEstadoDoc,
        ]);

        $ordenesServicio = $this->modelo->listarOrdenesServicio();

        $usrModelo = new Usuario();
        $usuarios = $usrModelo->listar();

        $confModelo = new Configuracion();
        $config = $confModelo->obtener();

        $moduloActivo = 'pagos';
        require __DIR__ . '/../views/layouts/header.php';
        require __DIR__ . '/../views/layouts/sidebar.php';
        require __DIR__ . '/../views/pagos/index.php';
        require __DIR__ . '/../views/layouts/footer.php';
    }

    public function registrarPago(): void
    {
        $usuarioActual = AuthController::requerirAutenticacion();
        if (!Usuario::tienePermiso($usuarioActual['role'], 'CAN_MANAGE_PAYMENTS')) {
            AuthController::setFlash('error', 'Acción No Permitida', 'Su rol no tiene autorización para registrar pagos.');
            header("Location: index.php?modulo=pagos&tab=cobranzas");
            exit;
        }
        AuthController::verificarCsrf();

        $cotIdRaw = trim((string)($_POST['cotizacion_id'] ?? ''));
        $amount = (float)($_POST['amount'] ?? 0);
        $method = trim((string)($_POST['payment_method'] ?? 'Transferencia BCP'));
        $ref = trim((string)($_POST['reference_number'] ?? ''));
        $notes = trim((string)($_POST['notes'] ?? ''));

        if (!ctype_digit($cotIdRaw) || $amount <= 0 || $ref === '') {
            AuthController::setFlash('warning', 'Datos Inválidos', 'Verifique el monto y número de operación.');
            header("Location: index.php?modulo=pagos&tab=cobranzas&cotizacion_id=" . $cotIdRaw);
            exit;
        }

        $voucherInfo = $this->procesarVoucher();
        try {
            $res = $this->modelo->registrarPago([
                'cotizacion_id' => (int)$cotIdRaw,
                'usuario_id' => $usuarioActual['id'],
                'amount' => $amount,
                'payment_method' => $method,
                'reference_number' => $ref,
                'registered_by' => $usuarioActual['name'] . ' (' . $usuarioActual['role'] . ')',
                'notes' => $notes,
                'voucher_url' => $voucherInfo['url'],
                'voucher_file_name' => $voucherInfo['name'],
                'voucher_file_type' => $voucherInfo['type'],
                'voucher_file_size' => $voucherInfo['size'],
            ]);

            $auditoria = new Auditoria();
            $auditoria->registrar([
                'usuario_id' => $usuarioActual['id'],
                'module' => 'Pagos',
                'category' => $method,
                'status' => $res['liquidado'] ? 'Venta Concluida' : 'Abono Parcial',
                'entity_id' => $res['codigo'],
                'user_code' => $usuarioActual['codigo'],
                'user_name' => $usuarioActual['name'],
                'user_role' => $usuarioActual['role'],
                'action' => "Registro de Pago ({$res['codigo']})",
                'detail' => "Monto: S/ " . number_format($amount, 2) . " | Ref: {$ref} | Saldo restante: S/ " . number_format($res['nuevo_saldo'], 2),
            ]);

            AuthController::setFlash(
                'success',
                $res['liquidado'] ? '¡Venta Concluida y Liquidada al 100%!' : 'Pago Registrado y Bloqueado',
                $res['liquidado']
                    ? "La cotización {$res['codigo']} fue liquidada al 100% y quedó bloqueada."
                    : "Se registró el abono de S/ " . number_format($amount, 2) . " con operación {$ref}."
            );
        } catch (Throwable $e) {
            AuthController::setFlash('error', 'Error de Cobranza', $e->getMessage());
        }

        header("Location: index.php?modulo=pagos&tab=cobranzas&cotizacion_id=" . $cotIdRaw);
        exit;
    }

    public function cerrarVenta(): void
    {
        $usuarioActual = AuthController::requerirAutenticacion();
        if (!Usuario::tienePermiso($usuarioActual['role'], 'CAN_MANAGE_PAYMENTS')) {
            header("Location: index.php?modulo=pagos&tab=cobranzas");
            exit;
        }
        AuthController::verificarCsrf();

        $cotIdRaw = trim((string)($_POST['cotizacion_id'] ?? ''));
        if (ctype_digit($cotIdRaw)) {
            $codigo = $this->modelo->cerrarVenta((int)$cotIdRaw, $usuarioActual['name']);
            $auditoria = new Auditoria();
            $auditoria->registrar([
                'usuario_id' => $usuarioActual['id'],
                'module' => 'Pagos',
                'category' => 'Cierre de Venta',
                'status' => 'Venta Concluida',
                'entity_id' => $codigo,
                'user_code' => $usuarioActual['codigo'],
                'user_name' => $usuarioActual['name'],
                'user_role' => $usuarioActual['role'],
                'action' => "Cierre Formal de Venta ({$codigo})",
                'detail' => "Operación {$codigo} marcada como Venta Concluida y bloqueada.",
            ]);
            AuthController::setFlash('success', 'Venta Concluida', "La operación {$codigo} ha sido cerrada definitivamente.");
        }
        header("Location: index.php?modulo=pagos&tab=cobranzas&cotizacion_id=" . $cotIdRaw);
        exit;
    }

    public function registrarCaja(): void
    {
        $usuarioActual = AuthController::requerirAutenticacion();
        if (!Usuario::tienePermiso($usuarioActual['role'], 'manage_cash')) {
            AuthController::setFlash('error', 'Acceso Denegado', 'No tiene permiso para registrar movimientos de caja.');
            header("Location: index.php?modulo=pagos&tab=caja_chica");
            exit;
        }
        AuthController::verificarCsrf();

        $type = trim((string)($_POST['type'] ?? 'INGRESO'));
        $category = trim((string)($_POST['category'] ?? 'Otros'));
        $amount = (float)($_POST['amount'] ?? 0);
        $description = trim((string)($_POST['description'] ?? ''));
        $voucherRef = trim((string)($_POST['voucher_ref'] ?? ''));
        $shift = trim((string)($_POST['shift'] ?? 'Mañana'));
        $paymentMethod = trim((string)($_POST['payment_method'] ?? 'Efectivo'));

        if (!in_array($type, ['INGRESO', 'EGRESO'], true) || $amount <= 0 || $description === '') {
            AuthController::setFlash('warning', 'Datos Incompletos', 'Ingrese el monto válido y descripción del movimiento.');
            header("Location: index.php?modulo=pagos&tab=caja_chica");
            exit;
        }

        $codigo = $this->modelo->registrarCajaChica([
            'usuario_id' => $usuarioActual['id'],
            'type' => $type,
            'category' => $category,
            'amount' => $amount,
            'description' => $description,
            'registered_by' => $usuarioActual['name'] . ' (' . $usuarioActual['role'] . ')',
            'voucher_ref' => $voucherRef,
            'shift' => in_array($shift, ['Mañana', 'Tarde'], true) ? $shift : 'Mañana',
            'payment_method' => $paymentMethod,
        ]);

        $auditoria = new Auditoria();
        $auditoria->registrar([
            'usuario_id' => $usuarioActual['id'],
            'module' => 'Caja Chica',
            'category' => $category,
            'status' => $type,
            'entity_id' => $codigo,
            'user_code' => $usuarioActual['codigo'],
            'user_name' => $usuarioActual['name'],
            'user_role' => $usuarioActual['role'],
            'action' => "Registro de {$type} en Caja Chica ({$codigo})",
            'detail' => "Monto: S/ " . number_format($amount, 2) . " | Turno: {$shift} | Concepto: {$description}",
        ]);

        AuthController::setFlash('success', 'Movimiento Registrado', "{$codigo} guardado en Caja Chica.");
        header("Location: index.php?modulo=pagos&tab=caja_chica");
        exit;
    }

    public function generarComprobante(): void
    {
        $usuarioActual = AuthController::requerirAutenticacion();
        if (!Usuario::tienePermiso($usuarioActual['role'], 'manage_billing')) {
            AuthController::setFlash('error', 'Acceso Denegado', 'Solo Caja o Administración pueden emitir comprobantes.');
            header("Location: index.php?modulo=pagos&tab=facturacion");
            exit;
        }
        AuthController::verificarCsrf();

        $cotIdRaw = trim((string)($_POST['cotizacion_id'] ?? ''));
        if (!ctype_digit($cotIdRaw)) {
            header("Location: index.php?modulo=pagos&tab=facturacion");
            exit;
        }

        $confModelo = new Configuracion();
        $config = $confModelo->obtener();

        try {
            $res = $this->modelo->generarComprobanteSunat([
                'cotizacion_id' => (int)$cotIdRaw,
                'usuario_id' => $usuarioActual['id'],
                'document_type' => trim((string)($_POST['document_type'] ?? 'FACTURA')),
                'client_document' => trim((string)($_POST['client_document'] ?? '')),
                'client_name' => trim((string)($_POST['client_name'] ?? '')),
                'client_address' => trim((string)($_POST['client_address'] ?? '')),
                'observations' => trim((string)($_POST['observations'] ?? '')),
                'registered_by' => $usuarioActual['name'] . ' (' . $usuarioActual['role'] . ')',
                'transfer_reason' => trim((string)($_POST['transfer_reason'] ?? '')),
                'transport_mode' => trim((string)($_POST['transport_mode'] ?? '')),
                'gross_weight' => trim((string)($_POST['gross_weight'] ?? '')),
                'origin_address' => trim((string)($_POST['origin_address'] ?? '')),
                'origin_ubigeo' => trim((string)($_POST['origin_ubigeo'] ?? '')),
                'destination_ubigeo' => trim((string)($_POST['destination_ubigeo'] ?? '')),
                'driver_doc' => trim((string)($_POST['driver_doc'] ?? '')),
                'vehicle_plate' => trim((string)($_POST['vehicle_plate'] ?? '')),
            ], $config);

            $auditoria = new Auditoria();
            $auditoria->registrar([
                'usuario_id' => $usuarioActual['id'],
                'module' => 'Facturación',
                'category' => trim((string)($_POST['document_type'] ?? 'FACTURA')),
                'status' => 'Pendiente de envío',
                'entity_id' => $res['document_number'],
                'user_code' => $usuarioActual['codigo'],
                'user_name' => $usuarioActual['name'],
                'user_role' => $usuarioActual['role'],
                'action' => "Generación de XML SUNAT ({$res['document_number']})",
                'detail' => "Comprobante {$res['document_number']} generado con formato UBL 2.1.",
            ]);

            AuthController::setFlash('success', 'Comprobante Generado', "Se generó el documento {$res['document_number']} listo para envío SUNAT.");
        } catch (Throwable $e) {
            AuthController::setFlash('error', 'Validación SUNAT', $e->getMessage());
        }

        header("Location: index.php?modulo=pagos&tab=facturacion");
        exit;
    }

    public function enviarSunat(): void
    {
        $usuarioActual = AuthController::requerirAutenticacion();
        if (!Usuario::tienePermiso($usuarioActual['role'], 'manage_billing')) {
            header("Location: index.php?modulo=pagos&tab=facturacion");
            exit;
        }
        AuthController::verificarCsrf();

        $idRaw = trim((string)($_POST['comprobante_id'] ?? ''));
        if (ctype_digit($idRaw)) {
            try {
                $res = $this->modelo->enviarComprobanteSunat((int)$idRaw);
                $auditoria = new Auditoria();
                $auditoria->registrar([
                    'usuario_id' => $usuarioActual['id'],
                    'module' => 'Facturación',
                    'category' => 'SUNAT SEE',
                    'status' => 'Aceptado',
                    'entity_id' => $res['document_number'],
                    'user_code' => $usuarioActual['codigo'],
                    'user_name' => $usuarioActual['name'],
                    'user_role' => $usuarioActual['role'],
                    'action' => "Envío SUNAT ({$res['document_number']})",
                    'detail' => $res['message'],
                ]);
                AuthController::setFlash('success', 'Comprobante Aceptado', $res['message']);
            } catch (Throwable $e) {
                AuthController::setFlash('error', 'Error SUNAT', $e->getMessage());
            }
        }
        header("Location: index.php?modulo=pagos&tab=facturacion");
        exit;
    }

    public function anularComprobante(): void
    {
        $usuarioActual = AuthController::requerirAutenticacion();
        if (!Usuario::tienePermiso($usuarioActual['role'], 'manage_billing')) {
            header("Location: index.php?modulo=pagos&tab=facturacion");
            exit;
        }
        AuthController::verificarCsrf();

        $idRaw = trim((string)($_POST['comprobante_id'] ?? ''));
        if (ctype_digit($idRaw)) {
            $docNum = $this->modelo->anularComprobante((int)$idRaw);
            AuthController::setFlash('warning', 'Comprobante Anulado', "El documento {$docNum} fue marcado como ANULADO.");
        }
        header("Location: index.php?modulo=pagos&tab=facturacion");
        exit;
    }

    public function descargarXml(): void
    {
        AuthController::requerirAutenticacion();
        $idRaw = trim((string)($_GET['id'] ?? ''));
        if (!ctype_digit($idRaw)) {
            header("Location: index.php?modulo=pagos&tab=facturacion");
            exit;
        }
        $comp = $this->modelo->obtenerComprobantePorId((int)$idRaw);
        if (!$comp) {
            header("Location: index.php?modulo=pagos&tab=facturacion");
            exit;
        }
        $xml = $comp['xml_content'];
        if (empty($xml)) {
            $conf = (new Configuracion())->obtener();
            $items = json_decode((string)$comp['items'], true) ?: [];
            $xml = $this->modelo->construirXmlUbl21([
                'document_type' => $comp['document_type'],
                'type_code' => $comp['type_code'] ?: '01',
                'document_number' => $comp['document_number'],
                'emitter_ruc' => $comp['emitter_ruc'] ?: $conf['ruc'],
                'emitter_name' => $conf['business_name'],
                'client_document_type' => $comp['client_document_type'] ?: '6',
                'client_document' => $comp['client_document'],
                'client_name' => $comp['client_name'],
                'subtotal' => $comp['subtotal'],
                'igv' => $comp['igv'],
                'total_amount' => $comp['total_amount'],
                'items' => $items,
            ]);
        }
        $filename = preg_replace('/[^A-Za-z0-9_\-.]/', '_', $comp['xml_filename'] ?: ($comp['document_number'] . '.xml'));
        header('Content-Type: application/xml; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        echo $xml;
        exit;
    }

    public function crearOrdenServicio(): void
    {
        $usuarioActual = AuthController::requerirAutenticacion();
        if (!Usuario::tienePermiso($usuarioActual['role'], 'manage_service_orders')) {
            AuthController::setFlash('error', 'Acceso Denegado', 'No tiene permiso para emitir órdenes de servicio.');
            header("Location: index.php?modulo=pagos&tab=ordenes_servicio");
            exit;
        }
        AuthController::verificarCsrf();

        $cotIdRaw = trim((string)($_POST['cotizacion_id'] ?? ''));
        $tech = trim((string)($_POST['technician_name'] ?? ''));
        $sched = trim((string)($_POST['scheduled_date'] ?? date('Y-m-d')));

        if (!ctype_digit($cotIdRaw) || $tech === '' || !AuthController::fechaValida($sched)) {
            AuthController::setFlash('warning', 'Datos Inválidos', 'Seleccione la cotización, técnico y fecha programada.');
            header("Location: index.php?modulo=pagos&tab=ordenes_servicio");
            exit;
        }

        $codigo = $this->modelo->crearOrdenServicio([
            'cotizacion_id' => (int)$cotIdRaw,
            'usuario_id' => $usuarioActual['id'],
            'technician_name' => $tech,
            'scheduled_date' => $sched,
        ]);

        AuthController::setFlash('success', 'Orden de Servicio Emitida', "Se generó la orden {$codigo} asignada a {$tech}.");
        header("Location: index.php?modulo=pagos&tab=ordenes_servicio");
        exit;
    }

    public function completarOrdenServicio(): void
    {
        $usuarioActual = AuthController::requerirAutenticacion();
        if (!Usuario::tienePermiso($usuarioActual['role'], 'manage_service_orders')) {
            header("Location: index.php?modulo=pagos&tab=ordenes_servicio");
            exit;
        }
        AuthController::verificarCsrf();

        $osIdRaw = trim((string)($_POST['orden_id'] ?? ''));
        $reporte = trim((string)($_POST['technical_report'] ?? ''));
        if (ctype_digit($osIdRaw) && $reporte !== '') {
            $codigo = $this->modelo->completarOrdenServicio((int)$osIdRaw, $reporte);
            AuthController::setFlash('success', 'Orden Completada', "El informe técnico de {$codigo} ha sido guardado.");
        }
        header("Location: index.php?modulo=pagos&tab=ordenes_servicio");
        exit;
    }

    private function procesarVoucher(): array
    {
        if (empty($_FILES['voucher']['tmp_name']) || $_FILES['voucher']['error'] !== UPLOAD_ERR_OK) {
            return ['url' => null, 'name' => null, 'type' => null, 'size' => null];
        }
        $file = $_FILES['voucher'];
        if ($file['size'] > 10 * 1024 * 1024) {
            return ['url' => null, 'name' => null, 'type' => null, 'size' => null];
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        $mapa = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'];
        if (!isset($mapa[$mime])) {
            return ['url' => null, 'name' => null, 'type' => null, 'size' => null];
        }
        $dir = __DIR__ . '/../public/uploads/vouchers/';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $nombreSeguro = 'voucher_' . bin2hex(random_bytes(8)) . '.' . $mapa[$mime];
        if (move_uploaded_file($file['tmp_name'], $dir . $nombreSeguro)) {
            $sizeTxt = $file['size'] > 1048576
                ? number_format($file['size'] / 1048576, 2) . ' MB'
                : round($file['size'] / 1024) . ' KB';
            return [
                'url' => 'uploads/vouchers/' . $nombreSeguro,
                'name' => basename((string)$file['name']),
                'type' => $mime,
                'size' => $sizeTxt,
            ];
        }
        return ['url' => null, 'name' => null, 'type' => null, 'size' => null];
    }
}
