<?php

namespace App\Modules\Patients\Http\Controllers;

use App\Core\Services\AuditLogger;
use App\Http\Controllers\Controller;
use App\Modules\Patients\Actions\SaveOwnerAction;
use App\Modules\Patients\Http\Requests\SaveOwnerRequest;
use App\Modules\Patients\Models\Owner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OwnerController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Owner::class);

        $search = trim((string) $request->string('q'));
        $portalFilter = trim((string) $request->string('portal'));
        $statusFilter = trim((string) $request->string('status', 'active'));
        if (! in_array($statusFilter, ['active', 'inactive', 'all'], true)) {
            $statusFilter = 'active';
        }

        $owners = Owner::query()
            ->with(['patients:id,owner_id,name,species,is_active'])
            ->withCount([
                'patients',
                'patients as active_patients_count' => fn ($q) => $q->where('is_active', true),
            ])
            ->when($statusFilter === 'active', fn ($q) => $q->where('is_active', true))
            ->when($statusFilter === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('full_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('document_id', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($portalFilter === 'enabled', fn ($q) => $q->where('portal_enabled', true))
            ->when($portalFilter === 'disabled', fn ($q) => $q->where('portal_enabled', false))
            ->orderByDesc('is_active')
            ->orderBy('full_name')
            ->paginate(12)
            ->withQueryString();

        return view('modules.patients.owners.index', compact('owners', 'search', 'portalFilter', 'statusFilter'));
    }

    public function search(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless(
            $user !== null
            && $user->isStaff()
            && (
                $user->can('patients.owners.view')
                || $user->can('patients.owners.manage')
                || $user->can('patients.patients.manage')
            ),
            403
        );

        $search = trim((string) $request->string('q'));
        $limit = min(max($request->integer('limit', 25), 5), 50);

        $baseQuery = Owner::query()
            ->active()
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.mb_strtolower($search).'%';
                $query->where(function ($sub) use ($like): void {
                    $sub->whereRaw('LOWER(full_name) LIKE ?', [$like])
                        ->orWhereRaw("LOWER(COALESCE(phone, '')) LIKE ?", [$like])
                        ->orWhereRaw("LOWER(COALESCE(document_id, '')) LIKE ?", [$like])
                        ->orWhereRaw("LOWER(COALESCE(email, '')) LIKE ?", [$like])
                        ->orWhereRaw("LOWER(COALESCE(tax_id, '')) LIKE ?", [$like]);
                });
            });

        $totalMatching = (clone $baseQuery)->count();

        $items = $baseQuery
            ->orderBy('full_name')
            ->limit($limit)
            ->get(['id', 'full_name', 'phone', 'email', 'document_id'])
            ->map(static function (Owner $owner): array {
                $phone = $owner->phone ? " ({$owner->phone})" : '';
                $subParts = array_filter([
                    $owner->email,
                    $owner->document_id ? "Doc: {$owner->document_id}" : null,
                ]);

                return [
                    'value' => $owner->id,
                    'label' => $owner->full_name.$phone,
                    'sublabel' => implode(' · ', $subParts),
                    'meta' => [
                        'full_name' => $owner->full_name,
                        'phone' => $owner->phone,
                    ],
                ];
            })
            ->values();

        return response()->json([
            'items' => $items,
            'total_matching' => $totalMatching,
        ]);
    }

    public function store(SaveOwnerRequest $request, SaveOwnerAction $action): RedirectResponse
    {
        $owner = $action->execute($request->validated());

        return redirect()->route('app.owners.index')
            ->with('toast', ['type' => 'success', 'message' => "Propietario {$owner->full_name} registrado."]);
    }

    public function update(SaveOwnerRequest $request, Owner $owner, SaveOwnerAction $action): RedirectResponse
    {
        $action->execute($request->validated(), $owner);

        return redirect()->route('app.owners.index')
            ->with('toast', ['type' => 'success', 'message' => "Propietario {$owner->full_name} actualizado."]);
    }

    public function toggleStatus(Owner $owner, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('update', $owner);

        if ($owner->is_active) {
            $activePetsCount = $owner->patients()->where('is_active', true)->count();
            if ($activePetsCount > 0) {
                return back()->with('toast', [
                    'type' => 'error',
                    'message' => "No puedes desactivar a {$owner->full_name} porque aún tiene {$activePetsCount} mascota(s) activa(s). Desactívalas primero.",
                ]);
            }

            DB::transaction(function () use ($owner, $auditLogger): void {
                $owner->update(['is_active' => false]);
                if ($owner->user_id !== null) {
                    $owner->portalUser()->update(['is_active' => false]);
                }

                $auditLogger->log(
                    'owner.deactivated',
                    $owner,
                    oldValues: ['is_active' => true],
                    newValues: ['is_active' => false]
                );
            });

            return back()->with('toast', [
                'type' => 'success',
                'message' => "Propietario {$owner->full_name} marcado como inactivo.",
            ]);
        }

        DB::transaction(function () use ($owner, $auditLogger): void {
            $owner->update(['is_active' => true]);
            if ($owner->portal_enabled && $owner->user_id !== null) {
                $owner->portalUser()->update(['is_active' => true]);
            }

            $auditLogger->log(
                'owner.reactivated',
                $owner,
                oldValues: ['is_active' => false],
                newValues: ['is_active' => true]
            );
        });

        return back()->with('toast', [
            'type' => 'success',
            'message' => "Propietario {$owner->full_name} reactivado. Puedes activar manualmente las mascotas que necesites.",
        ]);
    }
}
