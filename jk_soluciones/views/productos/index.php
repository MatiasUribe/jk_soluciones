<div class="space-y-6 pb-10">
    <!-- Header -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="text-xs font-bold text-blue-600 uppercase tracking-wider flex items-center gap-2">
                <i class="fa-solid fa-boxes-stacked"></i><span>Catálogo de Equipos y Servicios</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 mt-1">Productos y Soluciones Técnicas (<?= count($productos) ?>)</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Equipos Hikvision, Dahua, ZKTeco, cableado estructurado e instalación certificada.</p>
        </div>
        <?php if (Usuario::tienePermiso($usuarioActual['role'], 'manage_products')): ?>
            <button type="button" onclick="abrirModal('modal-nuevo-producto')" class="px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-bold cursor-pointer">
                + Nuevo Producto / Servicio
            </button>
        <?php endif; ?>
    </div>

    <!-- Filtros -->
    <form method="GET" action="index.php" class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs flex flex-wrap items-center gap-3">
        <input type="hidden" name="modulo" value="productos">
        <div class="relative flex-1 min-w-[220px]">
            <i class="fa-solid fa-magnifying-glass text-slate-400 absolute left-3.5 top-3 text-xs"></i>
            <input type="text" name="q" value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>" placeholder="Buscar por nombre, SKU, código o marca..."
                   class="w-full pl-9 pr-4 py-2 text-xs sm:text-sm border border-slate-200 rounded-xl">
        </div>
        <select name="categoria" class="px-3 py-2 text-xs sm:text-sm border border-slate-200 rounded-xl">
            <option value="TODAS">Todas las Categorías</option>
            <?php foreach (['CCTV', 'Alarmas', 'Control de Acceso', 'Redes y Cableado', 'Servicios'] as $cat): ?>
                <option value="<?= $cat ?>" <?= $categoria === $cat ? 'selected' : '' ?>><?= $cat ?></option>
            <?php endforeach; ?>
        </select>
        <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer">
            <input type="checkbox" name="hikvision" value="1" <?= $soloHikvision ? 'checked' : '' ?>>
            <span>Solo Hikvision</span>
        </label>
        <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold cursor-pointer">Aplicar</button>
    </form>

    <!-- Grid de Productos -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
        <?php foreach ($productos as $prod): ?>
            <?php $imgSrc = $prod['image_url'] ?: 'assets/images/hikvision_cctv_kit_1792896054355.jpg'; ?>
            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-2xs flex flex-col">
                <div class="relative h-44 bg-slate-100 overflow-hidden group">
                    <img src="<?= htmlspecialchars($imgSrc, ENT_QUOTES, 'UTF-8') ?>"
                         alt="<?= htmlspecialchars($prod['name'], ENT_QUOTES, 'UTF-8') ?>"
                         onclick="abrirLightbox('<?= htmlspecialchars($imgSrc, ENT_QUOTES, 'UTF-8') ?>', '<?= htmlspecialchars($prod['name'], ENT_QUOTES, 'UTF-8') ?>')"
                         class="w-full h-full object-cover cursor-zoom-in group-hover:scale-105 transition-transform duration-300">
                    <span class="absolute top-2.5 left-2.5 px-2 py-0.5 rounded-md bg-slate-900/80 text-white font-mono text-[10px] font-bold">
                        <?= htmlspecialchars($prod['codigo'], ENT_QUOTES, 'UTF-8') ?>
                    </span>
                    <span class="absolute top-2.5 right-2.5 px-2 py-0.5 rounded-md bg-blue-600 text-white text-[10px] font-bold">
                        <?= htmlspecialchars($prod['category'], ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </div>

                <div class="p-4 flex-1 flex flex-col justify-between space-y-3">
                    <div>
                        <div class="text-[11px] font-bold text-slate-400">
                            <?= htmlspecialchars((string)($prod['brand'] ?: 'JK Soluciones'), ENT_QUOTES, 'UTF-8') ?>
                            <?php if (!empty($prod['sku'])): ?> &bull; SKU: <?= htmlspecialchars($prod['sku'], ENT_QUOTES, 'UTF-8') ?><?php endif; ?>
                        </div>
                        <h3 class="text-sm font-extrabold text-slate-900 mt-1 line-clamp-2"><?= htmlspecialchars($prod['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                        <p class="text-xs text-slate-500 mt-1 line-clamp-2"><?= htmlspecialchars($prod['description'], ENT_QUOTES, 'UTF-8') ?></p>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between">
                        <div>
                            <div class="text-[10px] text-slate-400 font-semibold">Precio Unitario</div>
                            <div class="text-base font-black text-blue-700">S/ <?= number_format((float)$prod['default_price'], 2) ?></div>
                        </div>
                        <a href="index.php?modulo=productos&ver_id=<?= (int)$prod['id'] ?>" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold">
                            Ver Ficha
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Modal Detalle Producto -->
<?php if ($productoDetalle): ?>
<div id="modal-detalle-producto" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 overflow-y-auto">
    <div class="bg-white rounded-2xl border border-slate-200 max-w-2xl w-full p-6 space-y-4 my-8">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="text-base font-extrabold text-slate-900"><?= htmlspecialchars($productoDetalle['codigo'] . ' — ' . $productoDetalle['name'], ENT_QUOTES, 'UTF-8') ?></h3>
            <a href="index.php?modulo=productos" class="text-slate-400 hover:text-slate-700"><i class="fa-solid fa-xmark"></i></a>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <img src="<?= htmlspecialchars($productoDetalle['image_url'] ?: 'assets/images/hikvision_cctv_kit_1792896054355.jpg', ENT_QUOTES, 'UTF-8') ?>" class="w-full h-56 object-cover rounded-xl border border-slate-200">
            <div class="space-y-2 text-xs">
                <div><span class="font-bold text-slate-500">Categoría:</span> <?= htmlspecialchars($productoDetalle['category'], ENT_QUOTES, 'UTF-8') ?></div>
                <div><span class="font-bold text-slate-500">Marca / Modelo:</span> <?= htmlspecialchars((string)($productoDetalle['brand'] ?: '-'), ENT_QUOTES, 'UTF-8') ?> / <?= htmlspecialchars((string)($productoDetalle['model'] ?: '-'), ENT_QUOTES, 'UTF-8') ?></div>
                <div><span class="font-bold text-slate-500">SKU:</span> <?= htmlspecialchars((string)($productoDetalle['sku'] ?: '-'), ENT_QUOTES, 'UTF-8') ?></div>
                <div><span class="font-bold text-slate-500">Unidad:</span> <?= htmlspecialchars($productoDetalle['unit'], ENT_QUOTES, 'UTF-8') ?></div>
                <div><span class="font-bold text-slate-500">Stock:</span> <?= $productoDetalle['stock'] !== null ? (int)$productoDetalle['stock'] . ' uds.' : 'Bajo pedido' ?></div>
                <div class="text-lg font-black text-blue-700 pt-1">S/ <?= number_format((float)$productoDetalle['default_price'], 2) ?></div>
                <p class="text-slate-600 pt-1"><?= htmlspecialchars($productoDetalle['description'], ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        </div>
        <?php if (Usuario::tienePermiso($usuarioActual['role'], 'manage_products')): ?>
            <form method="POST" action="index.php?modulo=productos&accion=subir_imagen" enctype="multipart/form-data" class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex flex-wrap items-center gap-3 text-xs">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="producto_id" value="<?= (int)$productoDetalle['id'] ?>">
                <span class="font-bold text-slate-700">Actualizar Imagen:</span>
                <input type="file" name="imagen_nueva" accept="image/png,image/jpeg,image/webp" required class="text-xs">
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-900 text-white font-bold cursor-pointer">Subir Foto</button>
            </form>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<!-- Modal Nuevo Producto -->
<div id="modal-nuevo-producto" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4 bg-slate-950/60 overflow-y-auto">
    <div class="bg-white rounded-2xl border border-slate-200 max-w-xl w-full p-6 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="text-base font-extrabold text-slate-900">Registrar Nuevo Producto o Servicio</h3>
            <button type="button" onclick="cerrarModal('modal-nuevo-producto')" class="text-slate-400 hover:text-slate-700 cursor-pointer"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" action="index.php?modulo=productos&accion=guardar" enctype="multipart/form-data" class="space-y-3 text-xs">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
            <div>
                <label class="block font-bold text-slate-700 mb-1">Nombre del Producto / Servicio *</label>
                <input type="text" name="name" required class="w-full px-3 py-2 border border-slate-300 rounded-xl">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Categoría</label>
                    <select name="category" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                        <option value="CCTV">CCTV</option>
                        <option value="Alarmas">Alarmas</option>
                        <option value="Control de Acceso">Control de Acceso</option>
                        <option value="Redes y Cableado">Redes y Cableado</option>
                        <option value="Servicios">Servicios</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Precio Unitario (S/) *</label>
                    <input type="number" step="0.01" min="0" name="default_price" required class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                </div>
            </div>
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Unidad</label>
                    <input type="text" name="unit" value="Unidad" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">SKU</label>
                    <input type="text" name="sku" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Stock</label>
                    <input type="number" min="0" name="stock" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Marca</label>
                    <input type="text" name="brand" placeholder="Hikvision" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Imagen (JPG/PNG)</label>
                    <input type="file" name="imagen" accept="image/png,image/jpeg,image/webp" class="w-full text-xs">
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Descripción Técnica</label>
                <textarea name="description" rows="3" class="w-full px-3 py-2 border border-slate-300 rounded-xl"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="cerrarModal('modal-nuevo-producto')" class="px-4 py-2 rounded-xl border border-slate-200 font-bold text-slate-600 cursor-pointer">Cancelar</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-blue-600 text-white font-bold cursor-pointer">Guardar Producto</button>
            </div>
        </form>
    </div>
</div>
