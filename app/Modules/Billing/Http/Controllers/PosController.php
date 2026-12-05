<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Core\Context\ClinicContext;
use App\Http\Controllers\Controller;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\Billing\Http\Requests\PosCheckoutRequest;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Services\CashRegisterService;
use App\Modules\Billing\Services\PosCheckoutService;
use App\Modules\Grooming\Models\GroomingOrder;
use App\Modules\Hospitalization\Models\Hospitalization;
use App\Modules\Inventory\Models\Product;
use App\Modules\Patients\Actions\SaveOwnerAction;
use App\Modules\Patients\Models\Owner;
use App\Modules\Patients\Models\Patient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PosController extends Controller
{
    private const INITIAL_PRODUCT_LIMIT = 8;

    private const SEARCH_PRODUCT_LIMIT = 24;

    public function index(Request $request, ClinicContext $context, CashRegisterService $cashService): View
    {
        $this->authorize('create', Invoice::class);

        $branchId = (int) $context->branchId();
        $activeSession = $cashService->activeSessionForBranch($branchId);

        $totalProductsCount = Product::query()
            ->where('is_active', true)
            ->count();

        $initialProducts = Product::query()
            ->select([
                'products.id', 'products.sku', 'products.barcode', 'products.name', 'products.item_type',
                'products.presentation', 'products.unit_of_measure', 'products.sale_price',
                'products.tax_rate', 'products.track_inventory',
            ])
            ->selectSub(
                DB::table('invoice_items')
                    ->selectRaw('COALESCE(SUM(quantity), 0)')
                    ->whereColumn('invoice_items.product_id', 'products.id'),
                'sold_qty'
            )
            ->withSum(['batches as branch_stock' => fn ($q) => $q->where('branch_id', $branchId)], 'quantity_on_hand')
            ->where('is_active', true)
            ->orderByDesc('sold_qty')
            ->orderBy('name')
            ->limit(self::INITIAL_PRODUCT_LIMIT)
            ->get()
            ->map(fn (Product $prod): array => $this->formatProduct($prod))
            ->values();

        $lastInvoiceModel = Invoice::query()
            ->with(['items', 'payments', 'owner:id,full_name,phone', 'patient:id,name,species'])
            ->where('branch_id', $branchId)
            ->whereDate('issued_at', today())
            ->where('status', '!=', 'voided')
            ->latest('id')
            ->first();

        $lastInvoice = $lastInvoiceModel !== null ? $this->formatEmittedInvoice($lastInvoiceModel) : null;

        $initialOwners = Owner::query()
            ->orderBy('full_name')
            ->limit(15)
            ->get(['id', 'full_name', 'phone', 'tax_id'])
            ->map(fn (Owner $ow): array => $this->formatOwner($ow))
            ->values();

        $oldOwnerId = $request->old('owner_id');
        $oldPatientId = $request->old('patient_id');
        $oldAppointmentId = $request->old('appointment_id');
        $oldNotes = $request->old('notes');
        $prefillItems = [];
        $prefillLabel = null;

        // Precarga desde Cita o Orden de Estética si no venimos de un error de validación
        if ($oldOwnerId === null && $request->old('items') === null) {
            if ($request->filled('grooming_order_id')) {
                $order = GroomingOrder::query()
                    ->with(['items'])
                    ->find($request->integer('grooming_order_id'));

                if ($order !== null) {
                    $oldOwnerId = $order->owner_id;
                    $oldPatientId = $order->patient_id;
                    $oldAppointmentId = $order->appointment_id;
                    $oldNotes = "Orden de estética {$order->order_number}";
                    $prefillLabel = "Orden de estética {$order->order_number}";

                    foreach ($order->items as $gItem) {
                        $price = round((float) $gItem->price, 2);
                        $prefillItems[] = [
                            'id' => null,
                            'name' => $gItem->service_name,
                            'sku' => 'EST',
                            'unit_of_measure' => 'servicio',
                            'catalog_price' => $price,
                            'price' => $price,
                            'price_override_reason' => '',
                            'tax_rate' => 16.0,
                            'track_inventory' => false,
                            'stock' => 0,
                            'qty' => 1,
                            'discount_type' => 'percent',
                            'discount_value' => 0,
                        ];
                    }
                }
            } elseif ($request->filled('hospitalization_id')) {
                $hosp = Hospitalization::query()
                    ->with(['kennel:id,code,ward,daily_rate', 'medications.product:id,sale_price,tax_rate'])
                    ->find($request->integer('hospitalization_id'));

                if ($hosp !== null) {
                    $oldOwnerId = $hosp->owner_id;
                    $oldPatientId = $hosp->patient_id;
                    $oldNotes = "Hospitalización {$hosp->admission_number}";
                    $prefillLabel = "Hospitalización {$hosp->admission_number}";

                    // 1. Estancia en jaula (tarifa diaria × días)
                    if ($hosp->kennel !== null && (float) $hosp->kennel->daily_rate > 0) {
                        $start = $hosp->admitted_at ?? now();
                        $end = $hosp->discharged_at ?? now();
                        $minutes = max(1, $start->diffInMinutes($end));
                        $days = max(1, (int) ceil($minutes / 1440));
                        $dailyRate = round((float) $hosp->kennel->daily_rate, 2);

                        $prefillItems[] = [
                            'id' => null,
                            'name' => "Estancia hospitalaria · Jaula {$hosp->kennel->code} ({$hosp->kennel->wardLabel()})",
                            'sku' => 'HOSP',
                            'unit_of_measure' => 'día',
                            'catalog_price' => $dailyRate,
                            'price' => $dailyRate,
                            'price_override_reason' => '',
                            'tax_rate' => 16.0,
                            'track_inventory' => false,
                            'stock' => 0,
                            'qty' => $days,
                            'discount_type' => 'percent',
                            'discount_value' => 0,
                        ];
                    }

                    // 2. Medicamentos ya administrados (sin product_id para no volver a descontar stock)
                    foreach ($hosp->medications->where('status', 'administered') as $med) {
                        $medPrice = $med->product !== null ? round((float) $med->product->sale_price, 2) : 0.0;
                        $medTax = $med->product !== null ? round((float) $med->product->tax_rate, 2) : 16.0;
                        $prefillItems[] = [
                            'id' => null,
                            'name' => 'Medicamento aplicado: '.$med->medication_name.($med->dosage ? " ({$med->dosage})" : ''),
                            'sku' => 'HOSP-MED',
                            'unit_of_measure' => 'dosis',
                            'catalog_price' => $medPrice,
                            'price' => $medPrice,
                            'price_override_reason' => '',
                            'tax_rate' => $medTax,
                            'track_inventory' => false,
                            'stock' => 0,
                            'qty' => 1,
                            'discount_type' => 'percent',
                            'discount_value' => 0,
                        ];
                    }
                }
            } elseif ($request->filled('appointment_id')) {
                $appointment = Appointment::query()
                    ->with(['type:id,name'])
                    ->find($request->integer('appointment_id'));

                if ($appointment !== null) {
                    $oldOwnerId = $appointment->owner_id;
                    $oldPatientId = $appointment->patient_id;
                    $oldAppointmentId = $appointment->id;
                    $oldNotes = trim('Cita: '.($appointment->type?->name ?: $appointment->reason ?: "#{$appointment->id}"));
                    $prefillLabel = $oldNotes;
                }
            }
        }

        $selectedOwner = null;
        $selectedOwnerPatients = collect();

        if (! empty($oldOwnerId)) {
            $owner = Owner::query()->find((int) $oldOwnerId, ['id', 'full_name', 'phone', 'tax_id']);
            if ($owner !== null) {
                $selectedOwner = $this->formatOwner($owner);
                $selectedOwnerPatients = Patient::query()
                    ->where('owner_id', $owner->id)
                    ->orderBy('name')
                    ->get(['id', 'owner_id', 'name', 'species', 'breed'])
                    ->map(fn (Patient $pt): array => $this->formatPatient($pt))
                    ->values();
            }
        }

        $productTypes = Product::TYPES;
        $paymentMethods = Payment::METHODS;

        $hydratedItems = $request->old('items') !== null
            ? $this->hydrateOldItems((array) $request->old('items', []), $branchId)
            : $prefillItems;

        $oldState = [
            'document_type' => $request->old('document_type', 'ticket'),
            'owner_id' => $oldOwnerId ? (int) $oldOwnerId : null,
            'patient_id' => $oldPatientId ? (int) $oldPatientId : null,
            'appointment_id' => $oldAppointmentId ? (int) $oldAppointmentId : null,
            'notes' => (string) ($oldNotes ?? ''),
            'cfdi_use' => $request->old('cfdi_use', ''),
            'payment_form_code' => $request->old('payment_form_code', ''),
            'allow_partial' => (bool) $request->old('allow_partial', false),
            'is_shared_with_owner' => $request->old('is_shared_with_owner') !== null
                ? (bool) $request->old('is_shared_with_owner')
                : true,
            'items' => $hydratedItems,
            'payments' => array_values((array) $request->old('payments', [])),
        ];

        $posBootstrap = [
            'clinicId' => (int) $context->clinicId(),
            'branchId' => $branchId,
            'hasActiveSession' => $activeSession !== null,
            'initialProducts' => $initialProducts,
            'totalProductsCount' => $totalProductsCount,
            'initialOwners' => $initialOwners,
            'selectedOwner' => $selectedOwner,
            'selectedOwnerPatients' => $selectedOwnerPatients,
            'paymentMethods' => $paymentMethods,
            'oldState' => $oldState,
            'lastInvoice' => $lastInvoice,
            'endpoints' => [
                'products' => route('app.billing.pos.products'),
                'owners' => route('app.billing.pos.owners'),
                'storeOwner' => route('app.billing.pos.owners.store'),
                'ownerPatientsBase' => route('app.billing.pos.owner_patients', ['owner' => '__OWNER__']),
                'checkout' => route('app.billing.pos.checkout'),
            ],
        ];

        return view('modules.billing.pos', compact(
            'activeSession',
            'productTypes',
            'oldState',
            'prefillLabel',
            'posBootstrap'
        ));
    }

    public function searchProducts(Request $request, ClinicContext $context): JsonResponse
    {
        $this->authorize('create', Invoice::class);

        $branchId = (int) $context->branchId();
        $search = trim((string) $request->string('q'));
        $type = trim((string) $request->string('type'));
        $exact = $request->boolean('exact');

        $baseQuery = Product::query()
            ->where('is_active', true)
            ->when($type !== '' && array_key_exists($type, Product::TYPES), fn ($q) => $q->where('item_type', $type));

        if ($exact && $search !== '') {
            $exactProduct = (clone $baseQuery)
                ->withSum(['batches as branch_stock' => fn ($q) => $q->where('branch_id', $branchId)], 'quantity_on_hand')
                ->where(function ($q) use ($search): void {
                    $q->whereRaw('LOWER(barcode) = ?', [mb_strtolower($search)])
                        ->orWhereRaw('LOWER(sku) = ?', [mb_strtolower($search)]);
                })
                ->first([
                    'id', 'sku', 'barcode', 'name', 'item_type', 'presentation',
                    'unit_of_measure', 'sale_price', 'tax_rate', 'track_inventory',
                ]);

            if ($exactProduct !== null) {
                return response()->json([
                    'exact_match' => $this->formatProduct($exactProduct),
                    'items' => [$this->formatProduct($exactProduct)],
                    'total_matching' => 1,
                ]);
            }
        }

        $filteredQuery = (clone $baseQuery)->when($search !== '', function ($q) use ($search): void {
            $like = '%'.mb_strtolower($search).'%';
            $q->where(function ($sub) use ($like): void {
                $sub->whereRaw('LOWER(name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(sku) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(COALESCE(barcode, \'\')) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(COALESCE(presentation, \'\')) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(COALESCE(active_ingredient, \'\')) LIKE ?', [$like]);
            });
        });

        $totalMatching = (clone $filteredQuery)->count();

        $products = $filteredQuery
            ->select([
                'products.id', 'products.sku', 'products.barcode', 'products.name', 'products.item_type',
                'products.presentation', 'products.unit_of_measure', 'products.sale_price',
                'products.tax_rate', 'products.track_inventory',
            ])
            ->selectSub(
                DB::table('invoice_items')
                    ->selectRaw('COALESCE(SUM(quantity), 0)')
                    ->whereColumn('invoice_items.product_id', 'products.id'),
                'sold_qty'
            )
            ->withSum(['batches as branch_stock' => fn ($q) => $q->where('branch_id', $branchId)], 'quantity_on_hand')
            ->orderByDesc('sold_qty')
            ->orderBy('name')
            ->limit($search === '' && $type === '' ? self::INITIAL_PRODUCT_LIMIT : self::SEARCH_PRODUCT_LIMIT)
            ->get()
            ->map(fn (Product $prod): array => $this->formatProduct($prod))
            ->values();

        return response()->json([
            'exact_match' => null,
            'items' => $products,
            'total_matching' => $totalMatching,
        ]);
    }

    public function searchOwners(Request $request): JsonResponse
    {
        $this->authorize('create', Invoice::class);

        $search = trim((string) $request->string('q'));

        $owners = Owner::query()
            ->active()
            ->when($search !== '', function ($q) use ($search): void {
                $like = '%'.mb_strtolower($search).'%';
                $q->where(function ($sub) use ($like): void {
                    $sub->whereRaw('LOWER(full_name) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(COALESCE(phone, \'\')) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(COALESCE(tax_id, \'\')) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(COALESCE(email, \'\')) LIKE ?', [$like]);
                });
            })
            ->orderBy('full_name')
            ->limit(20)
            ->get(['id', 'full_name', 'phone', 'tax_id'])
            ->map(fn (Owner $ow): array => $this->formatOwner($ow))
            ->values();

        return response()->json(['items' => $owners]);
    }

    public function quickStoreOwner(Request $request, SaveOwnerAction $action): JsonResponse
    {
        $this->authorize('create', Invoice::class);

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'min:3', 'max:160'],
            'phone' => ['required', 'string', 'min:7', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
        ]);

        $owner = $action->execute([
            'full_name' => $validated['full_name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'] ?? null,
            'portal_enabled' => false,
        ]);

        return response()->json([
            'ok' => true,
            'message' => "Cliente {$owner->full_name} registrado.",
            'owner' => $this->formatOwner($owner),
        ], 201);
    }

    public function ownerPatients(Owner $owner): JsonResponse
    {
        $this->authorize('create', Invoice::class);

        $patients = Patient::query()
            ->active()
            ->where('owner_id', $owner->id)
            ->orderBy('name')
            ->get(['id', 'owner_id', 'name', 'species', 'breed'])
            ->map(fn (Patient $pt): array => $this->formatPatient($pt))
            ->values();

        return response()->json(['items' => $patients]);
    }

    public function checkout(PosCheckoutRequest $request, PosCheckoutService $checkoutService): RedirectResponse|JsonResponse
    {
        $invoice = $checkoutService->checkout($request->validated());

        $balance = $invoice->balanceDue();
        $message = $balance > 0
            ? "Venta {$invoice->invoice_number} registrada con saldo pendiente de \$".number_format($balance, 2).'.'
            : "Venta {$invoice->invoice_number} registrada por \$".number_format((float) $invoice->total, 2).'.';

        if ($request->expectsJson()) {
            $invoice->load(['items', 'payments', 'owner:id,full_name,phone', 'patient:id,name,species']);

            return response()->json([
                'ok' => true,
                'message' => $message,
                'invoice' => $this->formatEmittedInvoice($invoice),
            ], 201);
        }

        return redirect()->route('app.billing.invoices.show', $invoice)
            ->with('toast', ['type' => 'success', 'message' => $message]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatEmittedInvoice(Invoice $invoice): array
    {
        return [
            'id' => $invoice->id,
            'invoice_number' => $invoice->invoice_number,
            'document_type' => $invoice->document_type,
            'status' => $invoice->status,
            'status_label' => $invoice->statusLabel(),
            'issued_at' => $invoice->issued_at?->format('d/m/Y H:i'),
            'owner_name' => $invoice->owner?->full_name ?? 'Público en General',
            'owner_phone' => $invoice->owner?->phone,
            'patient_name' => $invoice->patient?->name,
            'subtotal' => round((float) $invoice->subtotal, 2),
            'discount_total' => round((float) $invoice->discount_total, 2),
            'tax_total' => round((float) $invoice->tax_total, 2),
            'total' => round((float) $invoice->total, 2),
            'paid_total' => round((float) $invoice->paid_total, 2),
            'balance_due' => round($invoice->balanceDue(), 2),
            'print_url' => route('billing.invoices.print', $invoice),
            'show_url' => route('app.billing.invoices.show', $invoice),
            'items' => $invoice->items->map(fn ($item): array => [
                'description' => $item->description,
                'quantity' => (float) $item->quantity,
                'unit_price' => round((float) $item->unit_price, 2),
                'discount_amount' => round((float) $item->discount_amount, 2),
                'tax_amount' => round((float) $item->tax_amount, 2),
                'line_total' => round((float) $item->line_total, 2),
            ])->values()->all(),
            'payments' => $invoice->payments->map(fn ($pay): array => [
                'method_label' => $pay->methodLabel(),
                'amount' => round((float) $pay->amount, 2),
                'tendered_amount' => round((float) $pay->tendered_amount, 2),
                'change_amount' => round((float) $pay->change_amount, 2),
                'reference_number' => $pay->reference_number,
            ])->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatProduct(Product $prod): array
    {
        return [
            'id' => $prod->id,
            'name' => $prod->name,
            'sku' => $prod->sku,
            'barcode' => $prod->barcode,
            'item_type' => $prod->item_type,
            'type_label' => Product::TYPES[$prod->item_type] ?? $prod->item_type,
            'presentation' => $prod->presentation,
            'unit_of_measure' => $prod->unit_of_measure ?: 'pieza',
            'price' => round((float) $prod->sale_price, 2),
            'tax_rate' => round((float) $prod->tax_rate, 2),
            'track_inventory' => (bool) $prod->track_inventory,
            'stock' => round((float) ($prod->branch_stock ?? 0), 3),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatOwner(Owner $owner): array
    {
        return [
            'id' => $owner->id,
            'full_name' => $owner->full_name,
            'phone' => $owner->phone,
            'tax_id' => $owner->tax_id,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatPatient(Patient $patient): array
    {
        return [
            'id' => $patient->id,
            'owner_id' => $patient->owner_id,
            'name' => $patient->name,
            'species' => $patient->species,
            'breed' => $patient->breed,
        ];
    }

    /**
     * Rehidrata los renglones previos del carrito si la validación del checkout falló.
     *
     * @param  array<int, mixed>  $oldItems
     * @return list<array<string, mixed>>
     */
    private function hydrateOldItems(array $oldItems, int $branchId): array
    {
        if ($oldItems === []) {
            return [];
        }

        $productIds = collect($oldItems)
            ->pluck('product_id')
            ->filter()
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values();

        $productsById = $productIds->isNotEmpty()
            ? Product::query()
                ->withSum(['batches as branch_stock' => fn ($q) => $q->where('branch_id', $branchId)], 'quantity_on_hand')
                ->whereIn('id', $productIds)
                ->get([
                    'id', 'sku', 'barcode', 'name', 'item_type', 'presentation',
                    'unit_of_measure', 'sale_price', 'tax_rate', 'track_inventory',
                ])
                ->keyBy('id')
            : collect();

        $hydrated = [];
        foreach ($oldItems as $row) {
            if (! is_array($row)) {
                continue;
            }

            $productId = ! empty($row['product_id']) ? (int) $row['product_id'] : null;
            $product = $productId ? $productsById->get($productId) : null;

            $catalogPrice = $product !== null
                ? round((float) $product->sale_price, 2)
                : round((float) ($row['unit_price'] ?? 0), 2);

            $hydrated[] = [
                'id' => $product?->id ?? $productId,
                'name' => $product?->name ?? (string) ($row['description'] ?? 'Concepto'),
                'sku' => $product?->sku ?? '',
                'unit_of_measure' => $product?->unit_of_measure ?: 'pieza',
                'catalog_price' => $catalogPrice,
                'price' => round((float) ($row['unit_price'] ?? $catalogPrice), 2),
                'price_override_reason' => (string) ($row['price_override_reason'] ?? ''),
                'tax_rate' => $product !== null ? round((float) $product->tax_rate, 2) : round((float) ($row['tax_rate'] ?? 16), 2),
                'track_inventory' => $product !== null ? (bool) $product->track_inventory : false,
                'stock' => $product !== null ? round((float) ($product->branch_stock ?? 0), 3) : 0,
                'qty' => max(0.001, (float) ($row['quantity'] ?? 1)),
                'discount_type' => ($row['discount_type'] ?? 'amount') === 'percent' ? 'percent' : 'amount',
                'discount_value' => max(0.0, (float) ($row['discount_value'] ?? $row['discount_amount'] ?? 0)),
            ];
        }

        return $hydrated;
    }
}
