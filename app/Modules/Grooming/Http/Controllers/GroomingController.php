<?php

namespace App\Modules\Grooming\Http\Controllers;

use App\Core\Context\ClinicContext;
use App\Core\Services\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Grooming\Models\GroomingOrder;
use App\Modules\Grooming\Models\GroomingService;
use App\Modules\Grooming\Services\GroomingServiceManager;
use App\Modules\Patients\Models\Patient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GroomingController extends Controller
{
    public function index(Request $request, ClinicContext $context): View
    {
        $this->authorize('viewAny', GroomingOrder::class);

        $clinicId = (int) $context->clinicId();
        $branchId = (int) $context->branchId();

        $search = trim((string) $request->string('q'));
        $status = trim((string) $request->string('status', 'active'));
        $date = trim((string) $request->string('date'));

        $orders = GroomingOrder::query()
            ->with([
                'patient:id,name,species,breed',
                'owner:id,full_name,phone',
                'groomer:id,name',
                'items',
            ])
            ->where('branch_id', $branchId)
            ->when($status === 'active', fn ($q) => $q->whereIn('status', ['scheduled', 'checked_in', 'in_progress', 'ready_for_pickup']))
            ->when($status !== 'active' && $status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($date !== '', fn ($q) => $q->whereDate('scheduled_at', $date))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('order_number', 'like', "%{$search}%")
                        ->orWhereHas('patient', fn ($p) => $p->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('owner', fn ($o) => $o->where('full_name', 'like', "%{$search}%"));
                });
            })
            ->orderBy('scheduled_at')
            ->paginate(12)
            ->withQueryString();

        $counts = [
            'scheduled' => GroomingOrder::query()->where('branch_id', $branchId)->where('status', 'scheduled')->count(),
            'in_progress' => GroomingOrder::query()->where('branch_id', $branchId)->whereIn('status', ['checked_in', 'in_progress'])->count(),
            'ready' => GroomingOrder::query()->where('branch_id', $branchId)->where('status', 'ready_for_pickup')->count(),
            'delivered_today' => GroomingOrder::query()->where('branch_id', $branchId)->where('status', 'delivered')->whereDate('delivered_at', today())->count(),
        ];

        $selectedPatientId = old('patient_id') ? (int) old('patient_id') : null;
        $selectedPatient = $selectedPatientId
            ? Patient::query()->with('owner:id,full_name')->find($selectedPatientId, ['id', 'owner_id', 'name', 'species', 'breed'])
            : null;
        $selectedPatientLabel = $selectedPatient
            ? "{$selectedPatient->name} ({$selectedPatient->species}".($selectedPatient->breed ? " · {$selectedPatient->breed}" : '').') — '.($selectedPatient->owner?->full_name ?? 'Sin propietario')
            : '';

        $services = GroomingService::query()->where('is_active', true)->orderBy('name')->get();
        $groomers = User::query()
            ->where('user_type', 'staff')
            ->where('is_active', true)
            ->whereHas('clinics', fn ($q) => $q->where('clinics.id', $clinicId)->where('clinic_user.is_active', true))
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('modules.grooming.index', compact(
            'orders',
            'counts',
            'selectedPatientId',
            'selectedPatientLabel',
            'services',
            'groomers',
            'search',
            'status',
            'date'
        ));
    }

    public function storeOrder(Request $request, ClinicContext $context, GroomingServiceManager $manager): RedirectResponse
    {
        $this->authorize('manageOrders', GroomingOrder::class);
        $clinicId = (int) $context->clinicId();

        $validated = $request->validate([
            'patient_id' => ['required', 'integer', Rule::exists('patients', 'id')->where('clinic_id', $clinicId)],
            'groomer_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'scheduled_at' => ['required', 'date'],
            'service_ids' => ['required', 'array', 'min:1'],
            'service_ids.*' => ['integer', Rule::exists('grooming_services', 'id')->where('clinic_id', $clinicId)],
            'coat_condition' => ['nullable', 'string', 'max:255'],
            'skin_findings' => ['nullable', 'string', 'max:2000'],
            'style_instructions' => ['nullable', 'string', 'max:2000'],
            'is_shared_with_owner' => ['nullable', 'boolean'],
        ]);

        $order = $manager->createOrder(
            $validated,
            array_map('intval', $validated['service_ids'])
        );

        return redirect()->route('app.grooming.show', $order)
            ->with('toast', ['type' => 'success', 'message' => "Orden de estética {$order->order_number} creada."]);
    }

    public function showOrder(GroomingOrder $order): View
    {
        $this->authorize('view', $order);

        $order->load([
            'patient',
            'owner',
            'groomer:id,name',
            'items',
            'attachments',
        ]);

        return view('modules.grooming.show', compact('order'));
    }

    public function updateOrderStatus(Request $request, GroomingOrder $order, GroomingServiceManager $manager): RedirectResponse
    {
        $this->authorize('manageOrders', $order);

        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(GroomingOrder::STATUSES))],
            'coat_condition' => ['nullable', 'string', 'max:255'],
            'skin_findings' => ['nullable', 'string', 'max:2000'],
            'style_instructions' => ['nullable', 'string', 'max:2000'],
            'is_shared_with_owner' => ['nullable', 'boolean'],
        ]);

        $manager->updateOrder($order, $validated);

        return redirect()->route('app.grooming.show', $order)
            ->with('toast', ['type' => 'success', 'message' => "Orden {$order->order_number} actualizada."]);
    }

    public function uploadPhoto(Request $request, GroomingOrder $order, GroomingServiceManager $manager): RedirectResponse
    {
        $this->authorize('manageOrders', $order);

        $validated = $request->validate([
            'photo' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'category' => ['required', Rule::in(['grooming_before', 'grooming_after'])],
            'title' => ['nullable', 'string', 'max:120'],
            'is_shared_with_owner' => ['nullable', 'boolean'],
        ]);

        $manager->uploadPhoto(
            $order,
            $request->file('photo'),
            (string) $validated['category'],
            $validated['title'] ?? null,
            (bool) ($validated['is_shared_with_owner'] ?? false)
        );

        return redirect()->route('app.grooming.show', $order)
            ->with('toast', ['type' => 'success', 'message' => 'Fotografía guardada en almacenamiento privado.']);
    }

    public function services(): View
    {
        $this->authorize('manageServices', GroomingService::class);

        $services = GroomingService::query()
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        return view('modules.grooming.services', compact('services'));
    }

    public function storeService(Request $request, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('manageServices', GroomingService::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'pet_size' => ['required', Rule::in(array_keys(GroomingService::SIZES))],
            'estimated_duration_min' => ['required', 'integer', 'min:10', 'max:480'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $service = GroomingService::query()->create([
            'name' => trim((string) $validated['name']),
            'pet_size' => $validated['pet_size'],
            'estimated_duration_min' => (int) $validated['estimated_duration_min'],
            'price' => round((float) $validated['price'], 2),
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        $audit->log('grooming.service_created', $service, newValues: ['name' => $service->name, 'price' => $service->price]);

        return redirect()->route('app.grooming.services.index')
            ->with('toast', ['type' => 'success', 'message' => "Servicio '{$service->name}' agregado al catálogo."]);
    }

    public function updateService(Request $request, GroomingService $service, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('manageServices', $service);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'pet_size' => ['required', Rule::in(array_keys(GroomingService::SIZES))],
            'estimated_duration_min' => ['required', 'integer', 'min:10', 'max:480'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $service->update([
            'name' => trim((string) $validated['name']),
            'pet_size' => $validated['pet_size'],
            'estimated_duration_min' => (int) $validated['estimated_duration_min'],
            'price' => round((float) $validated['price'], 2),
            'is_active' => (bool) ($validated['is_active'] ?? false),
        ]);

        $audit->log('grooming.service_updated', $service, newValues: ['name' => $service->name, 'price' => $service->price]);

        return redirect()->route('app.grooming.services.index')
            ->with('toast', ['type' => 'success', 'message' => "Servicio '{$service->name}' actualizado."]);
    }
}
