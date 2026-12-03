<?php

namespace App\Core\Services;

use App\Core\Context\ClinicContext;
use App\Models\User;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\Inventory\Models\Product;
use App\Modules\Inventory\Models\ProductBatch;

class TopbarNotificationService
{
    public function __construct(private readonly ClinicContext $context) {}

    /**
     * Genera alertas operativas en vivo para la campana de la Topbar.
     *
     * @return list<array{title: string, detail: string, tone: string, url: string}>
     */
    public function alertsFor(User $user): array
    {
        $branchId = (int) ($this->context->branchId() ?? 0);
        $alerts = [];

        if ($user->can('appointments.view')) {
            $overdue = Appointment::query()
                ->whereIn('status', ['programada', 'confirmada'])
                ->where('scheduled_start', '<', now())
                ->count();

            if ($overdue > 0) {
                $alerts[] = [
                    'title' => "{$overdue} cita(s) atrasada(s)",
                    'detail' => 'Requieren atención, reprogramación o cierre.',
                    'tone' => 'danger',
                    'url' => route('app.appointments.index', ['view' => 'list', 'quick' => 'overdue']),
                ];
            }

            $unnotified = Appointment::query()
                ->whereIn('status', ['programada', 'confirmada'])
                ->where('is_notified', false)
                ->where('scheduled_start', '>=', today())
                ->count();

            if ($unnotified > 0) {
                $alerts[] = [
                    'title' => "{$unnotified} recordatorio(s) pendiente(s)",
                    'detail' => 'Envía WhatsApp o enlace de Google Calendar al propietario.',
                    'tone' => 'info',
                    'url' => route('app.appointments.index', ['view' => 'list', 'quick' => 'unnotified']),
                ];
            }
        }

        if ($user->can('inventory.products.view') && $branchId > 0) {
            $lowStock = Product::query()
                ->where('is_active', true)
                ->where('track_inventory', true)
                ->whereRaw(
                    'COALESCE((SELECT SUM(quantity_on_hand) FROM product_batches WHERE product_batches.product_id = products.id AND product_batches.branch_id = ? AND product_batches.deleted_at IS NULL), 0) <= products.min_stock',
                    [$branchId]
                )
                ->count();

            if ($lowStock > 0) {
                $alerts[] = [
                    'title' => "{$lowStock} producto(s) con stock bajo",
                    'detail' => 'Por debajo del mínimo configurado en farmacia.',
                    'tone' => 'warning',
                    'url' => route('app.inventory.index', ['alert' => 'low_stock']),
                ];
            }

            $expiring = ProductBatch::query()
                ->where('branch_id', $branchId)
                ->where('quantity_on_hand', '>', 0)
                ->whereNotNull('expiration_date')
                ->whereDate('expiration_date', '<=', today()->addDays(60))
                ->count();

            if ($expiring > 0) {
                $alerts[] = [
                    'title' => "{$expiring} lote(s) próximos a caducar",
                    'detail' => 'Vencen en los próximos 60 días o ya caducaron.',
                    'tone' => 'danger',
                    'url' => route('app.inventory.index', ['alert' => 'expiring']),
                ];
            }
        }

        return $alerts;
    }
}
