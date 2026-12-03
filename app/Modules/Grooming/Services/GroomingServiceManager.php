<?php

namespace App\Modules\Grooming\Services;

use App\Core\Context\ClinicContext;
use App\Core\Models\MediaAttachment;
use App\Core\Services\AuditLogger;
use App\Core\Support\FolioGenerator;
use App\Modules\Grooming\Models\GroomingOrder;
use App\Modules\Grooming\Models\GroomingOrderItem;
use App\Modules\Grooming\Models\GroomingService;
use App\Modules\Patients\Models\Patient;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GroomingServiceManager
{
    public function __construct(
        private readonly ClinicContext $context,
        private readonly FolioGenerator $folios,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Crea una orden de estética con folio atómico EST-YYYY-NNNN y calcula total estimado.
     *
     * @param  array<string, mixed>  $data
     * @param  list<int>  $serviceIds
     */
    public function createOrder(array $data, array $serviceIds): GroomingOrder
    {
        return DB::transaction(function () use ($data, $serviceIds): GroomingOrder {
            $clinicId = (int) $this->context->clinicId();
            $branchId = (int) $this->context->branchId();

            $patient = Patient::query()->findOrFail((int) $data['patient_id']);
            $services = GroomingService::query()
                ->whereIn('id', $serviceIds)
                ->where('is_active', true)
                ->get();

            if ($services->isEmpty()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'service_ids' => 'Debes seleccionar al menos un servicio de estética activo.',
                ]);
            }

            $total = round((float) $services->sum('price'), 2);
            do {
                $orderNumber = $this->folios->next($clinicId, 'grooming_order', 'EST', $branchId, 4);
            } while (
                DB::table('grooming_orders')
                    ->where('clinic_id', $clinicId)
                    ->where('order_number', $orderNumber)
                    ->exists()
            );

            $order = GroomingOrder::query()->create([
                'clinic_id' => $clinicId,
                'branch_id' => $branchId,
                'order_number' => $orderNumber,
                'owner_id' => $patient->owner_id,
                'patient_id' => $patient->id,
                'groomer_id' => ($data['groomer_id'] ?? null) ?: null,
                'scheduled_at' => $data['scheduled_at'],
                'status' => 'scheduled',
                'coat_condition' => ($data['coat_condition'] ?? null) ?: null,
                'skin_findings' => ($data['skin_findings'] ?? null) ?: null,
                'style_instructions' => ($data['style_instructions'] ?? null) ?: null,
                'total_estimated' => $total,
                'is_shared_with_owner' => (bool) ($data['is_shared_with_owner'] ?? false),
            ]);

            foreach ($services as $srv) {
                GroomingOrderItem::query()->create([
                    'grooming_order_id' => $order->id,
                    'grooming_service_id' => $srv->id,
                    'service_name' => $srv->name,
                    'price' => $srv->price,
                ]);
            }

            $this->audit->log('grooming.order_created', $order, newValues: [
                'order_number' => $orderNumber,
                'patient_id' => $patient->id,
                'total_estimated' => $total,
            ]);

            return $order;
        });
    }

    /**
     * Actualiza el estado de la orden y notas de piel/pelaje con sellos de tiempo automáticos.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateOrder(GroomingOrder $order, array $data): GroomingOrder
    {
        $oldStatus = $order->status;
        $newStatus = (string) ($data['status'] ?? $order->status);

        $updates = [
            'status' => $newStatus,
            'coat_condition' => array_key_exists('coat_condition', $data) ? (($data['coat_condition'] ?? null) ?: null) : $order->coat_condition,
            'skin_findings' => array_key_exists('skin_findings', $data) ? (($data['skin_findings'] ?? null) ?: null) : $order->skin_findings,
            'style_instructions' => array_key_exists('style_instructions', $data) ? (($data['style_instructions'] ?? null) ?: null) : $order->style_instructions,
        ];

        if (array_key_exists('is_shared_with_owner', $data)) {
            $updates['is_shared_with_owner'] = (bool) $data['is_shared_with_owner'];
        }

        if (($newStatus === 'checked_in' || $newStatus === 'in_progress') && $order->checked_in_at === null) {
            $updates['checked_in_at'] = now();
        }
        if ($newStatus === 'ready_for_pickup' && $order->completed_at === null) {
            $updates['completed_at'] = now();
        }
        if ($newStatus === 'delivered') {
            $updates['completed_at'] = $order->completed_at ?? now();
            $updates['delivered_at'] = $order->delivered_at ?? now();
        }

        $order->update($updates);

        $this->audit->log('grooming.order_updated', $order, oldValues: ['status' => $oldStatus], newValues: [
            'status' => $newStatus,
        ]);

        return $order->fresh();
    }

    /**
     * Sube una fotografía privada (Antes / Después) protegida por MediaAttachmentPolicy.
     */
    public function uploadPhoto(GroomingOrder $order, UploadedFile $file, string $category, ?string $title, bool $shareWithOwner): MediaAttachment
    {
        $clinicId = (int) $order->clinic_id;
        $directory = "clinics/{$clinicId}/grooming/{$order->id}";
        $stored = app(\App\Core\Services\MediaOptimizerService::class)->storeOptimized($file, $directory, 'private');

        $attachment = $order->attachments()->create([
            'clinic_id' => $clinicId,
            'category' => $category,
            'title' => trim((string) ($title ?: ($category === 'grooming_after' ? 'Foto Después' : 'Foto Antes'))),
            'original_name' => $stored['original_name'],
            'disk' => 'private',
            'file_path' => $stored['file_path'],
            'mime_type' => $stored['mime_type'],
            'file_size' => $stored['file_size'],
            'is_shared_with_owner' => $shareWithOwner,
            'shared_at' => $shareWithOwner ? now() : null,
        ]);

        $this->audit->log('grooming.photo_uploaded', $order, newValues: [
            'attachment_id' => $attachment->id,
            'category' => $category,
            'shared' => $shareWithOwner,
        ]);

        return $attachment;
    }
}
