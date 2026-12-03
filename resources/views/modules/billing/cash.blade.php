@extends('layouts.app')

@section('title', 'Caja y Cortes')
@section('page_title', 'Caja y Cortes de Turno')

@section('content')
    <div class="space-y-5">
        <x-ui.page-header
            title="Mi Caja — Turno Actual"
            subtitle="Apertura de turno, registro de gastos o retiros en efectivo, cobros recibidos y arqueo final."
        >
            <x-slot:actions>
                @if($activeSession !== null)
                    <a href="{{ route('app.billing.cash.export-session', $activeSession) }}" class="vetco-btn vetco-btn-outline text-xs">Exportar CSV</a>
                    <a href="{{ route('app.billing.cash.print', $activeSession) }}" target="_blank" class="vetco-btn vetco-btn-outline text-xs">Imprimir Corte</a>
                @endif
            </x-slot:actions>
        </x-ui.page-header>

        @if($activeSession === null)
            <section class="vetco-card p-6 max-w-xl space-y-4">
                <div>
                    <span class="vetco-badge" style="background: var(--status-warn-bg); color: var(--status-warn);">Caja Cerrada</span>
                    <h3 class="text-lg font-bold mt-2">Abrir Nuevo Turno de Caja</h3>
                    <p class="text-xs mt-0.5" style="color: var(--text-muted);">Ingresa el fondo inicial de efectivo en el cajón para habilitar cobros y abonos en efectivo en el POS.</p>
                </div>

                <form method="POST" action="{{ route('app.billing.cash.open') }}" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold mb-1">Caja Registradora *</label>
                        <select name="cash_register_id" required class="vetco-input">
                            @foreach($registers as $reg)
                                <option value="{{ $reg->id }}">{{ $reg->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Fondo inicial en efectivo ($) *</label>
                        <input type="number" step="any" min="0" name="opening_amount" value="500.00" required class="vetco-input">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Observaciones</label>
                        <input type="text" name="notes" maxlength="500" class="vetco-input" placeholder="Ej. Turno matutino / billetes y monedas verificados">
                    </div>
                    <button type="submit" class="vetco-btn vetco-btn-primary w-full">Abrir Turno de Caja</button>
                </form>
            </section>
        @else
            <!-- Panel de Resumen del Turno Abierto con Ecuación Clara del Cajón -->
            <section class="vetco-card p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b" style="border-color: var(--border-subtle);">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="vetco-badge" style="background: var(--status-ok-bg); color: var(--status-ok);">Turno Abierto #{{ $activeSession->id }}</span>
                        <span class="text-sm font-bold">{{ $activeSession->cashRegister?->name }}</span>
                        <span class="text-xs" style="color: var(--text-muted);">· Abierto por {{ $activeSession->opener?->name }} ({{ $activeSession->opened_at?->format('d/m H:i') }})</span>
                    </div>
                    <div class="text-xs font-semibold" style="color: var(--text-secondary);">
                        Total cobrado del turno: <strong class="text-sm tabular-nums" style="color: var(--brand-primary-light);">${{ number_format($summary['total_sales'], 2) }}</strong>
                    </div>
                </div>

                <!-- Ecuación visual del efectivo físico en cajón -->
                <div class="space-y-2">
                    <div class="text-[11px] font-bold uppercase tracking-wider" style="color: var(--text-muted);">Cálculo de Efectivo en Cajón</div>
                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5">
                        <div class="rounded-xl p-3 border" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
                            <div class="text-[11px]" style="color: var(--text-muted);">Fondo Inicial</div>
                            <div class="text-base font-extrabold tabular-nums mt-0.5">${{ number_format($summary['opening_amount'], 2) }}</div>
                        </div>
                        <div class="rounded-xl p-3 border" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
                            <div class="text-[11px]" style="color: var(--status-ok);">+ Ventas Efectivo</div>
                            <div class="text-base font-extrabold tabular-nums mt-0.5">${{ number_format($summary['cash_sales'], 2) }}</div>
                        </div>
                        <div class="rounded-xl p-3 border" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
                            <div class="text-[11px]" style="color: var(--status-ok);">+ Ingresos</div>
                            <div class="text-base font-extrabold tabular-nums mt-0.5">${{ number_format($summary['cash_in'], 2) }}</div>
                        </div>
                        <div class="rounded-xl p-3 border" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
                            <div class="text-[11px]" style="color: var(--status-danger);">− Retiros Bóveda</div>
                            <div class="text-base font-extrabold tabular-nums mt-0.5">${{ number_format($summary['cash_out'], 2) }}</div>
                        </div>
                        <div class="rounded-xl p-3 border" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
                            <div class="text-[11px]" style="color: var(--status-danger);">− Gastos Menores</div>
                            <div class="text-base font-extrabold tabular-nums mt-0.5">${{ number_format($summary['expenses'], 2) }}</div>
                        </div>
                        <div class="rounded-xl p-3 border-2" style="background: var(--status-ok-bg); border-color: var(--status-ok);">
                            <div class="text-[11px] font-bold uppercase" style="color: var(--status-ok);">= Efectivo Esperado</div>
                            <div class="text-lg font-extrabold tabular-nums mt-0.5" style="color: var(--status-ok);">${{ number_format($summary['expected_cash'], 2) }}</div>
                        </div>
                    </div>
                </div>

                <!-- Otros métodos de pago (fuera del cajón físico) -->
                <div class="flex flex-wrap items-center gap-x-5 gap-y-1.5 pt-2 border-t text-xs" style="border-color: var(--border-subtle); color: var(--text-secondary);">
                    <span class="font-semibold" style="color: var(--text-muted);">Otros métodos (no entran al cajón):</span>
                    <span>Tarjeta: <strong class="tabular-nums">${{ number_format($summary['card_sales'], 2) }}</strong></span>
                    <span>Transferencia / SPEI: <strong class="tabular-nums">${{ number_format($summary['transfer_sales'], 2) }}</strong></span>
                    @if($summary['other_sales'] > 0)
                        <span>Otros: <strong class="tabular-nums">${{ number_format($summary['other_sales'], 2) }}</strong></span>
                    @endif
                </div>
            </section>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 items-start">
                <!-- Registrar Ingreso / Retiro / Gasto -->
                <section class="vetco-card p-5 space-y-4">
                    <div>
                        <h3 class="text-base font-bold">Movimientos Manuales de Efectivo</h3>
                        <p class="text-xs mt-0.5" style="color: var(--text-muted);">Registra gastos menores (agua, desayuno, insumos), retiros a bóveda o ingresos de cambio. Se ajustan automáticamente en el corte.</p>
                    </div>
                    <form method="POST" action="{{ route('app.billing.cash.movement', $activeSession) }}" class="space-y-3">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-semibold mb-1" style="color: var(--text-muted);">Tipo de movimiento *</label>
                                <select name="movement_type" required class="vetco-input text-xs">
                                    @foreach($movementTypes as $mk => $ml)
                                        <option value="{{ $mk }}">{{ $ml }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold mb-1" style="color: var(--text-muted);">Monto ($) *</label>
                                <input type="number" step="any" min="0.01" name="amount" required class="vetco-input text-xs" placeholder="0.00">
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold mb-1" style="color: var(--text-muted);">Concepto / Descripción *</label>
                            <input type="text" name="concept" required minlength="3" maxlength="200" class="vetco-input text-xs" placeholder="Ej. Pago de garrafón de agua, desayuno, retiro a caja fuerte...">
                        </div>
                        <button type="submit" class="vetco-btn vetco-btn-outline w-full text-xs">Registrar Movimiento</button>
                    </form>

                    @if($activeSession->movements->isNotEmpty())
                        <div class="pt-2 border-t space-y-2" style="border-color: var(--border-subtle);">
                            <div class="text-[11px] font-bold uppercase tracking-wider" style="color: var(--text-muted);">Movimientos de este turno ({{ $activeSession->movements->count() }})</div>
                            <ul class="divide-y text-xs max-h-60 overflow-y-auto pr-1" style="border-color: var(--border-subtle);">
                                @foreach($activeSession->movements as $mov)
                                    <li class="py-2 flex items-center justify-between gap-2">
                                        <div>
                                            <span class="font-semibold">{{ $mov->typeLabel() }}</span>
                                            <div style="color: var(--text-muted);">{{ $mov->concept }} · {{ $mov->author?->name }} · {{ $mov->created_at?->format('H:i') }}</div>
                                        </div>
                                        <strong class="tabular-nums shrink-0" style="color: {{ $mov->movement_type === 'cash_in' ? 'var(--status-ok)' : 'var(--status-danger)' }};">
                                            {{ $mov->movement_type === 'cash_in' ? '+' : '-' }}${{ number_format((float) $mov->amount, 2) }}
                                        </strong>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </section>

                <!-- Corte / Cierre de Caja (input vacío para forzar conteo real) -->
                @can('close', $activeSession)
                    <section class="vetco-card p-5 space-y-4">
                        <div>
                            <h3 class="text-base font-bold">Realizar Corte y Cerrar Turno</h3>
                            <p class="text-xs mt-0.5" style="color: var(--text-muted);">
                                Cuenta físicamente el efectivo del cajón y captura el total real abajo. Al escribirlo verás si cuadra o hay diferencia antes de cerrar.
                            </p>
                        </div>
                        <form method="POST" action="{{ route('app.billing.cash.close', $activeSession) }}" class="space-y-3" data-confirm="¿Confirmas el cierre definitivo de este turno de caja?">
                            @csrf
                            <div>
                                <label for="cash-actual-closing" class="block text-xs font-semibold mb-1">Efectivo real contado ($) *</label>
                                <input
                                    type="number"
                                    step="any"
                                    min="0"
                                    id="cash-actual-closing"
                                    name="actual_closing_amount"
                                    value="{{ old('actual_closing_amount') }}"
                                    data-expected="{{ number_format($summary['expected_cash'], 2, '.', '') }}"
                                    required
                                    placeholder="Cuenta el efectivo y captúralo aquí"
                                    class="vetco-input text-base font-bold tabular-nums"
                                    oninput="updateCashCloseDiff()"
                                >
                            </div>

                            <div id="cash-diff-preview" class="rounded-xl px-3.5 py-2.5 border text-xs font-medium flex items-center justify-between" style="background: var(--surface-subtle); border-color: var(--border-subtle); color: var(--text-muted);">
                                <span>Captura el efectivo contado para verificar el arqueo</span>
                                <span class="tabular-nums">—</span>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold mb-1">Notas de cierre</label>
                                <textarea name="notes" rows="2" class="vetco-input text-xs" placeholder="Comentarios de arqueo, billetes dejados de fondo, etc.">{{ old('notes') }}</textarea>
                            </div>
                            <button type="submit" class="vetco-btn vetco-btn-primary w-full">Cerrar Turno y Guardar Corte</button>
                        </form>
                    </section>
                @endcan
            </div>

            <!-- Cobros y Abonos de Ventas recibidos en el Turno Actual -->
            <section class="vetco-card overflow-hidden">
                <div class="px-5 py-3.5 border-b flex items-center justify-between gap-2" style="border-color: var(--border-subtle); background: var(--surface-subtle);">
                    <h3 class="text-sm font-bold">Cobros y Abonos de Ventas de este Turno ({{ $payments->count() }})</h3>
                    <span class="text-xs font-semibold tabular-nums" style="color: var(--text-muted);">Total: ${{ number_format($summary['total_sales'], 2) }}</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="vetco-table text-xs">
                        <thead>
                            <tr>
                                <th>Hora</th>
                                <th>Comprobante</th>
                                <th>Cliente</th>
                                <th>Método</th>
                                <th>Referencia</th>
                                <th class="text-right">Monto</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($payments as $pay)
                                <tr>
                                    <td class="tabular-nums whitespace-nowrap">{{ $pay->paid_at?->format('H:i') }}</td>
                                    <td>
                                        @if($pay->invoice)
                                            <a href="{{ route('app.billing.invoices.show', $pay->invoice) }}" class="font-mono font-bold hover:underline" style="color: var(--brand-primary-light);">{{ $pay->invoice->invoice_number }}</a>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td>{{ $pay->invoice?->owner?->full_name ?? 'Público en General' }}</td>
                                    <td>{{ $pay->methodLabel() }}</td>
                                    <td style="color: var(--text-muted);">{{ $pay->reference_number ?: '—' }}</td>
                                    <td class="text-right font-bold tabular-nums">${{ number_format((float) $pay->amount, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="p-5 text-center" style="color: var(--text-muted);">Aún no hay cobros registrados en este turno.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>

    <script>
        function updateCashCloseDiff() {
            const input = document.getElementById('cash-actual-closing');
            const box = document.getElementById('cash-diff-preview');
            if (!input || !box) return;

            const raw = input.value.trim();
            if (raw === '') {
                box.style.background = 'var(--surface-subtle)';
                box.style.borderColor = 'var(--border-subtle)';
                box.style.color = 'var(--text-muted)';
                box.innerHTML = '<span>Captura el efectivo contado para verificar el arqueo</span><span class="tabular-nums">—</span>';
                return;
            }

            const expected = parseFloat(input.dataset.expected || '0') || 0;
            const actual = parseFloat(raw) || 0;
            const diff = Math.round((actual - expected) * 100) / 100;
            const fmt = (n) => '$' + Math.abs(n).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

            if (Math.abs(diff) < 0.01) {
                box.style.background = 'var(--status-ok-bg)';
                box.style.borderColor = 'var(--status-ok)';
                box.style.color = 'var(--status-ok)';
                box.innerHTML = '<span>Estado del arqueo: Cuadra exacto</span><span class="tabular-nums">$0.00</span>';
            } else if (diff > 0) {
                box.style.background = 'var(--status-warn-bg)';
                box.style.borderColor = 'var(--status-warn)';
                box.style.color = 'var(--status-warn)';
                box.innerHTML = `<span>Sobrante en cajón</span><span class="tabular-nums">+${fmt(diff)}</span>`;
            } else {
                box.style.background = 'var(--status-danger-bg)';
                box.style.borderColor = 'var(--status-danger)';
                box.style.color = 'var(--status-danger)';
                box.innerHTML = `<span>Faltante en cajón</span><span class="tabular-nums">-${fmt(diff)}</span>`;
            }
        }

        document.addEventListener('DOMContentLoaded', updateCashCloseDiff);
    </script>
@endsection
