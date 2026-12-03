<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Patients\Models\SpeciesVisual;
use App\Modules\Patients\Support\SpeciesVisualCatalog;
use Database\Seeders\InitialClinicSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class SpeciesVisualsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(InitialClinicSeeder::class);
        SpeciesVisualCatalog::clearCache();
    }

    public function test_veterinarian_can_upload_optimize_resolve_update_and_delete_custom_species_engraving(): void
    {
        $vet = User::query()->where('email', 'laura.gomez@vetco.mx')->firstOrFail();

        $this->actingAs($vet)
            ->get(route('app.settings.species-visuals.index'))
            ->assertOk()
            ->assertSee('Grabados de Especies y Razas')
            ->assertSee('Generador de Prompt');

        $png = UploadedFile::fake()->image('golden-retriever.png', 640, 480);

        $this->actingAs($vet)
            ->post(route('app.settings.species-visuals.store'), [
                'label' => 'Golden Retriever',
                'species_name' => 'Canino',
                'breed_name' => 'Golden Retriever Test',
                'match_terms' => 'golden, golden retriever',
                'accent_color' => '#f59e0b',
                'priority' => 200,
                'image' => $png,
            ])
            ->assertRedirect(route('app.settings.species-visuals.index'));

        $visual = SpeciesVisual::query()->where('label', 'Golden Retriever')->firstOrFail();
        $this->assertStringStartsWith('images/species/custom/clinic-', $visual->image_path);
        $this->assertStringEndsWith('.webp', $visual->image_path);
        $this->assertFileExists(public_path($visual->image_path));

        // Verifica que el catálogo priorice el grabado personalizado para Golden Retriever
        $resolvedCustom = SpeciesVisualCatalog::resolve('Canino', 'Golden Retriever');
        $this->assertSame('custom_'.$visual->id, $resolvedCustom['key']);
        $this->assertSame('#f59e0b', $resolvedCustom['accent']);
        $this->assertNotNull($resolvedCustom['image_url']);

        // Verifica que otras razas sigan cayendo en el catálogo base
        $resolvedGeneric = SpeciesVisualCatalog::resolve('Canino', 'Mestizo');
        $this->assertSame('canino', $resolvedGeneric['key']);

        // Verifica que la nueva raza se incluya en el autocompletado
        $this->assertContains('Golden Retriever Test', SpeciesVisualCatalog::suggestedBreeds());

        // Reemplazo de imagen y eliminación física del archivo anterior
        $oldPath = public_path($visual->image_path);
        $newJpg = UploadedFile::fake()->image('golden-v2.jpg', 500, 500);

        $this->actingAs($vet)
            ->put(route('app.settings.species-visuals.update', $visual), [
                'label' => 'Golden Retriever Adulto',
                'species_name' => 'Canino',
                'breed_name' => 'Golden Retriever Test',
                'match_terms' => 'golden, golden retriever',
                'accent_color' => '#3b82f6',
                'priority' => 250,
                'is_active' => 1,
                'image' => $newJpg,
            ])
            ->assertRedirect(route('app.settings.species-visuals.index'));

        $visual->refresh();
        $this->assertFileDoesNotExist($oldPath);
        $this->assertFileExists(public_path($visual->image_path));

        // Eliminación completa (BD + archivo físico)
        $currentPath = public_path($visual->image_path);

        $this->actingAs($vet)
            ->delete(route('app.settings.species-visuals.destroy', $visual))
            ->assertRedirect(route('app.settings.species-visuals.index'));

        $this->assertDatabaseMissing('species_visuals', ['id' => $visual->id]);
        $this->assertFileDoesNotExist($currentPath);
    }

    public function test_veterinarian_can_edit_built_in_engraving_image_and_terms(): void
    {
        $vet = User::query()->where('email', 'laura.gomez@vetco.mx')->firstOrFail();
        $png = UploadedFile::fake()->image('tortuga-nueva.png', 512, 512);

        $this->actingAs($vet)
            ->put(route('app.settings.species-visuals.builtin.update', 'tortuga'), [
                'label' => 'Tortuga Terrestre y Acuática',
                'match_terms' => 'tortuga, sulcata, galapago, morrocoy',
                'accent_color' => '#10b981',
                'image' => $png,
            ])
            ->assertRedirect(route('app.settings.species-visuals.index'));

        $override = SpeciesVisual::query()->where('built_in_key', 'tortuga')->firstOrFail();
        $this->assertFileExists(public_path($override->image_path));

        $resolved = SpeciesVisualCatalog::resolve('Reptil', 'Morrocoy');
        $this->assertSame('tortuga', $resolved['key']);
        $this->assertSame('#10b981', $resolved['accent']);
        $this->assertStringContainsString($override->image_path, (string) $resolved['image_url']);

        // Limpieza física del archivo de prueba
        @unlink(public_path($override->image_path));
    }

    public function test_owner_cannot_access_species_visuals_manager(): void
    {
        $ownerUser = User::query()->where('user_type', 'owner')->firstOrFail();

        $this->actingAs($ownerUser)
            ->get(route('app.settings.species-visuals.index'))
            ->assertRedirect(route('portal.dashboard'));
    }
}
