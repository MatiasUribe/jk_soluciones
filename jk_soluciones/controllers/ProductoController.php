<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Producto.php';
require_once __DIR__ . '/../models/Auditoria.php';
require_once __DIR__ . '/../models/Cotizacion.php';

class ProductoController
{
    private Producto $modelo;

    public function __construct()
    {
        $this->modelo = new Producto();
    }

    public function index(): void
    {
        $usuarioActual = AuthController::requerirAutenticacion();
        $busqueda = trim((string)($_GET['q'] ?? ''));
        $categoria = trim((string)($_GET['categoria'] ?? 'TODAS'));
        $soloHikvision = !empty($_GET['hikvision']);

        $productos = $this->modelo->listar([
            'busqueda' => $busqueda,
            'categoria' => $categoria,
            'solo_hikvision' => $soloHikvision,
        ]);

        $productoDetalle = null;
        if (!empty($_GET['ver_id']) && ctype_digit((string)$_GET['ver_id'])) {
            $productoDetalle = $this->modelo->obtenerPorId((int)$_GET['ver_id']);
        }

        $cotModelo = new Cotizacion();
        $conteos = $cotModelo->contarPorEstado();
        $alertas48hCount = $conteos['urgentes_48h'];
        $moduloActivo = 'productos';

        require __DIR__ . '/../views/layouts/header.php';
        require __DIR__ . '/../views/layouts/sidebar.php';
        require __DIR__ . '/../views/productos/index.php';
        require __DIR__ . '/../views/layouts/footer.php';
    }

    public function guardar(): void
    {
        $usuarioActual = AuthController::requerirAutenticacion();
        if (!Usuario::tienePermiso($usuarioActual['role'], 'manage_products')) {
            AuthController::setFlash('error', 'Acceso Denegado', 'Su rol no puede modificar el catálogo.');
            header("Location: index.php?modulo=productos");
            exit;
        }
        AuthController::verificarCsrf();

        $idRaw = trim((string)($_POST['producto_id'] ?? ''));
        $name = trim((string)($_POST['name'] ?? ''));
        $category = trim((string)($_POST['category'] ?? 'CCTV'));
        $price = (float)($_POST['default_price'] ?? 0);
        $unit = trim((string)($_POST['unit'] ?? 'Unidad'));
        $description = trim((string)($_POST['description'] ?? ''));
        $sku = trim((string)($_POST['sku'] ?? ''));
        $stockRaw = trim((string)($_POST['stock'] ?? ''));
        $stock = ($stockRaw !== '' && ctype_digit($stockRaw)) ? (int)$stockRaw : null;
        $brand = trim((string)($_POST['brand'] ?? ''));
        $model = trim((string)($_POST['model'] ?? ''));

        if ($name === '' || $price < 0) {
            AuthController::setFlash('error', 'Datos Inválidos', 'Ingrese el nombre y precio válido del producto.');
            header("Location: index.php?modulo=productos");
            exit;
        }

        $rutaImagen = $this->procesarImagenSubida('imagen');

        if ($idRaw !== '' && ctype_digit($idRaw)) {
            $id = (int)$idRaw;
            $this->modelo->actualizar($id, [
                'name' => $name,
                'category' => $category,
                'default_price' => $price,
                'unit' => $unit,
                'description' => $description,
                'sku' => $sku,
                'stock' => $stock,
                'brand' => $brand,
                'model' => $model,
                'active' => 1,
            ]);
            if ($rutaImagen !== null) {
                $this->modelo->actualizarImagen($id, $rutaImagen);
            }
            $accionMsg = 'Actualización de Producto';
        } else {
            $id = $this->modelo->crear([
                'name' => $name,
                'category' => $category,
                'default_price' => $price,
                'supplier_reference_price' => null,
                'unit' => $unit,
                'description' => $description,
                'sku' => $sku,
                'stock' => $stock,
                'brand' => $brand,
                'model' => $model,
                'image_url' => $rutaImagen,
                'specs' => [],
            ]);
            $accionMsg = 'Registro de Nuevo Producto';
        }

        $auditoria = new Auditoria();
        $auditoria->registrar([
            'usuario_id' => $usuarioActual['id'],
            'module' => 'Productos',
            'category' => $category,
            'status' => 'Activo',
            'entity_id' => 'PROD-' . str_pad((string)$id, 3, '0', STR_PAD_LEFT),
            'user_code' => $usuarioActual['codigo'],
            'user_name' => $usuarioActual['name'],
            'user_role' => $usuarioActual['role'],
            'action' => $accionMsg,
            'detail' => "Producto: {$name} | Precio: S/ " . number_format($price, 2) . " | SKU: {$sku}",
        ]);

        AuthController::setFlash('success', $accionMsg, "Se guardó '{$name}' en el catálogo.");
        header("Location: index.php?modulo=productos");
        exit;
    }

    public function subirImagen(): void
    {
        $usuarioActual = AuthController::requerirAutenticacion();
        if (!Usuario::tienePermiso($usuarioActual['role'], 'manage_products')) {
            header("Location: index.php?modulo=productos");
            exit;
        }
        AuthController::verificarCsrf();

        $idRaw = trim((string)($_POST['producto_id'] ?? ''));
        if (ctype_digit($idRaw)) {
            $ruta = $this->procesarImagenSubida('imagen_nueva');
            if ($ruta !== null) {
                $this->modelo->actualizarImagen((int)$idRaw, $ruta);
                AuthController::setFlash('success', 'Imagen Actualizada', 'La imagen del producto se actualizó correctamente.');
            } else {
                AuthController::setFlash('warning', 'Archivo Inválido', 'Seleccione una imagen JPG, PNG o WEBP válida (máx. 5MB).');
            }
        }
        header("Location: index.php?modulo=productos");
        exit;
    }

    private function procesarImagenSubida(string $campo): ?string
    {
        if (empty($_FILES[$campo]['tmp_name']) || $_FILES[$campo]['error'] !== UPLOAD_ERR_OK) {
            return null;
        }
        $file = $_FILES[$campo];
        if ($file['size'] > 5 * 1024 * 1024) {
            return null;
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        $mapa = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!isset($mapa[$mime])) {
            return null;
        }
        $dir = __DIR__ . '/../public/uploads/productos/';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $nombre = 'prod_' . bin2hex(random_bytes(8)) . '.' . $mapa[$mime];
        if (move_uploaded_file($file['tmp_name'], $dir . $nombre)) {
            return 'uploads/productos/' . $nombre;
        }
        return null;
    }
}
