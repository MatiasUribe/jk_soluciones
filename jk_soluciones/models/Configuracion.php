<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class Configuracion
{
    private PDO $conexion;

    public function __construct()
    {
        $db = new Database();
        $this->conexion = $db->conectar();
    }

    public function obtener(): array
    {
        $sql = "SELECT * FROM configuracion WHERE codigo = :cod LIMIT 1";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':cod', 'default', PDO::PARAM_STR);
        $stmt->execute();
        $fila = $stmt->fetch();

        if (!$fila) {
            return [
                'business_name' => 'JK Soluciones y Servicios Asociados E.I.R.L.',
                'ruc' => '20554891234',
                'address' => 'Av. Los Próceres 452, Santiago de Surco, Lima - Perú',
                'phone' => '(01) 489-1234 / 987-654-321',
                'email' => 'contacto@jksoluciones.pe',
                'website' => 'https://jksoluciones.pe',
                'tax_percentage' => 18.00,
                'proforma_validity_days' => 15,
                'advance_minimum_percentage' => 50.00,
                'urgent_alert_hours' => 48,
            ];
        }
        return $fila;
    }

    public function guardar(array $datos): bool
    {
        $sql = "UPDATE configuracion
                SET business_name = :business_name,
                    ruc = :ruc,
                    address = :address,
                    phone = :phone,
                    email = :email,
                    website = :website,
                    tax_percentage = :tax_percentage,
                    proforma_validity_days = :proforma_validity_days,
                    advance_minimum_percentage = :advance_minimum_percentage,
                    urgent_alert_hours = :urgent_alert_hours
                WHERE codigo = :cod";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':business_name', $datos['business_name'], PDO::PARAM_STR);
        $stmt->bindValue(':ruc', $datos['ruc'], PDO::PARAM_STR);
        $stmt->bindValue(':address', $datos['address'], PDO::PARAM_STR);
        $stmt->bindValue(':phone', $datos['phone'], PDO::PARAM_STR);
        $stmt->bindValue(':email', $datos['email'], PDO::PARAM_STR);
        $stmt->bindValue(':website', $datos['website'] ?: null, PDO::PARAM_STR);
        $stmt->bindValue(':tax_percentage', (float)$datos['tax_percentage']);
        $stmt->bindValue(':proforma_validity_days', (int)$datos['proforma_validity_days'], PDO::PARAM_INT);
        $stmt->bindValue(':advance_minimum_percentage', (float)$datos['advance_minimum_percentage']);
        $stmt->bindValue(':urgent_alert_hours', (int)$datos['urgent_alert_hours'], PDO::PARAM_INT);
        $stmt->bindValue(':cod', 'default', PDO::PARAM_STR);
        return $stmt->execute();
    }
}
