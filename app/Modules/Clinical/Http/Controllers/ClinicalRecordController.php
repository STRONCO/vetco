<?php

namespace App\Modules\Clinical\Http\Controllers;

use App\Core\Context\ClinicContext;
use App\Core\Models\MediaAttachment;
use App\Core\Services\AuditLogger;
use App\Core\Services\MediaOptimizerService;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\AuthRbac\Support\RoleCatalog;
use App\Modules\Clinical\Actions\AddClinicalNoteAction;
use App\Modules\Clinical\Actions\SaveClinicalRecordAction;
use App\Modules\Clinical\Actions\UploadClinicalAttachmentAction;
use App\Modules\Clinical\Http\Requests\SaveClinicalRecordRequest;
use App\Modules\Clinical\Http\Requests\StoreClinicalNoteRequest;
use App\Modules\Clinical\Http\Requests\UpdateAttachmentRequest;
use App\Modules\Clinical\Http\Requests\UploadAttachmentRequest;
use App\Modules\Clinical\Models\ClinicalRecord;
use App\Modules\Patients\Models\Patient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ClinicalRecordController extends Controller
{
    public function index(Request $request, ClinicContext $context): View
    {
        $this->authorize('viewAny', ClinicalRecord::class);

        $clinicId = (int) $context->clinicId();
        $search = trim((string) $request->string('q'));
        $species = trim((string) $request->string('species'));
        $vetId = $request->integer('vet_id') ?: null;
        $status = trim((string) $request->string('status'));
        $shared = trim((string) $request->string('shared'));
        $abnormalOnly = $request->boolean('abnormal');
        $dateFrom = trim((string) $request->string('date_from'));
        $dateTo = trim((string) $request->string('date_to'));
        $sort = trim((string) $request->string('sort', 'recent'));

        $kpis = [
            'total' => ClinicalRecord::query()->count(),
            'conventional' => ClinicalRecord::query()->whereHas('patient', fn ($q) => $q->whereIn('species', ['Canino', 'Felino']))->count(),
            'exotics' => ClinicalRecord::query()->whereHas('patient', fn ($q) => $q->whereNotIn('species', ['Canino', 'Felino']))->count(),
            'abnormal' => ClinicalRecord::query()->whereHas('organAssessments', fn ($q) => $q->where('status', 'AN'))->count(),
            'drafts' => ClinicalRecord::query()->where('status', 'draft')->count(),
        ];

        $speciesOptions = Patient::query()
            ->whereNotNull('species')
            ->where('species', '!=', '')
            ->distinct()
            ->orderBy('species')
            ->pluck('species');

        $query = ClinicalRecord::query()
            ->with([
                'patient:id,owner_id,name,species,breed',
                'owner:id,full_name,phone,document_id',
                'veterinarian:id,name',
            ])
            ->withCount([
                'notes',
                'attachments',
                'organAssessments as abnormal_organs_count' => fn ($q) => $q->where('status', 'AN'),
            ])
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('record_number', 'like', "%{$search}%")
                        ->orWhere('chief_complaint', 'like', "%{$search}%")
                        ->orWhere('final_diagnosis', 'like', "%{$search}%")
                        ->orWhereHas('patient', fn ($p) => $p->where('name', 'like', "%{$search}%")
                            ->orWhere('species', 'like', "%{$search}%")
                            ->orWhere('breed', 'like', "%{$search}%"))
                        ->orWhereHas('owner', fn ($o) => $o->where('full_name', 'like', "%{$search}%")->orWhere('document_id', 'like', "%{$search}%"));
                });
            })
            ->when($species !== '', function ($q) use ($species): void {
                $q->whereHas('patient', function ($p) use ($species): void {
                    if ($species === 'Otro' || $species === '__exotics__') {
                        $p->whereNotIn('species', ['Canino', 'Felino']);
                    } elseif ($species === '__conventional__') {
                        $p->whereIn('species', ['Canino', 'Felino']);
                    } else {
                        $p->where('species', $species);
                    }
                });
            })
            ->when($vetId !== null, fn ($q) => $q->where('veterinarian_id', $vetId))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($shared === 'yes', fn ($q) => $q->where('is_shared_with_owner', true))
            ->when($shared === 'no', fn ($q) => $q->where('is_shared_with_owner', false))
            ->when($abnormalOnly, fn ($q) => $q->whereHas('organAssessments', fn ($o) => $o->where('status', 'AN')))
            ->when($dateFrom !== '', fn ($q) => $q->whereDate('consultation_date', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($q) => $q->whereDate('consultation_date', '<=', $dateTo));

        match ($sort) {
            'oldest' => $query->orderBy('consultation_date')->orderBy('id'),
            'hc' => $query->orderByDesc('record_number'),
            default => $query->orderByDesc('consultation_date')->orderByDesc('id'),
        };

        $records = $query->paginate(15)->withQueryString();
        $veterinarians = $this->clinicVeterinarians($clinicId);

        $advancedFiltersCount = count(array_filter([
            $vetId !== null,
            $status !== '',
            $shared !== '',
            $dateFrom !== '',
            $dateTo !== '',
            $abnormalOnly,
        ]));

        $hasFilters = $search !== '' || $species !== '' || $advancedFiltersCount > 0;

        return view('modules.clinical.index', compact(
            'records',
            'kpis',
            'speciesOptions',
            'veterinarians',
            'search',
            'species',
            'vetId',
            'status',
            'shared',
            'abnormalOnly',
            'dateFrom',
            'dateTo',
            'sort',
            'advancedFiltersCount',
            'hasFilters'
        ));
    }

    public function create(Request $request, ClinicContext $context): View
    {
        $this->authorize('create', ClinicalRecord::class);

        $clinicId = (int) $context->clinicId();
        $appointment = null;
        $selectedPatient = null;

        if ($request->filled('appointment_id')) {
            $appointment = Appointment::query()
                ->with(['patient.owner', 'veterinarian'])
                ->find($request->integer('appointment_id'));
            $selectedPatient = $appointment?->patient;
        } elseif ($request->filled('patient_id')) {
            $selectedPatient = Patient::query()->with('owner:id,full_name,phone')->find($request->integer('patient_id'));
        }

        if (old('patient_id')) {
            $oldPatient = Patient::query()->with('owner:id,full_name,phone')->find((int) old('patient_id'));
            if ($oldPatient !== null) {
                $selectedPatient = $oldPatient;
            }
        }

        $selectedPatientLabel = $this->formatPatientLabel($selectedPatient);
        $veterinarians = $this->clinicVeterinarians($clinicId);

        return view('modules.clinical.form', [
            'record' => null,
            'appointment' => $appointment,
            'selectedPatient' => $selectedPatient,
            'selectedPatientLabel' => $selectedPatientLabel,
            'veterinarians' => $veterinarians,
            'organValues' => [],
            'problemRows' => [['problem_description' => '', 'differential_diagnosis' => ''], ['problem_description' => '', 'differential_diagnosis' => '']],
            'examValues' => [],
            'treatmentRows' => [['base_product' => '', 'basic_dosage' => '', 'presentation' => '', 'administration_route' => '', 'frequency_duration' => '']],
        ]);
    }

    public function store(SaveClinicalRecordRequest $request, SaveClinicalRecordAction $action): RedirectResponse
    {
        $record = $action->execute($request->validated());

        return redirect()->route('app.clinical.show', $record)
            ->with('toast', ['type' => 'success', 'message' => "Historia Clínica {$record->record_number} guardada correctamente."]);
    }

    public function show(ClinicalRecord $record): View
    {
        $this->authorize('view', $record);

        $record->load([
            'owner',
            'patient',
            'branch',
            'veterinarian:id,name,professional_license',
            'appointment:id,scheduled_start,status',
            'organAssessments',
            'problems',
            'complementaryExams',
            'treatments',
            'notes.creator:id,name',
            'attachments.creator:id,name',
            'revisions.author:id,name',
        ]);

        return view('modules.clinical.show', compact('record'));
    }

    public function edit(ClinicalRecord $record, ClinicContext $context): View
    {
        $this->authorize('update', $record);

        $record->load(['owner', 'patient.owner', 'appointment', 'organAssessments', 'problems', 'complementaryExams', 'treatments']);

        $selectedPatient = $record->patient;
        if (old('patient_id') && (int) old('patient_id') !== (int) $record->patient_id) {
            $oldPatient = Patient::query()->with('owner:id,full_name,phone')->find((int) old('patient_id'));
            if ($oldPatient !== null) {
                $selectedPatient = $oldPatient;
            }
        }

        $selectedPatientLabel = $this->formatPatientLabel($selectedPatient);
        $veterinarians = $this->clinicVeterinarians((int) $context->clinicId());

        $organValues = $record->organAssessments->pluck('status', 'system_key')->all();
        $problemRows = $record->problems->map(fn ($p): array => [
            'problem_description' => $p->problem_description ?? '',
            'differential_diagnosis' => $p->differential_diagnosis ?? '',
        ])->values()->all();

        if ($problemRows === []) {
            $problemRows = [['problem_description' => '', 'differential_diagnosis' => '']];
        }

        $examValues = [];
        foreach ($record->complementaryExams as $exam) {
            $examValues[$exam->exam_key] = [
                'checked' => $exam->is_requested,
                'note' => $exam->notes ?? '',
            ];
        }

        $treatmentRows = $record->treatments->map(fn ($t): array => [
            'base_product' => $t->base_product,
            'basic_dosage' => $t->basic_dosage ?? '',
            'presentation' => $t->presentation ?? '',
            'administration_route' => $t->administration_route ?? '',
            'frequency_duration' => $t->frequency_duration ?? '',
        ])->values()->all();

        if ($treatmentRows === []) {
            $treatmentRows = [['base_product' => '', 'basic_dosage' => '', 'presentation' => '', 'administration_route' => '', 'frequency_duration' => '']];
        }

        return view('modules.clinical.form', [
            'record' => $record,
            'appointment' => $record->appointment,
            'selectedPatient' => $selectedPatient,
            'selectedPatientLabel' => $selectedPatientLabel,
            'veterinarians' => $veterinarians,
            'organValues' => $organValues,
            'problemRows' => $problemRows,
            'examValues' => $examValues,
            'treatmentRows' => $treatmentRows,
        ]);
    }

    private function formatPatientLabel(?Patient $patient): string
    {
        if ($patient === null) {
            return '';
        }

        $speciesBreed = $patient->species.($patient->breed ? ' · '.$patient->breed : '');
        $ownerName = $patient->owner?->full_name ?? 'Sin propietario';

        return "{$patient->name} ({$speciesBreed}) — {$ownerName}";
    }

    public function update(SaveClinicalRecordRequest $request, ClinicalRecord $record, SaveClinicalRecordAction $action): RedirectResponse
    {
        $action->execute($request->validated(), $record);

        return redirect()->route('app.clinical.show', $record)
            ->with('toast', ['type' => 'success', 'message' => "Historia Clínica {$record->record_number} actualizada (nueva revisión registrada)."]);
    }

    public function print(Request $request, ClinicalRecord $record): View
    {
        $this->authorize('print', $record);

        $record->load([
            'clinic',
            'branch',
            'owner',
            'patient',
            'organAssessments',
            'problems',
            'complementaryExams',
            'treatments',
            'notes.creator:id,name',
        ]);

        $includeNotes = $request->boolean('notes', true);

        return view('modules.clinical.print', compact('record', 'includeNotes'));
    }

    public function storeNote(StoreClinicalNoteRequest $request, ClinicalRecord $record, AddClinicalNoteAction $action): RedirectResponse
    {
        $action->execute($record, $request->validated());

        return redirect()->route('app.clinical.show', $record)
            ->with('toast', ['type' => 'success', 'message' => 'Nota / anexo clínico agregado correctamente.']);
    }

    public function toggleShare(Request $request, ClinicalRecord $record, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('shareToPortal', $record);

        $validated = $request->validate([
            'is_shared_with_owner' => ['nullable', 'boolean'],
            'owner_summary' => ['nullable', 'string', 'max:3000'],
        ]);

        $shared = (bool) ($validated['is_shared_with_owner'] ?? false);
        $record->update([
            'is_shared_with_owner' => $shared,
            'owner_summary' => $validated['owner_summary'] ?? $record->owner_summary,
            'shared_at' => $shared ? ($record->shared_at ?? now()) : null,
        ]);

        $auditLogger->log('clinical_record.portal_share_updated', $record, newValues: ['is_shared_with_owner' => $shared]);

        return redirect()->route('app.clinical.show', $record)
            ->with('toast', ['type' => 'success', 'message' => $shared ? 'Historia compartida en el Portal del Propietario.' : 'Historia ocultada del Portal del Propietario.']);
    }

    public function uploadAttachment(
        UploadAttachmentRequest $request,
        ClinicalRecord $record,
        UploadClinicalAttachmentAction $action
    ): RedirectResponse {
        $action->execute($record, $request->file('file'), $request->validated());

        return redirect()->route('app.clinical.show', $record)
            ->with('toast', ['type' => 'success', 'message' => 'Archivo complementario guardado de forma privada.']);
    }

    public function updateAttachment(
        UpdateAttachmentRequest $request,
        ClinicalRecord $record,
        MediaAttachment $attachment,
        AuditLogger $auditLogger,
        MediaOptimizerService $optimizer
    ): RedirectResponse {
        abort_unless((int) $attachment->attachable_id === (int) $record->id, 404);

        $validated = $request->validated();
        $updates = [
            'title' => trim((string) $validated['title']),
            'category' => (string) $validated['category'],
        ];

        if ($request->user()?->can('shareToPortal', $record)) {
            $shared = (bool) ($validated['is_shared_with_owner'] ?? false);
            $updates['is_shared_with_owner'] = $shared;
            $updates['shared_at'] = $shared ? ($attachment->shared_at ?? now()) : null;
        }

        $oldPath = $attachment->file_path;
        $oldDisk = $attachment->disk;
        $replacedFile = false;

        if ($request->hasFile('file')) {
            $directory = "clinics/{$record->clinic_id}/clinical/{$record->uuid}";
            $stored = $optimizer->storeOptimized($request->file('file'), $directory, 'private');

            $updates['disk'] = 'private';
            $updates['file_path'] = $stored['file_path'];
            $updates['original_name'] = $stored['original_name'];
            $updates['mime_type'] = $stored['mime_type'];
            $updates['file_size'] = $stored['file_size'];
            $replacedFile = true;
        }

        $attachment->update($updates);

        // Borra físicamente el archivo viejo del disco al reemplazar para no acumular basura
        if ($replacedFile && $oldPath && $oldPath !== $attachment->file_path && Storage::disk($oldDisk)->exists($oldPath)) {
            Storage::disk($oldDisk)->delete($oldPath);
        }

        $auditLogger->log('clinical_attachment.updated', $attachment, newValues: [
            'title' => $attachment->title,
            'category' => $attachment->category,
            'replaced_file' => $replacedFile,
        ]);

        return redirect()->route('app.clinical.show', $record)
            ->with('toast', ['type' => 'success', 'message' => $replacedFile ? 'Archivo reemplazado y actualizado correctamente.' : 'Datos del archivo actualizados.']);
    }

    public function toggleAttachmentShare(ClinicalRecord $record, MediaAttachment $attachment, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('shareToPortal', $record);
        abort_unless((int) $attachment->attachable_id === (int) $record->id && $attachment->attachable_type === $record->getMorphClass(), 404);

        $newState = ! $attachment->is_shared_with_owner;
        $attachment->update([
            'is_shared_with_owner' => $newState,
            'shared_at' => $newState ? now() : null,
        ]);

        $auditLogger->log('clinical_attachment.portal_share_updated', $attachment, newValues: ['is_shared_with_owner' => $newState]);

        return redirect()->route('app.clinical.show', $record)
            ->with('toast', ['type' => 'success', 'message' => $newState ? 'Archivo compartido en Portal.' : 'Archivo retirado del Portal.']);
    }

    public function destroyAttachment(ClinicalRecord $record, MediaAttachment $attachment, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('delete', $attachment);
        abort_unless((int) $attachment->attachable_id === (int) $record->id && $attachment->attachable_type === $record->getMorphClass(), 404);

        $disk = Storage::disk($attachment->disk);
        $filePath = $attachment->file_path;

        if ($filePath && $disk->exists($filePath)) {
            $disk->delete($filePath);

            // Limpia el subdirectorio si ya quedó vacío para evitar carpetas huérfanas
            try {
                $dir = dirname($filePath);
                if ($dir !== '.' && $dir !== '' && $disk->files($dir) === [] && $disk->directories($dir) === []) {
                    $disk->deleteDirectory($dir);
                }
            } catch (\Throwable) {
                // No interrumpir el borrado si la limpieza de carpeta vacía falla
            }
        }

        $attachment->delete();
        $auditLogger->log('clinical_attachment.deleted', $attachment);

        return redirect()->route('app.clinical.show', $record)
            ->with('toast', ['type' => 'success', 'message' => 'Archivo eliminado permanentemente del servidor.']);
    }

    private function clinicVeterinarians(int $clinicId)
    {
        return User::query()
            ->where('user_type', 'staff')
            ->where('is_active', true)
            ->whereHas('clinics', fn ($q) => $q->where('clinics.id', $clinicId)->where('clinic_user.is_active', true))
            ->whereHas('roles', fn ($r) => $r->whereIn('name', [RoleCatalog::VETERINARIAN, RoleCatalog::CLINIC_ADMIN, RoleCatalog::SUPER_ADMIN]))
            ->orderBy('name')
            ->get(['id', 'name', 'professional_license']);
    }
}
