<?php

namespace App\Modules\AuthRbac\Support;

final class RoleCatalog
{
    public const SUPER_ADMIN = 'super_admin';

    public const CLINIC_ADMIN = 'clinic_admin';

    public const VETERINARIAN = 'veterinarian';

    public const VET_ASSISTANT = 'vet_assistant';

    public const RECEPTIONIST = 'receptionist';

    public const INVENTORY_MANAGER = 'inventory_manager';

    public const GROOMER = 'groomer';

    public const OWNER = 'owner';

    /**
     * @return array<string, array{label: string, description: string, staff: bool, permissions: list<string>}>
     */
    public static function definitions(): array
    {
        $allNonPortal = array_values(array_filter(
            PermissionCatalog::allNames(),
            static fn (string $permission): bool => $permission !== 'portal.access'
        ));

        $clinicAdminPermissions = array_values(array_filter(
            $allNonPortal,
            static fn (string $permission): bool => $permission !== 'core.branches.manage'
        ));

        return [
            self::SUPER_ADMIN => [
                'label' => 'Super Administrador',
                'description' => 'Gobierno global multi-clínica y multi-sucursal, control total de módulos, roles, personal y auditoría.',
                'staff' => true,
                'permissions' => $allNonPortal,
            ],
            self::CLINIC_ADMIN => [
                'label' => 'Administrador de Clínica',
                'description' => 'Dirección operativa y financiera de su clínica: configuración, personal, roles, cortes de caja, anulaciones, farmacia, jaulas y catálogo de estética.',
                'staff' => true,
                'permissions' => $clinicAdminPermissions,
            ],
            self::VETERINARIAN => [
                'label' => 'Médico Veterinario',
                'description' => 'Atención médica integral: expedientes, cartilla preventiva, agenda clínica, Historias Clínicas completas, portal al propietario y hospitalización.',
                'staff' => true,
                'permissions' => [
                    'patients.owners.view',
                    'patients.owners.manage',
                    'patients.patients.view',
                    'patients.patients.manage',
                    'patients.preventive.manage',
                    'appointments.view',
                    'appointments.create',
                    'appointments.update',
                    'appointments.cancel',
                    'appointments.remind',
                    'clinical.records.view',
                    'clinical.records.create',
                    'clinical.records.update',
                    'clinical.records.print',
                    'clinical.records.share_portal',
                    'clinical.notes.manage',
                    'clinical.attachments.manage',
                    'inventory.products.view',
                    'hospitalization.view',
                    'hospitalization.admit',
                    'hospitalization.flowsheet.manage',
                    'hospitalization.meds.administer',
                    'hospitalization.discharge',
                ],
            ],
            self::VET_ASSISTANT => [
                'label' => 'Auxiliar / Enfermero Veterinario',
                'description' => 'Apoyo clínico y hospitalario: cartilla preventiva, notas de evolución, archivos complementarios, monitoreo horario y aplicación de medicamentos.',
                'staff' => true,
                'permissions' => [
                    'patients.owners.view',
                    'patients.patients.view',
                    'patients.preventive.manage',
                    'appointments.view',
                    'clinical.records.view',
                    'clinical.notes.manage',
                    'clinical.attachments.manage',
                    'inventory.products.view',
                    'hospitalization.view',
                    'hospitalization.flowsheet.manage',
                    'hospitalization.meds.administer',
                ],
            ],
            self::RECEPTIONIST => [
                'label' => 'Recepcionista / Caja',
                'description' => 'Mostrador y atención al cliente: registro de propietarios/pacientes, agenda, recordatorios WhatsApp/Google Calendar, POS, su turno de caja y citas de estética.',
                'staff' => true,
                'permissions' => [
                    'patients.owners.view',
                    'patients.owners.manage',
                    'patients.patients.view',
                    'patients.patients.manage',
                    'appointments.view',
                    'appointments.create',
                    'appointments.update',
                    'appointments.cancel',
                    'appointments.remind',
                    'inventory.products.view',
                    'billing.cash_register.operate',
                    'billing.invoices.create',
                    'grooming.orders.view',
                    'grooming.orders.manage',
                ],
            ],
            self::INVENTORY_MANAGER => [
                'label' => 'Encargado de Farmacia e Inventario',
                'description' => 'Control exclusivo de almacén y farmacia: catálogo de productos, proveedores, lotes FEFO, ajustes de existencias, compras y kardex.',
                'staff' => true,
                'permissions' => [
                    'inventory.products.view',
                    'inventory.products.manage',
                    'inventory.stock.adjust',
                    'inventory.purchases.manage',
                    'inventory.kardex.view',
                ],
            ],
            self::GROOMER => [
                'label' => 'Estilista / Groomer',
                'description' => 'Operación exclusiva de estética y peluquería: consulta de pacientes, órdenes de baño/corte, hallazgos de piel/pelaje y fotos antes/después.',
                'staff' => true,
                'permissions' => [
                    'patients.patients.view',
                    'grooming.orders.view',
                    'grooming.orders.manage',
                ],
            ],
            self::OWNER => [
                'label' => 'Propietario (Portal)',
                'description' => 'Acceso aislado al Portal de Propietarios para consultar únicamente lo compartido por su veterinario.',
                'staff' => false,
                'permissions' => [
                    'portal.access',
                ],
            ],
        ];
    }

    public static function label(string $roleName): string
    {
        return self::definitions()[$roleName]['label'] ?? ucfirst(str_replace('_', ' ', $roleName));
    }
}
