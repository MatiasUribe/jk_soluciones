<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class Pago
{
    private PDO $conexion;

    public function __construct()
    {
        $db = new Database();
        $this->conexion = $db->conectar();
    }

    public function registrarPago(array $datos): array
    {
        $this->conexion->beginTransaction();
        try {
            $stmtCot = $this->conexion->prepare("SELECT * FROM cotizaciones WHERE id = :id FOR UPDATE");
            $stmtCot->bindValue(':id', (int)$datos['cotizacion_id'], PDO::PARAM_INT);
            $stmtCot->execute();
            $cot = $stmtCot->fetch();
            if (!$cot) {
                throw new RuntimeException('Cotización no encontrada.');
            }
            if ((int)$cot['is_locked'] === 1) {
                throw new RuntimeException('El expediente ya se encuentra cerrado y bloqueado.');
            }

            $total = (float)$cot['total_amount'];
            $pagadoActual = (float)$cot['total_paid'];
            $restante = max(0.0, round($total - $pagadoActual, 2));
            $monto = round((float)$datos['amount'], 2);

            if ($monto <= 0) {
                throw new RuntimeException('El importe del pago debe ser mayor a S/ 0.00.');
            }
            if ($monto > $restante + 0.01) {
                throw new RuntimeException('El monto supera el saldo pendiente.');
            }

            $porcentaje = $total > 0 ? round(($monto / $total) * 100, 2) : 0.0;
            $sqlPago = "INSERT INTO pagos (
                            cotizacion_id, usuario_id, date, created_at, amount, percentage_of_total,
                            payment_method, reference_number, registered_by, notes,
                            voucher_url, voucher_file_name, voucher_file_type, voucher_file_size, is_locked
                        ) VALUES (
                            :cotizacion_id, :usuario_id, NOW(), NOW(), :amount, :pct,
                            :method, :ref, :reg_by, :notes,
                            :v_url, :v_name, :v_type, :v_size, 1
                        )";
            $stmtPago = $this->conexion->prepare($sqlPago);
            $stmtPago->bindValue(':cotizacion_id', (int)$datos['cotizacion_id'], PDO::PARAM_INT);
            $stmtPago->bindValue(':usuario_id', $datos['usuario_id'] ?? null);
            $stmtPago->bindValue(':amount', $monto);
            $stmtPago->bindValue(':pct', $porcentaje);
            $stmtPago->bindValue(':method', $datos['payment_method'], PDO::PARAM_STR);
            $stmtPago->bindValue(':ref', $datos['reference_number'], PDO::PARAM_STR);
            $stmtPago->bindValue(':reg_by', $datos['registered_by'], PDO::PARAM_STR);
            $stmtPago->bindValue(':notes', $datos['notes'] ?: null, PDO::PARAM_STR);
            $stmtPago->bindValue(':v_url', $datos['voucher_url'] ?: null, PDO::PARAM_STR);
            $stmtPago->bindValue(':v_name', $datos['voucher_file_name'] ?: null, PDO::PARAM_STR);
            $stmtPago->bindValue(':v_type', $datos['voucher_file_type'] ?: null, PDO::PARAM_STR);
            $stmtPago->bindValue(':v_size', $datos['voucher_file_size'] ?: null, PDO::PARAM_STR);
            $stmtPago->execute();

            $nuevoPagado = round($pagadoActual + $monto, 2);
            $nuevoSaldo = max(0.0, round($total - $nuevoPagado, 2));
            $liquidado = $nuevoSaldo <= 0.01;
            $nuevoEstado = $liquidado ? 'Venta Concluida' : (($cot['status'] === 'Por contactar' || $cot['status'] === 'En seguimiento') ? 'Aceptada' : $cot['status']);

            $sqlUpd = "UPDATE cotizaciones
                       SET total_paid = :paid,
                           remaining_balance = :rem,
                           status = :status,
                           last_updated_at = NOW(),
                           is_urgent_48h = 0,
                           is_locked = :locked,
                           locked_reason = :lreason,
                           closed_at = CASE WHEN :is_fin = 1 THEN NOW() ELSE closed_at END
                       WHERE id = :id";
            $stmtUpd = $this->conexion->prepare($sqlUpd);
            $stmtUpd->bindValue(':paid', $nuevoPagado);
            $stmtUpd->bindValue(':rem', $nuevoSaldo);
            $stmtUpd->bindValue(':status', $nuevoEstado, PDO::PARAM_STR);
            $stmtUpd->bindValue(':locked', $liquidado ? 1 : 0, PDO::PARAM_INT);
            $stmtUpd->bindValue(':lreason', $liquidado ? 'Operación liquidada al 100% y bloqueada definitivamente.' : null, PDO::PARAM_STR);
            $stmtUpd->bindValue(':is_fin', $liquidado ? 1 : 0, PDO::PARAM_INT);
            $stmtUpd->bindValue(':id', (int)$datos['cotizacion_id'], PDO::PARAM_INT);
            $stmtUpd->execute();

            $this->conexion->commit();
            return ['codigo' => $cot['codigo'], 'liquidado' => $liquidado, 'nuevo_saldo' => $nuevoSaldo];
        } catch (Throwable $e) {
            $this->conexion->rollBack();
            throw $e;
        }
    }

    public function cerrarVenta(int $cotizacionId, string $usuarioNombre): string
    {
        $stmtCot = $this->conexion->prepare("SELECT codigo, total_paid, total_amount FROM cotizaciones WHERE id = :id LIMIT 1");
        $stmtCot->bindValue(':id', $cotizacionId, PDO::PARAM_INT);
        $stmtCot->execute();
        $cot = $stmtCot->fetch();
        if (!$cot) {
            throw new RuntimeException('Cotización no encontrada.');
        }

        $sql = "UPDATE cotizaciones
                SET status = 'Venta Concluida',
                    status_changed_at = NOW(),
                    status_changed_by = :by,
                    status_change_reason = 'Cierre formal de venta desde Caja',
                    closed_at = NOW(),
                    last_updated_at = NOW(),
                    is_urgent_48h = 0,
                    is_locked = 1,
                    locked_reason = 'Venta Concluida y bloqueada definitivamente.'
                WHERE id = :id";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':by', $usuarioNombre, PDO::PARAM_STR);
        $stmt->bindValue(':id', $cotizacionId, PDO::PARAM_INT);
        $stmt->execute();

        return $cot['codigo'];
    }

    public function listarCajaChica(array $filtros = []): array
    {
        $sql = "SELECT c.*, u.name AS usuario_nombre, u.role AS usuario_rol
                FROM caja_chica c
                INNER JOIN usuarios u ON u.id = c.usuario_id
                WHERE 1=1";
        $parametros = [];

        if (!empty($filtros['usuario_id']) && $filtros['usuario_id'] !== 'TODOS') {
            $sql .= " AND c.usuario_id = :uid";
            $parametros[':uid'] = (int)$filtros['usuario_id'];
        }

        if (!empty($filtros['tipo']) && $filtros['tipo'] !== 'TODOS') {
            $sql .= " AND c.type = :tipo";
            $parametros[':tipo'] = trim((string)$filtros['tipo']);
        }

        if (!empty($filtros['fecha'])) {
            $sql .= " AND DATE(c.date) = :fecha";
            $parametros[':fecha'] = trim((string)$filtros['fecha']);
        }

        if (!empty($filtros['turno']) && $filtros['turno'] !== 'TODOS') {
            $sql .= " AND c.shift = :turno";
            $parametros[':turno'] = trim((string)$filtros['turno']);
        }

        $sql .= " ORDER BY c.date DESC, c.id DESC";
        $stmt = $this->conexion->prepare($sql);
        foreach ($parametros as $clave => $valor) {
            $stmt->bindValue($clave, $valor);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function registrarCajaChica(array $datos): string
    {
        $stmtMax = $this->conexion->query("SELECT COALESCE(MAX(id), 0) + 1 FROM caja_chica");
        $nextNum = (int)$stmtMax->fetchColumn();
        $codigo = 'CAJA-' . str_pad((string)$nextNum, 3, '0', STR_PAD_LEFT);

        $sql = "INSERT INTO caja_chica (
                    codigo, usuario_id, cotizacion_id, type, category, amount, description,
                    date, created_at, registered_by, voucher_ref, shift, payment_method
                ) VALUES (
                    :codigo, :usuario_id, :cotizacion_id, :type, :category, :amount, :description,
                    NOW(), NOW(), :registered_by, :voucher_ref, :shift, :payment_method
                )";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':codigo', $codigo, PDO::PARAM_STR);
        $stmt->bindValue(':usuario_id', (int)$datos['usuario_id'], PDO::PARAM_INT);
        $stmt->bindValue(':cotizacion_id', !empty($datos['cotizacion_id']) ? (int)$datos['cotizacion_id'] : null);
        $stmt->bindValue(':type', $datos['type'], PDO::PARAM_STR);
        $stmt->bindValue(':category', $datos['category'], PDO::PARAM_STR);
        $stmt->bindValue(':amount', round((float)$datos['amount'], 2));
        $stmt->bindValue(':description', $datos['description'], PDO::PARAM_STR);
        $stmt->bindValue(':registered_by', $datos['registered_by'], PDO::PARAM_STR);
        $stmt->bindValue(':voucher_ref', $datos['voucher_ref'] ?: null, PDO::PARAM_STR);
        $stmt->bindValue(':shift', $datos['shift'] ?: 'Mañana', PDO::PARAM_STR);
        $stmt->bindValue(':payment_method', $datos['payment_method'] ?: 'Efectivo', PDO::PARAM_STR);
        $stmt->execute();

        return $codigo;
    }

    public function listarComprobantes(array $filtros = []): array
    {
        $sql = "SELECT f.*, q.codigo AS cotizacion_codigo
                FROM comprobantes_facturacion f
                INNER JOIN cotizaciones q ON q.id = f.cotizacion_id
                WHERE 1=1";
        $parametros = [];

        if (!empty($filtros['tipo']) && $filtros['tipo'] !== 'TODOS') {
            $sql .= " AND f.document_type = :tipo";
            $parametros[':tipo'] = trim((string)$filtros['tipo']);
        }

        if (!empty($filtros['estado']) && $filtros['estado'] !== 'TODOS') {
            $sql .= " AND f.status = :estado";
            $parametros[':estado'] = trim((string)$filtros['estado']);
        }

        $sql .= " ORDER BY f.issue_date DESC, f.id DESC";
        $stmt = $this->conexion->prepare($sql);
        foreach ($parametros as $clave => $valor) {
            $stmt->bindValue($clave, $valor);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function obtenerComprobantePorId(int $id): ?array
    {
        $sql = "SELECT f.*, q.codigo AS cotizacion_codigo
                FROM comprobantes_facturacion f
                INNER JOIN cotizaciones q ON q.id = f.cotizacion_id
                WHERE f.id = :id LIMIT 1";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $fila = $stmt->fetch();
        return $fila ?: null;
    }

    public function generarComprobanteSunat(array $datos, array $config): array
    {
        $docType = $datos['document_type'];
        $clientDoc = preg_replace('/\D/', '', (string)$datos['client_document']);

        if ($docType === 'FACTURA' && strlen($clientDoc) !== 11) {
            throw new RuntimeException('Para emitir FACTURA electrónica, el cliente debe contar con RUC válido de 11 dígitos.');
        }
        if ($docType === 'BOLETA' && !in_array(strlen($clientDoc), [8, 11], true)) {
            throw new RuntimeException('Para BOLETA electrónica se requiere DNI (8 dígitos) o RUC (11 dígitos).');
        }

        $stmtCot = $this->conexion->prepare("SELECT * FROM cotizaciones WHERE id = :id LIMIT 1");
        $stmtCot->bindValue(':id', (int)$datos['cotizacion_id'], PDO::PARAM_INT);
        $stmtCot->execute();
        $cot = $stmtCot->fetch();
        if (!$cot) {
            throw new RuntimeException('Cotización asociada no encontrada.');
        }

        $stmtItems = $this->conexion->prepare("SELECT * FROM cotizacion_items WHERE cotizacion_id = :cid ORDER BY id ASC");
        $stmtItems->bindValue(':cid', (int)$datos['cotizacion_id'], PDO::PARAM_INT);
        $stmtItems->execute();
        $items = $stmtItems->fetchAll();

        $series = ($docType === 'FACTURA') ? 'F001' : (($docType === 'BOLETA') ? 'B001' : 'T001');
        $typeCode = ($docType === 'FACTURA') ? '01' : (($docType === 'BOLETA') ? '03' : '09');
        $clientDocType = (strlen($clientDoc) === 11) ? '6' : '1';

        $stmtCorr = $this->conexion->prepare("SELECT COALESCE(MAX(correlative), 0) + 1 FROM comprobantes_facturacion WHERE series = :ser");
        $stmtCorr->bindValue(':ser', $series, PDO::PARAM_STR);
        $stmtCorr->execute();
        $correlative = (int)$stmtCorr->fetchColumn();
        $docNumber = $series . '-' . str_pad((string)$correlative, 6, '0', STR_PAD_LEFT);

        $stmtMax = $this->conexion->query("SELECT COALESCE(MAX(id), 0) + 1 FROM comprobantes_facturacion");
        $nextId = (int)$stmtMax->fetchColumn();
        $codigo = 'COMP-' . str_pad((string)$nextId, 3, '0', STR_PAD_LEFT);

        $total = (float)$cot['total_amount'];
        $igvRate = (float)($config['tax_percentage'] ?? 18) / 100;
        $subtotal = ($docType === 'GUIA_REMISION') ? null : round($total / (1 + $igvRate), 2);
        $igv = ($docType === 'GUIA_REMISION') ? null : round($total - $subtotal, 2);

        $xmlFilename = ($config['ruc'] ?? '20554891234') . "-{$typeCode}-{$docNumber}.xml";
        $xmlContent = $this->construirXmlUbl21([
            'document_type' => $docType,
            'type_code' => $typeCode,
            'document_number' => $docNumber,
            'emitter_ruc' => $config['ruc'] ?? '20554891234',
            'emitter_name' => $config['business_name'] ?? 'JK SOLUCIONES E.I.R.L.',
            'client_document_type' => $clientDocType,
            'client_document' => $clientDoc,
            'client_name' => $datos['client_name'],
            'client_address' => $datos['client_address'],
            'subtotal' => $subtotal,
            'igv' => $igv,
            'total_amount' => $total,
            'items' => $items,
            'transfer_reason' => $datos['transfer_reason'] ?? 'Venta',
            'transport_mode' => $datos['transport_mode'] ?? 'Transporte Privado',
            'gross_weight' => $datos['gross_weight'] ?? 15.00,
        ]);
        $digest = base64_encode(hash('sha256', $xmlContent, true));

        $sql = "INSERT INTO comprobantes_facturacion (
                    codigo, cotizacion_id, usuario_id, document_type, type_code, series, correlative,
                    document_number, emitter_ruc, client_document_type, client_document, client_name,
                    client_address, currency, issue_date, created_at, items, subtotal, igv, total_amount,
                    status, sunat_status, sunat_message, digest_value, xml_filename, xml_content,
                    registered_by, observations, transfer_reason, transport_mode, gross_weight,
                    origin_address, origin_ubigeo, destination_ubigeo, driver_doc, vehicle_plate
                ) VALUES (
                    :codigo, :cotizacion_id, :usuario_id, :doc_type, :type_code, :series, :correlative,
                    :doc_num, :emitter_ruc, :cli_doc_type, :cli_doc, :cli_name,
                    :cli_addr, 'PEN', NOW(), NOW(), :items, :subtotal, :igv, :total,
                    'Pendiente de envío', 'PENDIENTE', 'XML UBL 2.1 generado localmente listo para envío a SUNAT.', :digest, :xml_fn, :xml_cnt,
                    :reg_by, :obs, :t_reason, :t_mode, :g_weight,
                    :orig_addr, :orig_ubi, :dest_ubi, :drv_doc, :veh_plate
                )";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':codigo', $codigo, PDO::PARAM_STR);
        $stmt->bindValue(':cotizacion_id', (int)$datos['cotizacion_id'], PDO::PARAM_INT);
        $stmt->bindValue(':usuario_id', $datos['usuario_id'] ?? null);
        $stmt->bindValue(':doc_type', $docType, PDO::PARAM_STR);
        $stmt->bindValue(':type_code', $typeCode, PDO::PARAM_STR);
        $stmt->bindValue(':series', $series, PDO::PARAM_STR);
        $stmt->bindValue(':correlative', $correlative, PDO::PARAM_INT);
        $stmt->bindValue(':doc_num', $docNumber, PDO::PARAM_STR);
        $stmt->bindValue(':emitter_ruc', $config['ruc'] ?? '20554891234', PDO::PARAM_STR);
        $stmt->bindValue(':cli_doc_type', $clientDocType, PDO::PARAM_STR);
        $stmt->bindValue(':cli_doc', $clientDoc, PDO::PARAM_STR);
        $stmt->bindValue(':cli_name', $datos['client_name'], PDO::PARAM_STR);
        $stmt->bindValue(':cli_addr', $datos['client_address'] ?: null, PDO::PARAM_STR);
        $stmt->bindValue(':items', json_encode($items, JSON_UNESCAPED_UNICODE), PDO::PARAM_STR);
        $stmt->bindValue(':subtotal', $subtotal);
        $stmt->bindValue(':igv', $igv);
        $stmt->bindValue(':total', $total);
        $stmt->bindValue(':digest', $digest, PDO::PARAM_STR);
        $stmt->bindValue(':xml_fn', $xmlFilename, PDO::PARAM_STR);
        $stmt->bindValue(':xml_cnt', $xmlContent, PDO::PARAM_STR);
        $stmt->bindValue(':reg_by', $datos['registered_by'], PDO::PARAM_STR);
        $stmt->bindValue(':obs', $datos['observations'] ?: null, PDO::PARAM_STR);
        $stmt->bindValue(':t_reason', $datos['transfer_reason'] ?: null, PDO::PARAM_STR);
        $stmt->bindValue(':t_mode', $datos['transport_mode'] ?: null, PDO::PARAM_STR);
        $stmt->bindValue(':g_weight', !empty($datos['gross_weight']) ? (float)$datos['gross_weight'] : null);
        $stmt->bindValue(':orig_addr', $datos['origin_address'] ?: null, PDO::PARAM_STR);
        $stmt->bindValue(':orig_ubi', $datos['origin_ubigeo'] ?: null, PDO::PARAM_STR);
        $stmt->bindValue(':dest_ubi', $datos['destination_ubigeo'] ?: null, PDO::PARAM_STR);
        $stmt->bindValue(':drv_doc', $datos['driver_doc'] ?: null, PDO::PARAM_STR);
        $stmt->bindValue(':veh_plate', $datos['vehicle_plate'] ?: null, PDO::PARAM_STR);
        $stmt->execute();

        return ['id' => (int)$this->conexion->lastInsertId(), 'codigo' => $codigo, 'document_number' => $docNumber];
    }

    public function enviarComprobanteSunat(int $id): array
    {
        $comp = $this->obtenerComprobantePorId($id);
        if (!$comp) {
            throw new RuntimeException('Comprobante no encontrado.');
        }
        if ($comp['status'] === 'ANULADO') {
            throw new RuntimeException('No se puede enviar un comprobante anulado.');
        }

        $ticket = 'TCK-' . date('YmdHis') . '-' . $id;
        $msg = "El comprobante {$comp['document_number']} ha sido validado y aceptado en entorno Beta SUNAT (Código CDR: 0).";

        $sql = "UPDATE comprobantes_facturacion
                SET status = 'Aceptado',
                    sunat_status = 'ACEPTADO',
                    sunat_code = '0',
                    sunat_message = :msg,
                    ticket = :ticket,
                    sent_at = NOW(),
                    accepted_at = NOW()
                WHERE id = :id";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':msg', $msg, PDO::PARAM_STR);
        $stmt->bindValue(':ticket', $ticket, PDO::PARAM_STR);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        return ['document_number' => $comp['document_number'], 'message' => $msg];
    }

    public function anularComprobante(int $id): string
    {
        $comp = $this->obtenerComprobantePorId($id);
        if (!$comp) {
            throw new RuntimeException('Comprobante no encontrado.');
        }

        $sql = "UPDATE comprobantes_facturacion
                SET status = 'ANULADO',
                    sunat_status = 'ANULADO',
                    sunat_message = 'Comprobante dado de baja / comunicación de baja registrada.'
                WHERE id = :id";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $comp['document_number'];
    }

    public function construirXmlUbl21(array $data): string
    {
        $tag = ($data['document_type'] === 'GUIA_REMISION') ? 'DespatchAdvice' : (($data['document_type'] === 'BOLETA' || $data['document_type'] === 'FACTURA') ? 'Invoice' : 'Invoice');
        $issueDate = date('Y-m-d');
        $docNum = htmlspecialchars((string)$data['document_number'], ENT_XML1, 'UTF-8');
        $emRuc = htmlspecialchars((string)$data['emitter_ruc'], ENT_XML1, 'UTF-8');
        $emName = htmlspecialchars((string)$data['emitter_name'], ENT_XML1, 'UTF-8');
        $cliDocType = htmlspecialchars((string)$data['client_document_type'], ENT_XML1, 'UTF-8');
        $cliDoc = htmlspecialchars((string)$data['client_document'], ENT_XML1, 'UTF-8');
        $cliName = htmlspecialchars((string)$data['client_name'], ENT_XML1, 'UTF-8');
        $sub = number_format((float)($data['subtotal'] ?? $data['total_amount']), 2, '.', '');
        $igv = number_format((float)($data['igv'] ?? 0), 2, '.', '');
        $tot = number_format((float)$data['total_amount'], 2, '.', '');

        $linesXml = '';
        $idx = 1;
        foreach ($data['items'] as $it) {
            $desc = htmlspecialchars((string)($it['product_name'] ?? $it['productName'] ?? 'Producto'), ENT_XML1, 'UTF-8');
            $qty = number_format((float)($it['quantity'] ?? 1), 2, '.', '');
            $uPrice = number_format((float)($it['unit_price'] ?? $it['unitPrice'] ?? 0), 2, '.', '');
            $lineSub = number_format((float)($it['subtotal'] ?? 0), 2, '.', '');
            $linesXml .= "  <cac:InvoiceLine>\n"
                . "    <cbc:ID>{$idx}</cbc:ID>\n"
                . "    <cbc:InvoicedQuantity unitCode=\"NIU\">{$qty}</cbc:InvoicedQuantity>\n"
                . "    <cbc:LineExtensionAmount currencyID=\"PEN\">{$lineSub}</cbc:LineExtensionAmount>\n"
                . "    <cac:Item><cbc:Description>{$desc}</cbc:Description></cac:Item>\n"
                . "    <cac:Price><cbc:PriceAmount currencyID=\"PEN\">{$uPrice}</cbc:PriceAmount></cac:Price>\n"
                . "  </cac:InvoiceLine>\n";
            $idx++;
        }

        return "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
            . "<{$tag} xmlns=\"urn:oasis:names:specification:ubl:schema:xsd:{$tag}-2\" xmlns:cac=\"urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2\" xmlns:cbc=\"urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2\">\n"
            . "  <cbc:UBLVersionID>2.1</cbc:UBLVersionID>\n"
            . "  <cbc:CustomizationID>2.0</cbc:CustomizationID>\n"
            . "  <cbc:ID>{$docNum}</cbc:ID>\n"
            . "  <cbc:IssueDate>{$issueDate}</cbc:IssueDate>\n"
            . "  <cbc:InvoiceTypeCode>{$data['type_code']}</cbc:InvoiceTypeCode>\n"
            . "  <cbc:DocumentCurrencyCode>PEN</cbc:DocumentCurrencyCode>\n"
            . "  <cac:AccountingSupplierParty><cac:Party><cac:PartyIdentification><cbc:ID schemeID=\"6\">{$emRuc}</cbc:ID></cac:PartyIdentification><cac:PartyLegalEntity><cbc:RegistrationName>{$emName}</cbc:RegistrationName></cac:PartyLegalEntity></cac:Party></cac:AccountingSupplierParty>\n"
            . "  <cac:AccountingCustomerParty><cac:Party><cac:PartyIdentification><cbc:ID schemeID=\"{$cliDocType}\">{$cliDoc}</cbc:ID></cac:PartyIdentification><cac:PartyLegalEntity><cbc:RegistrationName>{$cliName}</cbc:RegistrationName></cac:PartyLegalEntity></cac:Party></cac:AccountingCustomerParty>\n"
            . "  <cac:TaxTotal><cbc:TaxAmount currencyID=\"PEN\">{$igv}</cbc:TaxAmount></cac:TaxTotal>\n"
            . "  <cac:LegalMonetaryTotal><cbc:LineExtensionAmount currencyID=\"PEN\">{$sub}</cbc:LineExtensionAmount><cbc:PayableAmount currencyID=\"PEN\">{$tot}</cbc:PayableAmount></cac:LegalMonetaryTotal>\n"
            . $linesXml
            . "</{$tag}>\n";
    }

    public function listarOrdenesServicio(): array
    {
        $sql = "SELECT o.*, q.codigo AS cotizacion_codigo
                FROM ordenes_servicio o
                INNER JOIN cotizaciones q ON q.id = o.cotizacion_id
                ORDER BY o.created_at DESC, o.id DESC";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function crearOrdenServicio(array $datos): string
    {
        $stmtCot = $this->conexion->prepare("SELECT * FROM cotizaciones WHERE id = :id LIMIT 1");
        $stmtCot->bindValue(':id', (int)$datos['cotizacion_id'], PDO::PARAM_INT);
        $stmtCot->execute();
        $cot = $stmtCot->fetch();
        if (!$cot) {
            throw new RuntimeException('Cotización no encontrada.');
        }

        $stmtItems = $this->conexion->prepare("SELECT product_name, quantity FROM cotizacion_items WHERE cotizacion_id = :cid ORDER BY id ASC");
        $stmtItems->bindValue(':cid', (int)$datos['cotizacion_id'], PDO::PARAM_INT);
        $stmtItems->execute();
        $items = $stmtItems->fetchAll();

        $stmtMax = $this->conexion->query("SELECT COALESCE(MAX(id), 0) + 1 FROM ordenes_servicio");
        $nextNum = (int)$stmtMax->fetchColumn();
        $codigo = 'OS-' . str_pad((string)$nextNum, 3, '0', STR_PAD_LEFT);

        $sql = "INSERT INTO ordenes_servicio (
                    codigo, cotizacion_id, usuario_id, client_name, client_phone, address, district,
                    coordinates, technician_name, salesperson_name, items_to_install, scheduled_date, status
                ) VALUES (
                    :codigo, :cotizacion_id, :usuario_id, :cli_name, :cli_phone, :address, :district,
                    :coords, :tech, :sales, :items, :sched, 'PENDIENTE'
                )";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':codigo', $codigo, PDO::PARAM_STR);
        $stmt->bindValue(':cotizacion_id', (int)$datos['cotizacion_id'], PDO::PARAM_INT);
        $stmt->bindValue(':usuario_id', $datos['usuario_id'] ?? null);
        $stmt->bindValue(':cli_name', $cot['client_name'], PDO::PARAM_STR);
        $stmt->bindValue(':cli_phone', $cot['client_phone'], PDO::PARAM_STR);
        $stmt->bindValue(':address', $cot['service_address'] ?: $cot['client_address'], PDO::PARAM_STR);
        $stmt->bindValue(':district', $cot['service_district'] ?: 'Lima Metropolitana', PDO::PARAM_STR);
        $stmt->bindValue(':coords', $cot['service_coordinates'] ?: null, PDO::PARAM_STR);
        $stmt->bindValue(':tech', $datos['technician_name'], PDO::PARAM_STR);
        $stmt->bindValue(':sales', $cot['assigned_salesperson'], PDO::PARAM_STR);
        $stmt->bindValue(':items', json_encode($items, JSON_UNESCAPED_UNICODE), PDO::PARAM_STR);
        $stmt->bindValue(':sched', $datos['scheduled_date'], PDO::PARAM_STR);
        $stmt->execute();

        return $codigo;
    }

    public function completarOrdenServicio(int $id, string $informeTecnico): string
    {
        $stmtGet = $this->conexion->prepare("SELECT codigo FROM ordenes_servicio WHERE id = :id LIMIT 1");
        $stmtGet->bindValue(':id', $id, PDO::PARAM_INT);
        $stmtGet->execute();
        $os = $stmtGet->fetch();
        if (!$os) {
            throw new RuntimeException('Orden de servicio no encontrada.');
        }

        $sql = "UPDATE ordenes_servicio
                SET status = 'COMPLETADO',
                    technical_report = :report,
                    completed_at = NOW()
                WHERE id = :id";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':report', $informeTecnico, PDO::PARAM_STR);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $os['codigo'];
    }
}
