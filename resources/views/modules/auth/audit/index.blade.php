@extends('layouts.app')

@section('title', 'Bitácora de Auditoría')
@section('page_title', 'Bitácora de Auditoría')

@section('content')
    @php
        $todayStr = today()->toDateString();
        $last7Str = today()->subDays(6)->toDateString();
        $last30Str = today()->subDays(29)->toDateString();
        $exportParams = array_filter([
            'q' => $search,
            'category' => $category,
            'user_id' => $userId > 0 ? $userId : null,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ], static fn ($v): bool => $v !== null && $v !== '');
    @endphp

    <div class="space-y-4">
        <x-ui.page-header
            title="Registro Inmutable de Actividad"
            subtitle="Trazabilidad de accesos, cambios de pacientes, historias clínicas, ventas, caja y permisos."
        >
            <x-slot:actions>
                <button
                    type="button"
                    id="btn-toggle-audit-ip"
                    class="vetco-btn vetco-btn-outline text-xs"
                    aria-pressed="false"
                >
                    Mostrar IP
                </button>
                <a
                    href="{{ route('app.audit.export', $exportParams) }}"
                    data-no-progress
                    class="vetco-btn vetco-btn-outline text-xs"
                >
                    Exportar CSV
                </a>
                @if($canPrune)
                    <button
                        type="button"
                        id="btn-open-audit-prune"
                        class="vetco-btn vetco-btn-outline text-xs"
                        style="border-color: var(--status-warn); color: var(--status-warn);"
                    >
                        Depurar antiguos
                    </button>
                @endif
            </x-slot:actions>
        </x-ui.page-header>

        <!-- Tira compacta de periodos rápidos y contador -->
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-1.5" role="navigation" aria-label="Periodos rápidos de auditoría">
                <a
                    href="{{ route('app.audit.index') }}"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold border transition"
                    style="{{ ! $hasFilters ? 'background: var(--brand-primary-soft); border-color: var(--brand-primary); color: var(--brand-primary-light);' : 'background: var(--surface-card); border-color: var(--border-subtle); color: var(--text-secondary);' }}"
                >
                    <span>Todo</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[11px] tabular-nums" style="background: var(--surface-subtle);">{{ number_format($totalAuditCount) }}</span>
                </a>
                <a
                    href="{{ route('app.audit.index', ['date_from' => $todayStr, 'date_to' => $todayStr]) }}"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold border transition"
                    style="{{ $dateFrom === $todayStr && $dateTo === $todayStr ? 'background: var(--brand-primary-soft); border-color: var(--brand-primary); color: var(--brand-primary-light);' : 'background: var(--surface-card); border-color: var(--border-subtle); color: var(--text-secondary);' }}"
                >
                    <span>Hoy</span>
                </a>
                <a
                    href="{{ route('app.audit.index', ['date_from' => $last7Str, 'date_to' => $todayStr]) }}"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold border transition"
                    style="{{ $dateFrom === $last7Str && $dateTo === $todayStr ? 'background: var(--brand-primary-soft); border-color: var(--brand-primary); color: var(--brand-primary-light);' : 'background: var(--surface-card); border-color: var(--border-subtle); color: var(--text-secondary);' }}"
                >
                    <span>Últimos 7 días</span>
                </a>
                <a
                    href="{{ route('app.audit.index', ['date_from' => $last30Str, 'date_to' => $todayStr]) }}"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold border transition"
                    style="{{ $dateFrom === $last30Str && $dateTo === $todayStr ? 'background: var(--brand-primary-soft); border-color: var(--brand-primary); color: var(--brand-primary-light);' : 'background: var(--surface-card); border-color: var(--border-subtle); color: var(--text-secondary);' }}"
                >
                    <span>Últimos 30 días</span>
                </a>
            </div>

            <span class="text-xs font-medium tabular-nums" style="color: var(--text-muted);">
                {{ number_format($logs->total()) }} {{ $logs->total() === 1 ? 'registro encontrado' : 'registros encontrados' }}
            </span>
        </div>

        <!-- Filtros con etiquetas claras -->
        <form method="GET" action="{{ route('app.audit.index') }}" class="vetco-card p-3.5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5 items-end">
            <div class="lg:col-span-3">
                <label for="audit-q" class="block text-[11px] font-semibold mb-1" style="color: var(--text-muted);">Buscar</label>
                <input
                    id="audit-q"
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    class="vetco-input text-xs"
                    placeholder="Usuario, correo, evento o IP..."
                >
            </div>
            <div class="lg:col-span-2">
                <label for="audit-category" class="block text-[11px] font-semibold mb-1" style="color: var(--text-muted);">Módulo</label>
                <select id="audit-category" name="category" class="vetco-input text-xs">
                    <option value="">Todos los módulos</option>
                    @foreach($categories as $catKey => $catLabel)
                        <option value="{{ $catKey }}" @selected($category === $catKey)>{{ $catLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div class="lg:col-span-2">
                <label for="audit-user" class="block text-[11px] font-semibold mb-1" style="color: var(--text-muted);">Usuario</label>
                <select id="audit-user" name="user_id" class="vetco-input text-xs">
                    <option value="">Todos</option>
                    @foreach($staffUsers as $staff)
                        <option value="{{ $staff->id }}" @selected($userId === $staff->id)>{{ $staff->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="lg:col-span-2">
                <label for="audit-date-from" class="block text-[11px] font-semibold mb-1" style="color: var(--text-muted);">Desde</label>
                <input id="audit-date-from" type="date" name="date_from" value="{{ $dateFrom }}" class="vetco-input text-xs">
            </div>
            <div class="lg:col-span-2">
                <label for="audit-date-to" class="block text-[11px] font-semibold mb-1" style="color: var(--text-muted);">Hasta</label>
                <input id="audit-date-to" type="date" name="date_to" value="{{ $dateTo }}" class="vetco-input text-xs">
            </div>
            <div class="lg:col-span-1 flex gap-1.5">
                <button type="submit" class="vetco-btn vetco-btn-primary flex-1 text-xs min-h-[38px] px-2">Filtrar</button>
                @if($hasFilters)
                    <a href="{{ route('app.audit.index') }}" class="vetco-btn vetco-btn-outline text-xs min-h-[38px] px-2" title="Limpiar filtros">✕</a>
                @endif
            </div>
        </form>

        <div class="vetco-card overflow-hidden">
            @if($presentedLogs->isEmpty())
                <div class="p-6">
                    <x-ui.empty-state
                        title="Sin registros de auditoría"
                        description="No hay actividad registrada con los filtros actuales."
                        icon="activity"
                    />
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="vetco-table">
                        <thead>
                            <tr>
                                <th>Fecha y Hora</th>
                                <th>Evento</th>
                                <th>Usuario</th>
                                <th>Entidad</th>
                                <th>Detalle / Cambios</th>
                                <th data-audit-ip-col class="hidden">IP</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($presentedLogs as $row)
                                <tr>
                                    <td class="text-xs tabular-nums whitespace-nowrap">{{ $row['created_at'] }}</td>
                                    <td class="whitespace-nowrap">
                                        <x-ui.badge :tone="$row['event_tone']">{{ $row['event_label'] }}</x-ui.badge>
                                        <div class="text-[10.5px] font-mono mt-0.5" style="color: var(--text-muted);">{{ $row['event_code'] }}</div>
                                    </td>
                                    <td class="text-xs whitespace-nowrap">
                                        <div class="font-semibold">{{ $row['user_name'] }}</div>
                                        @if($row['user_email'])
                                            <div class="text-[11px]" style="color: var(--text-muted);">{{ $row['user_email'] }}</div>
                                        @endif
                                    </td>
                                    <td class="text-xs whitespace-nowrap">
                                        @if($row['entity_url'])
                                            <a href="{{ $row['entity_url'] }}" class="font-semibold hover:underline" style="color: var(--brand-primary-light);">
                                                {{ $row['entity_label'] }} →
                                            </a>
                                        @else
                                            <span class="font-medium">{{ $row['entity_label'] }}</span>
                                        @endif
                                    </td>
                                    <td class="text-xs max-w-md">
                                        @if(count($row['changes']) === 0)
                                            <span style="color: var(--text-muted);">—</span>
                                        @elseif(count($row['changes']) <= 2)
                                            <div class="space-y-1">
                                                @foreach($row['changes'] as $change)
                                                    <div class="leading-snug">
                                                        <span class="font-semibold">{{ $change['field'] }}:</span>
                                                        @if($change['old'] !== null && $change['new'] !== null)
                                                            <span class="line-through opacity-70" style="color: var(--text-muted);">{{ $change['old'] }}</span>
                                                            <span class="mx-1" style="color: var(--text-muted);">→</span>
                                                            <span class="font-medium">{{ $change['new'] }}</span>
                                                        @elseif($change['new'] !== null)
                                                            <span>{{ $change['new'] }}</span>
                                                        @else
                                                            <span style="color: var(--text-muted);">{{ $change['old'] }}</span>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        @else
                                            <details class="group">
                                                <summary class="cursor-pointer font-semibold select-none list-none inline-flex items-center gap-1" style="color: var(--brand-primary-light);">
                                                    <span>Ver {{ count($row['changes']) }} cambios</span>
                                                    <span class="text-[10px] transition group-open:rotate-180">▼</span>
                                                </summary>
                                                <div class="mt-2 space-y-1 rounded-lg border p-2.5" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
                                                    @foreach($row['changes'] as $change)
                                                        <div class="leading-snug">
                                                            <span class="font-semibold">{{ $change['field'] }}:</span>
                                                            @if($change['old'] !== null && $change['new'] !== null)
                                                                <span class="line-through opacity-70" style="color: var(--text-muted);">{{ $change['old'] }}</span>
                                                                <span class="mx-1" style="color: var(--text-muted);">→</span>
                                                                <span class="font-medium">{{ $change['new'] }}</span>
                                                            @elseif($change['new'] !== null)
                                                                <span>{{ $change['new'] }}</span>
                                                            @else
                                                                <span style="color: var(--text-muted);">{{ $change['old'] }}</span>
                                                            @endif
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </details>
                                        @endif
                                    </td>
                                    <td data-audit-ip-col class="hidden text-xs tabular-nums whitespace-nowrap" style="color: var(--text-muted);">{{ $row['ip_address'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if($logs->hasPages())
                    <div class="px-4 py-3 border-t" style="border-color: var(--border-subtle);">
                        {{ $logs->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>

    @if($canPrune)
        <!-- Modal de Depuración Segura con Vista Previa de Rango + Descarga previa -->
        <dialog id="modal-audit-prune" class="vetco-dialog w-[calc(100%-2rem)] max-w-lg p-0">
            <div class="px-5 py-4 border-b flex items-center justify-between" style="border-color: var(--border-subtle); background: var(--surface-subtle);">
                <div>
                    <h3 class="text-sm font-bold">Depurar registros antiguos de auditoría</h3>
                    <p class="text-xs" style="color: var(--text-muted);">Descarga primero tu respaldo CSV antes de eliminar de forma definitiva.</p>
                </div>
                <button type="button" onclick="document.getElementById('modal-audit-prune').close()" class="text-xs px-2 py-1 opacity-70 hover:opacity-100 cursor-pointer" aria-label="Cerrar">✕</button>
            </div>

            <form
                id="form-audit-prune"
                method="POST"
                action="{{ route('app.audit.prune') }}"
                data-confirm="¿Confirmas eliminar definitivamente los registros de auditoría de este rango? Esta acción no se puede deshacer."
                class="p-5 space-y-4"
            >
                @csrf

                <div class="space-y-2">
                    <label for="prune-days-input" class="block text-xs font-semibold" style="color: var(--text-secondary);">
                        Conservar únicamente los últimos (días):
                    </label>
                    <div class="flex flex-wrap items-center gap-2">
                        <input
                            id="prune-days-input"
                            name="days"
                            type="number"
                            min="7"
                            max="3650"
                            step="1"
                            value="90"
                            required
                            class="vetco-input w-28 text-sm font-bold tabular-nums"
                        >
                        <div class="flex flex-wrap gap-1.5">
                            @foreach([30 => '30 días', 90 => '90 días', 180 => '180 días', 365 => '1 año'] as $presetDays => $presetLabel)
                                <button
                                    type="button"
                                    data-prune-preset="{{ $presetDays }}"
                                    class="px-2.5 py-1 rounded-full text-xs font-semibold border cursor-pointer transition hover:opacity-80"
                                    style="background: var(--surface-subtle); border-color: var(--border-strong); color: var(--text-secondary);"
                                >
                                    {{ $presetLabel }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                    <p class="text-[11px]" style="color: var(--text-muted);">
                        Se eliminarán todos los registros anteriores a la fecha de corte (mínimo 7 días conservados por seguridad).
                    </p>
                </div>

                <!-- Vista previa clara del rango exacto a eliminar -->
                <div id="prune-preview-box" class="rounded-xl border p-3.5 space-y-1.5 text-xs" style="background: var(--surface-subtle); border-color: var(--border-strong);">
                    <div id="prune-preview-loading" style="color: var(--text-muted);">Calculando rango de fechas y registros...</div>
                    <div id="prune-preview-content" class="hidden space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span style="color: var(--text-muted);">Fecha de corte (se borra lo anterior a):</span>
                            <strong id="prune-cutoff-label" class="tabular-nums">—</strong>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span style="color: var(--text-muted);">Rango exacto que se eliminará:</span>
                            <strong id="prune-range-label" class="tabular-nums text-right">—</strong>
                        </div>
                        <div class="pt-1.5 border-t flex items-center justify-between gap-2" style="border-color: var(--border-subtle);">
                            <span class="font-semibold">Registros a eliminar:</span>
                            <span id="prune-count-badge" class="px-2.5 py-0.5 rounded-full font-bold tabular-nums text-xs">—</span>
                        </div>
                    </div>
                </div>

                <!-- Flujo de 2 pasos: 1) Respaldar CSV, 2) Eliminar -->
                <div class="space-y-2.5 pt-1">
                    <a
                        id="btn-prune-download-backup"
                        href="{{ route('app.audit.export', ['prune_days' => 90]) }}"
                        data-no-progress
                        class="vetco-btn vetco-btn-outline w-full justify-center text-xs font-semibold"
                    >
                        1. Descargar respaldo CSV de este rango antes de eliminar
                    </a>
                    <p id="prune-backup-done-note" class="hidden text-[11px] font-semibold text-center" style="color: var(--status-ok);">
                        ✓ Respaldo descargado. Ya puedes eliminar con tranquilidad.
                    </p>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t" style="border-color: var(--border-subtle);">
                        <button type="button" onclick="document.getElementById('modal-audit-prune').close()" class="vetco-btn vetco-btn-ghost text-xs">
                            Cancelar
                        </button>
                        <button
                            id="btn-prune-submit"
                            type="submit"
                            disabled
                            class="vetco-btn text-xs font-semibold px-4 text-white disabled:opacity-45 disabled:cursor-not-allowed"
                            style="background: var(--status-danger);"
                        >
                            2. Eliminar definitivamente
                        </button>
                    </div>
                </div>
            </form>
        </dialog>
    @endif

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // 1. Toggle Mostrar / Ocultar columna IP (persistente en localStorage)
            var ipKey = 'vetco_audit_show_ip';
            var btnIp = document.getElementById('btn-toggle-audit-ip');
            var ipCols = document.querySelectorAll('[data-audit-ip-col]');

            function applyIpVisibility(show) {
                ipCols.forEach(function (el) {
                    el.classList.toggle('hidden', !show);
                });
                if (btnIp) {
                    btnIp.textContent = show ? 'Ocultar IP' : 'Mostrar IP';
                    btnIp.setAttribute('aria-pressed', show ? 'true' : 'false');
                }
            }

            var savedShowIp = false;
            try { savedShowIp = localStorage.getItem(ipKey) === '1'; } catch (_) {}
            applyIpVisibility(savedShowIp);

            if (btnIp) {
                btnIp.addEventListener('click', function () {
                    savedShowIp = !savedShowIp;
                    applyIpVisibility(savedShowIp);
                    try { localStorage.setItem(ipKey, savedShowIp ? '1' : '0'); } catch (_) {}
                });
            }

            // 2. Modal de Depuración Segura + Vista Previa en Vivo
            var modal = document.getElementById('modal-audit-prune');
            var btnOpen = document.getElementById('btn-open-audit-prune');
            var daysInput = document.getElementById('prune-days-input');
            var previewLoading = document.getElementById('prune-preview-loading');
            var previewContent = document.getElementById('prune-preview-content');
            var cutoffLabel = document.getElementById('prune-cutoff-label');
            var rangeLabel = document.getElementById('prune-range-label');
            var countBadge = document.getElementById('prune-count-badge');
            var downloadBtn = document.getElementById('btn-prune-download-backup');
            var backupNote = document.getElementById('prune-backup-done-note');
            var submitBtn = document.getElementById('btn-prune-submit');
            var previewUrlBase = @js(route('app.audit.prune.preview'));
            var debounceTimer = null;

            async function loadPrunePreview() {
                if (!daysInput || !previewLoading || !previewContent) return;
                var days = parseInt(daysInput.value || '90', 10);
                if (isNaN(days) || days < 7) days = 7;
                if (days > 3650) days = 3650;

                previewLoading.textContent = 'Calculando rango de fechas y registros...';
                previewLoading.classList.remove('hidden');
                previewContent.classList.add('hidden');
                if (submitBtn) submitBtn.disabled = true;
                if (backupNote) backupNote.classList.add('hidden');

                try {
                    var doFetch = typeof window.vetcoFetch === 'function' ? window.vetcoFetch : fetch;
                    var res = await doFetch(previewUrlBase + '?days=' + encodeURIComponent(days), {
                        headers: { Accept: 'application/json' }
                    });
                    if (!res.ok) throw new Error('HTTP ' + res.status);
                    var data = await res.json();

                    if (cutoffLabel) cutoffLabel.textContent = data.cutoff_label || '—';
                    if (downloadBtn && data.export_url) downloadBtn.href = data.export_url;

                    if (data.count > 0) {
                        if (rangeLabel) rangeLabel.textContent = 'Del ' + data.oldest_label + ' al ' + data.newest_label;
                        if (countBadge) {
                            countBadge.textContent = Number(data.count).toLocaleString('es-MX') + ' registros';
                            countBadge.style.background = 'var(--status-danger-bg)';
                            countBadge.style.color = 'var(--status-danger)';
                        }
                        if (downloadBtn) downloadBtn.classList.remove('pointer-events-none', 'opacity-45');
                        if (submitBtn) submitBtn.disabled = false;
                    } else {
                        if (rangeLabel) rangeLabel.textContent = 'Ningún registro en este rango';
                        if (countBadge) {
                            countBadge.textContent = '0 registros';
                            countBadge.style.background = 'var(--status-ok-bg)';
                            countBadge.style.color = 'var(--status-ok)';
                        }
                        if (downloadBtn) downloadBtn.classList.add('pointer-events-none', 'opacity-45');
                        if (submitBtn) submitBtn.disabled = true;
                    }

                    previewLoading.classList.add('hidden');
                    previewContent.classList.remove('hidden');
                } catch (_) {
                    previewLoading.textContent = 'No se pudo consultar la vista previa. Intenta de nuevo.';
                }
            }

            if (btnOpen && modal) {
                btnOpen.addEventListener('click', function () {
                    modal.showModal();
                    loadPrunePreview();
                });
            }

            if (daysInput) {
                daysInput.addEventListener('input', function () {
                    clearTimeout(debounceTimer);
                    debounceTimer = setTimeout(loadPrunePreview, 320);
                });
            }

            document.querySelectorAll('[data-prune-preset]').forEach(function (chip) {
                chip.addEventListener('click', function () {
                    if (!daysInput) return;
                    daysInput.value = chip.getAttribute('data-prune-preset') || '90';
                    loadPrunePreview();
                });
            });

            if (downloadBtn && backupNote) {
                downloadBtn.addEventListener('click', function () {
                    backupNote.classList.remove('hidden');
                });
            }
        });
    </script>
@endsection
