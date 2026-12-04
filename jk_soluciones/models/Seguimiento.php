<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class Seguimiento
{
    private PDO $conexion;

    public function __construct()
    {
        $db = new Database();
        $this->conexion = $db->conectar();
    }

    public function listarPorCotizacion(int $cotizacionId): array
    {
        $sql = "SELECT * FROM seguimientos WHERE cotizacion_id = :cid ORDER BY date DESC, id DESC";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':cid', $cotizacionId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function registrarInteraccion(array $datos): void
    {
        $this->conexion->beginTransaction();
        try {
            $sqlSeg = "INSERT INTO seguimientos (cotizacion_id, usuario_id, date, user_name, type, notes, next_follow_up_date)
                       VALUES (:cid, :uid, NOW(), :uname, :tipo, :notas, :next_date)";
            $stmtSeg = $this->conexion->prepare($sqlSeg);
            $stmtSeg->bindValue(':cid', (int)$datos['cotizacion_id'], PDO::PARAM_INT);
            $stmtSeg->bindValue(':uid', $datos['usuario_id'] ?? null);
            $stmtSeg->bindValue(':uname', $datos['user_name'], PDO::PARAM_STR);
            $stmtSeg->bindValue(':tipo', $datos['type'], PDO::PARAM_STR);
            $stmtSeg->bindValue(':notas', $datos['notes'], PDO::PARAM_STR);
            $stmtSeg->bindValue(':next_date', !empty($datos['next_follow_up_date']) ? $datos['next_follow_up_date'] : null);
            $stmtSeg->execute();

            $sqlCot = "UPDATE cotizaciones
                       SET last_updated_at = NOW(),
                           last_contact_at = NOW(),
                           is_urgent_48h = 0,
                           next_follow_up_at = COALESCE(:next_date, next_follow_up_at),
                           status = CASE WHEN status = 'Por contactar' THEN 'En seguimiento' ELSE status END
                       WHERE id = :cid AND is_locked = 0";
            $stmtCot = $this->conexion->prepare($sqlCot);
            $stmtCot->bindValue(':next_date', !empty($datos['next_follow_up_date']) ? $datos['next_follow_up_date'] : null);
            $stmtCot->bindValue(':cid', (int)$datos['cotizacion_id'], PDO::PARAM_INT);
            $stmtCot->execute();

            $this->conexion->commit();
        } catch (Throwable $e) {
            $this->conexion->rollBack();
            throw $e;
        }
    }

    public function obtenerActividadesAgenda(): array
    {
        $sql = "SELECT id, codigo, client_name, client_phone, status, next_follow_up_at, total_amount, assigned_salesperson
                FROM cotizaciones
                WHERE next_follow_up_at IS NOT NULL
                  AND status IN ('Por contactar', 'En seguimiento', 'Aceptada')
                ORDER BY next_follow_up_at ASC
                LIMIT 20";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
