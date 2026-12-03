<?php

namespace App\Modules\Hospitalization\Http\Controllers;

use App\Core\Context\ClinicContext;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\AuthRbac\Support\RoleCatalog;
use App\Modules\Hospitalization\Models\Hospitalization;
use App\Modules\Hospitalization\Models\HospitalizationMedication;
use App\Modules\Hospitalization\Models\Kennel;
use App\Modules\Hospitalization\Services\HospitalizationService;
use App\Modules\Patients\Models\Patient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HospitalizationController extends Controller
{
    public function index(Request $request, ClinicContext $context): View
    {
        $this->authorize('viewAny', Hospitalization::class);

        $clinicId = (int) $context->clinicId();
        $branchId = (int) $context->branchId();
        $statusFilter = trim((string) $request->string('status', 'admitted'));
        $preselectedPatientId = old('patient_id') ? (int) old('patient_id') : ($request->integer('admit_patient_id') ?: null);
        $preselectedPatient = $preselectedPatientId
            ? Patient::query()->with('owner:id,full_name')->find($preselectedPatientId, ['id', 'owner_id', 'name', 'species', 'breed'])
            : null;
        $preselectedPatientLabel = $preselectedPatient
            ? "{$preselectedPatient->name} ({$preselectedPatient->species}".($preselectedPatient->breed ? " · {$preselectedPatient->breed}" : '').') — '.($preselectedPatient->owner?->full_name ?? 'Sin propietario')
            : '';

        $kennels = Kennel::query()
            ->with([
                'activeHospitalization',
                'activeHospitalization.patient:id,name,species',
            ])
            ->where('branch_id', $branchId)
            ->orderBy('ward')
            ->orderBy('sort_order')
            ->orderBy('code')
            ->get();

        $hospitalizations = Hospitalization::query()
            ->with(['patient:id,name,species,breed', 'owner:id,full_name,phone', 'kennel:id,code,name,ward', 'attendingVet:id,name'])
            ->withCount([
                'medications as pending_meds_count' => fn ($q) => $q->where('status', 'scheduled'),
            ])
            ->where('branch_id', $branchId)
            ->when($statusFilter !== 'all', fn ($q) => $q->where('status', $statusFilter))
            ->orderByRaw("CASE triage_level WHEN 'critical' THEN 1 WHEN 'guarded' THEN 2 ELSE 3 END")
            ->latest('admitted_at')
            ->paginate(12)
            ->withQueryString();

        $veterinarians = User::query()
            ->where('user_type', 'staff')
            ->where('is_active', true)
            ->whereHas('clinics', fn ($q) => $q->where('clinics.id', $clinicId)->where('clinic_user.is_active', true))
            ->whereHas('roles', fn ($r) => $r->whereIn('name', [RoleCatalog::VETERINARIAN, RoleCatalog::CLINIC_ADMIN, RoleCatalog::SUPER_ADMIN]))
            ->orderBy('name')
            ->get(['id', 'name']);

        $criticalOrGuarded = Hospitalization::query()
            ->where('branch_id', $branchId)
            ->where('status', 'admitted')
            ->whereIn('triage_level', ['critical', 'guarded'])
            ->count();

        $availableKennels = $kennels->where('status', 'available')->values();
        $cleaningKennelsCount = $kennels->where('status', 'cleaning')->count();
        $kennelsByWard = $kennels->groupBy('ward');

        $wardLabels = Kennel::WARDS;
        $kennelSizes = Kennel::SIZES;
        $triageOptions = Hospitalization::TRIAGES;
        $filterOptions = [
            'admitted' => 'Internados',
            'discharged' => 'Alta Médica',
            'referred' => 'Referidos',
            'deceased' => 'Fallecidos',
            'all' => 'Todos',
        ];
        $kennelTone = [
            'available' => 'success',
            'occupied' => 'primary',
            'cleaning' => 'warning',
            'maintenance' => 'neutral',
        ];
        $triageTone = [
            'critical' => 'danger',
            'guarded' => 'warning',
            'stable' => 'success',
        ];
        $statusTone = [
            'admitted' => 'primary',
            'discharged' => 'success',
            'referred' => 'info',
            'deceased' => 'danger',
            'cancelled' => 'neutral',
        ];

        return view('modules.hospitalization.index', compact(
            'kennels',
            'kennelsByWard',
            'availableKennels',
            'cleaningKennelsCount',
            'criticalOrGuarded',
            'hospitalizations',
            'veterinarians',
            'statusFilter',
            'preselectedPatientId',
            'preselectedPatientLabel',
            'wardLabels',
            'kennelSizes',
            'triageOptions',
            'filterOptions',
            'kennelTone',
            'triageTone',
            'statusTone'
        ));
    }

    public function store(Request $request, ClinicContext $context, HospitalizationService $service): RedirectResponse
    {
        $this->authorize('admit', Hospitalization::class);
        $clinicId = (int) $context->clinicId();
        $branchId = (int) $context->branchId();

        $validated = $request->validate([
            'patient_id' => ['required', 'integer', Rule::exists('patients', 'id')->where('clinic_id', $clinicId)],
            'kennel_id' => ['nullable', 'integer', Rule::exists('kennels', 'id')->where('clinic_id', $clinicId)->where('branch_id', $branchId)->whereNull('deleted_at')],
            'attending_vet_id' => ['required', 'integer', Rule::exists('users', 'id')],
            'triage_level' => ['required', Rule::in(array_keys(Hospitalization::TRIAGES))],
            'expected_discharge_at' => ['nullable', 'date'],
            'admission_reason' => ['required', 'string', 'min:3', 'max:2000'],
            'diet_instructions' => ['nullable', 'string', 'max:1000'],
            'is_shared_with_owner' => ['nullable', 'boolean'],
        ]);

        $hosp = $service->admit($validated);

        return redirect()->route('app.hospitalization.show', $hosp)
            ->with('toast', ['type' => 'success', 'message' => "Ingreso hospitalario {$hosp->admission_number} registrado."]);
    }

    public function show(Hospitalization $hospitalization): View
    {
        $this->authorize('view', $hospitalization);

        $hospitalization->load([
            'patient',
            'owner',
            'kennel',
            'attendingVet:id,name',
            'flowsheets.author:id,name',
            'medications.administrator:id,name',
        ]);

        $availableKennels = Kennel::query()
            ->where('branch_id', $hospitalization->branch_id)
            ->where('status', 'available')
            ->orderBy('ward')
            ->orderBy('sort_order')
            ->orderBy('code')
            ->get();

        $isAdmitted = $hospitalization->status === 'admitted';
        $triageTone = ['critical' => 'danger', 'guarded' => 'warning', 'stable' => 'success'];
        $statusTone = ['admitted' => 'primary', 'discharged' => 'success', 'referred' => 'info', 'deceased' => 'danger', 'cancelled' => 'neutral'];
        $appetiteLabels = ['none' => 'Nulo', 'low' => 'Bajo', 'normal' => 'Normal', 'assisted' => 'Asistido'];
        $defaultScheduledAt = now()->addHour()->format('Y-m-d\TH:i');

        return view('modules.hospitalization.show', compact(
            'hospitalization',
            'availableKennels',
            'isAdmitted',
            'triageTone',
            'statusTone',
            'appetiteLabels',
            'defaultScheduledAt'
        ));
    }

    public function assignKennel(Request $request, Hospitalization $hospitalization, HospitalizationService $service): RedirectResponse
    {
        $this->authorize('admit', Hospitalization::class);
        $this->authorize('view', $hospitalization);

        $validated = $request->validate([
            'kennel_id' => [
                'nullable',
                'integer',
                Rule::exists('kennels', 'id')
                    ->where('clinic_id', $hospitalization->clinic_id)
                    ->where('branch_id', $hospitalization->branch_id)
                    ->whereNull('deleted_at'),
            ],
            'previous_kennel_status' => ['nullable', Rule::in(['cleaning', 'available', 'maintenance'])],
        ]);

        $newKennelId = ! empty($validated['kennel_id']) ? (int) $validated['kennel_id'] : null;
        $previousStatus = (string) ($validated['previous_kennel_status'] ?? 'cleaning');

        $updated = $service->assignOrChangeKennel($hospitalization, $newKennelId, $previousStatus);

        $message = $updated->kennel
            ? "Paciente asignado a jaula {$updated->kennel->code} ({$updated->kennel->name})."
            : 'Jaula liberada. El paciente quedó sin jaula asignada.';

        return redirect()->route('app.hospitalization.show', $hospitalization)
            ->with('toast', ['type' => 'success', 'message' => $message]);
    }

    public function storeFlowsheet(Request $request, Hospitalization $hospitalization, HospitalizationService $service): RedirectResponse
    {
        $this->authorize('manageFlowsheet', $hospitalization);

        $validated = $request->validate([
            'temperature' => ['nullable', 'numeric', 'min:30', 'max:45'],
            'heart_rate' => ['nullable', 'integer', 'min:10', 'max:350'],
            'respiratory_rate' => ['nullable', 'integer', 'min:4', 'max:200'],
            'pain_score' => ['nullable', 'integer', 'min:0', 'max:10'],
            'appetite' => ['nullable', Rule::in(['none', 'low', 'normal', 'assisted'])],
            'urination' => ['nullable', 'boolean'],
            'defecation' => ['nullable', 'boolean'],
            'vomiting' => ['nullable', 'boolean'],
            'observations' => ['nullable', 'string', 'max:2000'],
            'is_shared_with_owner' => ['nullable', 'boolean'],
        ]);

        $service->addFlowsheet($hospitalization, $validated);

        return redirect()->route('app.hospitalization.show', $hospitalization)
            ->with('toast', ['type' => 'success', 'message' => 'Monitoreo registrado en hoja de evolución.']);
    }

    public function storeMedication(Request $request, Hospitalization $hospitalization, HospitalizationService $service): RedirectResponse
    {
        $this->authorize('administerMeds', $hospitalization);

        $validated = $request->validate([
            'medication_name' => ['required', 'string', 'max:180'],
            'dosage' => ['required', 'string', 'max:100'],
            'route' => ['nullable', 'string', 'max:60'],
            'scheduled_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $service->scheduleMedication($hospitalization, $validated);

        return redirect()->route('app.hospitalization.show', $hospitalization)
            ->with('toast', ['type' => 'success', 'message' => 'Dosis programada en plan hospitalario.']);
    }

    public function administerMedication(
        Hospitalization $hospitalization,
        HospitalizationMedication $medication,
        HospitalizationService $service
    ): RedirectResponse {
        $this->authorize('administerMeds', $hospitalization);
        abort_unless((int) $medication->hospitalization_id === (int) $hospitalization->id, 404);

        $service->markMedicationAdministered($medication);

        return redirect()->route('app.hospitalization.show', $hospitalization)
            ->with('toast', ['type' => 'success', 'message' => "Dosis de {$medication->medication_name} marcada como aplicada."]);
    }

    public function discharge(Request $request, Hospitalization $hospitalization, HospitalizationService $service): RedirectResponse
    {
        $this->authorize('discharge', $hospitalization);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['discharged', 'referred', 'deceased'])],
            'discharge_summary' => ['nullable', 'string', 'max:3000'],
        ]);

        $service->discharge($hospitalization, (string) $validated['status'], $validated['discharge_summary'] ?? null);

        return redirect()->route('app.hospitalization.index')
            ->with('toast', ['type' => 'success', 'message' => "Egreso registrado para {$hospitalization->admission_number}. Jaula enviada a desinfección."]);
    }

    public function storeKennel(Request $request, ClinicContext $context, HospitalizationService $service): RedirectResponse
    {
        $this->authorize('manageKennels', Hospitalization::class);
        $branchId = (int) $context->branchId();
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('kennels', 'code')->where('branch_id', $branchId)->whereNull('deleted_at'),
            ],
            'name' => ['required', 'string', 'max:100'],
            'ward' => ['required', Rule::in(array_keys(Kennel::WARDS))],
            'size' => ['required', Rule::in(array_keys(Kennel::SIZES))],
            'daily_rate' => ['required', 'numeric', 'min:0', 'max:99999'],
        ]);

        $kennel = $service->createKennel($validated);

        return back()->with('toast', ['type' => 'success', 'message' => "Jaula {$kennel->code} ({$kennel->name}) creada."]);
    }

    public function updateKennel(Request $request, Kennel $kennel, ClinicContext $context, HospitalizationService $service): RedirectResponse
    {
        $this->authorize('manageKennels', Hospitalization::class);
        $branchId = (int) $context->branchId();
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('kennels', 'code')
                    ->where('branch_id', $branchId)
                    ->whereNull('deleted_at')
                    ->ignore($kennel->id),
            ],
            'name' => ['required', 'string', 'max:100'],
            'ward' => ['required', Rule::in(array_keys(Kennel::WARDS))],
            'size' => ['required', Rule::in(array_keys(Kennel::SIZES))],
            'daily_rate' => ['required', 'numeric', 'min:0', 'max:99999'],
        ]);

        $updated = $service->updateKennel($kennel, $validated);

        return back()->with('toast', ['type' => 'success', 'message' => "Jaula {$updated->code} actualizada."]);
    }

    public function updateKennelStatus(Request $request, Kennel $kennel, HospitalizationService $service): RedirectResponse
    {
        $this->authorize('changeKennelStatus', Hospitalization::class);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['available', 'cleaning', 'maintenance'])],
        ]);

        $service->updateKennelStatus($kennel, (string) $validated['status']);

        return back()->with('toast', ['type' => 'success', 'message' => "Estado de {$kennel->name} actualizado."]);
    }

    public function destroyKennel(Kennel $kennel, HospitalizationService $service): RedirectResponse
    {
        $this->authorize('manageKennels', Hospitalization::class);

        $name = $kennel->name;
        $service->deleteKennel($kennel);

        return back()->with('toast', ['type' => 'success', 'message' => "Jaula {$name} eliminada del mapa."]);
    }

    public function reorderKennels(Request $request, HospitalizationService $service): JsonResponse|RedirectResponse
    {
        $this->authorize('manageKennels', Hospitalization::class);

        $validated = $request->validate([
            'ward' => ['required', Rule::in(array_keys(Kennel::WARDS))],
            'order' => ['required', 'array', 'min:1'],
            'order.*' => ['required', 'integer'],
        ]);

        $service->reorderKennels((string) $validated['ward'], $validated['order']);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Orden del mapa actualizado.']);
        }

        return back()->with('toast', ['type' => 'success', 'message' => 'Orden del mapa de jaulas actualizado.']);
    }
}
