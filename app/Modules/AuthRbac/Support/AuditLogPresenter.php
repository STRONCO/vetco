<?php

namespace App\Modules\AuthRbac\Support;

use App\Modules\AuthRbac\Models\AuditLog;

final class AuditLogPresenter
{
    /**
     * @return array<string, string>
     */
    public static function categories(): array
    {
        return [
            'auth' => 'Accesos, Usuarios y Roles',
            'patients' => 'Pacientes y Propietarios',
            'appointments' => 'Agenda y Citas',
            'clinical' => 'Historias Clínicas',
            'hospitalization' => 'Hospitalización y Jaulas',
            'inventory' => 'Inventario y Compras',
            'billing' => 'Caja, POS y Facturación',
            'settings' => 'Configuración de Clínica',
        ];
    }

    /**
     * @return list<string>
     */
    public static function eventPrefixesForCategory(string $category): array
    {
        return match ($category) {
            'auth' => ['login', 'logout', 'user.', 'role.'],
            'patients' => ['patient.', 'owner.'],
            'appointments' => ['appointment.'],
            'clinical' => ['clinical_record.', 'clinical_note.', 'clinical_attachment.'],
            'hospitalization' => ['hospitalization.'],
            'inventory' => ['product.', 'inventory.', 'purchase_order.'],
            'billing' => ['invoice.', 'cash_session.', 'cash_movement.'],
            'settings' => ['clinic.', 'audit.'],
            default => [],
        };
    }

    /**
     * @return array{
     *   event_label: string,
     *   event_tone: string,
     *   entity_label: string,
     *   entity_url: string|null,
     *   changes: list<array{field: string, old: string|null, new: string|null}>
     * }
     */
    public static function present(AuditLog $log): array
    {
        [$eventLabel, $eventTone] = self::eventMeta($log->event);
        [$entityLabel, $entityUrl] = self::entityMeta($log->auditable_type, $log->auditable_id);
        $changes = self::formatChanges($log->old_values, $log->new_values);

        return [
            'event_label' => $eventLabel,
            'event_tone' => $eventTone,
            'entity_label' => $entityLabel,
            'entity_url' => $entityUrl,
            'changes' => $changes,
        ];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private static function eventMeta(string $event): array
    {
        $map = [
            'login.success' => ['Inicio de sesión', 'success'],
            'login.failed' => ['Intento de acceso fallido', 'danger'],
            'logout' => ['Cierre de sesión', 'neutral'],
            'user.created' => ['Usuario creado', 'success'],
            'user.updated' => ['Usuario actualizado', 'primary'],
            'role.permissions_updated' => ['Permisos de rol actualizados', 'warning'],
            'clinic.settings_updated' => ['Ajustes de clínica actualizados', 'primary'],
            'audit.pruned' => ['Depuración de bitácora', 'warning'],

            'owner.created' => ['Propietario registrado', 'success'],
            'owner.updated' => ['Propietario actualizado', 'primary'],
            'owner.deactivated' => ['Propietario desactivado', 'warning'],
            'owner.reactivated' => ['Propietario reactivado', 'success'],

            'patient.created' => ['Paciente registrado', 'success'],
            'patient.updated' => ['Paciente actualizado', 'primary'],
            'patient.deactivated' => ['Paciente desactivado', 'warning'],
            'patient.reactivated' => ['Paciente reactivado', 'success'],
            'patient.preventive_logged' => ['Registro preventivo guardado', 'info'],

            'appointment.created' => ['Cita agendada', 'success'],
            'appointment.updated' => ['Cita actualizada', 'primary'],
            'appointment.status_changed' => ['Estado de cita cambiado', 'info'],
            'appointment.in_progress' => ['Cita pasada a consulta', 'info'],
            'appointment.reminded' => ['Recordatorio de cita enviado', 'info'],

            'clinical_record.created' => ['Historia clínica creada', 'success'],
            'clinical_record.updated' => ['Historia clínica actualizada', 'primary'],
            'clinical_record.portal_share_updated' => ['Visibilidad en portal actualizada', 'info'],
            'clinical_note.created' => ['Nota de evolución agregada', 'info'],
            'clinical_attachment.uploaded' => ['Archivo clínico subido', 'info'],
            'clinical_attachment.updated' => ['Archivo clínico actualizado', 'primary'],
            'clinical_attachment.portal_share_updated' => ['Visibilidad de archivo en portal', 'info'],
            'clinical_attachment.deleted' => ['Archivo clínico eliminado', 'danger'],

            'hospitalization.admitted' => ['Ingreso hospitalario registrado', 'success'],
            'hospitalization.kennel_changed' => ['Traslado de jaula', 'info'],
            'hospitalization.kennel_created' => ['Jaula / cama creada', 'success'],
            'hospitalization.kennel_updated' => ['Jaula / cama editada', 'primary'],
            'hospitalization.kennel_status_updated' => ['Estado de jaula actualizado', 'info'],
            'hospitalization.kennel_deleted' => ['Jaula / cama eliminada', 'danger'],
            'hospitalization.flowsheet_added' => ['Monitoreo hospitalario registrado', 'info'],
            'hospitalization.med_administered' => ['Medicamento administrado', 'success'],
            'hospitalization.discharged' => ['Alta / egreso hospitalario', 'warning'],

            'product.created' => ['Producto creado', 'success'],
            'product.updated' => ['Producto actualizado', 'primary'],
            'inventory.adjusted' => ['Ajuste de inventario', 'warning'],
            'purchase_order.received' => ['Orden de compra recibida', 'success'],

            'invoice.created' => ['Venta / factura emitida', 'success'],
            'invoice.price_overridden' => ['Precio modificado en POS', 'warning'],
            'invoice.payment_recorded' => ['Pago / abono registrado', 'success'],
            'invoice.voided' => ['Venta / factura anulada', 'danger'],
            'cash_session.opened' => ['Turno de caja abierto', 'success'],
            'cash_session.closed' => ['Corte de caja cerrado', 'warning'],
            'cash_movement.recorded' => ['Movimiento de caja registrado', 'info'],
        ];

        if (isset($map[$event])) {
            return $map[$event];
        }

        return [ucfirst(str_replace(['.', '_'], ' ', $event)), 'neutral'];
    }

    /**
     * @return array{0: string, 1: string|null}
     */
    private static function entityMeta(?string $auditableType, ?int $auditableId): array
    {
        if (! $auditableType) {
            return ['Sistema', null];
        }

        $base = class_basename($auditableType);
        $names = [
            'Patient' => 'Paciente',
            'Owner' => 'Propietario',
            'ClinicalRecord' => 'Historia Clínica',
            'ClinicalNote' => 'Nota Clínica',
            'MediaAttachment' => 'Archivo Adjunto',
            'Appointment' => 'Cita',
            'Hospitalization' => 'Hospitalización',
            'HospitalizationMedication' => 'Medicación Hosp.',
            'Kennel' => 'Jaula / Cama',
            'Product' => 'Producto',
            'PurchaseOrder' => 'Orden de Compra',
            'Invoice' => 'Venta / Factura',
            'CashSession' => 'Turno de Caja',
            'CashMovement' => 'Movimiento de Caja',
            'User' => 'Usuario',
            'Role' => 'Rol',
            'Clinic' => 'Clínica',
            'PatientPreventiveLog' => 'Registro Preventivo',
        ];

        $label = $names[$base] ?? $base;
        if ($auditableId !== null) {
            $label .= " #{$auditableId}";
        }

        $url = null;
        if ($auditableId !== null) {
            $url = match ($base) {
                'Patient' => route('app.patients.show', $auditableId),
                'ClinicalRecord' => route('app.clinical.show', $auditableId),
                'Hospitalization' => route('app.hospitalization.show', $auditableId),
                'Invoice' => route('app.billing.invoices.show', $auditableId),
                'CashSession' => route('app.billing.cash.show', $auditableId),
                default => null,
            };
        }

        return [$label, $url];
    }

    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     * @return list<array{field: string, old: string|null, new: string|null}>
     */
    private static function formatChanges(?array $oldValues, ?array $newValues): array
    {
        $old = $oldValues ?? [];
        $new = $newValues ?? [];
        $keys = array_values(array_unique(array_merge(array_keys($old), array_keys($new))));

        $rows = [];
        foreach ($keys as $key) {
            $hasOld = array_key_exists($key, $old);
            $hasNew = array_key_exists($key, $new);

            $rows[] = [
                'field' => self::fieldLabel((string) $key),
                'old' => $hasOld ? self::formatScalar($old[$key]) : null,
                'new' => $hasNew ? self::formatScalar($new[$key]) : null,
            ];
        }

        return $rows;
    }

    private static function fieldLabel(string $key): string
    {
        $labels = [
            'name' => 'Nombre',
            'full_name' => 'Nombre completo',
            'species' => 'Especie',
            'breed' => 'Raza',
            'sex' => 'Sexo',
            'color' => 'Color',
            'birth_date' => 'Fecha nacimiento',
            'is_birth_date_estimated' => 'Fecha estimada',
            'current_weight_kg' => 'Peso (kg)',
            'microchip_number' => 'Microchip',
            'blood_type' => 'Tipo sanguíneo',
            'reproductive_status' => 'Estado reproductivo',
            'allergies' => 'Alergias',
            'chronic_conditions' => 'Condiciones crónicas',
            'card_visual_mode' => 'Modo visual tarjeta',
            'is_deceased' => 'Fallecido',
            'deceased_at' => 'Fecha defunción',
            'avatar' => 'Foto',
            'owner_id' => 'Propietario ID',
            'patient_id' => 'Paciente ID',
            'phone' => 'Teléfono',
            'email' => 'Correo',
            'is_active' => 'Activo',
            'portal_enabled' => 'Portal habilitado',
            'is_shared_with_owner' => 'Visible en portal',
            'status' => 'Estado',
            'record_number' => 'Folio HC',
            'admission_number' => 'Folio ingreso',
            'invoice_number' => 'Folio venta',
            'kennel_id' => 'Jaula ID',
            'previous_kennel_status' => 'Estado jaula anterior',
            'code' => 'Código',
            'ward' => 'Pabellón',
            'size' => 'Tamaño',
            'daily_rate' => 'Tarifa diaria',
            'sku' => 'SKU',
            'sale_price' => 'Precio venta',
            'total' => 'Total',
            'amount' => 'Monto',
            'reason' => 'Motivo',
            'change_reason' => 'Motivo de edición',
            'timezone' => 'Zona horaria',
            'medication_name' => 'Medicamento',
            'administered_at' => 'Hora aplicación',
            'flowsheet_id' => 'Registro evolución ID',
        ];

        return $labels[$key] ?? ucfirst(str_replace('_', ' ', $key));
    }

    private static function formatScalar(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        if (is_bool($value)) {
            return $value ? 'Sí' : 'No';
        }

        if (is_array($value)) {
            $count = count($value);

            return $count === 0 ? '—' : ($count.' elemento(s)');
        }

        $str = trim((string) $value);

        return match ($str) {
            'photo' => 'Foto de mascota',
            'system' => 'Ilustración del sistema',
            'admitted' => 'Internado',
            'discharged' => 'Alta médica',
            'referred' => 'Referido',
            'deceased' => 'Fallecido',
            'available' => 'Disponible',
            'occupied' => 'Ocupada',
            'cleaning' => 'En desinfección',
            'maintenance' => 'Mantenimiento',
            'finalized' => 'Finalizada',
            'draft' => 'Borrador',
            default => mb_strlen($str) > 90 ? mb_substr($str, 0, 87).'...' : $str,
        };
    }
}
