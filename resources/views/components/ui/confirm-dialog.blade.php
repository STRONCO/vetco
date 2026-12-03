<dialog id="vetco-confirm-dialog" class="vetco-dialog max-w-md w-[calc(100%-2rem)]" aria-labelledby="vetco-confirm-title">
    <div class="p-6 space-y-4">
        <div class="flex items-start gap-3">
            <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl shrink-0" style="background: var(--status-danger-bg); color: var(--status-danger);">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
            </span>
            <div class="space-y-1">
                <h3 id="vetco-confirm-title" class="text-base font-bold">Confirmar acción</h3>
                <p id="vetco-confirm-message" class="text-sm" style="color: var(--text-secondary);">¿Deseas continuar con esta acción?</p>
            </div>
        </div>
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" id="vetco-confirm-cancel" class="vetco-btn vetco-btn-outline text-xs">Cancelar</button>
            <button type="button" id="vetco-confirm-ok" class="vetco-btn vetco-btn-danger text-xs">Confirmar</button>
        </div>
    </div>
</dialog>
