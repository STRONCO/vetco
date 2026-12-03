<?php

namespace App\Modules\AuthRbac\Support;

final class PermissionCatalog
{
    /**
     * Catálogo maestro de permisos agrupado por módulo.
     * Agregar un módulo futuro únicamente añade un nuevo bloque aquí.
     *
     * @return array<string, array{label: string, permissions: array<string, string>}>
     */
    public static function grouped(): array
    {
        return [
            'core' => [
                'label' => 'Núcleo, Clínica y Seguridad',
                'permissions' => [
                    'core.clinic.manage' => 'Administrar datos y configuración de la clínica',
                    'core.branches.manage' => 'Crear y gestionar sucursales',
                    'core.users.manage' => 'Gestionar usuarios y personal',
                    'core.roles.manage' => 'Configurar roles y permisos RBAC',
                    'core.audit.view' => 'Consultar bitácora de auditoría',
                ],
            ],
            'patients' => [
                'label' => 'Propietarios y Pacientes',
                'permissions' => [
                    'patients.owners.view' => 'Consultar directorio de propietarios',
                    'patients.owners.manage' => 'Crear y editar propietarios y acceso a portal',
                    'patients.patients.view' => 'Consultar expedientes de pacientes',
                    'patients.patients.manage' => 'Crear y editar pacientes',
                    'patients.preventive.manage' => 'Registrar vacunas, desparasitaciones y pesos',
                ],
            ],
            'appointments' => [
                'label' => 'Agenda y Citas',
                'permissions' => [
                    'appointments.view' => 'Ver agenda y citas (Día, Lista, Semanal, Mensual)',
                    'appointments.create' => 'Agendar nuevas citas',
                    'appointments.update' => 'Reprogramar y actualizar estados de citas',
                    'appointments.cancel' => 'Cancelar citas',
                    'appointments.remind' => 'Enviar recordatorios (WhatsApp, Correo, Google Calendar)',
                ],
            ],
            'clinical' => [
                'label' => 'Historias Clínicas VETCO',
                'permissions' => [
                    'clinical.records.view' => 'Consultar todas las historias clínicas de la clínica',
                    'clinical.records.create' => 'Crear nuevas historias clínicas',
                    'clinical.records.update' => 'Editar historias clínicas (con trazabilidad de revisión)',
                    'clinical.records.delete' => 'Archivar historias clínicas (soft delete)',
                    'clinical.records.print' => 'Imprimir formato oficial VETCO de 2 páginas',
                    'clinical.records.share_portal' => 'Publicar resúmenes y recetas en el Portal de Propietarios',
                    'clinical.notes.manage' => 'Agregar notas de evolución y anexos clínicos',
                    'clinical.attachments.manage' => 'Subir y administrar archivos complementarios (Rx, Lab)',
                ],
            ],
            'inventory' => [
                'label' => 'Inventario y Farmacia',
                'permissions' => [
                    'inventory.products.view' => 'Consultar catálogo de productos y existencias',
                    'inventory.products.manage' => 'Crear y editar productos, medicamentos y proveedores',
                    'inventory.stock.adjust' => 'Realizar ajustes de inventario y control de lotes',
                    'inventory.purchases.manage' => 'Registrar y recibir órdenes de compra',
                    'inventory.kardex.view' => 'Consultar kardex histórico de movimientos',
                ],
            ],
            'billing' => [
                'label' => 'Caja, POS y Facturación',
                'permissions' => [
                    'billing.cash_register.operate' => 'Abrir/cerrar turno propio y registrar movimientos de caja',
                    'billing.cash_register.close_any' => 'Auditar y cerrar cajas de cualquier usuario',
                    'billing.invoices.create' => 'Generar ventas, tickets, cobros y facturas',
                    'billing.invoices.void' => 'Anular tickets o facturas emitidas',
                    'billing.reports.view' => 'Consultar reportes de ingresos y cortes',
                ],
            ],
            'hospitalization' => [
                'label' => 'Hospitalización',
                'permissions' => [
                    'hospitalization.view' => 'Consultar tablero de hospitalización y jaulas',
                    'hospitalization.kennels.manage' => 'Administrar mapa de jaulas y camas (crear, editar, eliminar y reordenar)',
                    'hospitalization.admit' => 'Registrar ingresos hospitalarios y asignar/cambiar jaulas',
                    'hospitalization.flowsheet.manage' => 'Capturar signos vitales y hojas de evolución',
                    'hospitalization.meds.administer' => 'Programar y registrar administración de medicamentos',
                    'hospitalization.discharge' => 'Autorizar altas hospitalarias',
                ],
            ],
            'grooming' => [
                'label' => 'Estética y Peluquería',
                'permissions' => [
                    'grooming.services.manage' => 'Administrar catálogo y precios de estética',
                    'grooming.orders.view' => 'Ver agenda y órdenes de estética',
                    'grooming.orders.manage' => 'Atender órdenes, notas de piel/pelaje y fotos',
                ],
            ],
            'portal' => [
                'label' => 'Portal de Propietarios',
                'permissions' => [
                    'portal.access' => 'Acceso aislado al Portal de Propietarios',
                ],
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function allNames(): array
    {
        $names = [];
        foreach (self::grouped() as $group) {
            foreach (array_keys($group['permissions']) as $permission) {
                $names[] = $permission;
            }
        }

        return $names;
    }
}
