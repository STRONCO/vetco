<?php

namespace App\Modules\Appointments\Services;

use Carbon\CarbonInterface;

class GoogleCalendarLinkService
{
    public function buildEventUrl(
        string $title,
        CarbonInterface $start,
        CarbonInterface $end,
        string $details,
        string $location,
        string $timezone = 'America/Mexico_City'
    ): string {
        $startUtc = $start->copy()->utc()->format('Ymd\THis\Z');
        $endUtc = $end->copy()->utc()->format('Ymd\THis\Z');

        return 'https://calendar.google.com/calendar/render?'.http_build_query([
            'action' => 'TEMPLATE',
            'text' => $title,
            'dates' => "{$startUtc}/{$endUtc}",
            'details' => $details,
            'location' => $location,
            'ctz' => $timezone,
        ]);
    }
}
