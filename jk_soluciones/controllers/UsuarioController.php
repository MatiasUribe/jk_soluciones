<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Usuario.php';
require_once __DIR__ . '/../models/Cotizacion.php';
require_once __DIR__ . '/../models/Auditoria.php';

class UsuarioController
{
    private Usuario $modelo;

    public function __construct()
    {
        $this->modelo = new Usuario();
    }

    public function index(): void
    {
        $usuarioActual = AuthController::requerirAutenticacion();
        $tab = trim((string)($_GET['tab'] ?? 'lista'));
        $busqueda = trim((string)($_GET['q'] ?? ''));

        $usuarios = $this->modelo->listar(['busqueda' => $busqueda]);
        $matrizPermisos = Usuario::matrizPermisos();

        $conteos = (new Cotizacion())->contarPorEstado();
        $alertas48hCount = $conteos['urgentes_48h'];
        $moduloActivo = 'usuarios';

        require __DIR__ . '/../views/layouts/header.php';
        require __DIR__ . '/../views/layouts/sidebar.php';
        require __DIR__ . '/../views/usuarios/index.php';
        require __DIR__ . '/../views/layouts/footer.php';
    }

    public function guardar(): void
    {
        $usuarioActual = AuthController::requerirAutenticacion();
        if (!Usuario::tienePermiso($usuarioActual['role'], 'manage_users')) {
            AuthController::setFlash('error', 'Acceso Denegado', 'Solo el Administrador puede crear usuarios.');
            header("Location: index.php?modulo=usuarios");
            exit;
        }
        AuthController::verificarCsrf();

        $name = trim((string)($_POST['name'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $role = trim((string)($_POST['role'] ?? 'VENDEDOR'));
        $phone = preg_replace('/\D/', '', trim((string)($_POST['phone'] ?? '')));

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen(trim($password)) < 6) {
            AuthController::setFlash('warning', 'Datos Inválidos', 'Ingrese nombre, correo válido y contraseña de al menos 6 caracteres.');
            header("Location: index.php?modulo=usuarios");
            exit;
        }
        if ($username === '') {
            $username = explode('@', $email)[0];
        }
        if ($this->modelo->existeCorreoOUsuario($email, $username)) {
            AuthController::setFlash('error', 'Usuario Existente', 'El correo o nombre de usuario ya se encuentra registrado.');
            header("Location: index.php?modulo=usuarios");
            exit;
        }

        $nuevoId = $this->modelo->crear([
            'name' => $name,
            'email' => $email,
            'username' => $username,
            'password' => $password,
            'role' => $role,
            'phone' => $phone,
        ]);

        $auditoria = new Auditoria();
        $auditoria->registrar([
            'usuario_id' => $usuarioActual['id'],
            'module' => 'Usuarios',
            'category' => $role,
            'status' => 'Activo',
            'entity_id' => 'USR-' . str_pad((string)$nuevoId, 3, '0', STR_PAD_LEFT),
            'user_code' => $usuarioActual['codigo'],
            'user_name' => $usuarioActual['name'],
            'user_role' => $usuarioActual['role'],
            'action' => 'Creación de Cuenta de Usuario',
            'detail' => "Usuario: {$name} ({$username}) | Rol asignado: {$role}",
        ]);

        AuthController::setFlash('success', 'Usuario Registrado', "La cuenta para {$name} ha sido creada.");
        header("Location: index.php?modulo=usuarios");
        exit;
    }

    public function cambiarRol(): void
    {
        $usuarioActual = AuthController::requerirAutenticacion();
        if (!Usuario::tienePermiso($usuarioActual['role'], 'manage_users')) {
            header("Location: index.php?modulo=usuarios");
            exit;
        }
        AuthController::verificarCsrf();

        $idRaw = trim((string)($_POST['usuario_id'] ?? ''));
        $rol = trim((string)($_POST['role'] ?? ''));
        if (ctype_digit($idRaw) && $rol !== '') {
            $this->modelo->actualizarRol((int)$idRaw, $rol);
            AuthController::setFlash('success', 'Rol Actualizado', 'Se actualizó el perfil de permisos del usuario.');
        }
        header("Location: index.php?modulo=usuarios");
        exit;
    }

    public function alternarEstado(): void
    {
        $usuarioActual = AuthController::requerirAutenticacion();
        if (!Usuario::tienePermiso($usuarioActual['role'], 'manage_users')) {
            header("Location: index.php?modulo=usuarios");
            exit;
        }
        AuthController::verificarCsrf();

        $idRaw = trim((string)($_POST['usuario_id'] ?? ''));
        if (ctype_digit($idRaw) && (int)$idRaw !== (int)$usuarioActual['id']) {
            $nuevo = $this->modelo->alternarEstado((int)$idRaw);
            AuthController::setFlash('info', 'Estado Actualizado', "El usuario pasó a estado {$nuevo}.");
        }
        header("Location: index.php?modulo=usuarios");
        exit;
    }
}
