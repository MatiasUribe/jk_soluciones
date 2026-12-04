(function () {
  const THEME_KEY = 'jk_soluciones_theme';
  const DISTRITOS_PERU = {
    'Santiago de Surco, Lima': [-12.1124, -76.9892],
    'San Isidro, Lima': [-12.0931, -77.0256],
    'Miraflores, Lima': [-12.1228, -77.0298],
    'San Borja, Lima': [-12.0915, -77.0012],
    'La Molina, Lima': [-12.0833, -76.9389],
    'Lima Cercado, Lima': [-12.0464, -77.0428],
    'Los Olivos, Lima': [-11.9912, -77.0715],
    'San Juan de Lurigancho, Lima': [-12.0021, -77.0061],
    'Chorrillos, Lima': [-12.1725, -77.0156],
    'Callao, Callao': [-12.0566, -77.1181],
    'Arequipa, Arequipa': [-16.4090, -71.5375],
    'Trujillo, La Libertad': [-8.1116, -79.0287],
  };

  window.aplicarTema = function (tema) {
    const html = document.documentElement;
    html.setAttribute('data-theme', tema);
    if (tema === 'dark') html.classList.add('dark');
    else html.classList.remove('dark');
    try { localStorage.setItem(THEME_KEY, tema); } catch (e) {}
    document.querySelectorAll('[data-theme-btn]').forEach((btn) => {
      const activo = btn.getAttribute('data-theme-btn') === tema;
      btn.classList.toggle('ring-2', activo);
      btn.classList.toggle('ring-blue-500', activo);
      btn.classList.toggle('bg-blue-50', activo);
    });
  };

  document.addEventListener('DOMContentLoaded', () => {
    let saved = 'light';
    try { saved = localStorage.getItem(THEME_KEY) || 'light'; } catch (e) {}
    window.aplicarTema(saved);

    // Auto-ocultar toast flash
    const toast = document.getElementById('jk-flash-toast');
    if (toast) {
      setTimeout(() => { toast.style.opacity = '0'; setTimeout(() => toast.remove(), 300); }, 4800);
    }

    // Sidebar móvil
    const toggleBtn = document.getElementById('btn-toggle-sidebar');
    const sidebar = document.getElementById('jk-sidebar');
    const backdrop = document.getElementById('jk-sidebar-backdrop');
    if (toggleBtn && sidebar) {
      toggleBtn.addEventListener('click', () => {
        sidebar.classList.toggle('-translate-x-full');
        if (backdrop) backdrop.classList.toggle('hidden');
      });
    }
    if (backdrop && sidebar) {
      backdrop.addEventListener('click', () => {
        sidebar.classList.add('-translate-x-full');
        backdrop.classList.add('hidden');
      });
    }

    // Validación numérica estricta (DNI/RUC/Teléfono)
    document.querySelectorAll('input[data-only-digits]').forEach((input) => {
      input.addEventListener('input', () => {
        const max = parseInt(input.getAttribute('maxlength') || '20', 10);
        input.value = input.value.replace(/\D/g, '').slice(0, max);
      });
    });

    // Confirmación modal global para formularios con data-confirm
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
      form.addEventListener('submit', (e) => {
        if (form.dataset.confirmed === 'true') return;
        e.preventDefault();
        const modal = document.getElementById('jk-confirm-modal');
        const msgEl = document.getElementById('jk-confirm-message');
        const okBtn = document.getElementById('jk-confirm-accept');
        if (!modal || !msgEl || !okBtn) {
          form.dataset.confirmed = 'true';
          form.submit();
          return;
        }
        msgEl.textContent = form.getAttribute('data-confirm') || '¿Está seguro/a de realizar esta acción?';
        modal.classList.remove('hidden');
        const nuevoOk = okBtn.cloneNode(true);
        okBtn.parentNode.replaceChild(nuevoOk, okBtn);
        nuevoOk.addEventListener('click', () => {
          modal.classList.add('hidden');
          form.dataset.confirmed = 'true';
          form.submit();
        });
      });
    });
  });

  window.cerrarConfirmModal = function () {
    const modal = document.getElementById('jk-confirm-modal');
    if (modal) modal.classList.add('hidden');
  };

  window.abrirModal = function (id) {
    const el = document.getElementById(id);
    if (el) el.classList.remove('hidden');
  };

  window.cerrarModal = function (id) {
    const el = document.getElementById(id);
    if (el) el.classList.add('hidden');
  };

  window.abrirLightbox = function (src, title) {
    const modal = document.getElementById('jk-lightbox');
    const img = document.getElementById('jk-lightbox-img');
    const cap = document.getElementById('jk-lightbox-caption');
    if (modal && img) {
      img.src = src;
      if (cap) cap.textContent = title || '';
      modal.classList.remove('hidden');
    }
  };

  window.seleccionarDistritoPeru = function (selectEl, prefix) {
    const distrito = selectEl.value;
    const coords = DISTRITOS_PERU[distrito] || [-12.0464, -77.0428];
    const latInput = document.getElementById(prefix + '_latitude');
    const lngInput = document.getElementById(prefix + '_longitude');
    const coordInput = document.getElementById(prefix + '_coordinates');
    const iframe = document.getElementById(prefix + '_osm_frame');
    if (latInput) latInput.value = coords[0].toFixed(6);
    if (lngInput) lngInput.value = coords[1].toFixed(6);
    if (coordInput) coordInput.value = coords[0].toFixed(6) + ', ' + coords[1].toFixed(6);
    if (iframe) {
      const d = 0.015;
      iframe.src = `https://www.openstreetmap.org/export/embed.html?bbox=${coords[1]-d},${coords[0]-d},${coords[1]+d},${coords[0]+d}&layer=mapnik&marker=${coords[0]},${coords[1]}`;
    }
  };

  // Constructor dinámico de ítems en Cotizaciones
  window.recalcularCotizacion = function () {
    const filas = document.querySelectorAll('.cot-item-row');
    let subtotal = 0;
    filas.forEach((row) => {
      const qty = parseFloat(row.querySelector('.item-qty')?.value || '0');
      const price = parseFloat(row.querySelector('.item-price')?.value || '0');
      const sub = Math.max(0, qty * price);
      subtotal += sub;
      const subSpan = row.querySelector('.item-subtotal');
      if (subSpan) subSpan.textContent = 'S/ ' + sub.toFixed(2);
    });
    const igvCheck = document.getElementById('chk-incluir-igv');
    const igvRate = parseFloat(igvCheck?.getAttribute('data-tax-rate') || '18');
    const igv = (igvCheck && igvCheck.checked) ? subtotal * (igvRate / 100) : 0;
    const total = subtotal + igv;

    const elSub = document.getElementById('cot-subtotal-preview');
    const elIgv = document.getElementById('cot-igv-preview');
    const elTot = document.getElementById('cot-total-preview');
    if (elSub) elSub.textContent = 'S/ ' + subtotal.toFixed(2);
    if (elIgv) elIgv.textContent = 'S/ ' + igv.toFixed(2);
    if (elTot) elTot.textContent = 'S/ ' + total.toFixed(2);
  };

  window.agregarItemCotizacion = function (selectId) {
    const sel = document.getElementById(selectId);
    const tbody = document.getElementById('cot-items-tbody');
    if (!sel || !tbody || !sel.value) return;
    const opt = sel.options[sel.selectedIndex];
    const prodId = sel.value;
    const nombre = opt.getAttribute('data-name') || opt.textContent;
    const precio = parseFloat(opt.getAttribute('data-price') || '0');
    const categoria = opt.getAttribute('data-category') || 'CCTV';
    const unidad = opt.getAttribute('data-unit') || 'Unidad';

    const tr = document.createElement('tr');
    tr.className = 'cot-item-row border-b border-slate-100';
    tr.innerHTML = `
      <td class="py-2 pr-2">
        <input type="hidden" name="item_producto_id[]" value="${prodId}">
        <input type="hidden" name="item_categoria[]" value="${categoria}">
        <input type="hidden" name="item_unidad[]" value="${unidad}">
        <input type="text" name="item_nombre[]" value="${nombre.replace(/"/g, '&quot;')}" required class="w-full px-2.5 py-1.5 text-xs border border-slate-200 rounded-lg">
      </td>
      <td class="py-2 px-2 w-24">
        <input type="number" step="0.01" min="0.01" name="item_cantidad[]" value="1" oninput="recalcularCotizacion()" class="item-qty w-full px-2 py-1.5 text-xs border border-slate-200 rounded-lg text-center">
      </td>
      <td class="py-2 px-2 w-32">
        <input type="number" step="0.01" min="0" name="item_precio[]" value="${precio.toFixed(2)}" oninput="recalcularCotizacion()" class="item-price w-full px-2 py-1.5 text-xs border border-slate-200 rounded-lg text-right">
      </td>
      <td class="py-2 px-2 text-right font-bold text-slate-800 text-xs item-subtotal">S/ ${precio.toFixed(2)}</td>
      <td class="py-2 pl-2 text-center">
        <button type="button" onclick="this.closest('tr').remove(); recalcularCotizacion();" class="text-rose-500 hover:text-rose-700 text-xs font-bold px-2 py-1 cursor-pointer">
          <i class="fa-solid fa-trash"></i>
        </button>
      </td>
    `;
    tbody.appendChild(tr);
    sel.selectedIndex = 0;
    window.recalcularCotizacion();
  };
})();
