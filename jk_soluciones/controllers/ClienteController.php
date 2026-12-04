<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Cliente.php';
require_once __DIR__ . '/../models/Auditoria.php';
require_once __DIR__ . '/../models/Cotizacion.php';

class ClienteController
{
    private Cliente $modelo;

    public function __construct()
    {
        $this->modelo = new Cliente();
    }

    public function index(): void
    {
        $usuarioActual = AuthController::requerirAutenticacion();
        $busqueda = trim((string)($_GET['q'] ?? ''));
        $tipo = trim((string)($_GET['tipo'] ?? ''));

        $clientes = $this->modelo->listar([
            'busqueda' => $busqueda,
            'tipo' => $tipo,
        ]);

        $clienteSeleccionado = null;
        if (!empty($_GET['id']) && ctype_digit((string)$_GET['id'])) {
            $clienteSeleccionado = $this->modelo->obtenerPorId((int)$_GET['id']);
        } elseif (!empty($clientes)) {
            $clienteSeleccionado = $clientes[0];
        }

        $cotizacionesCliente = $clienteSeleccionado
            ? $this->modelo->listarCotizacionesCliente((int)$clienteSeleccionado['id'])
            : [];

        $cotModelo = new Cotizacion();
        $conteos = $cotModelo->contarPorEstado();
        $alertas48hCount = $conteos['urgentes_48h'];
        $moduloActivo = 'clientes';

        require __DIR__ . '/../views/layouts/header.php';
        require __DIR__ . '/../views/layouts/sidebar.php';
        require __DIR__ . '/../views/clientes/index.php';
        require __DIR__ . '/../views/layouts/footer.php';
    }

    public function guardar(): void
    {
        $usuarioActual = AuthController::requerirAutenticacion();
        if (!Usuario::tienePermiso($usuarioActual['role'], 'manage_clients')) {
            AuthController::setFlash('error', 'Acceso Denegado', 'Su rol no tiene permisos para registrar clientes.');
            header("Location: index.php?modulo=clientes");
            exit;
        }
        AuthController::verificarCsrf();

        $clientType = trim((string)($_POST['client_type'] ?? 'Empresa / Jurídica'));
        $docType = trim((string)($_POST['document_type'] ?? 'RUC'));
        $docNumber = preg_replace('/\D/', '', trim((string)($_POST['document_number'] ?? '')));
        $name = trim((string)($_POST['name'] ?? ''));
        $phone = preg_replace('/\D/', '', trim((string)($_POST['phone'] ?? '')));
        $email = trim((string)($_POST['email'] ?? ''));
        $address = trim((string)($_POST['address'] ?? ''));
        $district = trim((string)($_POST['district'] ?? 'Lima'));
        $lat = trim((string)($_POST['latitude'] ?? '-12.0464'));
        $lng = trim((string)($_POST['longitude'] ?? '-77.0428'));
        $coords = trim((string)($_POST['coordinates'] ?? ($lat . ', ' . $lng)));
        $contactPerson = trim((string)($_POST['contact_person'] ?? ''));
        $contactPhone = preg_replace('/\D/', '', trim((string)($_POST['contact_phone'] ?? '')));

        if ($name === '' || $address === '') {
            AuthController::setFlash('error', 'Campos Requeridos', 'El nombre o razón social y la dirección son obligatorios.');
            header("Location: index.php?modulo=clientes");
            exit;
        }
        if ($docType === 'DNI' && strlen($docNumber) !== 8) {
            AuthController::setFlash('error', 'DNI Inválido', 'El DNI debe contener exactamente 8 dígitos numéricos.');
            header("Location: index.php?modulo=clientes");
            exit;
        }
        if ($docType === 'RUC' && strlen($docNumber) !== 11) {
            AuthController::setFlash('error', 'RUC Inválido', 'El RUC debe contener exactamente 11 dígitos numéricos.');
            header("Location: index.php?modulo=clientes");
            exit;
        }
        if (strlen($phone) !== 9) {
            AuthController::setFlash('error', 'Teléfono Inválido', 'El teléfono / celular debe tener exactamente 9 dígitos numéricos.');
            header("Location: index.php?modulo=clientes");
            exit;
        }
        if ($this->modelo->existeDocumento($docNumber)) {
            AuthController::setFlash('warning', 'Cliente Duplicado', "Ya existe un cliente registrado con el documento {$docNumber}.");
            header("Location: index.php?modulo=clientes");
            exit;
        }

        $nuevoId = $this->modelo->crear([
            'name' => $name,
            'document_type' => $docType,
            'document_number' => $docNumber,
            'address' => $address,
            'district' => $district,
            'latitude' => is_numeric($lat) ? (float)$lat : -12.0464,
            'longitude' => is_numeric($lng) ? (float)$lng : -77.0428,
            'coordinates' => $coords,
            'phone' => $phone,
            'email' => $email,
            'client_type' => $clientType,
            'contact_person' => $contactPerson,
            'contact_phone' => $contactPhone,
            'is_locked' => 0,
        ]);

        $auditoria = new Auditoria();
        $auditoria->registrar([
            'usuario_id' => $usuarioActual['id'],
            'module' => 'Clientes',
            'category' => $clientType,
            'status' => 'Activo',
            'entity_id' => 'CLI-' . str_pad((string)$nuevoId, 3, '0', STR_PAD_LEFT),
            'user_code' => $usuarioActual['codigo'],
            'user_name' => $usuarioActual['name'],
            'user_role' => $usuarioActual['role'],
            'action' => 'Registro de Nuevo Cliente',
            'detail' => "Cliente: {$name} ({$docType}: {$docNumber}) | Distrito: {$district}",
        ]);

        AuthController::setFlash('success', 'Cliente Registrado', "El cliente {$name} se registró correctamente.");
        header("Location: index.php?modulo=clientes&id=" . $nuevoId);
        exit;
    }

    public function actualizarUbicacion(): void
    {
        $usuarioActual = AuthController::requerirAutenticacion();
        if (!Usuario::tienePermiso($usuarioActual['role'], 'manage_clients')) {
            AuthController::setFlash('error', 'Acceso Denegado', 'No tiene permiso para editar ubicaciones.');
            header("Location: index.php?modulo=clientes");
            exit;
        }
        AuthController::verificarCsrf();

        $idRaw = trim((string)($_POST['cliente_id'] ?? ''));
        if (!ctype_digit($idRaw)) {
            header("Location: index.php?modulo=clientes");
            exit;
        }
        $id = (int)$idRaw;
        $address = trim((string)($_POST['address'] ?? ''));
        $district = trim((string)($_POST['district'] ?? ''));
        $lat = trim((string)($_POST['latitude'] ?? ''));
        $lng = trim((string)($_POST['longitude'] ?? ''));
        $coords = trim((string)($_POST['coordinates'] ?? ($lat . ', ' . $lng)));

        $this->modelo->actualizarUbicacion($id, [
            'address' => $address,
            'district' => $district,
            'latitude' => is_numeric($lat) ? (float)$lat : null,
            'longitude' => is_numeric($lng) ? (float)$lng : null,
            'coordinates' => $coords,
        ]);

        AuthController::setFlash('success', 'Ubicación Actualizada', 'La dirección y coordenadas fueron actualizadas.');
        header("Location: index.php?modulo=clientes&id=" . $id);
        exit;
    }

    public function alternarBloqueo(): void
    {
        $usuarioActual = AuthController::requerirAutenticacion();
        if (!Usuario::tienePermiso($usuarioActual['role'], 'manage_clients')) {
            header("Location: index.php?modulo=clientes");
            exit;
        }
        AuthController::verificarCsrf();

        $idRaw = trim((string)($_POST['cliente_id'] ?? ''));
        if (ctype_digit($idRaw)) {
            $estado = $this->modelo->alternarBloqueo((int)$idRaw);
            $txt = ($estado === 1) ? 'bloqueado' : 'desbloqueado';
            AuthController::setFlash('info', 'Estado de Bloqueo', "El expediente del cliente ha sido {$txt}.");
            header("Location: index.php?modulo=clientes&id=" . $idRaw);
            exit;
        }
        header("Location: index.php?modulo=clientes");
        exit;
    }
}
