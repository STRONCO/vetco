<?php

namespace App\Modules\Patients\Support;

use App\Core\Context\ClinicContext;
use App\Modules\Patients\Models\SpeciesVisual;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Throwable;

class SpeciesVisualCatalog
{
    /**
     * Caché en memoria por clínica durante la petición actual para evitar queries repetidas por tarjeta.
     *
     * @var array<int, Collection<int, SpeciesVisual>>
     */
    private static array $customCache = [];

    public static function clearCache(?int $clinicId = null): void
    {
        if ($clinicId === null) {
            self::$customCache = [];

            return;
        }

        unset(self::$customCache[$clinicId]);
    }

    /**
     * Lista sugerida de especies para la clínica (base + personalizadas activas).
     *
     * @return list<string>
     */
    public static function suggestedSpecies(): array
    {
        $base = [
            'Canino',
            'Felino',
            'Conejo',
            'Hurón',
            'Erizo',
            'Armadillo',
            'Tlacuache',
            'Hámster',
            'Cobayo',
            'Chinchilla',
            'Roedor',
            'Ave',
            'Perico',
            'Guacamaya',
            'Ninfa',
            'Loro',
            'Tucán',
            'Reptil',
            'Camaleón',
            'Gecko',
            'Iguana',
            'Dragón Barbudo',
            'Serpiente',
            'Tortuga',
        ];

        $custom = self::customVisuals()
            ->pluck('species_name')
            ->filter(static fn ($v): bool => is_string($v) && trim($v) !== '')
            ->map(static fn (string $v): string => trim($v))
            ->all();

        return array_values(array_unique(array_merge($base, $custom)));
    }

    /**
     * Razas sugeridas más frecuentes (base + personalizadas activas) para autocompletado rápido.
     *
     * @return list<string>
     */
    public static function suggestedBreeds(): array
    {
        $base = [
            // Perros medianos y grandes
            'Mestizo / Criollo', 'Golden Retriever', 'Labrador Retriever', 'Pastor Alemán', 'Pastor Belga Malinois',
            'Husky Siberiano', 'Border Collie', 'Boxer', 'Rottweiler', 'Doberman', 'Pitbull', 'American Bully',
            'Gran Danés', 'San Bernardo', 'Akita Inu', 'Samoyedo', 'Weimaraner', 'Dálmata',
            'Basset Hound', 'Beagle', 'Cocker Spaniel', 'Shar Pei', 'Chow Chow', 'Bull Terrier', 'Schnauzer Estándar',
            'Xoloitzcuintle', 'Galgo', 'Pointer', 'Setter Irlandés',
            // Perros pequeños / toy
            'Chihuahua', 'Pomerania', 'Pug', 'Bulldog Francés', 'Bulldog Inglés', 'Shih Tzu', 'Yorkshire Terrier',
            'Maltés', 'Bichón Frisé', 'Poodle Toy / Caniche', 'Salchicha (Dachshund)', 'Schnauzer Miniatura',
            'Jack Russell Terrier', 'Fox Terrier', 'Boston Terrier', 'Corgi', 'Shiba Inu', 'Cavalier King Charles',
            'Pequinés', 'Lhasa Apso', 'West Highland Terrier', 'Pinscher Miniatura',
            // Gatos
            'Doméstico Pelo Corto', 'Doméstico Pelo Largo', 'Siamés', 'Persa', 'Maine Coon', 'Bengalí',
            'Sphynx (Esfinge)', 'Ragdoll', 'British Shorthair', 'Scottish Fold', 'Azul Ruso', 'Angora Turco',
            'Abisinio', 'Bombay', 'Himalayo', 'Exótico de Pelo Corto', 'Bosque de Noruega', 'Savannah', 'Munchkin',
            // Conejos y pequeños mamíferos
            'Conejo Cabeza de León', 'Conejo Holland Lop', 'Conejo Mini Rex', 'Conejo Enano Holandés', 'Conejo Belier',
            'Hurón Sable', 'Hurón Albino', 'Erizo Pigmeo Africano', 'Hámster Sirio', 'Hámster Ruso', 'Cobayo Peruano',
            'Chinchilla Estándar', 'Armadillo de Nueve Bandas', 'Tlacuache Común',
            // Reptiles y aves
            'Camaleón de Velo', 'Camaleón Pantera', 'Gecko Leopardo', 'Gecko Crestado', 'Iguana Verde',
            'Dragón Barbudo (Pogona)', 'Pitón Bola', 'Boa Constrictor', 'Serpiente del Maíz',
            'Tortuga Sulcata', 'Tortuga de Orejas Rojas', 'Tortuga Rusa',
            'Perico Australiano', 'Agapornis', 'Ninfa (Cockatiel)', 'Guacamaya Roja', 'Guacamaya Azul y Oro',
            'Loro Amazona', 'Loro Gris Africano', 'Cacatúa', 'Tucán',
        ];

        $custom = self::customVisuals()
            ->pluck('breed_name')
            ->filter(static fn ($v): bool => is_string($v) && trim($v) !== '')
            ->map(static fn (string $v): string => trim($v))
            ->all();

        return array_values(array_unique(array_merge($custom, $base)));
    }

    /**
     * Resuelve el archivo de ilustración (o clave SVG de respaldo) y color de acento a partir de especie + raza.
     * Prioriza primero las variantes personalizadas registradas por la clínica.
     *
     * @return array{key: string, accent: string, image_url: string|null}
     */
    public static function resolve(?string $species, ?string $breed = null): array
    {
        $haystack = Str::ascii(mb_strtolower(trim(($species ?? '').' '.($breed ?? ''))));

        if ($haystack !== '') {
            foreach (self::customVisuals()->whereNull('built_in_key') as $visual) {
                $url = $visual->imageUrl();
                if ($url === null) {
                    continue;
                }

                foreach ($visual->normalizedTerms() as $term) {
                    if (str_contains($haystack, $term)) {
                        return [
                            'key' => 'custom_'.$visual->id,
                            'accent' => $visual->accent_color ?: '#3b82f6',
                            'image_url' => $url,
                        ];
                    }
                }
            }
        }

        $overrides = self::builtInOverrides();

        foreach (self::builtInRules() as $rule) {
            /** @var SpeciesVisual|null $override */
            $override = $overrides->get($rule['key']);
            $terms = ($override !== null && $override->normalizedTerms() !== [])
                ? $override->normalizedTerms()
                : $rule['terms'];
            $accent = ($override !== null && $override->accent_color)
                ? $override->accent_color
                : $rule['accent'];

            foreach ($terms as $term) {
                if (str_contains($haystack, $term)) {
                    $overrideUrl = $override?->imageUrl();
                    if ($overrideUrl !== null) {
                        return [
                            'key' => $rule['key'],
                            'accent' => $accent,
                            'image_url' => $overrideUrl,
                        ];
                    }

                    return self::buildMeta($rule['key'], $accent);
                }
            }
        }

        return self::buildMeta('default', '#6366f1');
    }

    /**
     * Devuelve el catálogo base del sistema con el estado de disponibilidad de cada grabado
     * (aplicando cualquier edición guardada por la clínica).
     *
     * @return list<array{key: string, label: string, accent: string, terms: list<string>, terms_raw: string, image_url: string|null, has_image: bool, is_customized: bool}>
     */
    public static function builtInCatalog(): array
    {
        $items = [];
        $overrides = self::builtInOverrides();

        foreach (self::builtInRules() as $rule) {
            /** @var SpeciesVisual|null $override */
            $override = $overrides->get($rule['key']);
            $accent = ($override !== null && $override->accent_color) ? $override->accent_color : $rule['accent'];
            $terms = ($override !== null && $override->normalizedTerms() !== []) ? $override->normalizedTerms() : $rule['terms'];
            $overrideUrl = $override?->imageUrl();
            $baseMeta = self::buildMeta($rule['key'], $accent);
            $imageUrl = $overrideUrl ?? $baseMeta['image_url'];

            $items[] = [
                'key' => $rule['key'],
                'label' => $override !== null ? $override->label : $rule['label'],
                'accent' => $accent,
                'terms' => $terms,
                'terms_raw' => $override !== null ? $override->match_terms : implode(', ', $rule['terms']),
                'image_url' => $imageUrl,
                'has_image' => $imageUrl !== null,
                'is_customized' => $override !== null,
            ];
        }

        return $items;
    }

    /**
     * Busca la definición base de un grabado por su clave.
     *
     * @return array{key: string, label: string, accent: string, terms: list<string>}|null
     */
    public static function findBuiltInRule(string $key): ?array
    {
        foreach (self::builtInRules() as $rule) {
            if ($rule['key'] === $key) {
                return $rule;
            }
        }

        return null;
    }

    /**
     * @return Collection<string, SpeciesVisual>
     */
    private static function builtInOverrides(): Collection
    {
        return self::customVisuals()
            ->filter(static fn (SpeciesVisual $v): bool => is_string($v->built_in_key) && $v->built_in_key !== '')
            ->keyBy('built_in_key');
    }

    /**
     * @return Collection<int, SpeciesVisual>
     */
    private static function customVisuals(): Collection
    {
        $clinicId = self::resolveClinicId();
        if ($clinicId === null) {
            return collect();
        }

        if (isset(self::$customCache[$clinicId])) {
            return self::$customCache[$clinicId];
        }

        try {
            $records = SpeciesVisual::withoutGlobalScopes()
                ->where('clinic_id', $clinicId)
                ->where('is_active', true)
                ->orderByDesc('priority')
                ->orderByDesc('id')
                ->get();
        } catch (Throwable) {
            $records = collect();
        }

        self::$customCache[$clinicId] = $records;

        return $records;
    }

    private static function resolveClinicId(): ?int
    {
        try {
            if (app()->bound(ClinicContext::class)) {
                $id = app(ClinicContext::class)->clinicId();
                if ($id !== null) {
                    return (int) $id;
                }
            }
        } catch (Throwable) {
            // Ignorar si no hay contexto HTTP
        }

        $user = Auth::user();
        if ($user !== null && isset($user->clinic_id) && $user->clinic_id !== null) {
            return (int) $user->clinic_id;
        }

        return null;
    }

    /**
     * @return list<array{key: string, label: string, accent: string, terms: list<string>}>
     */
    private static function builtInRules(): array
    {
        return [
            // Reptiles
            ['key' => 'camaleon', 'label' => 'Camaleón', 'accent' => '#22c55e', 'terms' => ['camaleon', 'chameleon']],
            ['key' => 'serpiente', 'label' => 'Serpiente / Pitón / Boa', 'accent' => '#14b8a6', 'terms' => ['serpiente', 'piton', 'boa', 'vibora', 'culebra', 'snake']],
            ['key' => 'tortuga', 'label' => 'Tortuga / Galápago', 'accent' => '#059669', 'terms' => ['tortuga', 'galapago', 'sulcata', 'turtle', 'tortoise']],
            ['key' => 'gecko', 'label' => 'Gecko / Iguana / Reptil', 'accent' => '#84cc16', 'terms' => ['gecko', 'iguana', 'dragon barbudo', 'pogona', 'lagarto', 'lagartija', 'varano', 'tegu', 'reptil', 'lizard']],

            // Aves
            ['key' => 'tucan', 'label' => 'Tucán', 'accent' => '#f97316', 'terms' => ['tucan', 'toucan']],
            ['key' => 'ave', 'label' => 'Ave / Perico / Guacamaya', 'accent' => '#f59e0b', 'terms' => ['guacamaya', 'perico', 'periquito', 'loro', 'cacatua', 'ninfa', 'agapornis', 'cotorro', 'canario', 'buho', 'lechuza', 'ave', 'pajaro', 'bird', 'parrot']],

            // Exóticos mamíferos
            ['key' => 'armadillo', 'label' => 'Armadillo', 'accent' => '#d97706', 'terms' => ['armadillo', 'quirquincho']],
            ['key' => 'erizo', 'label' => 'Erizo', 'accent' => '#f43f5e', 'terms' => ['erizo', 'hedgehog']],
            ['key' => 'huron', 'label' => 'Hurón / Tlacuache', 'accent' => '#06b6d4', 'terms' => ['huron', 'ferret', 'comadreja', 'tlacuache', 'zarigueya', 'mapache', 'cacomixtle', 'coati']],
            ['key' => 'conejo', 'label' => 'Conejo', 'accent' => '#10b981', 'terms' => ['conejo', 'liebre', 'belier', 'holland lop', 'cabeza de leon', 'rabbit', 'bunny']],
            ['key' => 'hamster', 'label' => 'Hámster / Cobayo / Roedor', 'accent' => '#eab308', 'terms' => ['hamster', 'cuyo', 'cobayo', 'cobaya', 'chinchilla', 'jerbo', 'raton', 'rata', 'roedor', 'degu', 'petauro']],

            // Gatos (incluye razas felinas)
            ['key' => 'felino', 'label' => 'Felino (Gatos)', 'accent' => '#a855f7', 'terms' => [
                'felino', 'gato', 'gata', 'cat', 'siames', 'persa', 'maine coon', 'bengali', 'sphynx', 'esfinge',
                'ragdoll', 'british', 'scottish', 'azul ruso', 'angora', 'abisinio', 'bombay', 'himalayo', 'savannah', 'munchkin',
            ]],

            // Perros pequeños / toy
            ['key' => 'canino_pequeno', 'label' => 'Canino Pequeño / Toy', 'accent' => '#60a5fa', 'terms' => [
                'chihuahua', 'pomerania', 'pug', 'bulldog frances', 'french', 'shih tzu', 'yorkshire', 'yorkie',
                'maltes', 'bichon', 'poodle toy', 'caniche', 'salchicha', 'dachshund', 'schnauzer miniatura',
                'jack russell', 'boston terrier', 'corgi', 'shiba', 'cavalier', 'pequines', 'lhasa', 'westie', 'pinscher',
            ]],

            // Perros medianos y grandes (y genérico canino)
            ['key' => 'canino', 'label' => 'Canino Mediano / Grande', 'accent' => '#3b82f6', 'terms' => [
                'canino', 'perro', 'perra', 'dog', 'cachorro', 'golden', 'labrador', 'pastor', 'husky', 'border collie',
                'boxer', 'rottweiler', 'doberman', 'pitbull', 'bully', 'gran danes', 'san bernardo', 'akita', 'samoyedo',
                'weimaraner', 'dalmata', 'basset', 'beagle', 'cocker', 'shar pei', 'chow', 'bull terrier', 'schnauzer',
                'xoloitzcuintle', 'galgo', 'bulldog', 'mestizo', 'criollo',
            ]],
        ];
    }

    /**
     * @return array{key: string, accent: string, image_url: string|null}
     */
    private static function buildMeta(string $key, string $accent): array
    {
        $relative = "images/species/{$key}.webp";
        $hasImage = is_file(public_path($relative));

        return [
            'key' => $key,
            'accent' => $accent,
            'image_url' => $hasImage ? asset($relative) : null,
        ];
    }
}
