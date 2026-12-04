</main>
</div>

<!-- Modal Global de Confirmación -->
<div id="jk-confirm-modal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs no-print">
    <div class="bg-white rounded-2xl border border-slate-200 max-w-md w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-circle-question text-lg"></i>
            </div>
            <div>
                <h3 class="text-base font-extrabold text-slate-900">Confirmar Acción</h3>
                <p id="jk-confirm-message" class="text-xs text-slate-600 mt-1">¿Está seguro/a de continuar?</p>
            </div>
        </div>
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="cerrarConfirmModal()" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 cursor-pointer">
                Cancelar
            </button>
            <button id="jk-confirm-accept" type="button" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold cursor-pointer">
                Sí, Confirmar
            </button>
        </div>
    </div>
</div>

<!-- Lightbox de Imágenes -->
<div id="jk-lightbox" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4 bg-slate-950/85 no-print" onclick="this.classList.add('hidden')">
    <div class="max-w-3xl w-full bg-white rounded-2xl p-4 space-y-2" onclick="event.stopPropagation()">
        <div class="flex items-center justify-between">
            <span id="jk-lightbox-caption" class="text-xs font-bold text-slate-800"></span>
            <button type="button" onclick="document.getElementById('jk-lightbox').classList.add('hidden')" class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-xs font-bold cursor-pointer">Cerrar</button>
        </div>
        <img id="jk-lightbox-img" src="" alt="Vista previa" class="w-full max-h-[75vh] object-contain rounded-xl bg-slate-50">
    </div>
</div>

<script src="js/app.js"></script>
</body>
</html>
