<?php

namespace App\Modules\Appointments\Services;

use App\Modules\Appointments\Models\Appointment;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

class OverlapDetectorService
{
    /**
     * Encuentra citas activas empalmadas para el mismo veterinario en el rango solicitado.
     *
     * @return Collection<int, Appointment>
     */
    public function findOverlaps(
        int $clinicId,
        ?int $veterinarianId,
        CarbonInterface $start,
        CarbonInterface $end,
        ?int $ignoreAppointmentId = null
    ): Collection {
        if ($veterinarianId === null) {
            return new Collection();
        }

        return Appointment::query()
            ->withoutClinicScope()
            ->with(['patient:id,name', 'owner:id,full_name'])
            ->where('clinic_id', $clinicId)
            ->where('veterinarian_id', $veterinarianId)
            ->whereIn('status', ['programada', 'confirmada', 'en_consulta'])
            ->where('scheduled_start', '<', $end)
            ->where('scheduled_end', '>', $start)
            ->when($ignoreAppointmentId !== null, fn ($q) => $q->whereKeyNot($ignoreAppointmentId))
            ->orderBy('scheduled_start')
            ->get();
    }
}
