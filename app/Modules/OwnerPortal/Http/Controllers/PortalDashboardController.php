<?php

namespace App\Modules\OwnerPortal\Http\Controllers;

use App\Core\Context\ClinicContext;
use App\Http\Controllers\Controller;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\Appointments\Services\GoogleCalendarLinkService;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Clinical\Models\ClinicalRecord;
use App\Modules\Grooming\Models\GroomingOrder;
use App\Modules\Patients\Models\Owner;
use App\Modules\Patients\Models\Patient;
use App\Modules\Patients\Models\PatientPreventiveLog;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PortalDashboardController extends Controller
{
    public function __invoke(Request $request, ClinicContext $context, GoogleCalendarLinkService $calendarService): View
    {
        $user = $request->user();
        $clinic = $context->clinic();

        $owner = Owner::query()
            ->with(['patients' => fn ($q) => $q->where('is_active', true)->orderBy('name')])
            ->where('user_id', $user->id)
            ->first();

        $patients = $owner?->patients ?? collect();

        $sharedRecords = $owner
            ? ClinicalRecord::query()
                ->with([
                    'patient:id,name,species,breed',
                    'treatments',
                    'notes' => fn ($q) => $q->where('is_shared_with_owner', true)->latest('id'),
                    'attachments' => fn ($q) => $q->where('is_shared_with_owner', true)->latest('id'),
                ])
                ->where('owner_id', $owner->id)
                ->where('is_shared_with_owner', true)
                ->latest('consultation_date')
                ->limit(15)
                ->get()
            : collect();

        $preventiveLogs = $owner && $patients->isNotEmpty()
            ? PatientPreventiveLog::query()
                ->with('patient:id,name,species')
                ->whereIn('patient_id', $patients->pluck('id'))
                ->where('is_shared_with_owner', true)
                ->whereIn('log_type', ['vaccine', 'deworming'])
                ->latest('applied_at')
                ->limit(20)
                ->get()
                ->each(function (PatientPreventiveLog $log): void {
                    $isDueSoon = $log->next_due_at !== null && $log->next_due_at->lte(today()->addDays(30));
                    $log->setAttribute('is_due_soon', $isDueSoon);
                })
            : collect();

        $upcomingAppointments = $owner
            ? Appointment::query()
                ->with(['patient:id,uuid,name,species,breed,avatar_path,card_visual_mode,portal_visual_mode,updated_at', 'veterinarian:id,name', 'branch:id,name,address,google_maps_url'])
                ->where('owner_id', $owner->id)
                ->where('is_shared_with_owner', true)
                ->whereIn('status', ['programada', 'confirmada', 'en_consulta'])
                ->where('scheduled_start', '>=', now()->startOfDay())
                ->orderBy('scheduled_start')
                ->limit(10)
                ->get()
                ->each(function (Appointment $appt) use ($clinic, $calendarService): void {
                    $tz = $clinic->timezone ?: (string) config('vetco.default_timezone');
                    $start = Carbon::parse((string) $appt->getRawOriginal('scheduled_start'), $tz);
                    $end = Carbon::parse((string) $appt->getRawOriginal('scheduled_end'), $tz);

                    $appt->setAttribute('google_calendar_url', $calendarService->buildEventUrl(
                        title: "Cita Veterinaria — {$appt->patient?->name} ({$clinic->name})",
                        start: $start,
                        end: $end,
                        details: "Motivo: {$appt->reason}\nClínica: {$clinic->name}\nTeléfono: {$clinic->phone}",
                        location: (string) ($appt->branch?->address ?: $clinic->address ?: $clinic->name),
                        timezone: $tz
                    ));
                })
            : collect();

        $sharedInvoices = $owner
            ? Invoice::query()
                ->where('owner_id', $owner->id)
                ->where('is_shared_with_owner', true)
                ->where('status', '!=', 'voided')
                ->latest('issued_at')
                ->limit(10)
                ->get()
            : collect();

        $groomingSteps = [
            'scheduled' => 'Agendada',
            'checked_in' => 'Recibida',
            'in_progress' => 'En proceso',
            'ready_for_pickup' => 'Lista',
            'delivered' => 'Entregada',
        ];
        $groomingStepKeys = array_keys($groomingSteps);

        $sharedGroomingOrders = $owner
            ? GroomingOrder::query()
                ->with([
                    'patient:id,name,species,breed',
                    'groomer:id,name',
                    'items:id,grooming_order_id,service_name',
                    'attachments' => fn ($q) => $q->where('is_shared_with_owner', true)->latest('id'),
                ])
                ->where('owner_id', $owner->id)
                ->where('status', '!=', 'cancelled')
                ->where(function ($q): void {
                    $q->where('is_shared_with_owner', true)
                        ->orWhereHas('attachments', fn ($a) => $a->where('is_shared_with_owner', true));
                })
                ->latest('scheduled_at')
                ->limit(10)
                ->get()
                ->each(function (GroomingOrder $order) use ($groomingStepKeys): void {
                    $idx = array_search($order->status, $groomingStepKeys, true);
                    $order->setAttribute('step_index', $idx === false ? 0 : $idx);
                })
            : collect();

        $sharedAttachmentsCount = $sharedRecords->sum(fn (ClinicalRecord $r): int => $r->attachments->count())
            + $sharedGroomingOrders->sum(fn (GroomingOrder $o): int => $o->attachments->count());

        $displayName = trim((string) ($owner?->full_name ?: $user->name));
        $firstName = explode(' ', $displayName)[0] ?: $displayName;
        $ownerInitials = collect(explode(' ', $displayName))
            ->filter()
            ->take(2)
            ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('') ?: 'P';

        $nextAppointment = $upcomingAppointments->first();

        $clinicPhoneDigits = preg_replace('/\D+/', '', (string) ($clinic?->phone ?? ''));
        $countryCode = preg_replace('/\D+/', '', (string) ($clinic?->country_code ?? '52')) ?: '52';
        $clinicWhatsappUrl = $clinicPhoneDigits !== ''
            ? 'https://wa.me/'.(str_starts_with($clinicPhoneDigits, $countryCode) ? $clinicPhoneDigits : $countryCode.$clinicPhoneDigits)
                .'?text='.rawurlencode("Hola {$clinic?->name}, soy {$displayName} y escribo desde mi Portal VETCO.")
            : null;

        $portalNavCounts = [
            'appointments' => $upcomingAppointments->count(),
            'health' => $sharedRecords->count() + $preventiveLogs->count(),
            'grooming' => $sharedGroomingOrders->count(),
            'invoices' => $sharedInvoices->count(),
        ];

        return view('modules.portal.dashboard', compact(
            'owner',
            'firstName',
            'ownerInitials',
            'patients',
            'nextAppointment',
            'clinicWhatsappUrl',
            'portalNavCounts',
            'sharedRecords',
            'preventiveLogs',
            'upcomingAppointments',
            'sharedInvoices',
            'sharedGroomingOrders',
            'groomingSteps',
            'sharedAttachmentsCount'
        ));
    }

    public function updatePetVisualMode(Request $request, Patient $patient): RedirectResponse
    {
        $user = $request->user();
        $owner = Owner::query()->where('user_id', $user->id)->first();
        abort_unless($owner !== null && (int) $patient->owner_id === (int) $owner->id, 403);

        $validated = $request->validate([
            'card_visual_mode' => ['required', Rule::in(['system', 'photo'])],
        ]);

        $nextMode = (string) $validated['card_visual_mode'];
        if ($nextMode === 'photo' && ! $patient->avatar_path) {
            return back()->with('toast', [
                'type' => 'error',
                'message' => "{$patient->name} aún no tiene una foto cargada por la clínica.",
            ]);
        }

        $patient->update(['portal_visual_mode' => $nextMode]);

        $label = $nextMode === 'photo' ? 'la foto de tu mascota' : 'la ilustración del sistema';

        return back()->with('toast', [
            'type' => 'success',
            'message' => "Tarjeta de {$patient->name} actualizada para mostrar {$label}.",
        ]);
    }
}
