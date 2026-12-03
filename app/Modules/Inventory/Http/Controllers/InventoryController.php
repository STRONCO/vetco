<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Core\Context\ClinicContext;
use App\Http\Controllers\Controller;
use App\Modules\Inventory\Actions\AdjustStockAction;
use App\Modules\Inventory\Actions\SaveProductAction;
use App\Modules\Inventory\Http\Requests\AdjustStockRequest;
use App\Modules\Inventory\Http\Requests\SaveProductRequest;
use App\Modules\Inventory\Models\Product;
use App\Modules\Inventory\Models\ProductBatch;
use App\Modules\Inventory\Models\ProductCategory;
use App\Modules\Inventory\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function index(Request $request, ClinicContext $context): View
    {
        $this->authorize('viewAny', Product::class);

        $branchId = (int) $context->branchId();
        $search = trim((string) $request->string('q'));
        $typeFilter = trim((string) $request->string('type'));
        $categoryId = $request->integer('category_id') ?: null;
        $alertFilter = trim((string) $request->string('alert'));
        $perPage = in_array($request->integer('per_page'), [10, 15, 25, 50], true)
            ? $request->integer('per_page')
            : 15;

        $products = Product::query()
            ->with([
                'category:id,name',
                'batches' => fn ($q) => $q->where('branch_id', $branchId)->where('quantity_on_hand', '>', 0)->orderBy('expiration_date'),
            ])
            ->withSum(['batches as branch_stock' => fn ($q) => $q->where('branch_id', $branchId)], 'quantity_on_hand')
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%")
                        ->orWhere('barcode', 'like', "%{$search}%")
                        ->orWhere('active_ingredient', 'like', "%{$search}%");
                });
            })
            ->when($typeFilter !== '', fn ($q) => $q->where('item_type', $typeFilter))
            ->when($categoryId !== null, fn ($q) => $q->where('category_id', $categoryId))
            ->when($alertFilter === 'low_stock', function ($q) use ($branchId): void {
                $q->where('track_inventory', true)
                    ->whereRaw(
                        'COALESCE((SELECT SUM(quantity_on_hand) FROM product_batches WHERE product_batches.product_id = products.id AND product_batches.branch_id = ? AND product_batches.deleted_at IS NULL), 0) <= products.min_stock',
                        [$branchId]
                    );
            })
            ->when($alertFilter === 'expiring', function ($q) use ($branchId): void {
                $q->whereHas('batches', fn ($b) => $b
                    ->where('branch_id', $branchId)
                    ->where('quantity_on_hand', '>', 0)
                    ->whereNotNull('expiration_date')
                    ->whereBetween('expiration_date', [today(), today()->addDays(60)]));
            })
            ->when($alertFilter === 'expired', function ($q) use ($branchId): void {
                $q->whereHas('batches', fn ($b) => $b
                    ->where('branch_id', $branchId)
                    ->where('quantity_on_hand', '>', 0)
                    ->whereNotNull('expiration_date')
                    ->whereDate('expiration_date', '<', today()));
            })
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();

        $kpis = [
            'total_products' => Product::query()->where('is_active', true)->count(),
            'low_stock' => Product::query()
                ->where('is_active', true)
                ->where('track_inventory', true)
                ->whereRaw(
                    'COALESCE((SELECT SUM(quantity_on_hand) FROM product_batches WHERE product_batches.product_id = products.id AND product_batches.branch_id = ? AND product_batches.deleted_at IS NULL), 0) <= products.min_stock',
                    [$branchId]
                )
                ->count(),
            'expiring_soon' => ProductBatch::query()
                ->where('branch_id', $branchId)
                ->where('quantity_on_hand', '>', 0)
                ->whereNotNull('expiration_date')
                ->whereBetween('expiration_date', [today(), today()->addDays(60)])
                ->count(),
            'expired' => ProductBatch::query()
                ->where('branch_id', $branchId)
                ->where('quantity_on_hand', '>', 0)
                ->whereNotNull('expiration_date')
                ->whereDate('expiration_date', '<', today())
                ->count(),
        ];

        $categories = ProductCategory::query()->orderBy('name')->get(['id', 'name']);
        $hasFilters = $search !== '' || $typeFilter !== '' || $categoryId !== null || $alertFilter !== '';

        return view('modules.inventory.index', compact(
            'products',
            'kpis',
            'categories',
            'search',
            'typeFilter',
            'categoryId',
            'alertFilter',
            'perPage',
            'hasFilters'
        ));
    }

    public function store(SaveProductRequest $request, SaveProductAction $action): RedirectResponse|JsonResponse
    {
        $product = $action->execute($request->validated());

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $product->id,
                'sku' => $product->sku,
                'name' => $product->name,
                'cost_price' => (float) $product->cost_price,
                'track_inventory' => (bool) $product->track_inventory,
            ], 201);
        }

        return redirect()->route('app.inventory.index')
            ->with('toast', ['type' => 'success', 'message' => "Producto {$product->name} registrado."]);
    }

    public function update(SaveProductRequest $request, Product $product, SaveProductAction $action): RedirectResponse
    {
        $action->execute($request->validated(), $product);

        return redirect()->route('app.inventory.index')
            ->with('toast', ['type' => 'success', 'message' => "Producto {$product->name} actualizado."]);
    }

    public function adjustStock(AdjustStockRequest $request, Product $product, AdjustStockAction $action): RedirectResponse
    {
        $action->execute($product, $request->validated());

        return redirect()->route('app.inventory.index')
            ->with('toast', ['type' => 'success', 'message' => "Stock de {$product->name} actualizado en Kardex."]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('inventory.products.manage'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
        ]);

        $name = trim($validated['name']);
        $slug = \Illuminate\Support\Str::slug($name);

        $existing = ProductCategory::withTrashed()->where('slug', $slug)->first();
        if ($existing !== null) {
            if ($existing->trashed()) {
                $existing->restore();
                $existing->update(['name' => $name]);

                return back()->with('toast', ['type' => 'success', 'message' => 'Categoría restaurada.']);
            }

            return back()
                ->withInput()
                ->withErrors(['name' => 'Ya existe una categoría con ese nombre.']);
        }

        ProductCategory::query()->create(['name' => $name, 'slug' => $slug]);

        return back()->with('toast', ['type' => 'success', 'message' => 'Categoría creada.']);
    }

    public function storeSupplier(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('inventory.products.manage') || $request->user()->can('inventory.purchases.manage'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:180'],
            'tax_id' => ['nullable', 'string', 'max:30'],
            'contact_name' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
        ]);

        Supplier::query()->create($validated);

        return back()->with('toast', ['type' => 'success', 'message' => 'Proveedor registrado.']);
    }
}
