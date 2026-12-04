<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class Cotizacion
{
    private PDO $conexion;

    public function __construct()
    {
        $db = new Database();
        $this->conexion = $db->conectar();
    }

    public static function normalizarEstado(?string $estado): string
    {
        $s = trim((string)$estado);
        if ($s === 'Cerrada' || $s === 'Venta Concluida') {
            return 'Venta Concluida';
        }
        if ($s === 'Cotización Rechazada' || $s === 'Rechazada') {
            return 'Rechazada';
        }
        if ($s === 'Dado de Baja' || $s === 'Cancelada') {
            return 'Cancelada';
        }
        if ($s === 'Aceptada') {
            return 'Aceptada';
        }
        if ($s === 'En seguimiento') {
            return 'En seguimiento';
        }
        if ($s === 'Excepción') {
            return 'Excepción';
        }
        return 'Por contactar';
    }

    public static function esEstadoFinal(string $estado): bool
    {
        $norm = self::normalizarEstado($estado);
        return in_array($norm, ['Venta Concluida', 'Rechazada', 'Cancelada'], true);
    }

    public function listar(array $filtros = []): array
    {
        $sql = "SELECT c.*,
                TIMESTAMPDIFF(HOUR, COALESCE(c.last_updated_at, c.created_at), NOW()) AS horas_transcurridas
                FROM cotizaciones c
                WHERE 1=1";
        $parametros = [];

        if (!empty($filtros['busqueda'])) {
            $sql .= " AND (c.codigo LIKE :q1 OR c.client_name LIKE :q2 OR c.client_document LIKE :q3 OR c.description LIKE :q4)";
            $like = '%' . trim((string)$filtros['busqueda']) . '%';
            $parametros[':q1'] = $like;
            $parametros[':q2'] = $like;
            $parametros[':q3'] = $like;
            $parametros[':q4'] = $like;
        }

        if (!empty($filtros['estado']) && $filtros['estado'] !== 'TODOS') {
            $est = trim((string)$filtros['estado']);
            if ($est === 'Venta Concluida') {
                $sql .= " AND c.status IN (:e1, :e2)";
                $parametros[':e1'] = 'Venta Concluida';
                $parametros[':e2'] = 'Cerrada';
            } elseif ($est === 'Rechazada') {
                $sql .= " AND c.status IN (:e1, :e2)";
                $parametros[':e1'] = 'Rechazada';
                $parametros[':e2'] = 'Cotización Rechazada';
            } elseif ($est === 'Cancelada') {
                $sql .= " AND c.status IN (:e1, :e2)";
                $parametros[':e1'] = 'Cancelada';
                $parametros[':e2'] = 'Dado de Baja';
            } else {
                $sql .= " AND c.status = :estado";
                $parametros[':estado'] = $est;
            }
        }

        if (!empty($filtros['solo_urgentes'])) {
            $sql .= " AND (c.is_urgent_48h = 1 OR TIMESTAMPDIFF(HOUR, COALESCE(c.last_updated_at, c.created_at), NOW()) >= 48)
                      AND c.status IN ('Por contactar', 'En seguimiento')";
        }

        if (!empty($filtros['fecha_desde'])) {
            $sql .= " AND DATE(c.created_at) >= :fdesde";
            $parametros[':fdesde'] = trim((string)$filtros['fecha_desde']);
        }

        if (!empty($filtros['fecha_hasta'])) {
            $sql .= " AND DATE(c.created_at) <= :fhasta";
            $parametros[':fhasta'] = trim((string)$filtros['fecha_hasta']);
        }

        $orden = (string)($filtros['orden'] ?? 'reciente');
        switch ($orden) {
            case 'antigua':
                $sql .= " ORDER BY c.created_at ASC";
                break;
            case 'monto_desc':
                $sql .= " ORDER BY c.total_amount DESC";
                break;
            case 'monto_asc':
                $sql .= " ORDER BY c.total_amount ASC";
                break;
            case 'prioridad_48h':
                $sql .= " ORDER BY horas_transcurridas DESC, c.created_at DESC";
                break;
            default:
                $sql .= " ORDER BY c.created_at DESC, c.id DESC";
                break;
        }

        $stmt = $this->conexion->prepare($sql);
        foreach ($parametros as $clave => $valor) {
            $stmt->bindValue($clave, $valor);
        }
        $stmt->execute();
        $filas = $stmt->fetchAll();

        foreach ($filas as &$fila) {
            $fila['normalized_status'] = self::normalizarEstado($fila['status']);
            $fila['is_live_urgent'] = !self::esEstadoFinal($fila['status'])
                && in_array($fila['normalized_status'], ['Por contactar', 'En seguimiento'], true)
                && ((int)$fila['is_urgent_48h'] === 1 || (int)$fila['horas_transcurridas'] >= 48);
        }
        return $filas;
    }

    public function obtenerPorId(int $id): ?array
    {
        $sql = "SELECT c.*,
                TIMESTAMPDIFF(HOUR, COALESCE(c.last_updated_at, c.created_at), NOW()) AS horas_transcurridas
                FROM cotizaciones c
                WHERE c.id = :id
                LIMIT 1";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $cot = $stmt->fetch();
        if (!$cot) {
            return null;
        }

        $cot['normalized_status'] = self::normalizarEstado($cot['status']);
        $cot['is_live_urgent'] = !self::esEstadoFinal($cot['status'])
            && in_array($cot['normalized_status'], ['Por contactar', 'En seguimiento'], true)
            && ((int)$cot['is_urgent_48h'] === 1 || (int)$cot['horas_transcurridas'] >= 48);
        $cot['conditions_arr'] = json_decode((string)$cot['conditions'], true) ?: [];
        $cot['status_history_arr'] = json_decode((string)($cot['status_history'] ?? '[]'), true) ?: [];

        $stmtItems = $this->conexion->prepare("SELECT * FROM cotizacion_items WHERE cotizacion_id = :cid ORDER BY id ASC");
        $stmtItems->bindValue(':cid', $id, PDO::PARAM_INT);
        $stmtItems->execute();
        $cot['items'] = $stmtItems->fetchAll();

        $stmtSeg = $this->conexion->prepare("SELECT * FROM seguimientos WHERE cotizacion_id = :cid ORDER BY date DESC, id DESC");
        $stmtSeg->bindValue(':cid', $id, PDO::PARAM_INT);
        $stmtSeg->execute();
        $cot['interactions'] = $stmtSeg->fetchAll();

        $stmtPagos = $this->conexion->prepare("SELECT * FROM pagos WHERE cotizacion_id = :cid ORDER BY date DESC, id DESC");
        $stmtPagos->bindValue(':cid', $id, PDO::PARAM_INT);
        $stmtPagos->execute();
        $cot['payments'] = $stmtPagos->fetchAll();

        return $cot;
    }

    public function contarPorEstado(): array
    {
        $todas = $this->listar();
        $conteos = [
            'all' => count($todas),
            'por_contactar' => 0,
            'en_seguimiento' => 0,
            'aceptadas' => 0,
            'venta_concluida' => 0,
            'rechazadas' => 0,
            'canceladas' => 0,
            'excepcion' => 0,
            'urgentes_48h' => 0,
        ];

        foreach ($todas as $q) {
            $st = $q['normalized_status'];
            if ($st === 'Por contactar') $conteos['por_contactar']++;
            elseif ($st === 'En seguimiento') $conteos['en_seguimiento']++;
            elseif ($st === 'Aceptada') $conteos['aceptadas']++;
            elseif ($st === 'Venta Concluida') $conteos['venta_concluida']++;
            elseif ($st === 'Rechazada') $conteos['rechazadas']++;
            elseif ($st === 'Cancelada') $conteos['canceladas']++;
            elseif ($st === 'Excepción') $conteos['excepcion']++;

            if (!empty($q['is_live_urgent'])) {
                $conteos['urgentes_48h']++;
            }
        }
        return $conteos;
    }

    public function crear(array $datos, array $items): int
    {
        $this->conexion->beginTransaction();
        try {
            $stmtMax = $this->conexion->query("SELECT COALESCE(MAX(id), 0) + 1 FROM cotizaciones");
            $nextNum = (int)$stmtMax->fetchColumn();
            $codigo = 'COT-' . str_pad((string)$nextNum, 3, '0', STR_PAD_LEFT);

            $subtotal = 0.0;
            foreach ($items as $item) {
                $subtotal += (float)$item['quantity'] * (float)$item['unit_price'];
            }
            $subtotal = round($subtotal, 2);
            $taxAmount = !empty($datos['incluir_igv']) ? round($subtotal * ((float)$datos['tax_percentage'] / 100), 2) : 0.0;
            $total = round($subtotal + $taxAmount, 2);

            $condicionesJson = json_encode([
                'validityDays' => (int)($datos['validity_days'] ?? 15),
                'deliveryTime' => $datos['delivery_time'] ?: '48 a 72 horas luego de confirmar adelanto',
                'warrantyMonths' => (int)($datos['warranty_months'] ?? 12),
                'paymentTerms' => $datos['payment_terms'] ?: '50% adelanto y 50% al finalizar instalación',
            ], JSON_UNESCAPED_UNICODE);

            $sql = "INSERT INTO cotizaciones (
                        codigo, cliente_id, usuario_id, client_name, client_phone, client_address,
                        client_document, client_type, service_address, service_district,
                        service_latitude, service_longitude, service_coordinates, description,
                        subtotal, tax_amount, total_amount, currency, conditions, status,
                        created_at, last_updated_at, next_follow_up_at, notes,
                        total_paid, remaining_balance, assigned_salesperson
                    ) VALUES (
                        :codigo, :cliente_id, :usuario_id, :client_name, :client_phone, :client_address,
                        :client_document, :client_type, :service_address, :service_district,
                        :service_latitude, :service_longitude, :service_coordinates, :description,
                        :subtotal, :tax_amount, :total_amount, :currency, :conditions, :status,
                        NOW(), NOW(), :next_follow_up_at, :notes,
                        0.00, :remaining_balance, :assigned_salesperson
                    )";
            $stmt = $this->conexion->prepare($sql);
            $stmt->bindValue(':codigo', $codigo, PDO::PARAM_STR);
            $stmt->bindValue(':cliente_id', $datos['cliente_id'], PDO::PARAM_INT);
            $stmt->bindValue(':usuario_id', $datos['usuario_id'], PDO::PARAM_INT);
            $stmt->bindValue(':client_name', $datos['client_name'], PDO::PARAM_STR);
            $stmt->bindValue(':client_phone', $datos['client_phone'], PDO::PARAM_STR);
            $stmt->bindValue(':client_address', $datos['client_address'], PDO::PARAM_STR);
            $stmt->bindValue(':client_document', $datos['client_document'], PDO::PARAM_STR);
            $stmt->bindValue(':client_type', $datos['client_type'], PDO::PARAM_STR);
            $stmt->bindValue(':service_address', $datos['service_address'], PDO::PARAM_STR);
            $stmt->bindValue(':service_district', $datos['service_district'], PDO::PARAM_STR);
            $stmt->bindValue(':service_latitude', $datos['service_latitude'] !== null ? (float)$datos['service_latitude'] : null);
            $stmt->bindValue(':service_longitude', $datos['service_longitude'] !== null ? (float)$datos['service_longitude'] : null);
            $stmt->bindValue(':service_coordinates', $datos['service_coordinates'], PDO::PARAM_STR);
            $stmt->bindValue(':description', $datos['description'], PDO::PARAM_STR);
            $stmt->bindValue(':subtotal', $subtotal);
            $stmt->bindValue(':tax_amount', $taxAmount);
            $stmt->bindValue(':total_amount', $total);
            $stmt->bindValue(':currency', 'PEN', PDO::PARAM_STR);
            $stmt->bindValue(':conditions', $condicionesJson, PDO::PARAM_STR);
            $stmt->bindValue(':status', 'Por contactar', PDO::PARAM_STR);
            $stmt->bindValue(':next_follow_up_at', $datos['next_follow_up_at'] ?: null, PDO::PARAM_STR);
            $stmt->bindValue(':notes', $datos['notes'] ?: null, PDO::PARAM_STR);
            $stmt->bindValue(':remaining_balance', $total);
            $stmt->bindValue(':assigned_salesperson', $datos['assigned_salesperson'], PDO::PARAM_STR);
            $stmt->execute();

            $cotizacionId = (int)$this->conexion->lastInsertId();

            $sqlItem = "INSERT INTO cotizacion_items (
                            cotizacion_id, producto_id, product_name, sku, unit, category,
                            description, quantity, unit_price, subtotal
                        ) VALUES (
                            :cotizacion_id, :producto_id, :product_name, :sku, :unit, :category,
                            :description, :quantity, :unit_price, :subtotal
                        )";
            $stmtItem = $this->conexion->prepare($sqlItem);
            foreach ($items as $item) {
                $qty = (float)$item['quantity'];
                $price = (float)$item['unit_price'];
                $lineSub = round($qty * $price, 2);
                $stmtItem->bindValue(':cotizacion_id', $cotizacionId, PDO::PARAM_INT);
                $stmtItem->bindValue(':producto_id', !empty($item['producto_id']) ? (int)$item['producto_id'] : null);
                $stmtItem->bindValue(':product_name', $item['product_name'], PDO::PARAM_STR);
                $stmtItem->bindValue(':sku', $item['sku'] ?? null, PDO::PARAM_STR);
                $stmtItem->bindValue(':unit', $item['unit'] ?? 'Unidad', PDO::PARAM_STR);
                $stmtItem->bindValue(':category', $item['category'] ?: 'General', PDO::PARAM_STR);
                $stmtItem->bindValue(':description', $item['description'] ?? null, PDO::PARAM_STR);
                $stmtItem->bindValue(':quantity', $qty);
                $stmtItem->bindValue(':unit_price', $price);
                $stmtItem->bindValue(':subtotal', $lineSub);
                $stmtItem->execute();
            }

            $this->conexion->commit();
            return $cotizacionId;
        } catch (Throwable $e) {
            $this->conexion->rollBack();
            throw $e;
        }
    }

    public function actualizarEstado(int $id, string $nuevoEstado, string $usuarioNombre, string $motivo = '', ?int $usuarioId = null): array
    {
        $cot = $this->obtenerPorId($id);
        if (!$cot) {
            throw new RuntimeException('Cotización no encontrada.');
        }
        if ((int)$cot['is_locked'] === 1 || in_array(self::normalizarEstado($cot['status']), ['Venta Concluida', 'Rechazada'], true)) {
            throw new RuntimeException('Esta cotización se encuentra bloqueada en un estado final irreversible.');
        }

        $estadoActual = self::normalizarEstado($cot['status']);
        $estadoDestino = self::normalizarEstado($nuevoEstado);

        if (in_array($estadoDestino, ['Rechazada', 'Cancelada'], true) && trim($motivo) === '') {
            throw new RuntimeException('Es obligatorio indicar el motivo para rechazar o cancelar la cotización.');
        }

        $historial = $cot['status_history_arr'];
        $historial[] = [
            'id' => 'hist-' . time(),
            'previousStatus' => $estadoActual,
            'newStatus' => $estadoDestino,
            'date' => date('Y-m-d H:i:s'),
            'user' => $usuarioNombre,
            'reason' => $motivo ?: 'Actualización de estado comercial',
        ];

        $isLocked = in_array($estadoDestino, ['Venta Concluida', 'Rechazada'], true) ? 1 : 0;
        $lockedReason = $isLocked ? "Cotización {$estadoDestino}. Expediente bloqueado." : null;
        $esFinal = self::esEstadoFinal($estadoDestino);

        $this->conexion->beginTransaction();
        try {
            $sql = "UPDATE cotizaciones
                    SET status = :status,
                        previous_status = :prev_status,
                        status_changed_at = NOW(),
                        status_changed_by = :changed_by,
                        status_change_reason = :reason,
                        status_history = :history,
                        last_updated_at = NOW(),
                        is_urgent_48h = 0,
                        is_locked = :is_locked,
                        locked_reason = :locked_reason,
                        accepted_at = CASE WHEN :st_acc = 'Aceptada' THEN NOW() ELSE accepted_at END,
                        accepted_by = CASE WHEN :st_acc2 = 'Aceptada' THEN :acc_by ELSE accepted_by END,
                        rejected_at = CASE WHEN :st_rej = 'Rechazada' THEN NOW() ELSE rejected_at END,
                        rejected_by = CASE WHEN :st_rej2 = 'Rechazada' THEN :rej_by ELSE rejected_by END,
                        rejection_reason = CASE WHEN :st_rej3 = 'Rechazada' THEN :rej_reason ELSE rejection_reason END,
                        cancelled_at = CASE WHEN :st_can = 'Cancelada' THEN NOW() ELSE cancelled_at END,
                        cancelled_by = CASE WHEN :st_can2 = 'Cancelada' THEN :can_by ELSE cancelled_by END,
                        cancellation_reason = CASE WHEN :st_can3 = 'Cancelada' THEN :can_reason ELSE cancellation_reason END,
                        closed_at = CASE WHEN :es_final = 1 THEN NOW() ELSE closed_at END
                    WHERE id = :id";
            $stmt = $this->conexion->prepare($sql);
            $stmt->bindValue(':status', $estadoDestino, PDO::PARAM_STR);
            $stmt->bindValue(':prev_status', $estadoActual, PDO::PARAM_STR);
            $stmt->bindValue(':changed_by', $usuarioNombre, PDO::PARAM_STR);
            $stmt->bindValue(':reason', $motivo ?: 'Actualización de estado comercial', PDO::PARAM_STR);
            $stmt->bindValue(':history', json_encode($historial, JSON_UNESCAPED_UNICODE), PDO::PARAM_STR);
            $stmt->bindValue(':is_locked', $isLocked, PDO::PARAM_INT);
            $stmt->bindValue(':locked_reason', $lockedReason, PDO::PARAM_STR);
            $stmt->bindValue(':st_acc', $estadoDestino, PDO::PARAM_STR);
            $stmt->bindValue(':st_acc2', $estadoDestino, PDO::PARAM_STR);
            $stmt->bindValue(':acc_by', $usuarioNombre, PDO::PARAM_STR);
            $stmt->bindValue(':st_rej', $estadoDestino, PDO::PARAM_STR);
            $stmt->bindValue(':st_rej2', $estadoDestino, PDO::PARAM_STR);
            $stmt->bindValue(':rej_by', $usuarioNombre, PDO::PARAM_STR);
            $stmt->bindValue(':st_rej3', $estadoDestino, PDO::PARAM_STR);
            $stmt->bindValue(':rej_reason', $motivo, PDO::PARAM_STR);
            $stmt->bindValue(':st_can', $estadoDestino, PDO::PARAM_STR);
            $stmt->bindValue(':st_can2', $estadoDestino, PDO::PARAM_STR);
            $stmt->bindValue(':can_by', $usuarioNombre, PDO::PARAM_STR);
            $stmt->bindValue(':st_can3', $estadoDestino, PDO::PARAM_STR);
            $stmt->bindValue(':can_reason', $motivo, PDO::PARAM_STR);
            $stmt->bindValue(':es_final', $esFinal ? 1 : 0, PDO::PARAM_INT);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();

            $sqlSeg = "INSERT INTO seguimientos (cotizacion_id, usuario_id, date, user_name, type, notes)
                       VALUES (:cid, :uid, NOW(), :uname, :tipo, :notas)";
            $stmtSeg = $this->conexion->prepare($sqlSeg);
            $stmtSeg->bindValue(':cid', $id, PDO::PARAM_INT);
            $stmtSeg->bindValue(':uid', $usuarioId);
            $stmtSeg->bindValue(':uname', $usuarioNombre, PDO::PARAM_STR);
            $stmtSeg->bindValue(':tipo', 'Cambio de Estado', PDO::PARAM_STR);
            $stmtSeg->bindValue(':notas', "Cambio de estado: \"{$estadoActual}\" -> \"{$estadoDestino}\". Motivo: " . ($motivo ?: 'Gestión comercial'), PDO::PARAM_STR);
            $stmtSeg->execute();

            $this->conexion->commit();
            return ['codigo' => $cot['codigo'], 'anterior' => $estadoActual, 'nuevo' => $estadoDestino];
        } catch (Throwable $e) {
            $this->conexion->rollBack();
            throw $e;
        }
    }

    public function simular48Horas(int $id): bool
    {
        $sql = "UPDATE cotizaciones
                SET last_updated_at = DATE_SUB(NOW(), INTERVAL 52 HOUR),
                    is_urgent_48h = 1
                WHERE id = :id AND status IN ('Por contactar', 'En seguimiento')";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }
}
