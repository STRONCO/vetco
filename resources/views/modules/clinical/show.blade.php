@extends('layouts.app')

@section('title', $record->record_number.' — '.$record->patient?->name)
@section('page_title', 'Historia Clínica '.$record->record_number)

@section('content')
    @php
        $organLabels = collect(config('vetco.organ_systems'))->keyBy('key');
        $examLabels = collect(config('vetco.complementary_exams'))->keyBy('key');
        $abnormalOrgans = $record->organAssessments->where('status', 'AN');
    @endphp

    <div class="space-y-6">
        <!-- Cabecera de acciones -->
        <div class="vetco-card p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-mono text-sm font-extrabold" style="color: var(--brand-primary);">{{ $record->record_number }}</span>
                    <span class="vetco-badge" style="background: var(--surface-elevated); color: var(--text-secondary);">{{ $record->consultation_date->format('d/m/Y') }}</span>
                    @if($record->is_shared_with_owner)
                        <span class="vetco-badge" style="background: var(--status-ok-bg); color: var(--status-ok);">Compartida en Portal</span>
                    @endif
                    @if($abnormalOrgans->isNotEmpty())
                        <span class="vetco-badge" style="background: var(--status-danger-bg); color: var(--status-danger);">{{ $abnormalOrgans->count() }} hallazgos AN</span>
                    @endif
                </div>
                <h2 class="text-xl font-bold">
                    <a href="{{ route('app.patients.show', $record->patient_id) }}" class="hover:underline">{{ $record->patient?->name }}</a>
                    <span class="text-sm font-normal" style="color: var(--text-muted);">({{ $record->patient?->species }} {{ $record->patient?->breed ? '· '.$record->patient->breed : '' }})</span>
                </h2>
                <p class="text-xs" style="color: var(--text-secondary);">
                    Propietario: <strong>{{ $record->owner?->full_name }}</strong> ({{ $record->owner?->phone }}) · Médico: <strong>{{ $record->vet_name_snapshot }}</strong> ({{ $record->vet_license_snapshot }})
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                @can('update', $record)
                    <a href="{{ route('app.clinical.edit', $record) }}" class="vetco-btn vetco-btn-outline text-xs">Editar Historia</a>
                @endcan
                @can('print', $record)
                    <a href="{{ route('app.clinical.print', $record) }}" target="_blank" class="vetco-btn vetco-btn-primary text-xs">Imprimir Formato VETCO</a>
                @endcan
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Columna clínica principal (8 secciones) -->
            <div class="lg:col-span-2 space-y-5">
                <section class="vetco-card p-5 space-y-3">
                    <h3 class="text-sm font-bold uppercase tracking-wider" style="color: var(--brand-primary);">Motivo y Diagnóstico</h3>
                    <div class="space-y-2 text-sm">
                        <div><strong>Motivo de consulta:</strong> <p class="mt-0.5 whitespace-pre-line" style="color: var(--text-secondary);">{{ $record->chief_complaint }}</p></div>
                        @if($record->final_diagnosis)
                            <div class="rounded-xl p-3 border" style="background: var(--brand-primary-soft); border-color: color-mix(in srgb, var(--brand-primary) 30%, transparent);">
                                <strong class="text-xs uppercase block">Diagnóstico Final</strong>
                                <p class="font-semibold mt-0.5">{{ $record->final_diagnosis }}</p>
                            </div>
                        @endif
                    </div>
                </section>

                <section class="vetco-card p-5 space-y-3">
                    <h3 class="text-sm font-bold uppercase tracking-wider" style="color: var(--brand-primary);">Constantes y Examen Físico</h3>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-xs">
                        <div class="rounded-lg p-2.5 border" style="background: var(--surface-subtle); border-color: var(--border-subtle);"><span style="color: var(--text-muted);">Peso</span><strong class="block text-sm">{{ $record->patient_weight_kg ? $record->patient_weight_kg.' kg' : '—' }}</strong></div>
                        <div class="rounded-lg p-2.5 border" style="background: var(--surface-subtle); border-color: var(--border-subtle);"><span style="color: var(--text-muted);">F. Resp</span><strong class="block text-sm">{{ $record->vital_fr ? $record->vital_fr.' /rpm' : '—' }}</strong></div>
                        <div class="rounded-lg p-2.5 border" style="background: var(--surface-subtle); border-color: var(--border-subtle);"><span style="color: var(--text-muted);">F. Card</span><strong class="block text-sm">{{ $record->vital_fc ? $record->vital_fc.' /lpm' : '—' }}</strong></div>
                        <div class="rounded-lg p-2.5 border" style="background: var(--surface-subtle); border-color: var(--border-subtle);"><span style="color: var(--text-muted);">Temp</span><strong class="block text-sm">{{ $record->vital_temp ? $record->vital_temp.' °C' : '—' }}</strong></div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 pt-2 text-xs">
                        @foreach($record->organAssessments as $org)
                            <div class="flex items-center justify-between px-2.5 py-1.5 rounded-lg border" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
                                <span class="truncate">{{ $organLabels[$org->system_key]['label'] ?? $org->system_key }}</span>
                                <span class="vetco-badge text-[10px] py-0 px-1.5" style="background: {{ $org->status === 'AN' ? 'var(--status-danger-bg)' : ($org->status === 'N' ? 'var(--status-ok-bg)' : 'var(--surface-elevated)') }}; color: {{ $org->status === 'AN' ? 'var(--status-danger)' : ($org->status === 'N' ? 'var(--status-ok)' : 'var(--text-muted)') }};">{{ $org->status }}</span>
                            </div>
                        @endforeach
                    </div>

                    @if($record->organ_findings)
                        <div class="text-xs pt-1"><strong>Hallazgos:</strong> <p class="mt-0.5 whitespace-pre-line" style="color: var(--text-secondary);">{{ $record->organ_findings }}</p></div>
                    @endif
                </section>

                @if($record->problems->isNotEmpty() || $record->complementaryExams->isNotEmpty())
                    <section class="vetco-card p-5 space-y-4">
                        @if($record->problems->isNotEmpty())
                            <div>
                                <h3 class="text-sm font-bold uppercase tracking-wider mb-2" style="color: var(--brand-primary);">Problemas y Diagnósticos Diferenciales</h3>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                                    @foreach($record->problems as $prob)
                                        <div class="p-2.5 rounded-lg border" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
                                            <strong>{{ $prob->problem_description ?: '—' }}</strong>
                                            <div style="color: var(--text-muted);">Dif: {{ $prob->differential_diagnosis ?: '—' }}</div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @if($record->complementaryExams->isNotEmpty())
                            <div>
                                <h3 class="text-sm font-bold uppercase tracking-wider mb-2" style="color: var(--brand-primary);">Exámenes Complementarios</h3>
                                <div class="flex flex-wrap gap-2 text-xs">
                                    @foreach($record->complementaryExams as $ex)
                                        <span class="vetco-badge py-1 px-2.5" style="background: var(--status-info-bg); color: var(--status-info);">
                                            {{ $examLabels[$ex->exam_key]['label'] ?? $ex->exam_key }}{{ $ex->notes ? ': '.$ex->notes : '' }}
                                        </span>
                                    @endforeach
                                </div>
                                @if($record->diagnostic_test_findings)
                                    <p class="mt-2 text-xs whitespace-pre-line" style="color: var(--text-secondary);">{{ $record->diagnostic_test_findings }}</p>
                                @endif
                            </div>
                        @endif
                    </section>
                @endif

                <section class="vetco-card p-5 space-y-3">
                    <h3 class="text-sm font-bold uppercase tracking-wider" style="color: var(--brand-primary);">Plan Terapéutico / Tratamientos</h3>
                    @if($record->treatments->isEmpty())
                        <p class="text-xs" style="color: var(--text-muted);">Sin medicamentos formulados.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs border-collapse">
                                <thead>
                                    <tr class="border-b" style="border-color: var(--border-subtle); color: var(--text-muted);">
                                        <th class="py-2 pr-3">Producto Base</th>
                                        <th class="py-2 pr-3">Dosis</th>
                                        <th class="py-2 pr-3">Presentación</th>
                                        <th class="py-2 pr-3">Vía</th>
                                        <th class="py-2">Frecuencia / Duración</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y" style="border-color: var(--border-subtle);">
                                    @foreach($record->treatments as $tr)
                                        <tr>
                                            <td class="py-2 pr-3 font-semibold">{{ $tr->base_product }}</td>
                                            <td class="py-2 pr-3">{{ $tr->basic_dosage ?: '—' }}</td>
                                            <td class="py-2 pr-3">{{ $tr->presentation ?: '—' }}</td>
                                            <td class="py-2 pr-3">{{ $tr->administration_route ?: '—' }}</td>
                                            <td class="py-2">{{ $tr->frequency_duration ?: '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>

                <!-- ANEXOS Y NOTAS DE EVOLUCIÓN -->
                <section class="vetco-card p-5 space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-base font-bold">Anexos y Notas de Evolución ({{ $record->notes->count() }})</h3>
                    </div>

                    @can('manageNotes', $record)
                        <form method="POST" action="{{ route('app.clinical.notes.store', $record) }}" class="rounded-xl p-4 border space-y-3" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
                            @csrf
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <select name="note_type" required class="vetco-input text-xs">
                                    @foreach(\App\Modules\Clinical\Models\ClinicalRecordNote::TYPES as $ntKey => $ntLabel)
                                        <option value="{{ $ntKey }}">{{ $ntLabel }}</option>
                                    @endforeach
                                </select>
                                <input type="text" name="title" maxlength="180" class="vetco-input text-xs" placeholder="Título breve (opcional)">
                            </div>
                            <textarea name="body" rows="2" required minlength="3" class="vetco-input text-xs" placeholder="Escribe evolución, aclaración o indicaciones adicionales..."></textarea>
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                                <x-ui.toggle name="is_shared_with_owner" label="Visible en el Portal del Propietario" />
                                <button type="submit" data-loading-text="Guardando..." class="vetco-btn vetco-btn-primary text-xs py-1.5 px-4 min-h-[36px]">Agregar Anexo / Nota</button>
                            </div>
                        </form>
                    @endcan

                    @forelse($record->notes as $note)
                        <div class="rounded-xl p-3.5 border text-xs space-y-1.5" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="vetco-badge" style="background: var(--brand-primary-soft); color: var(--brand-primary);">{{ $note->typeLabel() }}</span>
                                    @if($note->title)<strong>{{ $note->title }}</strong>@endif
                                    @if($note->is_shared_with_owner)
                                        <span class="vetco-badge" style="background: var(--status-ok-bg); color: var(--status-ok);">Portal</span>
                                    @endif
                                </div>
                                <span style="color: var(--text-muted);">{{ $note->created_at?->format('d/m/Y H:i') }} · {{ $note->creator?->name ?? 'Sistema' }}</span>
                            </div>
                            <p class="whitespace-pre-line text-sm" style="color: var(--text-secondary);">{{ $note->body }}</p>
                        </div>
                    @empty
                        <p class="text-xs" style="color: var(--text-muted);">Sin anexos ni notas de evolución todavía.</p>
                    @endforelse
                </section>
            </div>

            <!-- Columna Lateral: Portal Propietario, Archivos Privados e Historial de Revisiones -->
            <div class="space-y-5">
                @can('shareToPortal', $record)
                    <section class="vetco-card p-5 space-y-3">
                        <h3 class="text-sm font-bold">Portal de Propietarios</h3>
                        <form method="POST" action="{{ route('app.clinical.share', $record) }}" class="space-y-3">
                            @csrf
                            @method('PATCH')
                            <x-ui.toggle name="is_shared_with_owner" :checked="$record->is_shared_with_owner" label="Compartir historia con el propietario" />
                            <textarea name="owner_summary" rows="3" class="vetco-input text-xs" placeholder="Resumen o cuidados en casa para el propietario...">{{ $record->owner_summary }}</textarea>
                            <button type="submit" class="vetco-btn vetco-btn-primary w-full text-xs">Actualizar Visibilidad</button>
                        </form>
                    </section>
                @endcan

                <!-- ARCHIVOS COMPLEMENTARIOS PRIVADOS (CRUD COMPLETO · MÁX 50 MB) -->
                @php
                    $attachmentCategoryLabels = [
                        'lab_result' => 'Laboratorio',
                        'xray' => 'Rayos X',
                        'ultrasound' => 'Ecografía',
                        'photo' => 'Fotografía',
                        'consent' => 'Consentimiento',
                        'general' => 'General',
                    ];
                @endphp
                <section class="vetco-card p-5 space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-sm font-bold">Archivos Complementarios ({{ $record->attachments->count() }})</h3>
                        <span class="text-[10.5px] font-medium" style="color: var(--text-muted);">Máx. 50 MB</span>
                    </div>

                    @can('manageAttachments', $record)
                        <form method="POST" action="{{ route('app.clinical.attachments.store', $record) }}" enctype="multipart/form-data" class="space-y-2.5 text-xs" onsubmit="return validateAttachmentSize(this)">
                            @csrf
                            <div>
                                <input type="file" name="file" required accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx" class="vetco-input text-xs p-2" onchange="previewSelectedAttachment(this, 'upload-att-preview')">
                                <p class="text-[10.5px] mt-1" style="color: var(--text-muted);">PDF, JPG, PNG, WEBP, DOC o DOCX (hasta 50 MB · imágenes se optimizan a WebP).</p>
                                <div id="upload-att-preview" class="hidden mt-2 rounded-xl p-2 border flex items-center gap-2.5" style="background: var(--surface-subtle); border-color: var(--border-subtle);"></div>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <select name="category" required class="vetco-input text-xs min-h-[36px] py-1">
                                    @foreach($attachmentCategoryLabels as $catKey => $catLabel)
                                        <option value="{{ $catKey }}">{{ $catLabel }}</option>
                                    @endforeach
                                </select>
                                <input type="text" name="title" class="vetco-input text-xs min-h-[36px] py-1" placeholder="Título opcional">
                            </div>
                            <x-ui.toggle name="is_shared_with_owner" label="Compartir archivo en Portal" />
                            <button type="submit" class="vetco-btn vetco-btn-outline w-full text-xs">Subir Archivo Privado</button>
                        </form>
                    @endcan

                    <div class="space-y-2.5">
                        @forelse($record->attachments as $att)
                            @php
                                $sizeLabel = $att->file_size >= 1048576
                                    ? number_format($att->file_size / 1048576, 2).' MB'
                                    : number_format($att->file_size / 1024, 1).' KB';
                                $isImage = str_starts_with((string) $att->mime_type, 'image/');
                                $isPdf = $att->mime_type === 'application/pdf';
                                $fileUrl = route('attachments.show', $att->uuid);
                                $downloadUrl = route('attachments.show', ['uuid' => $att->uuid, 'download' => 1]);
                                $previewData = [
                                    'title' => $att->title ?: $att->original_name,
                                    'url' => $fileUrl,
                                    'download_url' => $downloadUrl,
                                    'mime' => $att->mime_type,
                                    'size' => $sizeLabel,
                                    'category' => $attachmentCategoryLabels[$att->category] ?? strtoupper($att->category),
                                ];
                            @endphp
                            <div class="rounded-xl p-3 border text-xs space-y-2" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
                                <div class="flex items-start gap-2.5">
                                    @if($isImage)
                                        <button type="button" onclick="openPreviewAttachmentModal({{ Js::from($previewData) }})" class="shrink-0 h-14 w-14 rounded-lg overflow-hidden border cursor-pointer hover:opacity-90 transition" style="border-color: var(--border-subtle); background: var(--surface-card);" title="Ver vista previa">
                                            <img src="{{ $fileUrl }}" alt="{{ $att->title ?: $att->original_name }}" loading="lazy" class="h-full w-full object-cover">
                                        </button>
                                    @else
                                        <button type="button" onclick="openPreviewAttachmentModal({{ Js::from($previewData) }})" class="shrink-0 h-14 w-14 rounded-lg border flex flex-col items-center justify-center font-extrabold text-[10px] cursor-pointer hover:opacity-90 transition" style="border-color: var(--border-subtle); background: {{ $isPdf ? 'var(--status-danger-bg)' : 'var(--brand-primary-soft)' }}; color: {{ $isPdf ? 'var(--status-danger)' : 'var(--brand-primary-light)' }};" title="Ver vista previa">
                                            <span>{{ $isPdf ? 'PDF' : 'DOC' }}</span>
                                        </button>
                                    @endif

                                    <div class="min-w-0 flex-1 space-y-1">
                                        <div class="flex items-start justify-between gap-1.5">
                                            <button type="button" onclick="openPreviewAttachmentModal({{ Js::from($previewData) }})" class="font-semibold hover:underline truncate text-left cursor-pointer" style="color: var(--brand-primary-light);">
                                                {{ $att->title ?: $att->original_name }}
                                            </button>
                                            @if($att->is_shared_with_owner)
                                                <span class="vetco-badge text-[10px] shrink-0" style="background: var(--status-ok-bg); color: var(--status-ok);">Portal</span>
                                            @endif
                                        </div>
                                        <div class="text-[11px]" style="color: var(--text-muted);">{{ $attachmentCategoryLabels[$att->category] ?? strtoupper($att->category) }} · {{ $sizeLabel }}</div>
                                        <div class="flex flex-wrap gap-2.5 pt-0.5">
                                            <button type="button" onclick="openPreviewAttachmentModal({{ Js::from($previewData) }})" class="underline text-[11px] font-semibold cursor-pointer" style="color: var(--brand-primary-light);">Preview</button>
                                            <a href="{{ $downloadUrl }}" class="underline text-[11px]" style="color: var(--text-secondary);">Descargar</a>
                                            @can('manageAttachments', $record)
                                                <button
                                                    type="button"
                                                    onclick="openEditAttachmentModal({{ Js::from([
                                                        'url' => route('app.clinical.attachments.update', [$record, $att]),
                                                        'title' => $att->title ?: pathinfo($att->original_name, PATHINFO_FILENAME),
                                                        'category' => $att->category,
                                                        'shared' => (bool) $att->is_shared_with_owner,
                                                        'original_name' => $att->original_name,
                                                    ]) }})"
                                                    class="underline text-[11px] cursor-pointer"
                                                    style="color: var(--text-secondary);"
                                                >
                                                    Editar
                                                </button>
                                            @endcan
                                            @can('shareToPortal', $record)
                                                <form method="POST" action="{{ route('app.clinical.attachments.share', [$record, $att]) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="underline text-[11px] cursor-pointer" style="color: var(--text-secondary);">
                                                        {{ $att->is_shared_with_owner ? 'Ocultar Portal' : 'Compartir Portal' }}
                                                    </button>
                                                </form>
                                            @endcan
                                            @can('delete', $att)
                                                <form method="POST" action="{{ route('app.clinical.attachments.destroy', [$record, $att]) }}" data-confirm="¿Eliminar permanentemente este archivo del servidor? Esta acción libera espacio y no se puede deshacer.">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="underline text-[11px] cursor-pointer" style="color: var(--status-danger);">Eliminar</button>
                                                </form>
                                            @endcan
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs" style="color: var(--text-muted);">Sin archivos adjuntos aún.</p>
                        @endforelse
                    </div>
                </section>

                <!-- Modal Visor / Preview (Imágenes y PDFs embebidos sin salir de la Historia) -->
                <dialog id="modal-preview-attachment" class="vetco-dialog max-w-4xl w-[calc(100%-2rem)]">
                    <div class="p-4 sm:p-5 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b" style="border-color: var(--border-subtle);">
                            <div class="min-w-0">
                                <h3 id="preview-att-title" class="text-sm sm:text-base font-bold truncate"></h3>
                                <p id="preview-att-meta" class="text-[11px]" style="color: var(--text-muted);"></p>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <a id="preview-att-download" href="#" class="vetco-btn vetco-btn-outline text-xs py-1 px-3 min-h-[34px]">Descargar</a>
                                <a id="preview-att-open" href="#" target="_blank" class="vetco-btn vetco-btn-primary text-xs py-1 px-3 min-h-[34px]">Abrir aparte</a>
                                <button type="button" onclick="closePreviewAttachmentModal()" class="text-sm px-2 py-1 cursor-pointer" style="color: var(--text-muted);">✕</button>
                            </div>
                        </div>
                        <div id="preview-att-body" class="min-h-[260px] flex items-center justify-center rounded-xl overflow-hidden border" style="background: var(--surface-subtle); border-color: var(--border-subtle);"></div>
                    </div>
                </dialog>

                @can('manageAttachments', $record)
                    <!-- Modal Editar / Reemplazar Archivo Complementario -->
                    <dialog id="modal-edit-attachment" class="vetco-dialog max-w-md w-[calc(100%-2rem)]">
                        <form id="form-edit-attachment" method="POST" action="" enctype="multipart/form-data" class="p-6 space-y-4" onsubmit="return validateAttachmentSize(this)">
                            @csrf
                            @method('PUT')
                            <div class="flex items-center justify-between">
                                <div>
                                    <h3 class="text-base font-bold">Editar Archivo Complementario</h3>
                                    <p id="edit-att-current" class="text-[11px]" style="color: var(--text-muted);"></p>
                                </div>
                                <button type="button" onclick="this.closest('dialog').close()" class="text-sm px-2 py-1" style="color: var(--text-muted);">✕</button>
                            </div>

                            <div class="space-y-3 text-xs">
                                <div>
                                    <label class="block font-semibold mb-1">Título *</label>
                                    <input type="text" id="edit-att-title" name="title" required minlength="2" maxlength="180" class="vetco-input text-xs">
                                </div>
                                <div>
                                    <label class="block font-semibold mb-1">Categoría *</label>
                                    <select id="edit-att-category" name="category" required class="vetco-input text-xs">
                                        @foreach($attachmentCategoryLabels as $catKey => $catLabel)
                                            <option value="{{ $catKey }}">{{ $catLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block font-semibold mb-1">Reemplazar archivo (opcional · máx. 50 MB)</label>
                                    <input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx" class="vetco-input text-xs p-2" onchange="previewSelectedAttachment(this, 'edit-att-preview')">
                                    <p class="text-[10.5px] mt-1" style="color: var(--text-muted);">Las imágenes se optimizan a WebP y el archivo anterior se borra automáticamente del disco.</p>
                                    <div id="edit-att-preview" class="hidden mt-2 rounded-xl p-2 border flex items-center gap-2.5" style="background: var(--surface-subtle); border-color: var(--border-subtle);"></div>
                                </div>
                                @can('shareToPortal', $record)
                                    <x-ui.toggle id="edit-att-shared" name="is_shared_with_owner" :send-unchecked="true" label="Compartir archivo en Portal" />
                                @endcan
                            </div>

                            <div class="flex justify-end gap-2 pt-1">
                                <button type="button" onclick="this.closest('dialog').close()" class="vetco-btn vetco-btn-outline text-xs">Cancelar</button>
                                <button type="submit" class="vetco-btn vetco-btn-primary text-xs">Guardar Cambios</button>
                            </div>
                        </form>
                    </dialog>
                @endcan

                <script>
                    function validateAttachmentSize(form) {
                        const fileInput = form.querySelector('input[type="file"]');
                        const file = fileInput?.files?.[0];
                        if (file && file.size > 50 * 1024 * 1024) {
                            alert('El archivo supera el límite máximo permitido de 50 MB.');
                            return false;
                        }
                        return true;
                    }

                    function previewSelectedAttachment(input, targetId) {
                        const box = document.getElementById(targetId);
                        if (!box) return;
                        const file = input.files?.[0];
                        if (!file) {
                            box.classList.add('hidden');
                            box.innerHTML = '';
                            return;
                        }

                        const sizeText = file.size >= 1048576
                            ? (file.size / 1048576).toFixed(2) + ' MB'
                            : (file.size / 1024).toFixed(1) + ' KB';
                        const overLimit = file.size > 50 * 1024 * 1024;

                        box.innerHTML = '';
                        box.classList.remove('hidden');

                        if (file.type.startsWith('image/')) {
                            const img = document.createElement('img');
                            img.src = URL.createObjectURL(file);
                            img.className = 'h-12 w-12 rounded-lg object-cover shrink-0 border';
                            img.onload = () => URL.revokeObjectURL(img.src);
                            box.appendChild(img);
                        } else {
                            const badge = document.createElement('span');
                            badge.className = 'h-12 w-12 rounded-lg shrink-0 flex items-center justify-center font-extrabold text-[10px] border';
                            badge.style.background = 'var(--surface-card)';
                            badge.textContent = file.type === 'application/pdf' ? 'PDF' : 'DOC';
                            box.appendChild(badge);
                        }

                        const info = document.createElement('div');
                        info.className = 'min-w-0 flex-1 text-[11px]';
                        info.innerHTML = `
                            <div class="font-semibold truncate"></div>
                            <div style="color: ${overLimit ? 'var(--status-danger)' : 'var(--text-muted)'};">
                                ${overLimit ? 'Excede 50 MB (' + sizeText + ')' : sizeText + (file.type.startsWith('image/') ? ' · Se optimizará a WebP' : '')}
                            </div>
                        `;
                        info.querySelector('div').textContent = file.name;
                        box.appendChild(info);
                    }

                    function openPreviewAttachmentModal(data) {
                        const dialog = document.getElementById('modal-preview-attachment');
                        const body = document.getElementById('preview-att-body');
                        document.getElementById('preview-att-title').textContent = data.title || 'Archivo';
                        document.getElementById('preview-att-meta').textContent = `${data.category || ''} · ${data.size || ''}`;
                        document.getElementById('preview-att-download').href = data.download_url || data.url;
                        document.getElementById('preview-att-open').href = data.url;

                        body.innerHTML = '';
                        if ((data.mime || '').startsWith('image/')) {
                            const img = document.createElement('img');
                            img.src = data.url;
                            img.alt = data.title || 'Vista previa';
                            img.className = 'max-h-[72dvh] w-auto object-contain mx-auto';
                            body.appendChild(img);
                        } else if (data.mime === 'application/pdf') {
                            const iframe = document.createElement('iframe');
                            iframe.src = data.url;
                            iframe.className = 'w-full h-[72dvh] border-0';
                            body.appendChild(iframe);
                        } else {
                            const wrap = document.createElement('div');
                            wrap.className = 'p-8 text-center space-y-3 text-xs';
                            wrap.innerHTML = `
                                <p class="font-semibold text-sm">Este formato (${data.mime || 'documento'}) no tiene vista previa en navegador.</p>
                                <a href="${data.download_url || data.url}" class="vetco-btn vetco-btn-primary text-xs">Descargar archivo</a>
                            `;
                            body.appendChild(wrap);
                        }

                        dialog.showModal();
                    }

                    function closePreviewAttachmentModal() {
                        const dialog = document.getElementById('modal-preview-attachment');
                        const body = document.getElementById('preview-att-body');
                        if (body) body.innerHTML = '';
                        dialog?.close();
                    }

                    function openEditAttachmentModal(data) {
                        const form = document.getElementById('form-edit-attachment');
                        if (!form) return;
                        form.reset();
                        const prevBox = document.getElementById('edit-att-preview');
                        if (prevBox) { prevBox.classList.add('hidden'); prevBox.innerHTML = ''; }
                        form.action = data.url;
                        document.getElementById('edit-att-title').value = data.title || '';
                        document.getElementById('edit-att-category').value = data.category || 'general';
                        document.getElementById('edit-att-current').textContent = 'Actual: ' + (data.original_name || '');
                        const sharedEl = document.getElementById('edit-att-shared');
                        if (sharedEl) sharedEl.checked = Boolean(data.shared);
                        document.getElementById('modal-edit-attachment').showModal();
                    }
                </script>

                <!-- HISTORIAL DE REVISIONES -->
                <section class="vetco-card p-5 space-y-3">
                    <h3 class="text-sm font-bold">Historial de Revisiones ({{ $record->revisions->count() }})</h3>
                    <ul class="space-y-2 text-xs">
                        @foreach($record->revisions as $rev)
                            <li class="border-l-2 pl-2.5" style="border-color: var(--brand-primary);">
                                <div class="font-semibold">Versión {{ $rev->version_number }} · {{ $rev->change_reason }}</div>
                                <div style="color: var(--text-muted);">{{ $rev->author?->name ?? 'Sistema' }} · {{ $rev->created_at?->format('d/m/Y H:i') }}</div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            </div>
        </div>
    </div>
@endsection
