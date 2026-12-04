<?php
declare(strict_types=1);

class Database
{
    private string $host = "localhost";
    private string $dbname = "bd_jk_soluciones";
    private string $username = "root";
    private string $password = "";

    public function conectar(): PDO
    {
        try {
            $dsn = "mysql:host={$this->host};dbname={$this->dbname};charset=utf8mb4";
            $conexion = new PDO($dsn, $this->username, $this->password);
            $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $conexion->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $conexion->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
            return $conexion;
        } catch (PDOException $e) {
            error_log("Error de conexión PDO: " . $e->getMessage());
            throw new RuntimeException("No se pudo conectar con la base de datos del sistema. Verifique que MySQL en XAMPP esté activo e importado 'base_datos.sql'.");
        }
    }
}
