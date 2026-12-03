<?php

namespace App\Modules\AuthRbac\Http\Controllers;

use App\Core\Context\ClinicContext;
use App\Http\Controllers\Controller;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Clinical\Models\ClinicalRecord;
use App\Modules\Inventory\Models\Product;
use App\Modules\Patients\Models\Owner;
use App\Modules\Patients\Models\Patient;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(ClinicContext $context): View
    {
        $branchId = (int) $context->branchId();

        $stats = [
            'appointments_today' => Appointment::query()->whereDate('scheduled_start', today())->count(),
            'appointments_confirmed_today' => Appointment::query()
                ->whereDate('scheduled_start', today())
                ->where('status', 'confirmada')
                ->count(),
            'pending_reminders' => Appointment::query()
                ->whereIn('status', ['programada', 'confirmada'])
                ->where('is_notified', false)
                ->where('scheduled_start', '>=', today())
                ->count(),
            'week_appointments' => Appointment::query()
                ->whereIn('status', ['programada', 'confirmada', 'en_consulta'])
                ->whereBetween('scheduled_start', [now()->startOfDay(), now()->addDays(7)->endOfDay()])
                ->count(),
            'clinical_records_count' => ClinicalRecord::query()->count(),
            'owners_count' => Owner::query()->count(),
            'patients_count' => Patient::query()->count(),
            'caninos_count' => Patient::query()->where('species', 'Canino')->count(),
            'felinos_count' => Patient::query()->where('species', 'Felino')->count(),
            'sales_today' => (float) Invoice::query()
                ->whereDate('issued_at', today())
                ->where('status', '!=', 'voided')
                ->sum('total'),
            'low_stock_count' => Product::query()
                ->where('is_active', true)
                ->where('track_inventory', true)
                ->whereRaw(
                    'COALESCE((SELECT SUM(quantity_on_hand) FROM product_batches WHERE product_batches.product_id = products.id AND product_batches.branch_id = ? AND product_batches.deleted_at IS NULL), 0) <= products.min_stock',
                    [$branchId]
                )
                ->count(),
        ];

        $todayAppointments = Appointment::query()
            ->with([
                'patient:id,name,species',
                'owner:id,full_name,phone',
                'veterinarian:id,name',
                'type:id,name',
                'clinicalRecord:id,appointment_id',
            ])
            ->whereDate('scheduled_start', today())
            ->orderBy('scheduled_start')
            ->limit(10)
            ->get();

        $recentRecords = ClinicalRecord::query()
            ->with(['patient:id,name,species', 'owner:id,full_name'])
            ->latest('consultation_date')
            ->latest('id')
            ->limit(6)
            ->get();

        return view('modules.dashboard.index', compact('stats', 'todayAppointments', 'recentRecords'));
    }
}
