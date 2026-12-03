<?php

namespace Tests\Feature;

use App\Core\Context\ClinicContext;
use App\Models\User;
use App\Modules\AuthRbac\Models\AuditLog;
use App\Modules\AuthRbac\Models\Branch;
use App\Modules\AuthRbac\Models\Clinic;
use App\Modules\Billing\Models\CashRegister;
use App\Modules\Billing\Models\CashRegisterSession;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Inventory\Models\Product;
use App\Modules\Inventory\Models\ProductBatch;
use App\Modules\Inventory\Services\StockLedgerService;
use App\Modules\Patients\Models\Owner;
use App\Modules\Patients\Models\Patient;
use Database\Seeders\InitialClinicSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase3InventoryAndBillingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(InitialClinicSeeder::class);
    }

    public function test_fefo_inventory_pos_mixed_payment_cash_close_and_void_stock_restoration(): void
    {
        $admin = User::query()->where('email', 'admin@vetco.mx')->firstOrFail();
        $admin = User::query()->where('email', 'admin@vetco.mx')->firstOrFail();
        $reception = User::query()->where('email', 'recepcion@vetco.mx')->firstOrFail();
        $vet = User::query()->where('email', 'laura.gomez@vetco.mx')->firstOrFail();
        $ownerUser = User::query()->where('email', 'propietario@vetco.mx')->firstOrFail();
        $owner = Owner::query()->withoutClinicScope()->where('user_id', $ownerUser->id)->firstOrFail();
        $clinic = Clinic::query()->firstOrFail();
        $branch = Branch::query()->withoutGlobalScopes()->where('clinic_id', $clinic->id)->firstOrFail();
        $register = CashRegister::query()->withoutClinicScope()->firstOrFail();

        // 1. Crear producto farmacéutico con 2 lotes (FEFO: LOT-SOON vence antes que LOT-LATE)
        $this->actingAs($admin)->post(route('app.inventory.products.store'), [
            'sku' => 'VAC-TEST-01',
            'name' => 'Vacuna Triple Prueba',
            'item_type' => 'vaccine',
            'unit_of_measure' => 'dosis',
            'cost_price' => 100.00,
            'sale_price' => 250.00,
            'tax_rate' => 0.00,
            'min_stock' => 2,
            'track_inventory' => true,
            'track_batches' => true,
            'initial_stock' => 2,
            'initial_batch_number' => 'LOT-SOON',
            'initial_expiration_date' => today()->addDays(20)->toDateString(),
        ])->assertRedirect(route('app.inventory.index'));

        $product = Product::query()->withoutClinicScope()->where('sku', 'VAC-TEST-01')->firstOrFail();

        // Agregar segundo lote con vencimiento posterior
        app(ClinicContext::class)->set($clinic, $branch);
        app(StockLedgerService::class)->addStock(
            product: $product,
            branchId: $branch->id,
            quantity: 5,
            movementType: 'purchase',
            batchNumber: 'LOT-LATE',
            expirationDate: today()->addMonths(12)->toDateString(),
            unitCost: 100.00,
            notes: 'Lote largo'
        );

        // 2. Veterinario NO puede operar Caja (403); Recepción SÍ puede abrir Caja
        $this->actingAs($vet)->get(route('app.billing.cash.index'))->assertForbidden();

        $this->actingAs($reception)->post(route('app.billing.cash.open'), [
            'cash_register_id' => $register->id,
            'opening_amount' => 500.00,
            'notes' => 'Apertura matutina',
        ])->assertRedirect(route('app.billing.cash.index'));

        $session = CashRegisterSession::query()->withoutClinicScope()->where('status', 'open')->firstOrFail();

        // Movimiento de gasto menor (-50.00)
        $this->actingAs($reception)->post(route('app.billing.cash.movement', $session), [
            'movement_type' => 'expense',
            'amount' => 50.00,
            'concept' => 'Compra de alcohol y algodón',
        ])->assertRedirect(route('app.billing.cash.index'));

        // 3. Cobro POS de 3 dosis ($750.00) con pago mixto ($400 efectivo + $350 tarjeta débito)
        // Debe agotar primero LOT-SOON (2 dosis) y tomar 1 dosis de LOT-LATE (quedan 4)
        $this->actingAs($reception)->post(route('app.billing.pos.checkout'), [
            'document_type' => 'ticket',
            'owner_id' => $owner->id,
            'is_shared_with_owner' => true,
            'items' => [
                [
                    'product_id' => $product->id,
                    'description' => $product->name,
                    'quantity' => 3,
                    'unit_price' => 250.00,
                    'tax_rate' => 0.00,
                ],
            ],
            'payments' => [
                ['payment_method' => 'cash', 'amount' => 400.00, 'tendered_amount' => 500.00],
                ['payment_method' => 'debit_card', 'amount' => 350.00, 'reference_number' => 'AUTH-8812'],
            ],
        ])->assertRedirect();

        $invoice = Invoice::query()->withoutClinicScope()->firstOrFail();
        $this->assertSame('paid', $invoice->status);
        $this->assertEquals(750.00, (float) $invoice->total);

        // Validar deducción FEFO exacta
        $lotSoon = ProductBatch::query()->withoutClinicScope()->where('batch_number', 'LOT-SOON')->firstOrFail();
        $lotLate = ProductBatch::query()->withoutClinicScope()->where('batch_number', 'LOT-LATE')->firstOrFail();
        $this->assertEquals(0.0, (float) $lotSoon->quantity_on_hand);
        $this->assertEquals(4.0, (float) $lotLate->quantity_on_hand);

        // 4. Propietario puede ver e imprimir su ticket compartido en el Portal
        $this->actingAs($ownerUser)
            ->get(route('billing.invoices.print', $invoice))
            ->assertOk()
            ->assertSee($invoice->invoice_number);

        // 5. Cierre de caja: Esperado = 500 (fondo) + 400 (ventas efectivo) - 50 (gasto) = 850.00
        $this->actingAs($reception)->post(route('app.billing.cash.close', $session), [
            'actual_closing_amount' => 850.00,
            'notes' => 'Cuadre exacto',
        ])->assertRedirect(route('app.billing.cash.index'));

        $session->refresh();
        $this->assertSame('closed', $session->status);
        $this->assertEquals(850.00, (float) $session->expected_closing_amount);
        $this->assertEquals(0.00, (float) $session->difference_amount);

        // 6. Recepcionista NO puede anular facturas (403); Super Admin SÍ anula y devuelve las 3 dosis al stock
        $this->actingAs($reception)->post(route('app.billing.invoices.void', $invoice), [
            'void_reason' => 'Intento sin permiso',
        ])->assertForbidden();

        $this->actingAs($admin)->post(route('app.billing.invoices.void', $invoice), [
            'void_reason' => 'Error de captura en cliente',
        ])->assertRedirect(route('app.billing.invoices.show', $invoice));

        $this->assertSame('voided', $invoice->fresh()->status);
        $this->assertEquals(7.0, app(StockLedgerService::class)->branchStock($product->id, $branch->id));
    }

    public function test_pos_rejects_cash_tendered_less_than_amount_and_enforces_contado_by_default(): void
    {
        $reception = User::query()->where('email', 'recepcion@vetco.mx')->firstOrFail();
        $clinic = Clinic::query()->firstOrFail();
        $branch = Branch::query()->withoutGlobalScopes()->where('clinic_id', $clinic->id)->firstOrFail();
        $register = CashRegister::query()->withoutClinicScope()->firstOrFail();

        app(ClinicContext::class)->set($clinic, $branch);

        $product = Product::query()->create([
            'clinic_id' => $clinic->id,
            'sku' => 'SRV-CONS-01',
            'barcode' => '7501000000011',
            'name' => 'Consulta Veterinaria General',
            'item_type' => 'clinical_service',
            'unit_of_measure' => 'servicio',
            'cost_price' => 0,
            'sale_price' => 500.00,
            'tax_rate' => 0.00,
            'track_inventory' => false,
            'is_active' => true,
        ]);

        $this->actingAs($reception)->post(route('app.billing.cash.open'), [
            'cash_register_id' => $register->id,
            'opening_amount' => 200.00,
        ])->assertRedirect();

        // 1. Recibido menor al importe en efectivo debe ser rechazado
        $this->actingAs($reception)->post(route('app.billing.pos.checkout'), [
            'document_type' => 'ticket',
            'items' => [[
                'product_id' => $product->id,
                'description' => $product->name,
                'quantity' => 1,
                'unit_price' => 500.00,
                'tax_rate' => 0.00,
            ]],
            'payments' => [[
                'payment_method' => 'cash',
                'amount' => 500.00,
                'tendered_amount' => 300.00,
            ]],
        ])->assertSessionHasErrors('payments.0.tendered_amount');

        $this->assertSame(0, Invoice::query()->withoutClinicScope()->count());

        // 2. Contado por defecto: no permite dejar saldo pendiente si allow_partial=false
        $this->actingAs($reception)->post(route('app.billing.pos.checkout'), [
            'document_type' => 'ticket',
            'allow_partial' => false,
            'items' => [[
                'product_id' => $product->id,
                'description' => $product->name,
                'quantity' => 1,
                'unit_price' => 500.00,
                'tax_rate' => 0.00,
            ]],
            'payments' => [[
                'payment_method' => 'cash',
                'amount' => 300.00,
                'tendered_amount' => 300.00,
            ]],
        ])->assertSessionHasErrors('payments');

        $this->assertSame(0, Invoice::query()->withoutClinicScope()->count());
    }

    public function test_pos_discounts_price_override_audit_partial_payments_and_async_search(): void
    {
        $reception = User::query()->where('email', 'recepcion@vetco.mx')->firstOrFail();
        $ownerUser = User::query()->where('email', 'propietario@vetco.mx')->firstOrFail();
        $owner = Owner::query()->withoutClinicScope()->where('user_id', $ownerUser->id)->firstOrFail();
        $clinic = Clinic::query()->firstOrFail();
        $branch = Branch::query()->withoutGlobalScopes()->where('clinic_id', $clinic->id)->firstOrFail();
        $register = CashRegister::query()->withoutClinicScope()->firstOrFail();

        app(ClinicContext::class)->set($clinic, $branch);

        $patient = Patient::query()->create([
            'clinic_id' => $clinic->id,
            'owner_id' => $owner->id,
            'name' => 'Firulais',
            'species' => 'Canino',
            'sex' => 'Macho',
        ]);

        $product = Product::query()->create([
            'clinic_id' => $clinic->id,
            'sku' => 'MED-DESC-01',
            'barcode' => '7501000000099',
            'name' => 'Antiparasitario Premium',
            'item_type' => 'medication',
            'unit_of_measure' => 'pieza',
            'cost_price' => 100.00,
            'sale_price' => 200.00,
            'tax_rate' => 16.00,
            'track_inventory' => false,
            'is_active' => true,
        ]);

        $this->actingAs($reception)->post(route('app.billing.cash.open'), [
            'cash_register_id' => $register->id,
            'opening_amount' => 500.00,
        ])->assertRedirect();

        // 1. Búsqueda remota de productos, propietarios y pacientes
        $this->actingAs($reception)
            ->getJson(route('app.billing.pos.products', ['q' => '7501000000099', 'exact' => 1]))
            ->assertOk()
            ->assertJsonPath('exact_match.sku', 'MED-DESC-01');

        $this->actingAs($reception)
            ->getJson(route('app.billing.pos.owners', ['q' => $owner->full_name]))
            ->assertOk()
            ->assertJsonPath('items.0.id', $owner->id);

        $this->actingAs($reception)
            ->getJson(route('app.billing.pos.owner_patients', $owner))
            ->assertOk()
            ->assertJsonPath('items.0.id', $patient->id);

        // 2. Modificar precio SIN motivo debe rechazarse
        $this->actingAs($reception)->post(route('app.billing.pos.checkout'), [
            'document_type' => 'ticket',
            'owner_id' => $owner->id,
            'items' => [[
                'product_id' => $product->id,
                'description' => $product->name,
                'quantity' => 2,
                'unit_price' => 150.00,
                'price_override_reason' => '',
                'tax_rate' => 16.00,
            ]],
            'payments' => [[
                'payment_method' => 'cash',
                'amount' => 348.00,
                'tendered_amount' => 400.00,
            ]],
        ])->assertSessionHasErrors('items.0.price_override_reason');

        // 3. Modificar precio CON motivo + descuento 10% + modo Abono + ocultar en portal (is_shared_with_owner = 0)
        // 2 * $150 = $300 bruto -> 10% desc = $30 -> $270 neto -> 16% IVA = $43.20 -> Total = $313.20
        // Abono inicial de $200.00 en efectivo (recibido $200) -> saldo pendiente $113.20
        $this->actingAs($reception)->post(route('app.billing.pos.checkout'), [
            'document_type' => 'ticket',
            'owner_id' => $owner->id,
            'patient_id' => $patient->id,
            'allow_partial' => '1',
            'is_shared_with_owner' => '0',
            'items' => [[
                'product_id' => $product->id,
                'description' => $product->name,
                'quantity' => 2,
                'unit_price' => 150.00,
                'price_override_reason' => 'Convenio cliente frecuente veterinaria',
                'discount_type' => 'percent',
                'discount_value' => 10,
                'tax_rate' => 16.00,
            ]],
            'payments' => [[
                'payment_method' => 'cash',
                'amount' => 200.00,
                'tendered_amount' => 200.00,
            ]],
        ])->assertRedirect();

        $invoice = Invoice::query()->withoutClinicScope()->with('items')->latest('id')->firstOrFail();
        $this->assertSame('partial', $invoice->status);
        $this->assertFalse($invoice->is_shared_with_owner);
        $this->assertEquals(300.00, (float) $invoice->subtotal);
        $this->assertEquals(30.00, (float) $invoice->discount_total);
        $this->assertEquals(43.20, (float) $invoice->tax_total);
        $this->assertEquals(313.20, (float) $invoice->total);
        $this->assertEquals(200.00, (float) $invoice->paid_total);
        $this->assertEquals(113.20, $invoice->balanceDue());

        $item = $invoice->items->first();
        $this->assertEquals(200.00, (float) $item->original_unit_price);
        $this->assertSame('Convenio cliente frecuente veterinaria', $item->price_override_reason);
        $this->assertSame('percent', $item->discount_type);
        $this->assertEquals(10.00, (float) $item->discount_value);
        $this->assertEquals(30.00, (float) $item->discount_amount);

        // Verificar evento de auditoría de cambio de precio
        $this->assertTrue(
            AuditLog::query()->where('event', 'invoice.price_overridden')->where('auditable_id', $invoice->id)->exists()
        );

        // 4. Registrar abono posterior que rechaza recibido menor al abono
        $this->actingAs($reception)->post(route('app.billing.invoices.payments.store', $invoice), [
            'payment_method' => 'cash',
            'amount' => 113.20,
            'tendered_amount' => 100.00,
        ])->assertSessionHasErrors('tendered_amount');

        // 5. Registrar abono posterior correcto con transferencia para liquidar
        $this->actingAs($reception)->post(route('app.billing.invoices.payments.store', $invoice), [
            'payment_method' => 'transfer',
            'amount' => 113.20,
            'reference_number' => 'SPEI-9921',
        ])->assertRedirect(route('app.billing.invoices.show', $invoice));

        $invoice->refresh();
        $this->assertSame('paid', $invoice->status);
        $this->assertEquals(313.20, (float) $invoice->paid_total);
        $this->assertEquals(0.0, $invoice->balanceDue());
    }

    public function test_cash_register_expenses_expected_formula_detail_print_and_csv_exports(): void
    {
        $admin = User::query()->where('email', 'admin@vetco.mx')->firstOrFail();
        $reception = User::query()->where('email', 'recepcion@vetco.mx')->firstOrFail();
        $vet = User::query()->where('email', 'laura.gomez@vetco.mx')->firstOrFail();
        $clinic = Clinic::query()->firstOrFail();
        $branch = Branch::query()->withoutGlobalScopes()->where('clinic_id', $clinic->id)->firstOrFail();
        $register = CashRegister::query()->withoutClinicScope()->firstOrFail();
        $owner = Owner::query()->withoutClinicScope()->firstOrFail();

        app(ClinicContext::class)->set($clinic, $branch);

        $product = Product::query()->create([
            'clinic_id' => $clinic->id,
            'sku' => 'SRV-CASH-640',
            'name' => 'Consulta Especialidad',
            'item_type' => 'medication',
            'unit_of_measure' => 'servicio',
            'cost_price' => 0.00,
            'sale_price' => 640.00,
            'tax_rate' => 16.00,
            'track_inventory' => false,
            'is_active' => true,
        ]);

        // 1. Abrir turno con $500.00
        $this->actingAs($reception)->post(route('app.billing.cash.open'), [
            'cash_register_id' => $register->id,
            'opening_amount' => 500.00,
            'notes' => 'Apertura matutina',
        ])->assertRedirect(route('app.billing.cash.index'));

        $session = CashRegisterSession::query()->withoutClinicScope()->latest('id')->firstOrFail();

        // 2. Cobro POS por AJAX (JSON) en modo Abono: $640 + 16% IVA = $742.40, cliente abona $100.00 hoy
        $checkoutRes = $this->actingAs($reception)->postJson(route('app.billing.pos.checkout'), [
            'document_type' => 'ticket',
            'owner_id' => $owner->id,
            'allow_partial' => '1',
            'is_shared_with_owner' => '1',
            'items' => [[
                'product_id' => $product->id,
                'description' => $product->name,
                'quantity' => 1,
                'unit_price' => 640.00,
                'tax_rate' => 16.00,
            ]],
            'payments' => [[
                'payment_method' => 'cash',
                'amount' => 100.00,
                'tendered_amount' => 100.00,
            ]],
        ]);

        $checkoutRes->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('invoice.status', 'partial')
            ->assertJsonPath('invoice.total', 742.4)
            ->assertJsonPath('invoice.paid_total', 100)
            ->assertJsonPath('invoice.balance_due', 642.4)
            ->assertJsonPath('invoice.items.0.tax_amount', 102.4);

        $invoiceNumber = (string) $checkoutRes->json('invoice.invoice_number');

        // 3. Movimientos manuales: +$200 ingreso, -$100 retiro a bóveda, -$150 gasto menor (agua y desayuno)
        $this->actingAs($reception)->post(route('app.billing.cash.movement', $session), [
            'movement_type' => 'cash_in',
            'amount' => 200.00,
            'concept' => 'Fondo adicional para cambio',
        ])->assertRedirect(route('app.billing.cash.index'));

        $this->actingAs($reception)->post(route('app.billing.cash.movement', $session), [
            'movement_type' => 'cash_out',
            'amount' => 100.00,
            'concept' => 'Retiro parcial a bóveda',
        ])->assertRedirect(route('app.billing.cash.index'));

        $this->actingAs($reception)->post(route('app.billing.cash.movement', $session), [
            'movement_type' => 'expense',
            'amount' => 150.00,
            'concept' => 'Pago de agua y desayuno',
        ])->assertRedirect(route('app.billing.cash.index'));

        // 3b. Verificar que en Turno Actual el input de cierre viene vacío (obliga a contar) y muestra el cobro del turno
        $this->actingAs($reception)->get(route('app.billing.cash.index'))
            ->assertOk()
            ->assertSee($invoiceNumber)
            ->assertSee('Cuenta el efectivo y captúralo aquí')
            ->assertDontSee('value="550.00"', false);

        // 4. Cerrar turno con $540.00 reales (esperado: 500 + 100 + 200 - 100 - 150 = 550.00 -> diferencia -10.00)
        $this->actingAs($reception)->post(route('app.billing.cash.close', $session), [
            'actual_closing_amount' => 540.00,
            'notes' => 'Faltante de 10 pesos en monedas',
        ])->assertRedirect(route('app.billing.cash.index'));

        $session->refresh();
        $this->assertSame('closed', $session->status);
        $this->assertEquals(550.00, (float) $session->expected_closing_amount);
        $this->assertEquals(540.00, (float) $session->actual_closing_amount);
        $this->assertEquals(-10.00, (float) $session->difference_amount);

        // 5. Submenú Cortes de Caja (dentro de Facturación y Ventas): solo Admin/reportes puede auditar cortes cerrados
        $this->actingAs($admin)->get(route('app.billing.cash.history'))
            ->assertOk()
            ->assertSee('Cortes de Caja')
            ->assertSee('550.00')
            ->assertSee('540.00');

        $this->actingAs($admin)->get(route('app.billing.cash.show', $session))
            ->assertOk()
            ->assertSee('Pago de agua y desayuno')
            ->assertSee($invoiceNumber);

        $this->actingAs($admin)->get(route('app.billing.cash.print', $session))
            ->assertOk()
            ->assertSee('Corte de Caja #'.$session->id)
            ->assertSee('Pago de agua y desayuno');

        $historyCsv = $this->actingAs($admin)->get(route('app.billing.cash.export'));
        $historyCsv->assertOk();
        $this->assertStringContainsString('text/csv', (string) $historyCsv->headers->get('content-type'));
        $this->assertStringContainsString('550.00', $historyCsv->streamedContent());

        $sessionCsv = $this->actingAs($admin)->get(route('app.billing.cash.export-session', $session));
        $sessionCsv->assertOk();
        $sessionCsvBody = $sessionCsv->streamedContent();
        $this->assertStringContainsString('Pago de agua y desayuno', $sessionCsvBody);
        $this->assertStringContainsString($invoiceNumber, $sessionCsvBody);

        // 6. RBAC estricto: Recepción (solo opera su turno) y Veterinario reciben 403 en cortes cerrados y exportación
        $this->actingAs($reception)->get(route('app.billing.cash.history'))->assertForbidden();
        $this->actingAs($reception)->get(route('app.billing.cash.show', $session))->assertForbidden();
        $this->actingAs($reception)->get(route('app.billing.cash.export'))->assertForbidden();
        $this->actingAs($vet)->get(route('app.billing.cash.history'))->assertForbidden();
        $this->actingAs($vet)->get(route('app.billing.cash.show', $session))->assertForbidden();
        $this->actingAs($vet)->get(route('app.billing.cash.export'))->assertForbidden();
    }

    public function test_kardex_csv_export_and_quick_product_json_creation(): void
    {
        $admin = User::query()->where('email', 'admin@vetco.mx')->firstOrFail();

        // Alta rápida JSON de producto desde Compras (IVA 16% y control de stock)
        $res = $this->actingAs($admin)->postJson(route('app.inventory.products.store'), [
            'name' => 'Meloxicam Vet 1.5mg',
            'sku' => 'MED-MEL-099',
            'item_type' => 'medication',
            'unit_of_measure' => 'frasco',
            'cost_price' => 120.00,
            'sale_price' => 240.00,
            'tax_rate' => 16.00,
            'min_stock' => 3,
            'track_inventory' => '1',
            'track_batches' => '1',
            'is_active' => '1',
            'initial_stock' => 5,
            'initial_batch_number' => 'LOT-MEL-26',
        ]);

        $res->assertCreated()
            ->assertJsonPath('sku', 'MED-MEL-099')
            ->assertJsonPath('track_inventory', true);

        // Exportar Kardex en CSV y validar que incluye el movimiento inicial
        $csvRes = $this->actingAs($admin)->get(route('app.inventory.kardex.export'));
        $csvRes->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvRes->headers->get('content-type'));
        $csvBody = $csvRes->streamedContent();
        $this->assertStringContainsString('MED-MEL-099', $csvBody);
        $this->assertStringContainsString('LOT-MEL-26', $csvBody);
    }

    public function test_pos_quick_owner_multi_batch_fefo_void_closed_cash_refund_and_sales_csv(): void
    {
        $admin = User::query()->where('email', 'admin@vetco.mx')->firstOrFail();
        $reception = User::query()->where('email', 'recepcion@vetco.mx')->firstOrFail();
        $clinic = Clinic::query()->firstOrFail();
        $branch = Branch::query()->withoutGlobalScopes()->where('clinic_id', $clinic->id)->firstOrFail();
        $register = CashRegister::query()->withoutClinicScope()->firstOrFail();

        app(ClinicContext::class)->set($clinic, $branch);

        // 1. Alta rápida de propietario desde el POS
        $ownerRes = $this->actingAs($reception)->postJson(route('app.billing.pos.owners.store'), [
            'full_name' => 'Carlos Méndez Rápido',
            'phone' => '5511223344',
            'email' => 'carlos.rapido@example.com',
        ]);
        $ownerRes->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('owner.full_name', 'Carlos Méndez Rápido');
        $newOwnerId = (int) $ownerRes->json('owner.id');

        // 2. Producto con 2 lotes FEFO (Lote A: 2 pzas, Lote B: 3 pzas)
        $product = Product::query()->create([
            'clinic_id' => $clinic->id,
            'sku' => 'MED-FEFO-MULTI',
            'name' => 'Antibiótico Multi-Lote',
            'item_type' => 'medication',
            'unit_of_measure' => 'pieza',
            'cost_price' => 50.00,
            'sale_price' => 100.00,
            'tax_rate' => 0.00,
            'track_inventory' => true,
            'track_batches' => true,
            'is_active' => true,
        ]);

        $ledger = app(StockLedgerService::class);
        $ledger->addStock($product, $branch->id, 2, 'purchase', 'LOT-FEFO-A', now()->addMonths(2)->toDateString(), 50.00);
        $ledger->addStock($product, $branch->id, 3, 'purchase', 'LOT-FEFO-B', now()->addMonths(8)->toDateString(), 50.00);

        // 3. Abrir Turno 1, vender 4 pzas en efectivo (toma 2 de A y 2 de B) y cerrar Turno 1
        $this->actingAs($reception)->post(route('app.billing.cash.open'), [
            'cash_register_id' => $register->id,
            'opening_amount' => 100.00,
        ])->assertRedirect(route('app.billing.cash.index'));

        $session1 = CashRegisterSession::query()->withoutClinicScope()->latest('id')->firstOrFail();

        $checkoutRes = $this->actingAs($reception)->postJson(route('app.billing.pos.checkout'), [
            'document_type' => 'ticket',
            'owner_id' => $newOwnerId,
            'items' => [[
                'product_id' => $product->id,
                'description' => $product->name,
                'quantity' => 4,
                'unit_price' => 100.00,
                'tax_rate' => 0.00,
            ]],
            'payments' => [[
                'payment_method' => 'cash',
                'amount' => 400.00,
                'tendered_amount' => 400.00,
            ]],
        ])->assertCreated();

        $invoice = Invoice::query()->withoutClinicScope()->findOrFail((int) $checkoutRes->json('invoice.id'));

        $batchA = ProductBatch::query()->withoutClinicScope()->where('product_id', $product->id)->where('batch_number', 'LOT-FEFO-A')->firstOrFail();
        $batchB = ProductBatch::query()->withoutClinicScope()->where('product_id', $product->id)->where('batch_number', 'LOT-FEFO-B')->firstOrFail();
        $this->assertEquals(0.0, (float) $batchA->quantity_on_hand);
        $this->assertEquals(1.0, (float) $batchB->quantity_on_hand);

        // Cerrar Turno 1 y abrir Turno 2
        $this->actingAs($reception)->post(route('app.billing.cash.close', $session1), [
            'actual_closing_amount' => 500.00,
        ])->assertRedirect(route('app.billing.cash.index'));

        $this->actingAs($reception)->post(route('app.billing.cash.open'), [
            'cash_register_id' => $register->id,
            'opening_amount' => 500.00,
        ])->assertRedirect(route('app.billing.cash.index'));

        $session2 = CashRegisterSession::query()->withoutClinicScope()->latest('id')->firstOrFail();

        // 4. Anular la venta del Turno 1 (ya cerrado): debe devolver 2 a LOT-FEFO-A, 2 a LOT-FEFO-B y registrar cash_out de $400 en Turno 2
        $this->actingAs($admin)->post(route('app.billing.invoices.void', $invoice), [
            'void_reason' => 'Cliente devolvió el medicamento cerrado',
        ])->assertRedirect(route('app.billing.invoices.show', $invoice));

        $batchA->refresh();
        $batchB->refresh();
        $this->assertEquals(2.0, (float) $batchA->quantity_on_hand);
        $this->assertEquals(3.0, (float) $batchB->quantity_on_hand);

        $this->assertDatabaseHas('cash_movements', [
            'cash_register_session_id' => $session2->id,
            'movement_type' => 'cash_out',
            'amount' => 400.00,
        ]);

        // 5. Vista imprimible de comprobante anulado muestra sello COMPROBANTE ANULADO
        $this->actingAs($admin)->get(route('billing.invoices.print', $invoice))
            ->assertOk()
            ->assertSee('COMPROBANTE ANULADO');

        // 6. Historial de ventas con filtros y exportación CSV
        $this->actingAs($admin)->get(route('app.billing.invoices.index', [
            'payment_method' => 'cash',
            'status' => 'voided',
        ]))->assertOk()->assertSee($invoice->invoice_number);

        $csvRes = $this->actingAs($admin)->get(route('app.billing.invoices.export', [
            'status' => 'voided',
        ]));
        $csvRes->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvRes->headers->get('content-type'));
        $this->assertStringContainsString($invoice->invoice_number, $csvRes->streamedContent());
    }

    public function test_multi_register_prioritizes_current_cashier_session(): void
    {
        $admin = User::query()->where('email', 'admin@vetco.mx')->firstOrFail();
        $reception = User::query()->where('email', 'recepcion@vetco.mx')->firstOrFail();
        $clinic = Clinic::query()->firstOrFail();
        $branch = Branch::query()->withoutGlobalScopes()->where('clinic_id', $clinic->id)->firstOrFail();
        $register1 = CashRegister::query()->withoutClinicScope()->firstOrFail();

        $register2 = CashRegister::query()->create([
            'clinic_id' => $clinic->id,
            'branch_id' => $branch->id,
            'name' => 'Caja Farmacia 2',
            'is_active' => true,
        ]);

        app(ClinicContext::class)->set($clinic, $branch);

        // Recepción abre Caja 1, Admin abre Caja 2
        $this->actingAs($reception)->post(route('app.billing.cash.open'), [
            'cash_register_id' => $register1->id,
            'opening_amount' => 200.00,
        ])->assertRedirect(route('app.billing.cash.index'));

        $this->actingAs($admin)->post(route('app.billing.cash.open'), [
            'cash_register_id' => $register2->id,
            'opening_amount' => 300.00,
        ])->assertRedirect(route('app.billing.cash.index'));

        $cashService = app(\App\Modules\Billing\Services\CashRegisterService::class);

        $this->actingAs($reception);
        $this->assertSame($register1->id, $cashService->activeSessionForBranch($branch->id)?->cash_register_id);

        $this->actingAs($admin);
        $this->assertSame($register2->id, $cashService->activeSessionForBranch($branch->id)?->cash_register_id);
    }
}
