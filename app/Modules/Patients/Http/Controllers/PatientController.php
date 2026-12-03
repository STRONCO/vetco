<?php

namespace App\Modules\Patients\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Patients\Actions\LogPreventiveEventAction;
use App\Modules\Patients\Actions\SavePatientAction;
use App\Modules\Patients\Http\Requests\SavePatientRequest;
use App\Modules\Patients\Http\Requests\StorePreventiveLogRequest;
use App\Modules\Patients\Models\Owner;
use App\Modules\Patients\Models\Patient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PatientController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Patient::class);

        $search = trim((string) $request->string('q'));
        $species = trim((string) $request->string('species'));

        $patients = Patient::query()
            ->with(['owner:id,full_name,phone'])
            ->withCount(['clinicalRecords', 'appointments'])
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
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        $oldOwnerId = old('owner_id') ? (int) old('owner_id') : null;
        $selectedOwner = $oldOwnerId ? Owner::query()->find($oldOwnerId, ['id', 'full_name', 'phone']) : null;
        $selectedOwnerLabel = $selectedOwner
            ? $selectedOwner->full_name.($selectedOwner->phone ? " ({$selectedOwner->phone})" : '')
            : '';

        return view('modules.patients.index', compact('patients', 'search', 'species', 'oldOwnerId', 'selectedOwnerLabel'));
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
        $patient = $action->execute($request->validated());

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
        $action->execute($request->validated(), $patient);

        return redirect()->route('app.patients.show', $patient)
            ->with('toast', ['type' => 'success', 'message' => "Expediente de {$patient->name} actualizado."]);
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
