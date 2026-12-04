<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Usuario.php';
require_once __DIR__ . '/../models/Auditoria.php';

class AuthController
{
    private Usuario $modelo;

    public function __construct()
    {
        $this->modelo = new Usuario();
    }

    public static function iniciarSesionSegura(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }

    public static function verificarCsrf(): void
    {
        $token = trim((string)($_POST['csrf_token'] ?? ''));
        if (empty($_SESSION['csrf_token']) || !hash_equals((string)$_SESSION['csrf_token'], $token)) {
            $_SESSION['flash'] = ['type' => 'error', 'title' => 'Sesión Expirada', 'message' => 'Token de seguridad inválido. Intente nuevamente.'];
            header("Location: index.php?modulo=dashboard");
            exit;
        }
    }

    public static function usuarioActual(): ?array
    {
        return $_SESSION['usuario_actual'] ?? null;
    }

    public static function requerirAutenticacion(): array
    {
        $usuario = self::usuarioActual();
        if (!$usuario) {
            header("Location: index.php?modulo=auth&accion=login");
            exit;
        }
        return $usuario;
    }

    public static function fechaValida(string $fecha): bool
    {
        $partes = explode('-', trim($fecha));
        if (count($partes) !== 3) {
            return false;
        }
        return ctype_digit($partes[0]) && ctype_digit($partes[1]) && ctype_digit($partes[2])
            && checkdate((int)$partes[1], (int)$partes[2], (int)$partes[0]);
    }

    public static function setFlash(string $type, string $title, string $message = ''): void
    {
        $_SESSION['flash'] = ['type' => $type, 'title' => $title, 'message' => $message];
    }

    public function login(): void
    {
        if (self::usuarioActual()) {
            header("Location: index.php?modulo=dashboard");
            exit;
        }

        $error = '';
        $usernameInput = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            self::verificarCsrf();
            $usernameInput = trim((string)($_POST['username'] ?? ''));
            $password = (string)($_POST['password'] ?? '');

            if ($usernameInput === '' || $password === '') {
                $error = 'Por favor ingrese su usuario o correo y contraseña.';
            } else {
                $usuario = $this->modelo->buscarPorCredencial($usernameInput);
                if (!$usuario || !password_verify($password, $usuario['password_hash'])) {
                    $error = 'Credenciales incorrectas. Verifique su usuario y contraseña.';
                } elseif ($usuario['status'] !== 'Activo') {
                    $error = 'Esta cuenta se encuentra INACTIVA. Contacte al Administrador.';
                } else {
                    session_regenerate_id(true);
                    $this->modelo->registrarUltimoAcceso((int)$usuario['id']);
                    $_SESSION['usuario_actual'] = [
                        'id' => (int)$usuario['id'],
                        'codigo' => $usuario['codigo'],
                        'name' => $usuario['name'],
                        'email' => $usuario['email'],
                        'username' => $usuario['username'],
                        'role' => Usuario::canonizarRol($usuario['role']),
                        'phone' => $usuario['phone'],
                    ];

                    $auditoria = new Auditoria();
                    $auditoria->registrar([
                        'usuario_id' => (int)$usuario['id'],
                        'module' => 'Sistema',
                        'category' => 'Autenticación',
                        'status' => 'Exitoso',
                        'entity_id' => $usuario['codigo'],
                        'user_code' => $usuario['codigo'],
                        'user_name' => $usuario['name'],
                        'user_role' => Usuario::canonizarRol($usuario['role']),
                        'action' => 'Inicio de Sesión',
                        'detail' => "Acceso exitoso al sistema mediante cuenta {$usuario['username']}.",
                    ]);

                    self::setFlash('success', 'Bienvenido, ' . $usuario['name'], 'Sesión iniciada correctamente.');
                    header("Location: index.php?modulo=dashboard");
                    exit;
                }
            }
        }

        require __DIR__ . '/../views/auth/login.php';
    }

    public function logout(): void
    {
        $usuario = self::usuarioActual();
        if ($usuario) {
            $auditoria = new Auditoria();
            $auditoria->registrar([
                'usuario_id' => $usuario['id'],
                'module' => 'Sistema',
                'category' => 'Autenticación',
                'status' => 'Cerrado',
                'entity_id' => $usuario['codigo'],
                'user_code' => $usuario['codigo'],
                'user_name' => $usuario['name'],
                'user_role' => $usuario['role'],
                'action' => 'Cierre de Sesión',
                'detail' => "Cierre de sesión de {$usuario['username']}.",
            ]);
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        header("Location: index.php?modulo=auth&accion=login");
        exit;
    }
}
