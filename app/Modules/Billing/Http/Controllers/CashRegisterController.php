<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Core\Context\ClinicContext;
use App\Http\Controllers\Controller;
use App\Modules\Billing\Http\Requests\CloseCashSessionRequest;
use App\Modules\Billing\Http\Requests\OpenCashSessionRequest;
use App\Modules\Billing\Models\CashMovement;
use App\Modules\Billing\Models\CashRegister;
use App\Modules\Billing\Models\CashRegisterSession;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Services\CashRegisterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CashRegisterController extends Controller
{
    public function index(ClinicContext $context, CashRegisterService $service): View
    {
        $this->authorize('operate', CashRegisterSession::class);

        $branchId = (int) $context->branchId();
        $activeSession = $service->activeSessionForBranch($branchId);
        $summary = $activeSession !== null ? $service->calculateSummary($activeSession) : null;
        $payments = collect();

        if ($activeSession !== null) {
            $activeSession->load(['movements.author:id,name']);
            $payments = $this->sessionPayments($activeSession);
        }

        $registers = CashRegister::query()
            ->where('branch_id', $branchId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        $movementTypes = CashMovement::TYPES;

        return view('modules.billing.cash', compact(
            'activeSession',
            'summary',
            'payments',
            'registers',
            'movementTypes'
        ));
    }

    public function history(Request $request, ClinicContext $context): View
    {
        $this->authorizeCashReports($request);

        $branchId = (int) $context->branchId();
        $dateFrom = trim((string) $request->string('date_from'));
        $dateTo = trim((string) $request->string('date_to'));

        $pastSessions = $this->closedSessionsQuery($branchId, $dateFrom, $dateTo)
            ->paginate(15)
            ->withQueryString();

        $hasFilters = $dateFrom !== '' || $dateTo !== '';

        return view('modules.billing.cash-history', compact(
            'pastSessions',
            'dateFrom',
            'dateTo',
            'hasFilters'
        ));
    }

    public function show(Request $request, CashRegisterSession $session, ClinicContext $context, CashRegisterService $service): View
    {
        $this->authorizeSessionRead($request, $session);
        abort_unless((int) $session->branch_id === (int) $context->branchId(), 404);

        $session->load(['cashRegister:id,name', 'opener:id,name', 'closer:id,name', 'movements.author:id,name']);
        $summary = $service->calculateSummary($session);
        $payments = $this->sessionPayments($session);

        return view('modules.billing.cash-show', compact('session', 'summary', 'payments'));
    }

    public function print(Request $request, CashRegisterSession $session, ClinicContext $context, CashRegisterService $service): View
    {
        $this->authorizeSessionRead($request, $session);
        abort_unless((int) $session->branch_id === (int) $context->branchId(), 404);

        $session->load(['cashRegister:id,name', 'opener:id,name', 'closer:id,name', 'movements.author:id,name']);
        $summary = $service->calculateSummary($session);
        $payments = $this->sessionPayments($session);

        return view('modules.billing.cash-print', compact('session', 'summary', 'payments'));
    }

    public function export(Request $request, ClinicContext $context): StreamedResponse
    {
        $this->authorizeCashReports($request);

        $branchId = (int) $context->branchId();
        $dateFrom = trim((string) $request->string('date_from'));
        $dateTo = trim((string) $request->string('date_to'));

        $sessions = $this->closedSessionsQuery($branchId, $dateFrom, $dateTo)->get();
        $filename = 'cortes-caja-vetco-'.now()->format('Y-m-d-Hi').'.csv';

        return response()->streamDownload(function () use ($sessions): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'ID Turno',
                'Caja',
                'Apertura',
                'Cierre',
                'Abrió',
                'Cerró',
                'Fondo Inicial',
                'Esperado',
                'Real Contado',
                'Diferencia',
                'Movimientos Manuales',
                'Notas',
            ]);

            foreach ($sessions as $sess) {
                fputcsv($out, [
                    $sess->id,
                    $sess->cashRegister?->name ?? '',
                    $sess->opened_at?->format('Y-m-d H:i:s'),
                    $sess->closed_at?->format('Y-m-d H:i:s'),
                    $sess->opener?->name ?? '',
                    $sess->closer?->name ?? '',
                    number_format((float) $sess->opening_amount, 2, '.', ''),
                    number_format((float) $sess->expected_closing_amount, 2, '.', ''),
                    number_format((float) $sess->actual_closing_amount, 2, '.', ''),
                    number_format((float) $sess->difference_amount, 2, '.', ''),
                    $sess->movements_count ?? 0,
                    $sess->notes ?? '',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportSession(Request $request, CashRegisterSession $session, ClinicContext $context, CashRegisterService $service): StreamedResponse
    {
        $this->authorizeSessionRead($request, $session);
        abort_unless((int) $session->branch_id === (int) $context->branchId(), 404);

        $session->load(['cashRegister:id,name', 'opener:id,name', 'closer:id,name', 'movements.author:id,name']);
        $summary = $service->calculateSummary($session);
        $payments = $this->sessionPayments($session);
        $filename = 'corte-caja-'.$session->id.'-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($session, $summary, $payments): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['RESUMEN DE CORTE DE CAJA', 'Turno #'.$session->id]);
            fputcsv($out, ['Caja', $session->cashRegister?->name ?? '']);
            fputcsv($out, ['Apertura', $session->opened_at?->format('Y-m-d H:i:s'), 'Abrió', $session->opener?->name ?? '']);
            fputcsv($out, ['Cierre', $session->closed_at?->format('Y-m-d H:i:s') ?? 'Abierto', 'Cerró', $session->closer?->name ?? '—']);
            fputcsv($out, ['Fondo Inicial', number_format($summary['opening_amount'], 2, '.', '')]);
            fputcsv($out, ['Ventas en Efectivo', number_format($summary['cash_sales'], 2, '.', '')]);
            fputcsv($out, ['Ingresos Manuales (+)', number_format($summary['cash_in'], 2, '.', '')]);
            fputcsv($out, ['Retiros a Bóveda (-)', number_format($summary['cash_out'], 2, '.', '')]);
            fputcsv($out, ['Gastos Menores (-)', number_format($summary['expenses'], 2, '.', '')]);
            fputcsv($out, ['Efectivo Esperado', number_format($summary['expected_cash'], 2, '.', '')]);
            fputcsv($out, ['Efectivo Real Contado', $session->actual_closing_amount !== null ? number_format((float) $session->actual_closing_amount, 2, '.', '') : '—']);
            fputcsv($out, ['Diferencia', $session->difference_amount !== null ? number_format((float) $session->difference_amount, 2, '.', '') : '—']);
            fputcsv($out, ['Ventas Tarjeta', number_format($summary['card_sales'], 2, '.', '')]);
            fputcsv($out, ['Ventas Transferencia', number_format($summary['transfer_sales'], 2, '.', '')]);
            fputcsv($out, ['Total Cobrado Turno', number_format($summary['total_sales'], 2, '.', '')]);

            fputcsv($out, []);
            fputcsv($out, ['MOVIMIENTOS MANUALES DE EFECTIVO']);
            fputcsv($out, ['Fecha', 'Tipo', 'Concepto', 'Usuario', 'Monto']);
            foreach ($session->movements as $mov) {
                $sign = $mov->movement_type === 'cash_in' ? 1 : -1;
                fputcsv($out, [
                    $mov->created_at?->format('Y-m-d H:i:s'),
                    $mov->typeLabel(),
                    $mov->concept,
                    $mov->author?->name ?? 'Sistema',
                    number_format($sign * (float) $mov->amount, 2, '.', ''),
                ]);
            }

            fputcsv($out, []);
            fputcsv($out, ['COBROS Y ABONOS DEL TURNO']);
            fputcsv($out, ['Fecha', 'Comprobante', 'Cliente', 'Método', 'Referencia', 'Monto']);
            foreach ($payments as $pay) {
                fputcsv($out, [
                    $pay->paid_at?->format('Y-m-d H:i:s'),
                    $pay->invoice?->invoice_number ?? '',
                    $pay->invoice?->owner?->full_name ?? 'Público en General',
                    $pay->methodLabel(),
                    $pay->reference_number ?? '',
                    number_format((float) $pay->amount, 2, '.', ''),
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function open(OpenCashSessionRequest $request, CashRegisterService $service): RedirectResponse
    {
        $validated = $request->validated();
        $service->openSession(
            cashRegisterId: (int) $validated['cash_register_id'],
            openingAmount: (float) $validated['opening_amount'],
            notes: $validated['notes'] ?? null
        );

        return redirect()->route('app.billing.cash.index')
            ->with('toast', ['type' => 'success', 'message' => 'Turno de caja abierto correctamente.']);
    }

    public function storeMovement(Request $request, CashRegisterSession $session, CashRegisterService $service): RedirectResponse
    {
        $this->authorize('operate', CashRegisterSession::class);

        $validated = $request->validate([
            'movement_type' => ['required', Rule::in(array_keys(CashMovement::TYPES))],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999'],
            'concept' => ['required', 'string', 'min:3', 'max:200'],
        ]);

        $service->recordMovement(
            session: $session,
            type: (string) $validated['movement_type'],
            amount: (float) $validated['amount'],
            concept: (string) $validated['concept']
        );

        return redirect()->route('app.billing.cash.index')
            ->with('toast', ['type' => 'success', 'message' => 'Movimiento de efectivo registrado.']);
    }

    public function close(CloseCashSessionRequest $request, CashRegisterSession $session, CashRegisterService $service): RedirectResponse
    {
        $validated = $request->validated();
        $closed = $service->closeSession(
            session: $session,
            actualClosingAmount: (float) $validated['actual_closing_amount'],
            notes: $validated['notes'] ?? null
        );

        $diff = number_format((float) $closed->difference_amount, 2);

        return redirect()->route('app.billing.cash.index')
            ->with('toast', ['type' => 'success', 'message' => "Corte de caja cerrado. Diferencia: \${$diff}."]);
    }

    private function closedSessionsQuery(int $branchId, string $dateFrom, string $dateTo)
    {
        return CashRegisterSession::query()
            ->with(['cashRegister:id,name', 'opener:id,name', 'closer:id,name'])
            ->withCount('movements')
            ->where('branch_id', $branchId)
            ->where('status', 'closed')
            ->when($dateFrom !== '', fn ($q) => $q->whereDate('closed_at', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($q) => $q->whereDate('closed_at', '<=', $dateTo))
            ->latest('closed_at');
    }

    private function sessionPayments(CashRegisterSession $session)
    {
        return Payment::query()
            ->with(['invoice:id,invoice_number,status,owner_id', 'invoice.owner:id,full_name'])
            ->where('cash_register_session_id', $session->id)
            ->whereHas('invoice', fn ($q) => $q->where('status', '!=', 'voided'))
            ->orderBy('paid_at')
            ->get();
    }

    private function authorizeCashReports(Request $request): void
    {
        $user = $request->user();
        abort_unless(
            $user !== null && ($user->can('billing.reports.view') || $user->can('billing.cash_register.close_any')),
            403
        );
    }

    private function authorizeSessionRead(Request $request, CashRegisterSession $session): void
    {
        $user = $request->user();
        if ($user === null) {
            abort(403);
        }

        if ($user->can('billing.reports.view') || $user->can('billing.cash_register.close_any')) {
            return;
        }

        // Un cajero solo puede imprimir/exportar su propio turno mientras siga abierto
        abort_unless(
            $session->status === 'open' && $user->can('billing.cash_register.operate'),
            403
        );
    }
}
