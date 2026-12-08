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
            $keyStr = (string) $key;
            $hasOld = array_key_exists($key, $old);
            $hasNew = array_key_exists($key, $new);

            $formattedOld = $hasOld ? self::formatScalar($old[$key], $keyStr) : null;
            $formattedNew = $hasNew ? self::formatScalar($new[$key], $keyStr) : null;

            // Omitir filas sin cambio real (ej. "No → No" o mismo valor en registros previos)
            if ($hasOld && $hasNew && $formattedOld === $formattedNew) {
                continue;
            }

            $rows[] = [
                'field' => self::fieldLabel($keyStr),
                'old' => $formattedOld,
                'new' => $formattedNew,
            ];
        }

        return $rows;
    }

    private static function fieldLabel(string $key): string
    {
        $labels = [
            // Pacientes y propietarios
            'name' => 'Nombre',
            'full_name' => 'Nombre completo',
            'document_id' => 'Documento / Identificación',
            'species' => 'Especie',
            'breed' => 'Raza',
            'sex' => 'Sexo',
            'color' => 'Color',
            'birth_date' => 'Fecha nacimiento',
            'is_birth_date_estimated' => 'Fecha estimada',
            'current_weight_kg' => 'Peso (kg)',
            'patient_weight_kg' => 'Peso en consulta',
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
            'secondary_phone' => 'Teléfono secundario',
            'email' => 'Correo',
            'address' => 'Dirección',
            'tax_id' => 'RFC / ID Fiscal',
            'tax_name' => 'Razón social fiscal',
            'notes' => 'Notas',
            'is_active' => 'Activo',
            'portal_enabled' => 'Portal habilitado',
            'is_shared_with_owner' => 'Visible en portal',

            // Citas
            'scheduled_start' => 'Fecha y hora',
            'duration_min' => 'Duración',
            'priority' => 'Prioridad',
            'veterinarian_id' => 'Veterinario ID',
            'appointment_type_id' => 'Tipo de cita ID',
            'internal_notes' => 'Notas internas',
            'status' => 'Estado',
            'reason' => 'Motivo',

            // Historias clínicas
            'record_number' => 'Folio HC',
            'consultation_date' => 'Fecha de consulta',
            'vet_name_snapshot' => 'Médico responsable',
            'vet_license_snapshot' => 'Cédula / Matrícula',
            'chief_complaint' => 'Motivo de consulta',
            'vital_fr' => 'Frec. respiratoria',
            'vital_fc' => 'Frec. cardíaca',
            'vital_temp' => 'Temperatura (°C)',
            'vital_attitude' => 'Actitud',
            'organ_findings' => 'Hallazgos en órganos',
            'diagnostic_test_findings' => 'Hallazgos de exámenes',
            'final_diagnosis' => 'Diagnóstico final',
            'owner_summary' => 'Resumen para propietario',
            'change_reason' => 'Motivo de edición',
            'version' => 'Versión',

            // Hospitalización y jaulas
            'admission_number' => 'Folio ingreso',
            'kennel_id' => 'Jaula ID',
            'previous_kennel_status' => 'Estado jaula anterior',
            'code' => 'Código',
            'ward' => 'Pabellón',
            'size' => 'Tamaño',
            'daily_rate' => 'Tarifa diaria',
            'medication_name' => 'Medicamento',
            'administered_at' => 'Hora aplicación',
            'flowsheet_id' => 'Registro evolución ID',

            // Inventario y ventas
            'invoice_number' => 'Folio venta',
            'category_id' => 'Categoría ID',
            'sku' => 'SKU',
            'barcode' => 'Código de barras',
            'item_type' => 'Tipo de ítem',
            'active_ingredient' => 'Principio activo',
            'presentation' => 'Presentación',
            'unit_of_measure' => 'Unidad de medida',
            'cost_price' => 'Precio costo',
            'sale_price' => 'Precio venta',
            'tax_rate' => 'Impuesto / IVA',
            'min_stock' => 'Stock mínimo',
            'track_inventory' => 'Controla inventario',
            'track_batches' => 'Controla lotes',
            'requires_prescription' => 'Requiere receta',
            'total' => 'Total',
            'amount' => 'Monto',

            // Configuración de clínica
            'legal_name' => 'Razón social',
            'country_code' => 'Lada / Código país',
            'timezone' => 'Zona horaria',
            'currency' => 'Moneda',
            'branch_name' => 'Nombre de sucursal',
            'branch_address' => 'Dirección de sucursal',
            'branch_google_maps_url' => 'URL Google Maps',
            'whatsapp_reminder_template' => 'Plantilla WhatsApp',
            'auto_transition_in_progress' => 'Auto pasar a consulta',
            'prompt_complete_on_save' => 'Sugerir completar cita',
        ];

        return $labels[$key] ?? ucfirst(str_replace('_', ' ', $key));
    }

    private static function formatScalar(mixed $value, string $key = ''): string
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

        // Formato amigable para montos, porcentajes, duración y peso
        if (is_numeric($str)) {
            if (in_array($key, ['sale_price', 'cost_price', 'daily_rate', 'total', 'amount'], true)) {
                return '$'.number_format((float) $str, 2);
            }
            if ($key === 'tax_rate') {
                return rtrim(rtrim(number_format((float) $str, 2, '.', ''), '0'), '.').'%';
            }
            if ($key === 'duration_min') {
                return ((int) $str).' min';
            }
            if (in_array($key, ['current_weight_kg', 'patient_weight_kg'], true)) {
                return rtrim(rtrim(number_format((float) $str, 2, '.', ''), '0'), '.').' kg';
            }
        }

        // Formato legible para fechas ISO (YYYY-MM-DD o YYYY-MM-DD HH:MM[:SS])
        if (preg_match('/^\d{4}-\d{2}-\d{2}(?:[ T]\d{2}:\d{2}(?::\d{2})?)?$/', $str) === 1) {
            try {
                $dt = \Carbon\Carbon::parse($str);

                return str_contains($str, ':') ? $dt->format('d/m/Y H:i') : $dt->format('d/m/Y');
            } catch (\Throwable) {
                // Continuar con el valor original
            }
        }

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
            'programada' => 'Programada',
            'confirmada' => 'Confirmada',
            'en_consulta' => 'En consulta',
            'completada' => 'Completada',
            'cancelada' => 'Cancelada',
            'no_asistio' => 'No asistió',
            'normal' => 'Normal',
            'urgente' => 'Urgente',
            'alta' => 'Alta',
            'baja' => 'Baja',
            'medication' => 'Medicamento',
            'clinical_service' => 'Servicio clínico',
            'supply' => 'Insumo / Material',
            'food' => 'Alimento',
            'accessory' => 'Accesorio',
            default => mb_strlen($str) > 90 ? mb_substr($str, 0, 87).'...' : $str,
        };
    }
}
