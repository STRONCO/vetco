<?php

namespace App\Modules\Patients\Http\Controllers;

use App\Core\Services\AuditLogger;
use App\Http\Controllers\Controller;
use App\Modules\Grooming\Models\GroomingOrder;
use App\Modules\Hospitalization\Models\Hospitalization;
use App\Modules\Patients\Actions\LogPreventiveEventAction;
use App\Modules\Patients\Actions\SavePatientAction;
use App\Modules\Patients\Http\Requests\SavePatientRequest;
use App\Modules\Patients\Http\Requests\StorePreventiveLogRequest;
use App\Modules\Patients\Models\Owner;
use App\Modules\Patients\Models\Patient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PatientController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Patient::class);

        $search = trim((string) $request->string('q'));
        $species = trim((string) $request->string('species'));
        $statusFilter = trim((string) $request->string('status', 'active'));
        if (! in_array($statusFilter, ['active', 'inactive', 'all'], true)) {
            $statusFilter = 'active';
        }
        if ($request->filled('view') && in_array($request->string('view')->toString(), ['cards', 'table'], true)) {
            $viewMode = $request->string('view')->toString();
            $request->session()->put('vetco_patients_view', $viewMode);
        } else {
            $viewMode = (string) $request->session()->get('vetco_patients_view', 'cards');
            if (! in_array($viewMode, ['cards', 'table'], true)) {
                $viewMode = 'cards';
            }
        }

        if ($request->filled('per_page') && in_array($request->integer('per_page'), [6, 12, 24], true)) {
            $perPage = $request->integer('per_page');
            $request->session()->put('vetco_patients_per_page', $perPage);
        } else {
            $perPage = (int) $request->session()->get('vetco_patients_per_page', 6);
            if (! in_array($perPage, [6, 12, 24], true)) {
                $perPage = 6;
            }
        }

        $patients = Patient::query()
            ->with(['owner:id,full_name,phone,is_active'])
            ->withCount(['clinicalRecords', 'appointments'])
            ->when($statusFilter === 'active', fn ($q) => $q->where('is_active', true))
            ->when($statusFilter === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('breed', 'like', "%{$search}%")
                        ->orWhere('microchip_number', 'like', "%{$search}%")
                        ->orWhereHas('owner', fn ($o) => $o->where('full_name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"));
                });
            })
            ->when($species !== '', function ($query) use ($species): void {
                if ($species === 'Otro') {
                    $query->whereNotIn('species', ['Canino', 'Felino']);
                } else {
                    $query->where('species', $species);
                }
            })
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();

        $oldOwnerId = old('owner_id') ? (int) old('owner_id') : null;
        $selectedOwner = $oldOwnerId ? Owner::query()->find($oldOwnerId, ['id', 'full_name', 'phone']) : null;
        $selectedOwnerLabel = $selectedOwner
            ? $selectedOwner->full_name.($selectedOwner->phone ? " ({$selectedOwner->phone})" : '')
            : '';

        return view('modules.patients.index', compact(
            'patients',
            'search',
            'species',
            'statusFilter',
            'viewMode',
            'perPage',
            'oldOwnerId',
            'selectedOwnerLabel'
        ));
    }

    public function search(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless(
            $user !== null
            && $user->isStaff()
            && (
                $user->can('patients.patients.view')
                || $user->can('patients.patients.manage')
                || $user->can('appointments.create')
                || $user->can('appointments.update')
                || $user->can('clinical.records.create')
                || $user->can('clinical.records.update')
                || $user->can('hospitalization.admit')
                || $user->can('grooming.orders.manage')
            ),
            403
        );

        $search = trim((string) $request->string('q'));
        $limit = min(max($request->integer('limit', 25), 5), 50);

        $baseQuery = Patient::query()
            ->active()
            ->whereHas('owner', fn ($o) => $o->where('is_active', true))
            ->with('owner:id,full_name,phone')
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.mb_strtolower($search).'%';
                $query->where(function ($sub) use ($like): void {
                    $sub->whereRaw('LOWER(name) LIKE ?', [$like])
                        ->orWhereRaw("LOWER(COALESCE(species, '')) LIKE ?", [$like])
                        ->orWhereRaw("LOWER(COALESCE(breed, '')) LIKE ?", [$like])
                        ->orWhereRaw("LOWER(COALESCE(microchip_number, '')) LIKE ?", [$like])
                        ->orWhereHas('owner', function ($o) use ($like): void {
                            $o->whereRaw('LOWER(full_name) LIKE ?', [$like])
                                ->orWhereRaw("LOWER(COALESCE(phone, '')) LIKE ?", [$like])
                                ->orWhereRaw("LOWER(COALESCE(document_id, '')) LIKE ?", [$like]);
                        });
                });
            });

        $totalMatching = (clone $baseQuery)->count();

        $items = $baseQuery
            ->orderBy('name')
            ->limit($limit)
            ->get(['id', 'owner_id', 'name', 'species', 'breed', 'current_weight_kg', 'reproductive_status'])
            ->map(static function (Patient $patient): array {
                $speciesBreed = $patient->species.($patient->breed ? ' · '.$patient->breed : '');
                $ownerName = $patient->owner?->full_name ?? 'Sin propietario';
                $ownerPhone = $patient->owner?->phone ? " · {$patient->owner->phone}" : '';

                return [
                    'value' => $patient->id,
                    'label' => "{$patient->name} ({$speciesBreed}) — {$ownerName}",
                    'sublabel' => "Prop: {$ownerName}{$ownerPhone}",
                    'meta' => [
                        'badge_label' => "{$patient->name} ({$patient->species})",
                        'weight' => $patient->current_weight_kg !== null ? (string) $patient->current_weight_kg : '',
                        'repro' => (string) ($patient->reproductive_status ?? ''),
                    ],
                ];
            })
            ->values();

        return response()->json([
            'items' => $items,
            'total_matching' => $totalMatching,
        ]);
    }

    public function store(SavePatientRequest $request, SavePatientAction $action): RedirectResponse
    {
        $patient = $action->execute($request->validated(), avatarFile: $request->file('avatar'));

        return redirect()->route('app.patients.show', $patient)
            ->with('toast', ['type' => 'success', 'message' => "Paciente {$patient->name} registrado."]);
    }

    public function show(Patient $patient): View
    {
        $this->authorize('view', $patient);

        $patient->load([
            'owner',
            'preventiveLogs',
            'appointments' => fn ($q) => $q->with(['veterinarian:id,name', 'type:id,name,color_hex'])->limit(10),
            'clinicalRecords' => fn ($q) => $q->with('veterinarian:id,name')->limit(15),
        ]);

        $selectedOwnerLabel = $patient->owner
            ? $patient->owner->full_name.($patient->owner->phone ? " ({$patient->owner->phone})" : '')
            : '';

        return view('modules.patients.show', compact('patient', 'selectedOwnerLabel'));
    }

    public function update(SavePatientRequest $request, Patient $patient, SavePatientAction $action): RedirectResponse
    {
        $action->execute($request->validated(), $patient, $request->file('avatar'));

        return redirect()->route('app.patients.show', $patient)
            ->with('toast', ['type' => 'success', 'message' => "Expediente de {$patient->name} actualizado."]);
    }

    public function avatar(string $patient): StreamedResponse
    {
        $model = Patient::query()
            ->withoutClinicScope()
            ->with('owner:id,user_id')
            ->where('uuid', $patient)
            ->firstOrFail();

        $this->authorize('view', $model);

        abort_unless(
            $model->avatar_path !== null && Storage::disk('private')->exists($model->avatar_path),
            404
        );

        return Storage::disk('private')->response($model->avatar_path, null, [
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    public function updateVisualMode(Request $request, Patient $patient, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('update', $patient);

        $validated = $request->validate([
            'card_visual_mode' => ['required', Rule::in(['system', 'photo'])],
        ]);

        $nextMode = (string) $validated['card_visual_mode'];
        if ($nextMode === 'photo' && ! $patient->avatar_path) {
            return back()->with('toast', [
                'type' => 'error',
                'message' => "Sube primero una foto para {$patient->name} en Editar Ficha.",
            ]);
        }

        $oldMode = $patient->card_visual_mode ?: 'system';
        $patient->update(['card_visual_mode' => $nextMode]);

        $auditLogger->log(
            'patient.updated',
            $patient,
            oldValues: ['card_visual_mode' => $oldMode],
            newValues: ['card_visual_mode' => $nextMode]
        );

        $label = $nextMode === 'photo' ? 'foto de la mascota' : 'ilustración del sistema';

        return back()->with('toast', [
            'type' => 'success',
            'message' => "Tarjeta de {$patient->name} configurada para mostrar {$label}.",
        ]);
    }

    public function toggleStatus(Patient $patient, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('update', $patient);

        if ($patient->is_active) {
            $isHospitalized = Hospitalization::query()
                ->where('patient_id', $patient->id)
                ->where('status', 'admitted')
                ->exists();

            if ($isHospitalized) {
                return back()->with('toast', [
                    'type' => 'error',
                    'message' => "No puedes desactivar a {$patient->name} porque se encuentra actualmente hospitalizado.",
                ]);
            }

            $hasActiveGrooming = GroomingOrder::query()
                ->where('patient_id', $patient->id)
                ->whereIn('status', ['scheduled', 'checked_in', 'in_progress', 'ready_for_pickup'])
                ->exists();

            if ($hasActiveGrooming) {
                return back()->with('toast', [
                    'type' => 'error',
                    'message' => "No puedes desactivar a {$patient->name} porque tiene una orden de estética activa.",
                ]);
            }

            $patient->update(['is_active' => false]);
            $auditLogger->log(
                'patient.deactivated',
                $patient,
                oldValues: ['is_active' => true],
                newValues: ['is_active' => false]
            );

            return back()->with('toast', [
                'type' => 'success',
                'message' => "Paciente {$patient->name} marcado como inactivo.",
            ]);
        }

        $patient->loadMissing('owner:id,full_name,is_active');
        if (! $patient->owner?->is_active) {
            return back()->with('toast', [
                'type' => 'error',
                'message' => "No puedes reactivar a {$patient->name} mientras su propietario esté inactivo. Reactiva primero al propietario.",
            ]);
        }

        $patient->update(['is_active' => true]);
        $auditLogger->log(
            'patient.reactivated',
            $patient,
            oldValues: ['is_active' => false],
            newValues: ['is_active' => true]
        );

        return back()->with('toast', [
            'type' => 'success',
            'message' => "Paciente {$patient->name} reactivado correctamente.",
        ]);
    }

    public function storePreventive(
        StorePreventiveLogRequest $request,
        Patient $patient,
        LogPreventiveEventAction $action
    ): RedirectResponse {
        $action->execute($patient, $request->validated());

        return redirect()->route('app.patients.show', $patient)
            ->with('toast', ['type' => 'success', 'message' => 'Registro preventivo agregado a la cartilla.']);
    }
}
