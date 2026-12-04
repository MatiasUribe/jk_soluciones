<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Proforma <?= htmlspecialchars($cotizacion['codigo'], ENT_QUOTES, 'UTF-8') ?> | JK Soluciones</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body class="bg-slate-100 p-6 text-slate-900">
<div class="max-w-4xl mx-auto mb-4 flex justify-end gap-2 no-print">
    <button onclick="window.print()" class="px-5 py-2.5 rounded-xl bg-blue-600 text-white text-xs font-bold cursor-pointer">Imprimir / Guardar PDF</button>
    <button onclick="window.close()" class="px-4 py-2.5 rounded-xl bg-white border border-slate-300 text-xs font-bold cursor-pointer">Cerrar</button>
</div>

<div class="max-w-4xl mx-auto bg-white p-8 rounded-2xl border border-slate-200 shadow-sm space-y-6">
    <div class="flex justify-between items-start border-b-2 border-slate-900 pb-5">
        <div>
            <h1 class="text-xl font-black text-slate-900"><?= htmlspecialchars($config['business_name'], ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="text-xs text-slate-600 mt-1">RUC: <?= htmlspecialchars($config['ruc'], ENT_QUOTES, 'UTF-8') ?></p>
            <p class="text-xs text-slate-600"><?= htmlspecialchars($config['address'], ENT_QUOTES, 'UTF-8') ?></p>
            <p class="text-xs text-slate-600">Tel: <?= htmlspecialchars($config['phone'], ENT_QUOTES, 'UTF-8') ?> &bull; <?= htmlspecialchars($config['email'], ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <div class="text-right border-2 border-slate-900 rounded-xl px-5 py-3">
            <div class="text-xs font-bold uppercase text-slate-500">Cotización Comercial</div>
            <div class="text-xl font-black text-blue-900"><?= htmlspecialchars($cotizacion['codigo'], ENT_QUOTES, 'UTF-8') ?></div>
            <div class="text-xs text-slate-500 mt-1">Fecha: <?= htmlspecialchars(substr((string)$cotizacion['created_at'], 0, 10), ENT_QUOTES, 'UTF-8') ?></div>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-4 text-xs bg-slate-50 p-4 rounded-xl border border-slate-200">
        <div>
            <div class="font-bold text-slate-500 uppercase text-[10px]">Cliente</div>
            <div class="font-bold text-sm text-slate-900"><?= htmlspecialchars($cotizacion['client_name'], ENT_QUOTES, 'UTF-8') ?></div>
            <div>DNI/RUC: <?= htmlspecialchars($cotizacion['client_document'], ENT_QUOTES, 'UTF-8') ?></div>
            <div>Teléfono: <?= htmlspecialchars($cotizacion['client_phone'], ENT_QUOTES, 'UTF-8') ?></div>
        </div>
        <div>
            <div class="font-bold text-slate-500 uppercase text-[10px]">Lugar de Instalación / Servicio</div>
            <div class="font-semibold"><?= htmlspecialchars((string)($cotizacion['service_address'] ?: $cotizacion['client_address']), ENT_QUOTES, 'UTF-8') ?></div>
            <div>Distrito: <?= htmlspecialchars((string)($cotizacion['service_district'] ?: 'Lima'), ENT_QUOTES, 'UTF-8') ?></div>
            <div>Asesor: <?= htmlspecialchars($cotizacion['assigned_salesperson'], ENT_QUOTES, 'UTF-8') ?></div>
        </div>
    </div>

    <div class="text-xs">
        <strong>Alcance Técnico:</strong> <?= htmlspecialchars($cotizacion['description'], ENT_QUOTES, 'UTF-8') ?>
    </div>

    <table class="w-full text-left text-xs border-collapse border border-slate-300">
        <thead class="bg-slate-900 text-white">
            <tr>
                <th class="p-2.5 border border-slate-300">#</th>
                <th class="p-2.5 border border-slate-300">Descripción del Equipo / Servicio</th>
                <th class="p-2.5 border border-slate-300 text-center">Cant.</th>
                <th class="p-2.5 border border-slate-300 text-right">P. Unit.</th>
                <th class="p-2.5 border border-slate-300 text-right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($cotizacion['items'] as $idx => $it): ?>
                <tr>
                    <td class="p-2.5 border border-slate-200 text-center"><?= $idx + 1 ?></td>
                    <td class="p-2.5 border border-slate-200">
                        <div class="font-bold"><?= htmlspecialchars($it['product_name'], ENT_QUOTES, 'UTF-8') ?></div>
                        <?php if (!empty($it['description'])): ?>
                            <div class="text-[11px] text-slate-500"><?= htmlspecialchars($it['description'], ENT_QUOTES, 'UTF-8') ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="p-2.5 border border-slate-200 text-center"><?= (float)$it['quantity'] ?></td>
                    <td class="p-2.5 border border-slate-200 text-right">S/ <?= number_format((float)$it['unit_price'], 2) ?></td>
                    <td class="p-2.5 border border-slate-200 text-right font-bold">S/ <?= number_format((float)$it['subtotal'], 2) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="flex justify-end">
        <div class="w-64 space-y-1.5 text-xs border border-slate-300 rounded-xl p-4">
            <div class="flex justify-between"><span>Subtotal:</span><span>S/ <?= number_format((float)$cotizacion['subtotal'], 2) ?></span></div>
            <div class="flex justify-between"><span>IGV:</span><span>S/ <?= number_format((float)$cotizacion['tax_amount'], 2) ?></span></div>
            <div class="flex justify-between text-sm font-black border-t border-slate-300 pt-2"><span>TOTAL GENERAL:</span><span>S/ <?= number_format((float)$cotizacion['total_amount'], 2) ?></span></div>
        </div>
    </div>

    <?php $cond = $cotizacion['conditions_arr']; ?>
    <div class="text-xs border-t border-slate-200 pt-4 space-y-1 text-slate-600">
        <div class="font-bold text-slate-800 uppercase text-[11px]">Condiciones Comerciales</div>
        <div>&bull; Validez de la oferta: <?= (int)($cond['validityDays'] ?? 15) ?> días calendario.</div>
        <div>&bull; Tiempo de entrega e instalación: <?= htmlspecialchars((string)($cond['deliveryTime'] ?? '48 a 72 horas'), ENT_QUOTES, 'UTF-8') ?>.</div>
        <div>&bull; Garantía técnica: <?= (int)($cond['warrantyMonths'] ?? 12) ?> meses contra defectos de fábrica.</div>
        <div>&bull; Forma de pago: <?= htmlspecialchars((string)($cond['paymentTerms'] ?? '50% adelanto y 50% al término'), ENT_QUOTES, 'UTF-8') ?>.</div>
    </div>
</div>
</body>
</html>
