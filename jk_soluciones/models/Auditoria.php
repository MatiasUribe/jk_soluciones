<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class Auditoria
{
    private PDO $conexion;

    public function __construct()
    {
        $db = new Database();
        $this->conexion = $db->conectar();
    }

    public function registrar(array $datos): void
    {
        $stmtMax = $this->conexion->query("SELECT COALESCE(MAX(id), 0) + 1 FROM auditoria");
        $nextNum = (int)$stmtMax->fetchColumn();
        $codigo = 'AUD-' . str_pad((string)$nextNum, 3, '0', STR_PAD_LEFT);

        $sql = "INSERT INTO auditoria (
                    codigo, usuario_id, timestamp, module, category, status, previous_status,
                    entity_id, user_code, user_name, user_role, action, detail
                ) VALUES (
                    :codigo, :usuario_id, NOW(), :module, :category, :status, :previous_status,
                    :entity_id, :user_code, :user_name, :user_role, :action, :detail
                )";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':codigo', $codigo, PDO::PARAM_STR);
        $stmt->bindValue(':usuario_id', $datos['usuario_id'] ?? null);
        $stmt->bindValue(':module', $datos['module'], PDO::PARAM_STR);
        $stmt->bindValue(':category', $datos['category'] ?? null, PDO::PARAM_STR);
        $stmt->bindValue(':status', $datos['status'] ?? null, PDO::PARAM_STR);
        $stmt->bindValue(':previous_status', $datos['previous_status'] ?? null, PDO::PARAM_STR);
        $stmt->bindValue(':entity_id', $datos['entity_id'] ?? null, PDO::PARAM_STR);
        $stmt->bindValue(':user_code', $datos['user_code'] ?? 'USR-000', PDO::PARAM_STR);
        $stmt->bindValue(':user_name', $datos['user_name'], PDO::PARAM_STR);
        $stmt->bindValue(':user_role', $datos['user_role'], PDO::PARAM_STR);
        $stmt->bindValue(':action', $datos['action'], PDO::PARAM_STR);
        $stmt->bindValue(':detail', $datos['detail'], PDO::PARAM_STR);
        $stmt->execute();
    }

    public function listar(array $filtros = []): array
    {
        $sql = "SELECT * FROM auditoria WHERE 1=1";
        $parametros = [];

        if (!empty($filtros['modulo']) && $filtros['modulo'] !== 'TODOS') {
            $sql .= " AND module = :modulo";
            $parametros[':modulo'] = trim((string)$filtros['modulo']);
        }

        if (!empty($filtros['categoria']) && $filtros['categoria'] !== 'TODOS') {
            $sql .= " AND category = :categoria";
            $parametros[':categoria'] = trim((string)$filtros['categoria']);
        }

        if (!empty($filtros['estado']) && $filtros['estado'] !== 'TODOS') {
            $sql .= " AND status = :estado";
            $parametros[':estado'] = trim((string)$filtros['estado']);
        }

        if (!empty($filtros['rol']) && $filtros['rol'] !== 'TODOS') {
            $sql .= " AND UPPER(user_role) LIKE :rol";
            $parametros[':rol'] = '%' . mb_strtoupper(trim((string)$filtros['rol']), 'UTF-8') . '%';
        }

        if (!empty($filtros['fecha_desde'])) {
            $sql .= " AND DATE(timestamp) >= :fdesde";
            $parametros[':fdesde'] = trim((string)$filtros['fecha_desde']);
        }

        if (!empty($filtros['fecha_hasta'])) {
            $sql .= " AND DATE(timestamp) <= :fhasta";
            $parametros[':fhasta'] = trim((string)$filtros['fecha_hasta']);
        }

        if (!empty($filtros['fecha_especifica'])) {
            $sql .= " AND DATE(timestamp) = :fesp";
            $parametros[':fesp'] = trim((string)$filtros['fecha_especifica']);
        }

        if (!empty($filtros['busqueda'])) {
            $sql .= " AND (action LIKE :q1 OR detail LIKE :q2 OR user_name LIKE :q3 OR entity_id LIKE :q4 OR codigo LIKE :q5)";
            $like = '%' . trim((string)$filtros['busqueda']) . '%';
            $parametros[':q1'] = $like;
            $parametros[':q2'] = $like;
            $parametros[':q3'] = $like;
            $parametros[':q4'] = $like;
            $parametros[':q5'] = $like;
        }

        $sql .= " ORDER BY timestamp DESC, id DESC LIMIT 300";
        $stmt = $this->conexion->prepare($sql);
        foreach ($parametros as $clave => $valor) {
            $stmt->bindValue($clave, $valor);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
