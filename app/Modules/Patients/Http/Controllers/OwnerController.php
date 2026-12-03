<?php

namespace App\Modules\Patients\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Patients\Actions\SaveOwnerAction;
use App\Modules\Patients\Http\Requests\SaveOwnerRequest;
use App\Modules\Patients\Models\Owner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OwnerController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Owner::class);

        $search = trim((string) $request->string('q'));
        $portalFilter = trim((string) $request->string('portal'));

        $owners = Owner::query()
            ->with(['patients:id,owner_id,name,species'])
            ->withCount('patients')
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
            ->orderBy('full_name')
            ->paginate(12)
            ->withQueryString();

        return view('modules.patients.owners.index', compact('owners', 'search', 'portalFilter'));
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
}
