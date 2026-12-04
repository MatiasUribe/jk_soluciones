<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class Producto
{
    private PDO $conexion;

    public function __construct()
    {
        $db = new Database();
        $this->conexion = $db->conectar();
    }

    public function listar(array $filtros = []): array
    {
        $sql = "SELECT * FROM productos WHERE 1=1";
        $parametros = [];

        if (!empty($filtros['busqueda'])) {
            $sql .= " AND (name LIKE :q1 OR sku LIKE :q2 OR description LIKE :q3 OR brand LIKE :q4 OR codigo LIKE :q5)";
            $like = '%' . trim((string)$filtros['busqueda']) . '%';
            $parametros[':q1'] = $like;
            $parametros[':q2'] = $like;
            $parametros[':q3'] = $like;
            $parametros[':q4'] = $like;
            $parametros[':q5'] = $like;
        }

        if (!empty($filtros['categoria']) && $filtros['categoria'] !== 'TODAS') {
            $sql .= " AND category = :categoria";
            $parametros[':categoria'] = trim((string)$filtros['categoria']);
        }

        if (!empty($filtros['solo_hikvision'])) {
            $sql .= " AND LOWER(COALESCE(brand, '')) LIKE :marca";
            $parametros[':marca'] = '%hikvision%';
        }

        if (isset($filtros['solo_activos']) && $filtros['solo_activos']) {
            $sql .= " AND active = 1";
        }

        $sql .= " ORDER BY id ASC";
        $stmt = $this->conexion->prepare($sql);
        foreach ($parametros as $clave => $valor) {
            $stmt->bindValue($clave, $valor);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function obtenerPorId(int $id): ?array
    {
        $sql = "SELECT * FROM productos WHERE id = :id LIMIT 1";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $fila = $stmt->fetch();
        return $fila ?: null;
    }

    public function crear(array $datos): int
    {
        $stmtMax = $this->conexion->query("SELECT COALESCE(MAX(id), 0) + 1 FROM productos");
        $nextNum = (int)$stmtMax->fetchColumn();
        $codigo = 'PROD-' . str_pad((string)$nextNum, 3, '0', STR_PAD_LEFT);

        $imagen = $datos['image_url'] ?: 'assets/images/hikvision_cctv_kit_1792896054355.jpg';
        $galeria = json_encode([$imagen], JSON_UNESCAPED_UNICODE);
        $specs = json_encode($datos['specs'] ?? [], JSON_UNESCAPED_UNICODE);

        $sql = "INSERT INTO productos (
                    codigo, name, category, default_price, supplier_reference_price, supplier_price_history,
                    unit, description, sku, stock, active, image_url, gallery, specs, brand, model
                ) VALUES (
                    :codigo, :name, :category, :default_price, :supplier_reference_price, :history,
                    :unit, :description, :sku, :stock, 1, :image_url, :gallery, :specs, :brand, :model
                )";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':codigo', $codigo, PDO::PARAM_STR);
        $stmt->bindValue(':name', $datos['name'], PDO::PARAM_STR);
        $stmt->bindValue(':category', $datos['category'], PDO::PARAM_STR);
        $stmt->bindValue(':default_price', (float)$datos['default_price']);
        $stmt->bindValue(':supplier_reference_price', $datos['supplier_reference_price'] !== null ? (float)$datos['supplier_reference_price'] : null);
        $stmt->bindValue(':history', '[]', PDO::PARAM_STR);
        $stmt->bindValue(':unit', $datos['unit'], PDO::PARAM_STR);
        $stmt->bindValue(':description', $datos['description'], PDO::PARAM_STR);
        $stmt->bindValue(':sku', $datos['sku'] ?: null, PDO::PARAM_STR);
        $stmt->bindValue(':stock', $datos['stock'] !== null ? (int)$datos['stock'] : null);
        $stmt->bindValue(':image_url', $imagen, PDO::PARAM_STR);
        $stmt->bindValue(':gallery', $galeria, PDO::PARAM_STR);
        $stmt->bindValue(':specs', $specs, PDO::PARAM_STR);
        $stmt->bindValue(':brand', $datos['brand'] ?: null, PDO::PARAM_STR);
        $stmt->bindValue(':model', $datos['model'] ?: null, PDO::PARAM_STR);
        $stmt->execute();

        return (int)$this->conexion->lastInsertId();
    }

    public function actualizar(int $id, array $datos): bool
    {
        $sql = "UPDATE productos
                SET name = :name,
                    category = :category,
                    default_price = :default_price,
                    unit = :unit,
                    description = :description,
                    sku = :sku,
                    stock = :stock,
                    brand = :brand,
                    model = :model,
                    active = :active
                WHERE id = :id";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':name', $datos['name'], PDO::PARAM_STR);
        $stmt->bindValue(':category', $datos['category'], PDO::PARAM_STR);
        $stmt->bindValue(':default_price', (float)$datos['default_price']);
        $stmt->bindValue(':unit', $datos['unit'], PDO::PARAM_STR);
        $stmt->bindValue(':description', $datos['description'], PDO::PARAM_STR);
        $stmt->bindValue(':sku', $datos['sku'] ?: null, PDO::PARAM_STR);
        $stmt->bindValue(':stock', $datos['stock'] !== null ? (int)$datos['stock'] : null);
        $stmt->bindValue(':brand', $datos['brand'] ?: null, PDO::PARAM_STR);
        $stmt->bindValue(':model', $datos['model'] ?: null, PDO::PARAM_STR);
        $stmt->bindValue(':active', !empty($datos['active']) ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function actualizarImagen(int $id, string $rutaImagen): bool
    {
        $prod = $this->obtenerPorId($id);
        if (!$prod) {
            return false;
        }
        $galeria = json_decode((string)($prod['gallery'] ?? '[]'), true);
        if (!is_array($galeria)) {
            $galeria = [];
        }
        if (!in_array($rutaImagen, $galeria, true)) {
            array_unshift($galeria, $rutaImagen);
        }

        $sql = "UPDATE productos SET image_url = :img, gallery = :gal WHERE id = :id";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':img', $rutaImagen, PDO::PARAM_STR);
        $stmt->bindValue(':gal', json_encode($galeria, JSON_UNESCAPED_UNICODE), PDO::PARAM_STR);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }
}
