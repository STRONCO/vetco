<?php

namespace App\Modules\AuthRbac\Http\Controllers;

use App\Core\Context\ClinicContext;
use App\Core\Services\AuditLogger;
use App\Http\Controllers\Controller;
use App\Modules\AuthRbac\Http\Requests\UpdateClinicSettingsRequest;
use App\Modules\AuthRbac\Models\ClinicSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(ClinicContext $context): View
    {
        $clinic = $context->clinic();
        $branch = $context->branch();

        $settings = ClinicSetting::query()
            ->where('clinic_id', $clinic->id)
            ->pluck('setting_value', 'setting_key')
            ->all();

        $timezones = [
            'America/Mexico_City' => 'México Centro — Durango, CDMX, GDL, MTY (UTC-6)',
            'America/Cancun' => 'México Sureste — Quintana Roo (UTC-5)',
            'America/Mazatlan' => 'México Pacífico — Sinaloa, BCS, Nayarit (UTC-7)',
            'America/Tijuana' => 'México Noroeste — Baja California (UTC-8 / UTC-7)',
        ];

        $currencies = [
            'MXN' => 'MXN — Peso Mexicano',
            'USD' => 'USD — Dólar',
        ];

        $accentPresets = config('vetco.accent_presets', []);

        return view('modules.settings.index', compact('clinic', 'branch', 'settings', 'timezones', 'currencies', 'accentPresets'));
    }

    public function updatePreferences(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ui_theme' => ['required', Rule::in(['dark', 'light', 'purple'])],
            'ui_accent' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'ui_font_size' => ['nullable', Rule::in(['sm', 'md', 'lg', 'xl'])],
            'preferred_agenda_view' => ['required', Rule::in(['day', 'list', 'week', 'month'])],
            'phone' => ['nullable', 'string', 'max:30'],
            'professional_license' => ['nullable', 'string', 'max:60'],
            'specialty' => ['nullable', 'string', 'max:120'],
        ]);

        if ($validated['ui_theme'] === 'purple') {
            $validated['ui_theme'] = 'dark';
            $validated['ui_accent'] = $validated['ui_accent'] ?? '#a855f7';
        }
        if (! empty($validated['ui_accent'])) {
            $validated['ui_accent'] = strtolower((string) $validated['ui_accent']);
        } else {
            unset($validated['ui_accent']);
        }

        if (empty($validated['ui_font_size'])) {
            unset($validated['ui_font_size']);
        }

        $request->user()->update($validated);

        return redirect()->route('app.settings.index')
            ->with('toast', ['type' => 'success', 'message' => 'Preferencias personales guardadas.']);
    }

    public function updateClinic(
        UpdateClinicSettingsRequest $request,
        ClinicContext $context,
        AuditLogger $auditLogger
    ): RedirectResponse {
        $clinic = $context->clinic();
        $branch = $context->branch();
        $data = $request->validated();

        $clinic->update([
            'name' => trim((string) $data['name']),
            'legal_name' => $data['legal_name'] ?? null,
            'tax_id' => ! empty($data['tax_id']) ? strtoupper(trim((string) $data['tax_id'])) : null,
            'country_code' => preg_replace('/\D+/', '', (string) $data['country_code']) ?: '52',
            'phone' => $data['phone'] ?? null,
            'email' => $data['email'] ?? null,
            'address' => $data['address'] ?? null,
            'timezone' => $data['timezone'],
            'currency' => $data['currency'],
        ]);

        if ($branch !== null) {
            $branch->update([
                'name' => trim((string) $data['branch_name']),
                'address' => $data['branch_address'] ?? null,
                'google_maps_url' => $data['branch_google_maps_url'] ?? null,
            ]);
        }

        $kv = [
            'whatsapp_reminder_template' => ['value' => (string) $data['whatsapp_reminder_template'], 'type' => 'string'],
            'auto_transition_in_progress' => ['value' => ! empty($data['auto_transition_in_progress']) ? '1' : '0', 'type' => 'boolean'],
            'prompt_complete_on_save' => ['value' => ! empty($data['prompt_complete_on_save']) ? '1' : '0', 'type' => 'boolean'],
        ];

        foreach ($kv as $key => $cfg) {
            ClinicSetting::query()->updateOrCreate(
                ['clinic_id' => $clinic->id, 'setting_key' => $key],
                ['setting_value' => $cfg['value'], 'value_type' => $cfg['type']]
            );
        }

        $auditLogger->log('clinic.settings_updated', $clinic, newValues: ['name' => $clinic->name, 'timezone' => $clinic->timezone]);

        return redirect()->route('app.settings.index')
            ->with('toast', ['type' => 'success', 'message' => 'Configuración de clínica y plantillas actualizada.']);
    }
}

