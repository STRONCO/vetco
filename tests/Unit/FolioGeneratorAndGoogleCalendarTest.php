<?php

namespace Tests\Unit;

use App\Core\Support\FolioGenerator;
use App\Modules\Appointments\Services\GoogleCalendarLinkService;
use App\Modules\AuthRbac\Models\Clinic;
use Carbon\Carbon;
use Database\Seeders\InitialClinicSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FolioGeneratorAndGoogleCalendarTest extends TestCase
{
    use RefreshDatabase;

    public function test_folio_generator_increments_sequentially_per_clinic(): void
    {
        $this->seed(InitialClinicSeeder::class);
        $clinic = Clinic::query()->firstOrFail();
        $generator = app(FolioGenerator::class);

        $first = $generator->next($clinic->id, 'clinical_record', 'HC', null, 4, 2026);
        $second = $generator->next($clinic->id, 'clinical_record', 'HC', null, 4, 2026);

        $this->assertSame('HC-2026-0001', $first);
        $this->assertSame('HC-2026-0002', $second);

        $date = Carbon::parse('2026-11-24');
        $dailyFirst = $generator->nextDaily($clinic->id, 'clinical_record', 'HC', $date, null, 3);
        $dailySecond = $generator->nextDaily($clinic->id, 'clinical_record', 'HC', $date, null, 3);

        $this->assertSame('HC-2026-11-24-001', $dailyFirst);
        $this->assertSame('HC-2026-11-24-002', $dailySecond);
    }

    public function test_google_calendar_link_service_builds_valid_template_url(): void
    {
        $service = new GoogleCalendarLinkService();
        $start = Carbon::parse('2026-11-25 10:30:00', 'America/Mexico_City');
        $end = $start->copy()->addMinutes(30);

        $url = $service->buildEventUrl(
            title: 'Cita Veterinaria: Max',
            start: $start,
            end: $end,
            details: 'Control post-tratamiento',
            location: 'Av. 20 de Noviembre #410, Durango',
            timezone: 'America/Mexico_City'
        );

        $this->assertStringStartsWith('https://calendar.google.com/calendar/render?', $url);
        $this->assertStringContainsString('action=TEMPLATE', $url);
        $this->assertStringContainsString('ctz=America%2FMexico_City', $url);
        $this->assertStringContainsString('dates=20261125T163000Z%2F20261125T170000Z', $url);
    }
}
