<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class Reporte
{
    private PDO $conexion;

    public function __construct()
    {
        $db = new Database();
        $this->conexion = $db->conectar();
    }

    public function obtenerKpisDashboard(): array
    {
        $sql = "SELECT
                  SUM(CASE WHEN status IN ('Por contactar', 'En seguimiento', 'Aceptada', 'Excepción') THEN 1 ELSE 0 END) AS en_negociacion,
                  COALESCE(SUM(CASE WHEN status IN ('Por contactar', 'En seguimiento', 'Aceptada', 'Excepción') THEN total_amount ELSE 0 END), 0) AS monto_negociacion,
                  SUM(CASE WHEN status IN ('Venta Concluida', 'Cerrada') THEN 1 ELSE 0 END) AS ventas_concretadas,
                  COALESCE(SUM(CASE WHEN status IN ('Venta Concluida', 'Cerrada') THEN total_amount ELSE 0 END), 0) AS monto_concretado,
                  SUM(CASE WHEN status IN ('Por contactar', 'En seguimiento') AND (is_urgent_48h = 1 OR TIMESTAMPDIFF(HOUR, COALESCE(last_updated_at, created_at), NOW()) >= 48) THEN 1 ELSE 0 END) AS alertas_48h,
                  COALESCE(SUM(total_paid), 0) AS total_cobrado
                FROM cotizaciones";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute();
        return $stmt->fetch() ?: [];
    }

    public function obtenerLiquidacionCaja(array $filtros = []): array
    {
        $entradas = [];

        $sqlPagos = "SELECT p.id, p.date, DATE(p.date) AS fecha_ymd,
                            CASE WHEN HOUR(p.date) < 14 THEN 'Mañana' ELSE 'Tarde' END AS turno,
                            'INGRESO' AS tipo,
                            CONCAT('Cotización ', q.codigo) AS origen,
                            'Cobranza de Cotización (Cuota Inicial / Saldo)' AS categoria,
                            CONCAT(q.client_name, ' — ', COALESCE(p.notes, 'Abono de cotización')) AS detalle,
                            p.registered_by AS responsable,
                            p.reference_number AS referencia,
                            p.payment_method AS metodo_pago,
                            p.amount AS monto
                     FROM pagos p
                     INNER JOIN cotizaciones q ON q.id = p.cotizacion_id
                     WHERE 1=1";
        $paramsP = [];

        if (!empty($filtros['responsable']) && $filtros['responsable'] !== 'TODOS') {
            $sqlPagos .= " AND p.registered_by = :resp";
            $paramsP[':resp'] = trim((string)$filtros['responsable']);
        }
        if (!empty($filtros['fecha'])) {
            $sqlPagos .= " AND DATE(p.date) = :fecha";
            $paramsP[':fecha'] = trim((string)$filtros['fecha']);
        }
        if (!empty($filtros['turno']) && $filtros['turno'] !== 'TODOS') {
            if ($filtros['turno'] === 'Mañana') {
                $sqlPagos .= " AND HOUR(p.date) < :hora_corte";
            } else {
                $sqlPagos .= " AND HOUR(p.date) >= :hora_corte";
            }
            $paramsP[':hora_corte'] = 14;
        }

        $stmtP = $this->conexion->prepare($sqlPagos);
        foreach ($paramsP as $k => $v) {
            $stmtP->bindValue($k, $v);
        }
        $stmtP->execute();
        foreach ($stmtP->fetchAll() as $row) {
            $row['codigo'] = 'PAG-' . $row['id'];
            $entradas[] = $row;
        }

        $sqlCaja = "SELECT c.codigo, c.date, DATE(c.date) AS fecha_ymd, c.shift AS turno,
                           c.type AS tipo,
                           CASE WHEN c.type = 'INGRESO' THEN 'Caja Chica (Ingreso)' ELSE 'Caja Chica (Gasto Operativo)' END AS origen,
                           c.category AS categoria,
                           c.description AS detalle,
                           c.registered_by AS responsable,
                           COALESCE(c.voucher_ref, '-') AS referencia,
                           c.payment_method AS metodo_pago,
                           c.amount AS monto
                    FROM caja_chica c
                    WHERE 1=1";
        $paramsC = [];

        if (!empty($filtros['responsable']) && $filtros['responsable'] !== 'TODOS') {
            $sqlCaja .= " AND c.registered_by = :resp";
            $paramsC[':resp'] = trim((string)$filtros['responsable']);
        }
        if (!empty($filtros['fecha'])) {
            $sqlCaja .= " AND DATE(c.date) = :fecha";
            $paramsC[':fecha'] = trim((string)$filtros['fecha']);
        }
        if (!empty($filtros['turno']) && $filtros['turno'] !== 'TODOS') {
            $sqlCaja .= " AND c.shift = :turno";
            $paramsC[':turno'] = trim((string)$filtros['turno']);
        }

        $stmtC = $this->conexion->prepare($sqlCaja);
        foreach ($paramsC as $k => $v) {
            $stmtC->bindValue($k, $v);
        }
        $stmtC->execute();
        foreach ($stmtC->fetchAll() as $row) {
            $entradas[] = $row;
        }

        usort($entradas, static function ($a, $b) {
            return strcmp((string)$b['date'], (string)$a['date']);
        });

        $totalIngresos = 0.0;
        $totalEgresos = 0.0;
        foreach ($entradas as $e) {
            if ($e['tipo'] === 'INGRESO') {
                $totalIngresos += (float)$e['monto'];
            } else {
                $totalEgresos += (float)$e['monto'];
            }
        }

        return [
            'entradas' => $entradas,
            'total_ingresos' => round($totalIngresos, 2),
            'total_egresos' => round($totalEgresos, 2),
            'saldo_neto' => round($totalIngresos - $totalEgresos, 2),
        ];
    }

    public function obtenerResponsablesCaja(): array
    {
        $sql = "SELECT DISTINCT registered_by AS nombre FROM pagos
                UNION
                SELECT DISTINCT registered_by AS nombre FROM caja_chica
                ORDER BY nombre ASC";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function obtenerAnaliticaComercial(array $filtros = []): array
    {
        $sql = "SELECT q.status, COUNT(*) AS cantidad, COALESCE(SUM(q.total_amount), 0) AS monto_total, COALESCE(SUM(q.total_paid), 0) AS cobrado
                FROM cotizaciones q
                WHERE 1=1";
        $parametros = [];

        if (!empty($filtros['fecha_desde'])) {
            $sql .= " AND DATE(q.created_at) >= :fdesde";
            $parametros[':fdesde'] = trim((string)$filtros['fecha_desde']);
        }
        if (!empty($filtros['fecha_hasta'])) {
            $sql .= " AND DATE(q.created_at) <= :fhasta";
            $parametros[':fhasta'] = trim((string)$filtros['fecha_hasta']);
        }
        if (!empty($filtros['estado']) && $filtros['estado'] !== 'TODOS') {
            $sql .= " AND q.status = :estado";
            $parametros[':estado'] = trim((string)$filtros['estado']);
        }
        if (!empty($filtros['cliente_id']) && $filtros['cliente_id'] !== 'TODOS') {
            $sql .= " AND q.cliente_id = :cid";
            $parametros[':cid'] = (int)$filtros['cliente_id'];
        }
        if (!empty($filtros['usuario_id']) && $filtros['usuario_id'] !== 'TODOS') {
            $sql .= " AND q.usuario_id = :uid";
            $parametros[':uid'] = (int)$filtros['usuario_id'];
        }

        $sql .= " GROUP BY q.status ORDER BY monto_total DESC";
        $stmt = $this->conexion->prepare($sql);
        foreach ($parametros as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->execute();
        $porEstado = $stmt->fetchAll();

        $sqlCat = "SELECT ci.category, COUNT(*) AS items_count, COALESCE(SUM(ci.subtotal), 0) AS monto
                   FROM cotizacion_items ci
                   INNER JOIN cotizaciones q ON q.id = ci.cotizacion_id
                   WHERE 1=1";
        if (!empty($filtros['fecha_desde'])) {
            $sqlCat .= " AND DATE(q.created_at) >= :fdesde";
        }
        if (!empty($filtros['fecha_hasta'])) {
            $sqlCat .= " AND DATE(q.created_at) <= :fhasta";
        }
        if (!empty($filtros['estado']) && $filtros['estado'] !== 'TODOS') {
            $sqlCat .= " AND q.status = :estado";
        }
        if (!empty($filtros['cliente_id']) && $filtros['cliente_id'] !== 'TODOS') {
            $sqlCat .= " AND q.cliente_id = :cid";
        }
        if (!empty($filtros['usuario_id']) && $filtros['usuario_id'] !== 'TODOS') {
            $sqlCat .= " AND q.usuario_id = :uid";
        }
        $sqlCat .= " GROUP BY ci.category ORDER BY monto DESC";
        $stmtCat = $this->conexion->prepare($sqlCat);
        foreach ($parametros as $k => $v) {
            $stmtCat->bindValue($k, $v);
        }
        $stmtCat->execute();
        $porCategoria = $stmtCat->fetchAll();

        return [
            'por_estado' => $porEstado,
            'por_categoria' => $porCategoria,
        ];
    }
}
