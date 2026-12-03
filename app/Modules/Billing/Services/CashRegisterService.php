<?php

namespace App\Modules\Billing\Services;

use App\Core\Context\ClinicContext;
use App\Core\Services\AuditLogger;
use App\Modules\Billing\Models\CashMovement;
use App\Modules\Billing\Models\CashRegister;
use App\Modules\Billing\Models\CashRegisterSession;
use App\Modules\Billing\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CashRegisterService
{
    public function __construct(
        private readonly ClinicContext $context,
        private readonly AuditLogger $auditLogger
    ) {}

    public function activeSessionForBranch(?int $branchId = null, ?int $userId = null): ?CashRegisterSession
    {
        $resolvedBranchId = $branchId ?? (int) $this->context->branchId();
        $resolvedUserId = $userId ?? auth()->id();

        if ($resolvedUserId !== null) {
            $ownSession = CashRegisterSession::query()
                ->with(['cashRegister:id,name', 'opener:id,name'])
                ->where('branch_id', $resolvedBranchId)
                ->where('status', 'open')
                ->where('opened_by', (int) $resolvedUserId)
                ->latest('id')
                ->first();

            if ($ownSession !== null) {
                return $ownSession;
            }
        }

        return CashRegisterSession::query()
            ->with(['cashRegister:id,name', 'opener:id,name'])
            ->where('branch_id', $resolvedBranchId)
            ->where('status', 'open')
            ->latest('id')
            ->first();
    }

    public function openSession(int $cashRegisterId, float $openingAmount, ?string $notes = null): CashRegisterSession
    {
        $clinicId = (int) $this->context->clinicId();
        $branchId = (int) $this->context->branchId();

        $register = CashRegister::query()
            ->where('branch_id', $branchId)
            ->where('is_active', true)
            ->findOrFail($cashRegisterId);

        $existing = CashRegisterSession::query()
            ->where('cash_register_id', $register->id)
            ->where('status', 'open')
            ->exists();

        if ($existing) {
            throw ValidationException::withMessages([
                'cash_register_id' => "La caja {$register->name} ya tiene un turno abierto.",
            ]);
        }

        $session = CashRegisterSession::query()->create([
            'clinic_id' => $clinicId,
            'branch_id' => $branchId,
            'cash_register_id' => $register->id,
            'opened_by' => auth()->id(),
            'opened_at' => now(),
            'opening_amount' => round($openingAmount, 2),
            'status' => 'open',
            'notes' => $notes,
        ]);

        $this->auditLogger->log('cash_session.opened', $session, newValues: [
            'cash_register_id' => $register->id,
            'opening_amount' => $session->opening_amount,
        ]);

        return $session;
    }

    public function recordMovement(CashRegisterSession $session, string $type, float $amount, string $concept): CashMovement
    {
        if ($session->status !== 'open') {
            throw ValidationException::withMessages(['session' => 'No puedes registrar movimientos en un turno cerrado.']);
        }

        $movement = CashMovement::query()->create([
            'clinic_id' => $session->clinic_id,
            'cash_register_session_id' => $session->id,
            'movement_type' => $type,
            'amount' => round($amount, 2),
            'concept' => trim($concept),
            'created_by' => auth()->id(),
            'created_at' => now(),
        ]);

        $this->auditLogger->log('cash_movement.recorded', $movement, newValues: [
            'movement_type' => $type,
            'amount' => $movement->amount,
            'concept' => $movement->concept,
        ]);

        return $movement;
    }

    /**
     * Calcula el resumen exacto del turno de caja sin incluir facturas anuladas.
     *
     * @return array<string, float>
     */
    public function calculateSummary(CashRegisterSession $session): array
    {
        $paymentsByMethod = Payment::query()
            ->where('cash_register_session_id', $session->id)
            ->whereHas('invoice', fn ($q) => $q->where('status', '!=', 'voided'))
            ->selectRaw('payment_method, SUM(amount) as total_amount')
            ->groupBy('payment_method')
            ->pluck('total_amount', 'payment_method');

        $cashSales = round((float) ($paymentsByMethod['cash'] ?? 0), 2);
        $debitSales = round((float) ($paymentsByMethod['debit_card'] ?? 0), 2);
        $creditSales = round((float) ($paymentsByMethod['credit_card'] ?? 0), 2);
        $transferSales = round((float) ($paymentsByMethod['transfer'] ?? 0), 2);
        $otherSales = round((float) ($paymentsByMethod['other'] ?? 0), 2);

        $movements = CashMovement::query()
            ->where('cash_register_session_id', $session->id)
            ->selectRaw('movement_type, SUM(amount) as total_amount')
            ->groupBy('movement_type')
            ->pluck('total_amount', 'movement_type');

        $cashIn = round((float) ($movements['cash_in'] ?? 0), 2);
        $cashOut = round((float) ($movements['cash_out'] ?? 0), 2);
        $expenses = round((float) ($movements['expense'] ?? 0), 2);

        $opening = round((float) $session->opening_amount, 2);
        $expectedCash = round($opening + $cashSales + $cashIn - $cashOut - $expenses, 2);
        $totalSales = round($cashSales + $debitSales + $creditSales + $transferSales + $otherSales, 2);

        return [
            'opening_amount' => $opening,
            'cash_sales' => $cashSales,
            'card_sales' => round($debitSales + $creditSales, 2),
            'transfer_sales' => $transferSales,
            'other_sales' => $otherSales,
            'total_sales' => $totalSales,
            'cash_in' => $cashIn,
            'cash_out' => $cashOut,
            'expenses' => $expenses,
            'expected_cash' => $expectedCash,
        ];
    }

    public function closeSession(CashRegisterSession $session, float $actualClosingAmount, ?string $notes = null): CashRegisterSession
    {
        if ($session->status !== 'open') {
            throw ValidationException::withMessages(['session' => 'Este turno de caja ya se encuentra cerrado.']);
        }

        return DB::transaction(function () use ($session, $actualClosingAmount, $notes): CashRegisterSession {
            $summary = $this->calculateSummary($session);
            $expected = $summary['expected_cash'];
            $actual = round($actualClosingAmount, 2);
            $difference = round($actual - $expected, 2);

            $session->update([
                'closed_by' => auth()->id(),
                'closed_at' => now(),
                'expected_closing_amount' => $expected,
                'actual_closing_amount' => $actual,
                'difference_amount' => $difference,
                'status' => 'closed',
                'notes' => trim(implode(' | ', array_filter([$session->notes, $notes]))) ?: null,
            ]);

            $this->auditLogger->log('cash_session.closed', $session, newValues: [
                'expected_closing_amount' => $expected,
                'actual_closing_amount' => $actual,
                'difference_amount' => $difference,
            ]);

            return $session->fresh(['cashRegister', 'opener', 'closer']);
        });
    }
}
