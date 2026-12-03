<?php

namespace Database\Seeders;

use App\Core\Context\ClinicContext;
use App\Modules\AuthRbac\Models\Branch;
use App\Modules\AuthRbac\Models\Clinic;
use App\Modules\Inventory\Models\Product;
use App\Modules\Inventory\Models\ProductCategory;
use App\Modules\Inventory\Models\Supplier;
use App\Modules\Inventory\Services\StockLedgerService;
use Illuminate\Database\Seeder;

class Phase3DemoSeeder extends Seeder
{
    public function run(): void
    {
        $clinic = Clinic::query()->first();
        $branch = Branch::query()->withoutGlobalScopes()->where('clinic_id', $clinic?->id)->first();

        if ($clinic === null || $branch === null) {
            return;
        }

        app(ClinicContext::class)->set($clinic, $branch);

        $catFarmacia = ProductCategory::query()->firstOrCreate(['slug' => 'farmacia-veterinaria'], ['name' => 'Farmacia Veterinaria']);
        $catVacunas = ProductCategory::query()->firstOrCreate(['slug' => 'biologicos-vacunas'], ['name' => 'Biológicos y Vacunas']);
        $catServicios = ProductCategory::query()->firstOrCreate(['slug' => 'servicios-clinicos'], ['name' => 'Servicios Clínicos']);
        $catAlimentos = ProductCategory::query()->firstOrCreate(['slug' => 'alimentos-dietas'], ['name' => 'Alimentos y Dietas']);

        $supplier = Supplier::query()->firstOrCreate(
            ['name' => 'Distribuidora Veterinaria del Norte'],
            [
                'tax_id' => 'DVN120815K91',
                'contact_name' => 'Ing. Ricardo Morales',
                'phone' => '6181004422',
                'email' => 'ventas@vetnorte.mx',
                'is_active' => true,
            ]
        );

        $stockLedger = app(StockLedgerService::class);

        $catalog = [
            [
                'sku' => 'SRV-CONS-01',
                'barcode' => null,
                'name' => 'Consulta Médica General',
                'category_id' => $catServicios->id,
                'item_type' => 'clinical_service',
                'presentation' => 'Sesión clínica',
                'unit_of_measure' => 'servicio',
                'cost_price' => 0,
                'sale_price' => 450.00,
                'tax_rate' => 0.00,
                'min_stock' => 0,
                'track_inventory' => false,
                'track_batches' => false,
                'batches' => [],
            ],
            [
                'sku' => 'SRV-LAB-01',
                'barcode' => null,
                'name' => 'Perfil Bioquímico + Hemograma',
                'category_id' => $catServicios->id,
                'item_type' => 'clinical_service',
                'presentation' => 'Estudio completo',
                'unit_of_measure' => 'estudio',
                'cost_price' => 320.00,
                'sale_price' => 890.00,
                'tax_rate' => 16.00,
                'min_stock' => 0,
                'track_inventory' => false,
                'track_batches' => false,
                'batches' => [],
            ],
            [
                'sku' => 'VAC-NOB-01',
                'barcode' => '7501000100011',
                'name' => 'Nobivac DHPPi+RL (Séxtuple)',
                'category_id' => $catVacunas->id,
                'item_type' => 'vaccine',
                'active_ingredient' => 'Moquillo, Adenovirus, Parvo, Parainfluenza, Lepto, Rabia',
                'presentation' => 'Dosis vial',
                'unit_of_measure' => 'dosis',
                'cost_price' => 165.00,
                'sale_price' => 420.00,
                'tax_rate' => 0.00,
                'min_stock' => 10,
                'track_inventory' => true,
                'track_batches' => true,
                'batches' => [
                    ['lot' => 'NOB-26A', 'exp' => today()->addDays(40)->toDateString(), 'qty' => 6],
                    ['lot' => 'NOB-27B', 'exp' => today()->addMonths(10)->toDateString(), 'qty' => 18],
                ],
            ],
            [
                'sku' => 'MED-OMEP-20',
                'barcode' => '7501000100028',
                'name' => 'Omeprazol Veterinario 20 mg',
                'category_id' => $catFarmacia->id,
                'item_type' => 'medication',
                'active_ingredient' => 'Omeprazol',
                'presentation' => 'Caja 14 cápsulas',
                'unit_of_measure' => 'caja',
                'cost_price' => 95.00,
                'sale_price' => 210.00,
                'tax_rate' => 0.00,
                'min_stock' => 5,
                'track_inventory' => true,
                'track_batches' => true,
                'requires_prescription' => true,
                'batches' => [
                    ['lot' => 'OM-901', 'exp' => today()->addMonths(8)->toDateString(), 'qty' => 14],
                ],
            ],
            [
                'sku' => 'MED-DOXI-100',
                'barcode' => '7501000100035',
                'name' => 'Doxiciclina 100 mg Tabletas',
                'category_id' => $catFarmacia->id,
                'item_type' => 'medication',
                'active_ingredient' => 'Doxiciclina Hiclato',
                'presentation' => 'Caja 20 tabletas',
                'unit_of_measure' => 'caja',
                'cost_price' => 140.00,
                'sale_price' => 295.00,
                'tax_rate' => 0.00,
                'min_stock' => 6,
                'track_inventory' => true,
                'track_batches' => true,
                'requires_prescription' => true,
                'batches' => [
                    ['lot' => 'DX-442', 'exp' => today()->addMonths(14)->toDateString(), 'qty' => 4],
                ],
            ],
            [
                'sku' => 'MED-DRON-01',
                'barcode' => '7501000100042',
                'name' => 'Drontal Plus Perros Medianos',
                'category_id' => $catFarmacia->id,
                'item_type' => 'medication',
                'active_ingredient' => 'Praziquantel + Pirantel + Febantel',
                'presentation' => 'Blíster 2 tabletas',
                'unit_of_measure' => 'blíster',
                'cost_price' => 115.00,
                'sale_price' => 240.00,
                'tax_rate' => 0.00,
                'min_stock' => 8,
                'track_inventory' => true,
                'track_batches' => true,
                'batches' => [
                    ['lot' => 'DR-810', 'exp' => today()->addMonths(11)->toDateString(), 'qty' => 22],
                ],
            ],
            [
                'sku' => 'ALI-GASTRO-2K',
                'barcode' => '7501000100059',
                'name' => 'Alimento Terapéutico Gastrointestinal 2 kg',
                'category_id' => $catAlimentos->id,
                'item_type' => 'food',
                'presentation' => 'Bolsa 2 kg',
                'unit_of_measure' => 'bolsa',
                'cost_price' => 410.00,
                'sale_price' => 640.00,
                'tax_rate' => 16.00,
                'min_stock' => 3,
                'track_inventory' => true,
                'track_batches' => false,
                'batches' => [
                    ['lot' => 'ALI-01', 'exp' => today()->addMonths(9)->toDateString(), 'qty' => 7],
                ],
            ],
        ];

        foreach ($catalog as $row) {
            $batches = $row['batches'];
            unset($row['batches']);

            $product = Product::query()->firstOrCreate(
                ['sku' => $row['sku']],
                $row
            );

            if ($product->wasRecentlyCreated && $product->track_inventory) {
                foreach ($batches as $b) {
                    $stockLedger->addStock(
                        product: $product,
                        branchId: $branch->id,
                        quantity: (float) $b['qty'],
                        movementType: 'purchase',
                        batchNumber: $b['lot'],
                        expirationDate: $b['exp'],
                        unitCost: (float) $product->cost_price,
                        supplierId: $supplier->id,
                        notes: 'Carga inicial de farmacia VETCO'
                    );
                }
            }
        }
    }
}
