<?php

namespace App\Modules\Patients\Http\Controllers;

use App\Core\Context\ClinicContext;
use App\Core\Services\MediaOptimizerService;
use App\Http\Controllers\Controller;
use App\Modules\Patients\Models\SpeciesVisual;
use App\Modules\Patients\Support\SpeciesVisualCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SpeciesVisualController extends Controller
{
    private const PROMPT_TEMPLATE = 'Fine-line vintage zoological engraving illustration of a [ANIMAL], crisp white ink etching and delicate cross-hatching lines on a pure solid flat black #000000 background, scientific naturalist plate style, full body or elegant portrait centered with generous black margin around the edges, high contrast, no text, no border, no frame, no gray background';

    /** @var array<string, string> */
    private const ACCENT_PRESETS = [
        '#3b82f6' => 'Azul Canino',
        '#60a5fa' => 'Azul Toy',
        '#a855f7' => 'Morado Felino',
        '#10b981' => 'Esmeralda',
        '#22c55e' => 'Verde Reptil',
        '#06b6d4' => 'Cian Exótico',
        '#f59e0b' => 'Ámbar Ave',
        '#f97316' => 'Naranja',
        '#f43f5e' => 'Rosa Coral',
        '#eab308' => 'Dorado',
    ];

    public function index(Request $request): View
    {
        $this->authorizeAccess($request);

        $customVisuals = SpeciesVisual::query()
            ->whereNull('built_in_key')
            ->with('creator:id,name')
            ->orderByDesc('priority')
            ->orderByDesc('id')
            ->get();

        $builtInCatalog = SpeciesVisualCatalog::builtInCatalog();
        $missingBuiltInCount = count(array_filter(
            $builtInCatalog,
            static fn (array $item): bool => ! $item['has_image']
        ));

        return view('modules.patients.species-visuals', [
            'customVisuals' => $customVisuals,
            'builtInCatalog' => $builtInCatalog,
            'missingBuiltInCount' => $missingBuiltInCount,
            'suggestedSpecies' => SpeciesVisualCatalog::suggestedSpecies(),
            'accentPresets' => self::ACCENT_PRESETS,
            'promptTemplate' => self::PROMPT_TEMPLATE,
        ]);
    }

    public function store(Request $request, ClinicContext $context, MediaOptimizerService $optimizer): RedirectResponse
    {
        $this->authorizeAccess($request);

        $validated = $request->validate([
            'label' => ['required', 'string', 'max:120'],
            'species_name' => ['nullable', 'string', 'max:80'],
            'breed_name' => ['nullable', 'string', 'max:120'],
            'match_terms' => ['required', 'string', 'max:1000'],
            'accent_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'priority' => ['nullable', 'integer', 'min:1', 'max:999'],
            'image' => ['required', 'file', 'image', 'mimes:jpeg,jpg,png,webp', 'max:15360'],
        ], [
            'image.required' => 'Selecciona la imagen del grabado (PNG, JPG o WebP).',
            'image.image' => 'El archivo debe ser una imagen válida (PNG, JPG o WebP).',
            'image.max' => 'La imagen no debe superar los 15 MB.',
            'match_terms.required' => 'Indica al menos una palabra clave para asociar el grabado (ej. golden, golden retriever).',
        ]);

        $clinicId = (int) ($context->clinicId() ?? $request->user()->default_clinic_id);
        $imagePath = $optimizer->storeSpeciesEngraving($request->file('image'), $clinicId, $validated['label']);

        SpeciesVisual::query()->create([
            'clinic_id' => $clinicId,
            'label' => trim($validated['label']),
            'species_name' => $this->nullableTrim($validated['species_name'] ?? null),
            'breed_name' => $this->nullableTrim($validated['breed_name'] ?? null),
            'match_terms' => trim($validated['match_terms']),
            'accent_color' => strtolower((string) ($validated['accent_color'] ?? '#3b82f6')),
            'image_path' => $imagePath,
            'priority' => (int) ($validated['priority'] ?? 100),
            'is_active' => true,
        ]);

        SpeciesVisualCatalog::clearCache($clinicId);

        return redirect()
            ->route('app.settings.species-visuals.index')
            ->with('status', 'Grabado "'.trim($validated['label']).'" optimizado a WebP y activado en las tarjetas.');
    }

    public function update(Request $request, SpeciesVisual $visual, MediaOptimizerService $optimizer): RedirectResponse
    {
        $this->authorizeAccess($request);

        $validated = $request->validate([
            'label' => ['required', 'string', 'max:120'],
            'species_name' => ['nullable', 'string', 'max:80'],
            'breed_name' => ['nullable', 'string', 'max:120'],
            'match_terms' => ['required', 'string', 'max:1000'],
            'accent_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'priority' => ['nullable', 'integer', 'min:1', 'max:999'],
            'is_active' => ['nullable', 'boolean'],
            'image' => ['nullable', 'file', 'image', 'mimes:jpeg,jpg,png,webp', 'max:15360'],
        ]);

        $imagePath = $visual->image_path;

        if ($request->hasFile('image')) {
            $newPath = $optimizer->storeSpeciesEngraving($request->file('image'), (int) $visual->clinic_id, $validated['label']);
            $optimizer->deletePublicSpeciesEngraving($visual->image_path);
            $imagePath = $newPath;
        }

        $visual->update([
            'label' => trim($validated['label']),
            'species_name' => $this->nullableTrim($validated['species_name'] ?? null),
            'breed_name' => $this->nullableTrim($validated['breed_name'] ?? null),
            'match_terms' => trim($validated['match_terms']),
            'accent_color' => strtolower((string) ($validated['accent_color'] ?? $visual->accent_color)),
            'priority' => (int) ($validated['priority'] ?? $visual->priority),
            'is_active' => $request->boolean('is_active', true),
            'image_path' => $imagePath,
        ]);

        SpeciesVisualCatalog::clearCache((int) $visual->clinic_id);

        return redirect()
            ->route('app.settings.species-visuals.index')
            ->with('status', 'Grabado "'.$visual->label.'" actualizado correctamente.');
    }

    public function updateBuiltIn(Request $request, string $key, ClinicContext $context, MediaOptimizerService $optimizer): RedirectResponse
    {
        $this->authorizeAccess($request);

        $rule = SpeciesVisualCatalog::findBuiltInRule($key);
        if ($rule === null) {
            abort(404, 'Grabado base no encontrado.');
        }

        $validated = $request->validate([
            'label' => ['required', 'string', 'max:120'],
            'match_terms' => ['required', 'string', 'max:1000'],
            'accent_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'image' => ['nullable', 'file', 'image', 'mimes:jpeg,jpg,png,webp', 'max:15360'],
        ]);

        $clinicId = (int) ($context->clinicId() ?? $request->user()->default_clinic_id);

        /** @var SpeciesVisual|null $existing */
        $existing = SpeciesVisual::query()
            ->where('clinic_id', $clinicId)
            ->where('built_in_key', $key)
            ->first();

        $imagePath = $existing?->image_path ?? '';

        if ($request->hasFile('image')) {
            $newPath = $optimizer->storeSpeciesEngraving($request->file('image'), $clinicId, 'base-'.$key);
            if ($existing !== null) {
                $optimizer->deletePublicSpeciesEngraving($existing->image_path);
            }
            $imagePath = $newPath;
        }

        SpeciesVisual::query()->updateOrCreate(
            [
                'clinic_id' => $clinicId,
                'built_in_key' => $key,
            ],
            [
                'label' => trim($validated['label']),
                'match_terms' => trim($validated['match_terms']),
                'accent_color' => strtolower((string) ($validated['accent_color'] ?? $rule['accent'])),
                'image_path' => $imagePath,
                'priority' => 50,
                'is_active' => true,
            ]
        );

        SpeciesVisualCatalog::clearCache($clinicId);

        return redirect()
            ->route('app.settings.species-visuals.index')
            ->with('status', 'Grabado base "'.trim($validated['label']).'" actualizado correctamente.');
    }

    public function destroy(Request $request, SpeciesVisual $visual, MediaOptimizerService $optimizer): RedirectResponse
    {
        $this->authorizeAccess($request);

        $label = $visual->label;
        $clinicId = (int) $visual->clinic_id;

        $optimizer->deletePublicSpeciesEngraving($visual->image_path);
        $visual->delete();

        SpeciesVisualCatalog::clearCache($clinicId);

        return redirect()
            ->route('app.settings.species-visuals.index')
            ->with('status', 'Grabado "'.$label.'" eliminado del sistema y del disco.');
    }

    private function authorizeAccess(Request $request): void
    {
        $user = $request->user();
        if (! $user || (! $user->can('patients.patients.manage') && ! $user->can('core.clinic.manage'))) {
            abort(403, 'No tienes permisos para administrar el catálogo visual de especies.');
        }
    }

    private function nullableTrim(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $clean = trim($value);

        return $clean !== '' ? $clean : null;
    }
}
