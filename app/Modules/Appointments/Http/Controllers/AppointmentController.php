<?php

namespace App\Modules\Appointments\Http\Controllers;

use App\Core\Context\ClinicContext;
use App\Core\Services\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Appointments\Actions\SaveAppointmentAction;
use App\Modules\Appointments\Actions\SendReminderAction;
use App\Modules\Appointments\Http\Requests\SaveAppointmentRequest;
use App\Modules\Appointments\Http\Requests\SendReminderRequest;
use App\Modules\Appointments\Http\Requests\UpdateAppointmentStatusRequest;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\Appointments\Models\AppointmentType;
use App\Modules\Appointments\Services\ReminderMessageService;
use App\Modules\AuthRbac\Support\RoleCatalog;
use App\Modules\Patients\Models\Patient;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    public function index(Request $request, ClinicContext $context, ReminderMessageService $reminderService): View
    {
        $this->authorize('viewAny', Appointment::class);

        $clinic = $context->clinic();
        $user = $request->user();

        $viewMode = (string) $request->string('view', $user->preferred_agenda_view ?: 'day');
        if (! in_array($viewMode, ['day', 'list', 'week', 'month'], true)) {
            $viewMode = 'day';
        }

        $dateParam = (string) $request->string('date', today()->toDateString());
        try {
            $anchorDate = Carbon::parse($dateParam)->startOfDay();
        } catch (\Throwable) {
            $anchorDate = today();
        }

        $search = trim((string) $request->string('q'));
        $statusFilter = trim((string) $request->string('status'));
        $typeFilter = $request->integer('type_id') ?: null;
        $vetFilter = $request->integer('vet_id') ?: null;
        $priorityFilter = trim((string) $request->string('priority'));
        $notifiedFilter = trim((string) $request->string('notified'));
        $dateFrom = trim((string) $request->string('date_from'));
        $dateTo = trim((string) $request->string('date_to'));
        $quickFilter = trim((string) $request->string('quick', 'all'));

        // KPIs globales de la clínica
        $kpis = [
            'today' => Appointment::query()->whereDate('scheduled_start', today())->count(),
            'overdue' => Appointment::query()
                ->whereIn('status', ['programada', 'confirmada'])
                ->where('scheduled_start', '<', now())
                ->count(),
            'upcoming' => Appointment::query()
                ->whereIn('status', ['programada', 'confirmada'])
                ->where('scheduled_start', '>=', now())
                ->count(),
            'unnotified' => Appointment::query()
                ->whereIn('status', ['programada', 'confirmada'])
                ->where('is_notified', false)
                ->where('scheduled_start', '>=', today())
                ->count(),
        ];

        $query = Appointment::query()
            ->with([
                'patient:id,owner_id,name,species,breed,sex',
                'owner:id,full_name,phone,email',
                'veterinarian:id,name,professional_license',
                'type:id,name,color_hex,default_duration_min',
                'clinicalRecord:id,appointment_id,record_number',
            ])
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('reason', 'like', "%{$search}%")
                        ->orWhereHas('patient', fn ($p) => $p->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('owner', fn ($o) => $o->where('full_name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"));
                });
            })
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->when($typeFilter !== null, fn ($q) => $q->where('appointment_type_id', $typeFilter))
            ->when($vetFilter !== null, fn ($q) => $q->where('veterinarian_id', $vetFilter))
            ->when($priorityFilter !== '', fn ($q) => $q->where('priority', $priorityFilter))
            ->when($notifiedFilter === 'yes', fn ($q) => $q->where('is_notified', true))
            ->when($notifiedFilter === 'no', fn ($q) => $q->where('is_notified', false));

        // Rango de fechas según la vista seleccionada
        [$rangeStart, $rangeEnd, $periodLabel] = match ($viewMode) {
            'day' => [
                $anchorDate->copy()->startOfDay(),
                $anchorDate->copy()->endOfDay(),
                $anchorDate->translatedFormat('l d \d\e F, Y'),
            ],
            'week' => [
                $anchorDate->copy()->startOfWeek(Carbon::MONDAY),
                $anchorDate->copy()->endOfWeek(Carbon::SUNDAY),
                $anchorDate->copy()->startOfWeek(Carbon::MONDAY)->format('d/m').' — '.$anchorDate->copy()->endOfWeek(Carbon::SUNDAY)->format('d/m/Y'),
            ],
            'month' => [
                $anchorDate->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY),
                $anchorDate->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY),
                ucfirst($anchorDate->translatedFormat('F Y')),
            ],
            default => [null, null, 'Listado de Citas'],
        };

        if ($viewMode === 'list') {
            match ($quickFilter) {
                'today' => $query->whereDate('scheduled_start', today()),
                'upcoming' => $query->whereIn('status', ['programada', 'confirmada'])->where('scheduled_start', '>=', now()),
                'overdue' => $query->whereIn('status', ['programada', 'confirmada'])->where('scheduled_start', '<', now()),
                'urgent' => $query->where('priority', 'urgente'),
                'unnotified' => $query->whereIn('status', ['programada', 'confirmada'])->where('is_notified', false),
                default => null,
            };
            if ($dateFrom !== '') {
                $query->whereDate('scheduled_start', '>=', $dateFrom);
            }
            if ($dateTo !== '') {
                $query->whereDate('scheduled_start', '<=', $dateTo);
            }
        } elseif ($rangeStart !== null && $rangeEnd !== null) {
            $query->whereBetween('scheduled_start', [$rangeStart, $rangeEnd]);
        }

        $appointments = $query
            ->orderBy('scheduled_start')
            ->limit(250)
            ->get()
            ->each(function (Appointment $appt) use ($clinic, $reminderService): void {
                $appt->setAttribute('rendered_reminder_message', $reminderService->renderMessage($appt, $clinic));
                $appt->setAttribute('whatsapp_url', $reminderService->buildWhatsAppUrl($appt, $clinic));
                $appt->setAttribute('mailto_url', $reminderService->buildMailtoUrl($appt, $clinic));
                $appt->setAttribute('google_calendar_url', $reminderService->buildDirectGoogleCalendarUrl($appt, $clinic));
            });

        $appointmentsByDate = $appointments->groupBy(fn (Appointment $a): string => $a->scheduled_start->toDateString());

        $preselectedPatientId = old('patient_id') ? (int) old('patient_id') : ($request->integer('patient_id') ?: null);
        $preselectedPatient = $preselectedPatientId
            ? Patient::query()->with('owner:id,full_name')->find($preselectedPatientId, ['id', 'owner_id', 'name', 'species', 'breed'])
            : null;
        $preselectedPatientLabel = $preselectedPatient
            ? "{$preselectedPatient->name} ({$preselectedPatient->species}".($preselectedPatient->breed ? " · {$preselectedPatient->breed}" : '').') — '.($preselectedPatient->owner?->full_name ?? 'Sin propietario')
            : '';

        $types = AppointmentType::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'default_duration_min', 'color_hex']);

        $veterinarians = User::query()
            ->where('user_type', 'staff')
            ->where('is_active', true)
            ->whereHas('clinics', fn ($q) => $q->where('clinics.id', $clinic->id)->where('clinic_user.is_active', true))
            ->whereHas('roles', fn ($r) => $r->whereIn('name', [RoleCatalog::VETERINARIAN, RoleCatalog::CLINIC_ADMIN, RoleCatalog::SUPER_ADMIN]))
            ->orderBy('name')
            ->get(['id', 'name', 'professional_license']);

        $prevDate = match ($viewMode) {
            'week' => $anchorDate->copy()->subWeek()->toDateString(),
            'month' => $anchorDate->copy()->subMonth()->toDateString(),
            default => $anchorDate->copy()->subDay()->toDateString(),
        };

        $nextDate = match ($viewMode) {
            'week' => $anchorDate->copy()->addWeek()->toDateString(),
            'month' => $anchorDate->copy()->addMonth()->toDateString(),
            default => $anchorDate->copy()->addDay()->toDateString(),
        };

        return view('modules.appointments.index', compact(
            'appointments',
            'appointmentsByDate',
            'kpis',
            'viewMode',
            'anchorDate',
            'rangeStart',
            'rangeEnd',
            'periodLabel',
            'prevDate',
            'nextDate',
            'search',
            'statusFilter',
            'typeFilter',
            'vetFilter',
            'priorityFilter',
            'notifiedFilter',
            'dateFrom',
            'dateTo',
            'quickFilter',
            'preselectedPatientId',
            'preselectedPatientLabel',
            'types',
            'veterinarians'
        ));
    }

    public function store(SaveAppointmentRequest $request, SaveAppointmentAction $action): RedirectResponse
    {
        $appointment = $action->execute($request->validated());

        return redirect()->route('app.appointments.index', ['date' => $appointment->scheduled_start->toDateString()])
            ->with('toast', ['type' => 'success', 'message' => 'Cita agendada correctamente.']);
    }

    public function update(SaveAppointmentRequest $request, Appointment $appointment, SaveAppointmentAction $action): RedirectResponse
    {
        $action->execute($request->validated(), $appointment);

        return redirect()->route('app.appointments.index', ['date' => $appointment->scheduled_start->toDateString()])
            ->with('toast', ['type' => 'success', 'message' => 'Cita actualizada correctamente.']);
    }

    public function updateStatus(
        UpdateAppointmentStatusRequest $request,
        Appointment $appointment,
        AuditLogger $auditLogger
    ): RedirectResponse {
        $oldStatus = $appointment->status;
        $newStatus = (string) $request->validated('status');

        $appointment->update([
            'status' => $newStatus,
            'cancellation_reason' => $request->validated('cancellation_reason'),
        ]);

        $auditLogger->log('appointment.status_changed', $appointment, oldValues: ['status' => $oldStatus], newValues: ['status' => $newStatus]);

        return back()->with('toast', ['type' => 'success', 'message' => "Estado actualizado a {$appointment->statusLabel()}."]);
    }

    public function remind(SendReminderRequest $request, Appointment $appointment, SendReminderAction $action): RedirectResponse
    {
        $action->execute(
            appointment: $appointment,
            channel: (string) $request->validated('channel'),
            messageBody: $request->validated('message_body')
        );

        return back()->with('toast', ['type' => 'success', 'message' => 'Recordatorio registrado con enlace de Google Calendar.']);
    }

    public function pinPreferredView(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'view' => ['required', 'in:day,list,week,month'],
        ]);

        $request->user()->forceFill(['preferred_agenda_view' => $validated['view']])->save();

        return back()->with('toast', ['type' => 'success', 'message' => 'Vista preferida de Agenda guardada.']);
    }

    public function attend(Appointment $appointment, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('update', $appointment);

        if (in_array($appointment->status, ['programada', 'confirmada'], true)) {
            $appointment->update(['status' => 'en_consulta']);
            $auditLogger->log('appointment.in_progress', $appointment, newValues: ['status' => 'en_consulta']);
        }

        if ($appointment->clinicalRecord !== null) {
            return redirect()->route('app.clinical.show', $appointment->clinicalRecord);
        }

        return redirect()->route('app.clinical.create', ['appointment_id' => $appointment->id]);
    }
}
