<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class Usuario
{
    private PDO $conexion;

    public function __construct()
    {
        $db = new Database();
        $this->conexion = $db->conectar();
    }

    public static function canonizarRol(string $rol): string
    {
        $r = mb_strtoupper(trim($rol), 'UTF-8');
        if ($r === 'ADMIN' || $r === 'ADMINISTRADOR') {
            return 'ADMINISTRADOR';
        }
        if ($r === 'GERENCIA' || $r === 'GERENCIA GENERAL') {
            return 'GERENCIA GENERAL';
        }
        if ($r === 'CAJERO' || $r === 'CAJERA') {
            return 'CAJERA';
        }
        return 'VENDEDOR';
    }

    public static function matrizPermisos(): array
    {
        return [
            'ADMINISTRADOR' => [
                'manage_users', 'manage_config', 'view_audit', 'view_reports', 'view_dashboard',
                'manage_clients', 'manage_products', 'manage_quotations', 'manage_followup',
                'CAN_MANAGE_PAYMENTS', 'manage_cash', 'manage_billing', 'manage_service_orders',
                'approve_exception',
            ],
            'GERENCIA GENERAL' => [
                'view_audit', 'view_reports', 'view_dashboard', 'view_clients', 'view_products',
                'view_quotations', 'manage_followup', 'view_payments', 'manage_cash',
                'view_billing', 'view_service_orders', 'approve_exception',
            ],
            'VENDEDOR' => [
                'view_dashboard', 'manage_clients', 'manage_products', 'manage_quotations',
                'manage_followup', 'manage_cash', 'view_service_orders',
            ],
            'CAJERA' => [
                'view_dashboard', 'view_clients', 'view_quotations', 'CAN_MANAGE_PAYMENTS',
                'manage_cash', 'manage_billing', 'view_reports', 'manage_service_orders',
            ],
        ];
    }

    public static function tienePermiso(string $rol, string $permiso): bool
    {
        $rolCanon = self::canonizarRol($rol);
        $matriz = self::matrizPermisos();
        return in_array($permiso, $matriz[$rolCanon] ?? [], true);
    }

    public static function modulosPermitidos(string $rol): array
    {
        $rolCanon = self::canonizarRol($rol);
        $mapa = [
            'ADMINISTRADOR' => ['dashboard', 'clientes', 'productos', 'cotizaciones', 'seguimiento', 'pagos', 'reportes', 'usuarios', 'configuracion', 'criterios'],
            'GERENCIA GENERAL' => ['dashboard', 'clientes', 'productos', 'cotizaciones', 'seguimiento', 'pagos', 'reportes', 'configuracion', 'criterios'],
            'VENDEDOR' => ['dashboard', 'clientes', 'productos', 'cotizaciones', 'seguimiento', 'pagos', 'criterios'],
            'CAJERA' => ['dashboard', 'clientes', 'cotizaciones', 'pagos', 'reportes', 'criterios'],
        ];
        return $mapa[$rolCanon] ?? ['dashboard'];
    }

    public static function moduloPermitido(string $rol, string $modulo): bool
    {
        return in_array($modulo, self::modulosPermitidos($rol), true);
    }

    public static function obtenerBadgeRol(string $rol): array
    {
        $rolCanon = self::canonizarRol($rol);
        switch ($rolCanon) {
            case 'ADMINISTRADOR':
                return ['label' => 'ADMINISTRADOR', 'bg' => 'bg-purple-100', 'text' => 'text-purple-800', 'border' => 'border-purple-200'];
            case 'GERENCIA GENERAL':
                return ['label' => 'GERENCIA GENERAL', 'bg' => 'bg-amber-100', 'text' => 'text-amber-800', 'border' => 'border-amber-200'];
            case 'CAJERA':
                return ['label' => 'CAJERA', 'bg' => 'bg-emerald-100', 'text' => 'text-emerald-800', 'border' => 'border-emerald-200'];
            default:
                return ['label' => 'VENDEDOR', 'bg' => 'bg-blue-100', 'text' => 'text-blue-800', 'border' => 'border-blue-200'];
        }
    }

    public function buscarPorCredencial(string $credencial): ?array
    {
        $sql = "SELECT id, codigo, name, email, username, password_hash, role, phone, status, last_login, created_at
                FROM usuarios
                WHERE LOWER(username) = LOWER(:usuario) OR LOWER(email) = LOWER(:correo)
                LIMIT 1";
        $stmt = $this->conexion->prepare($sql);
        $limpio = trim($credencial);
        $stmt->bindValue(':usuario', $limpio, PDO::PARAM_STR);
        $stmt->bindValue(':correo', $limpio, PDO::PARAM_STR);
        $stmt->execute();
        $fila = $stmt->fetch();
        return $fila ?: null;
    }

    public function registrarUltimoAcceso(int $id): void
    {
        $sql = "UPDATE usuarios SET last_login = NOW() WHERE id = :id";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function listar(array $filtros = []): array
    {
        $sql = "SELECT id, codigo, name, email, username, role, phone, status, last_login, created_at
                FROM usuarios
                WHERE 1=1";
        $parametros = [];

        if (!empty($filtros['busqueda'])) {
            $sql .= " AND (name LIKE :q1 OR email LIKE :q2 OR username LIKE :q3 OR codigo LIKE :q4)";
            $like = '%' . trim((string)$filtros['busqueda']) . '%';
            $parametros[':q1'] = $like;
            $parametros[':q2'] = $like;
            $parametros[':q3'] = $like;
            $parametros[':q4'] = $like;
        }

        if (!empty($filtros['status'])) {
            $sql .= " AND status = :status";
            $parametros[':status'] = trim((string)$filtros['status']);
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
        $sql = "SELECT id, codigo, name, email, username, role, phone, status, last_login, created_at
                FROM usuarios
                WHERE id = :id
                LIMIT 1";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $fila = $stmt->fetch();
        return $fila ?: null;
    }

    public function existeCorreoOUsuario(string $email, string $username): bool
    {
        $sql = "SELECT COUNT(*) FROM usuarios WHERE LOWER(email) = LOWER(:email) OR LOWER(username) = LOWER(:username)";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':email', trim($email), PDO::PARAM_STR);
        $stmt->bindValue(':username', trim($username), PDO::PARAM_STR);
        $stmt->execute();
        return (int)$stmt->fetchColumn() > 0;
    }

    public function crear(array $datos): int
    {
        $stmtMax = $this->conexion->query("SELECT COALESCE(MAX(id), 0) + 1 FROM usuarios");
        $nextNum = (int)$stmtMax->fetchColumn();
        $codigo = 'USR-' . str_pad((string)$nextNum, 3, '0', STR_PAD_LEFT);

        $sql = "INSERT INTO usuarios (codigo, name, email, username, password_hash, role, phone, status)
                VALUES (:codigo, :name, :email, :username, :password_hash, :role, :phone, :status)";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':codigo', $codigo, PDO::PARAM_STR);
        $stmt->bindValue(':name', $datos['name'], PDO::PARAM_STR);
        $stmt->bindValue(':email', mb_strtolower($datos['email'], 'UTF-8'), PDO::PARAM_STR);
        $stmt->bindValue(':username', mb_strtolower($datos['username'], 'UTF-8'), PDO::PARAM_STR);
        $stmt->bindValue(':password_hash', password_hash($datos['password'], PASSWORD_BCRYPT), PDO::PARAM_STR);
        $stmt->bindValue(':role', self::canonizarRol($datos['role']), PDO::PARAM_STR);
        $stmt->bindValue(':phone', $datos['phone'] ?: null, PDO::PARAM_STR);
        $stmt->bindValue(':status', 'Activo', PDO::PARAM_STR);
        $stmt->execute();

        return (int)$this->conexion->lastInsertId();
    }

    public function actualizarRol(int $id, string $nuevoRol): bool
    {
        $sql = "UPDATE usuarios SET role = :role WHERE id = :id";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':role', self::canonizarRol($nuevoRol), PDO::PARAM_STR);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function alternarEstado(int $id): ?string
    {
        $usuario = $this->obtenerPorId($id);
        if (!$usuario) {
            return null;
        }
        $nuevoEstado = ($usuario['status'] === 'Activo') ? 'Inactivo' : 'Activo';
        $sql = "UPDATE usuarios SET status = :status WHERE id = :id";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':status', $nuevoEstado, PDO::PARAM_STR);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $nuevoEstado;
    }
}
