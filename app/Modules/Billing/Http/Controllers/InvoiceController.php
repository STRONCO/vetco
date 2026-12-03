<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Core\Context\ClinicContext;
use App\Http\Controllers\Controller;
use App\Modules\Billing\Actions\VoidInvoiceAction;
use App\Modules\Billing\Http\Requests\StoreInvoicePaymentRequest;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Services\CashRegisterService;
use App\Modules\Billing\Services\PosCheckoutService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InvoiceController extends Controller
{
    public function index(Request $request, ClinicContext $context): View
    {
        $this->authorize('viewAny', Invoice::class);

        $branchId = (int) $context->branchId();
        $search = trim((string) $request->string('q'));
        $status = trim((string) $request->string('status'));
        $dateFrom = trim((string) $request->string('date_from'));
        $dateTo = trim((string) $request->string('date_to'));
        $paymentMethod = trim((string) $request->string('payment_method'));

        $todayTotal = (float) Invoice::query()
            ->where('branch_id', $branchId)
            ->whereDate('issued_at', today())
            ->where('status', '!=', 'voided')
            ->sum('total');

        $todayCount = Invoice::query()
            ->where('branch_id', $branchId)
            ->whereDate('issued_at', today())
            ->where('status', '!=', 'voided')
            ->count();

        $pendingQuery = Invoice::query()
            ->where('branch_id', $branchId)
            ->whereIn('status', ['pending', 'partial']);

        $kpis = [
            'today_total' => $todayTotal,
            'today_count' => $todayCount,
            'today_avg' => $todayCount > 0 ? round($todayTotal / $todayCount, 2) : 0.0,
            'month_total' => (float) Invoice::query()
                ->where('branch_id', $branchId)
                ->whereMonth('issued_at', now()->month)
                ->whereYear('issued_at', now()->year)
                ->where('status', '!=', 'voided')
                ->sum('total'),
            'pending_balance' => (float) (clone $pendingQuery)
                ->selectRaw('COALESCE(SUM(total - paid_total), 0) as balance')
                ->value('balance'),
            'pending_count' => (clone $pendingQuery)->count(),
        ];

        $invoices = $this->filteredInvoicesQuery($branchId, $search, $status, $dateFrom, $dateTo, $paymentMethod)
            ->paginate(15)
            ->withQueryString();

        $statuses = Invoice::STATUSES;
        $paymentMethods = Payment::METHODS;
        $hasFilters = $search !== '' || $status !== '' || $dateFrom !== '' || $dateTo !== '' || $paymentMethod !== '';

        return view('modules.billing.invoices.index', compact(
            'invoices',
            'kpis',
            'search',
            'status',
            'dateFrom',
            'dateTo',
            'paymentMethod',
            'statuses',
            'paymentMethods',
            'hasFilters'
        ));
    }

    public function export(Request $request, ClinicContext $context): StreamedResponse
    {
        $this->authorize('viewAny', Invoice::class);

        $branchId = (int) $context->branchId();
        $search = trim((string) $request->string('q'));
        $status = trim((string) $request->string('status'));
        $dateFrom = trim((string) $request->string('date_from'));
        $dateTo = trim((string) $request->string('date_to'));
        $paymentMethod = trim((string) $request->string('payment_method'));

        $invoices = $this->filteredInvoicesQuery($branchId, $search, $status, $dateFrom, $dateTo, $paymentMethod)->get();
        $filename = 'ventas-vetco-'.now()->format('Y-m-d-Hi').'.csv';

        return response()->streamDownload(function () use ($invoices): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Folio',
                'Fecha',
                'Tipo',
                'Cliente',
                'Paciente',
                'Estado',
                'Métodos de Pago',
                'Subtotal',
                'Descuentos',
                'IVA',
                'Total',
                'Pagado',
                'Saldo Pendiente',
            ]);

            foreach ($invoices as $inv) {
                $methods = $inv->payments
                    ->map(fn (Payment $p): string => $p->methodLabel())
                    ->unique()
                    ->implode(', ');

                fputcsv($out, [
                    $inv->invoice_number,
                    $inv->issued_at?->format('Y-m-d H:i:s'),
                    $inv->document_type === 'invoice' ? 'Factura' : 'Ticket',
                    $inv->owner?->full_name ?? 'Público en General',
                    $inv->patient?->name ?? 'Venta mostrador',
                    $inv->statusLabel(),
                    $methods !== '' ? $methods : 'Sin pago',
                    number_format((float) $inv->subtotal, 2, '.', ''),
                    number_format((float) $inv->discount_total, 2, '.', ''),
                    number_format((float) $inv->tax_total, 2, '.', ''),
                    number_format((float) $inv->total, 2, '.', ''),
                    number_format((float) $inv->paid_total, 2, '.', ''),
                    number_format($inv->status === 'voided' ? 0.0 : $inv->balanceDue(), 2, '.', ''),
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return Builder<Invoice>
     */
    private function filteredInvoicesQuery(
        int $branchId,
        string $search,
        string $status,
        string $dateFrom,
        string $dateTo,
        string $paymentMethod
    ): Builder {
        return Invoice::query()
            ->with(['owner:id,full_name,phone', 'patient:id,name', 'payments:id,invoice_id,payment_method,amount'])
            ->where('branch_id', $branchId)
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('invoice_number', 'like', "%{$search}%")
                        ->orWhereHas('owner', fn ($o) => $o->where('full_name', 'like', "%{$search}%"));
                });
            })
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($dateFrom !== '', fn ($q) => $q->whereDate('issued_at', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($q) => $q->whereDate('issued_at', '<=', $dateTo))
            ->when($paymentMethod !== '' && array_key_exists($paymentMethod, Payment::METHODS), function ($q) use ($paymentMethod): void {
                $q->whereHas('payments', fn ($p) => $p->where('payment_method', $paymentMethod));
            })
            ->latest('issued_at')
            ->latest('id');
    }

    public function show(Invoice $invoice, CashRegisterService $cashService): View
    {
        $this->authorize('view', $invoice);

        $invoice->load(['owner', 'patient', 'branch', 'items.product:id,sku', 'payments.cashier:id,name']);
        $activeSession = $cashService->activeSessionForBranch((int) $invoice->branch_id);
        $paymentMethods = Payment::METHODS;

        return view('modules.billing.invoices.show', compact('invoice', 'activeSession', 'paymentMethods'));
    }

    public function storePayment(
        StoreInvoicePaymentRequest $request,
        Invoice $invoice,
        PosCheckoutService $checkoutService
    ): RedirectResponse {
        $this->authorize('create', Invoice::class);

        $payment = $checkoutService->recordPayment($invoice, $request->validated());
        $fresh = $invoice->fresh();

        $msg = $fresh->status === 'paid'
            ? "Abono de \$".number_format((float) $payment->amount, 2)." registrado. Comprobante {$fresh->invoice_number} liquidado."
            : "Abono de \$".number_format((float) $payment->amount, 2).' registrado. Saldo restante: $'.number_format($fresh->balanceDue(), 2).'.';

        return redirect()->route('app.billing.invoices.show', $invoice)
            ->with('toast', ['type' => 'success', 'message' => $msg]);
    }

    public function print(Invoice $invoice): View
    {
        $this->authorize('view', $invoice);

        $invoice->load(['clinic', 'branch', 'owner', 'patient', 'items', 'payments']);

        return view('modules.billing.invoices.print', compact('invoice'));
    }

    public function void(Request $request, Invoice $invoice, VoidInvoiceAction $action): RedirectResponse
    {
        $this->authorize('void', $invoice);

        $validated = $request->validate([
            'void_reason' => ['required', 'string', 'min:5', 'max:255'],
        ]);

        $action->execute($invoice, (string) $validated['void_reason']);

        return redirect()->route('app.billing.invoices.show', $invoice)
            ->with('toast', ['type' => 'success', 'message' => "Venta {$invoice->invoice_number} anulada y stock restaurado en Kardex."]);
    }
}
