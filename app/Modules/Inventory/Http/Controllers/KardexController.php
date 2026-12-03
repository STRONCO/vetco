<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Core\Context\ClinicContext;
use App\Http\Controllers\Controller;
use App\Modules\Inventory\Actions\ReceivePurchaseOrderAction;
use App\Modules\Inventory\Http\Requests\StorePurchaseOrderRequest;
use App\Modules\Inventory\Models\InventoryMovement;
use App\Modules\Inventory\Models\Product;
use App\Modules\Inventory\Models\ProductCategory;
use App\Modules\Inventory\Models\PurchaseOrder;
use App\Modules\Inventory\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KardexController extends Controller
{
    public function index(Request $request, ClinicContext $context): View
    {
        abort_unless($request->user()->can('inventory.kardex.view'), 403);

        $branchId = (int) $context->branchId();
        $productId = $request->integer('product_id') ?: null;
        $type = trim((string) $request->string('type'));
        $dateFrom = trim((string) $request->string('date_from'));
        $dateTo = trim((string) $request->string('date_to'));

        $movements = $this->kardexQuery($branchId, $productId, $type, $dateFrom, $dateTo)
            ->paginate(25)
            ->withQueryString();

        $products = Product::query()->where('track_inventory', true)->orderBy('name')->get(['id', 'sku', 'name']);
        $hasFilters = $productId !== null || $type !== '' || $dateFrom !== '' || $dateTo !== '';

        return view('modules.inventory.kardex', compact(
            'movements',
            'products',
            'productId',
            'type',
            'dateFrom',
            'dateTo',
            'hasFilters'
        ));
    }

    public function export(Request $request, ClinicContext $context): StreamedResponse
    {
        abort_unless($request->user()->can('inventory.kardex.view'), 403);

        $branchId = (int) $context->branchId();
        $productId = $request->integer('product_id') ?: null;
        $type = trim((string) $request->string('type'));
        $dateFrom = trim((string) $request->string('date_from'));
        $dateTo = trim((string) $request->string('date_to'));

        $movements = $this->kardexQuery($branchId, $productId, $type, $dateFrom, $dateTo)->get();
        $filename = 'kardex-vetco-'.now()->format('Y-m-d-Hi').'.csv';

        return response()->streamDownload(function () use ($movements): void {
            $out = fopen('php://output', 'w');
            // BOM UTF-8 para que Excel muestre acentos correctamente
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Fecha', 'SKU', 'Producto', 'Lote', 'Caducidad', 'Movimiento', 'Variación (±)', 'Stock Final', 'Unidad', 'Costo Unit.', 'Usuario', 'Nota']);

            foreach ($movements as $mov) {
                fputcsv($out, [
                    $mov->created_at?->format('Y-m-d H:i:s'),
                    $mov->product?->sku,
                    $mov->product?->name,
                    $mov->batch?->batch_number ?? '',
                    $mov->batch?->expiration_date?->format('Y-m-d') ?? '',
                    $mov->typeLabel(),
                    (float) $mov->quantity_delta,
                    (float) $mov->stock_after,
                    $mov->product?->unit_of_measure ?? '',
                    (float) $mov->unit_cost,
                    $mov->author?->name ?? 'Sistema',
                    $mov->notes ?? '',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function purchases(Request $request, ClinicContext $context): View
    {
        abort_unless($request->user()->can('inventory.purchases.manage'), 403);

        $branchId = (int) $context->branchId();

        $orders = PurchaseOrder::query()
            ->with(['supplier:id,name', 'items.product:id,name,sku'])
            ->where('branch_id', $branchId)
            ->latest('id')
            ->paginate(12);

        $suppliers = Supplier::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'phone']);
        $products = Product::query()->where('is_active', true)->where('track_inventory', true)->orderBy('name')->get(['id', 'sku', 'name', 'cost_price']);
        $categories = ProductCategory::query()->orderBy('name')->get(['id', 'name']);

        return view('modules.inventory.purchases', compact('orders', 'suppliers', 'products', 'categories'));
    }

    public function storePurchase(StorePurchaseOrderRequest $request, ReceivePurchaseOrderAction $action): RedirectResponse
    {
        $order = $action->execute($request->validated());

        return redirect()->route('app.inventory.purchases')
            ->with('toast', ['type' => 'success', 'message' => "Compra {$order->order_number} recibida e ingresada a inventario."]);
    }

    private function kardexQuery(int $branchId, ?int $productId, string $type, string $dateFrom, string $dateTo)
    {
        return InventoryMovement::query()
            ->with(['product:id,sku,name,unit_of_measure', 'batch:id,batch_number,expiration_date', 'author:id,name'])
            ->where('branch_id', $branchId)
            ->when($productId !== null, fn ($q) => $q->where('product_id', $productId))
            ->when($type !== '', fn ($q) => $q->where('movement_type', $type))
            ->when($dateFrom !== '', fn ($q) => $q->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($q) => $q->whereDate('created_at', '<=', $dateTo))
            ->latest('id');
    }
}
