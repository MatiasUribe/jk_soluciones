<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class Cliente
{
    private PDO $conexion;

    public function __construct()
    {
        $db = new Database();
        $this->conexion = $db->conectar();
    }

    public function listar(array $filtros = []): array
    {
        $sql = "SELECT c.*,
                (SELECT COUNT(*) FROM cotizaciones q WHERE q.cliente_id = c.id) AS total_cotizaciones
                FROM clientes c
                WHERE 1=1";
        $parametros = [];

        if (!empty($filtros['busqueda'])) {
            $sql .= " AND (c.name LIKE :q1 OR c.document_number LIKE :q2 OR c.district LIKE :q3 OR c.codigo LIKE :q4)";
            $like = '%' . trim((string)$filtros['busqueda']) . '%';
            $parametros[':q1'] = $like;
            $parametros[':q2'] = $like;
            $parametros[':q3'] = $like;
            $parametros[':q4'] = $like;
        }

        if (!empty($filtros['tipo'])) {
            $sql .= " AND c.client_type = :tipo";
            $parametros[':tipo'] = trim((string)$filtros['tipo']);
        }

        $sql .= " ORDER BY c.id DESC";
        $stmt = $this->conexion->prepare($sql);
        foreach ($parametros as $clave => $valor) {
            $stmt->bindValue($clave, $valor);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function obtenerPorId(int $id): ?array
    {
        $sql = "SELECT * FROM clientes WHERE id = :id LIMIT 1";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $fila = $stmt->fetch();
        return $fila ?: null;
    }

    public function existeDocumento(string $documento): bool
    {
        $sql = "SELECT COUNT(*) FROM clientes WHERE document_number = :doc";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':doc', trim($documento), PDO::PARAM_STR);
        $stmt->execute();
        return (int)$stmt->fetchColumn() > 0;
    }

    public function crear(array $datos): int
    {
        $stmtMax = $this->conexion->query("SELECT COALESCE(MAX(id), 0) + 1 FROM clientes");
        $nextNum = (int)$stmtMax->fetchColumn();
        $codigo = 'CLI-' . str_pad((string)$nextNum, 3, '0', STR_PAD_LEFT);

        $sql = "INSERT INTO clientes (
                    codigo, name, document_type, document_number, address, district,
                    latitude, longitude, coordinates, phone, email, client_type,
                    contact_person, contact_phone, is_locked
                ) VALUES (
                    :codigo, :name, :document_type, :document_number, :address, :district,
                    :latitude, :longitude, :coordinates, :phone, :email, :client_type,
                    :contact_person, :contact_phone, :is_locked
                )";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':codigo', $codigo, PDO::PARAM_STR);
        $stmt->bindValue(':name', $datos['name'], PDO::PARAM_STR);
        $stmt->bindValue(':document_type', $datos['document_type'], PDO::PARAM_STR);
        $stmt->bindValue(':document_number', $datos['document_number'], PDO::PARAM_STR);
        $stmt->bindValue(':address', $datos['address'], PDO::PARAM_STR);
        $stmt->bindValue(':district', $datos['district'] ?: null, PDO::PARAM_STR);
        $stmt->bindValue(':latitude', $datos['latitude'] !== null ? (float)$datos['latitude'] : null);
        $stmt->bindValue(':longitude', $datos['longitude'] !== null ? (float)$datos['longitude'] : null);
        $stmt->bindValue(':coordinates', $datos['coordinates'] ?: null, PDO::PARAM_STR);
        $stmt->bindValue(':phone', $datos['phone'], PDO::PARAM_STR);
        $stmt->bindValue(':email', $datos['email'] ?: null, PDO::PARAM_STR);
        $stmt->bindValue(':client_type', $datos['client_type'], PDO::PARAM_STR);
        $stmt->bindValue(':contact_person', $datos['contact_person'] ?: null, PDO::PARAM_STR);
        $stmt->bindValue(':contact_phone', $datos['contact_phone'] ?: null, PDO::PARAM_STR);
        $stmt->bindValue(':is_locked', !empty($datos['is_locked']) ? 1 : 0, PDO::PARAM_INT);
        $stmt->execute();

        return (int)$this->conexion->lastInsertId();
    }

    public function actualizarContacto(int $id, string $contactPerson, string $contactPhone): bool
    {
        $sql = "UPDATE clientes SET contact_person = :cp, contact_phone = :cph WHERE id = :id AND is_locked = 0";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':cp', $contactPerson ?: null, PDO::PARAM_STR);
        $stmt->bindValue(':cph', $contactPhone ?: null, PDO::PARAM_STR);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function actualizarUbicacion(int $id, array $datos): bool
    {
        $sql = "UPDATE clientes
                SET address = :address,
                    district = :district,
                    latitude = :latitude,
                    longitude = :longitude,
                    coordinates = :coordinates
                WHERE id = :id AND is_locked = 0";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':address', $datos['address'], PDO::PARAM_STR);
        $stmt->bindValue(':district', $datos['district'] ?: null, PDO::PARAM_STR);
        $stmt->bindValue(':latitude', $datos['latitude'] !== null ? (float)$datos['latitude'] : null);
        $stmt->bindValue(':longitude', $datos['longitude'] !== null ? (float)$datos['longitude'] : null);
        $stmt->bindValue(':coordinates', $datos['coordinates'] ?: null, PDO::PARAM_STR);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function alternarBloqueo(int $id): ?int
    {
        $cliente = $this->obtenerPorId($id);
        if (!$cliente) {
            return null;
        }
        $nuevo = ((int)$cliente['is_locked'] === 1) ? 0 : 1;
        $sql = "UPDATE clientes SET is_locked = :locked WHERE id = :id";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':locked', $nuevo, PDO::PARAM_INT);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $nuevo;
    }

    public function listarCotizacionesCliente(int $clienteId): array
    {
        $sql = "SELECT id, codigo, description, total_amount, status, created_at
                FROM cotizaciones
                WHERE cliente_id = :cid
                ORDER BY created_at DESC";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':cid', $clienteId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
