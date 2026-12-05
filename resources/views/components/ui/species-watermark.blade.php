@props([
    'species' => null,
    'breed' => null,
    'size' => 'md',
    'avatarUrl' => null,
    'visualMode' => 'system',
])

@php
    $meta = \App\Modules\Patients\Support\SpeciesVisualCatalog::resolve($species, $breed);
    $key = $meta['key'];
    $accent = $meta['accent'];
    $imageUrl = $meta['image_url'];
    $showPhoto = $visualMode === 'photo' && ! empty($avatarUrl);
    $sizeClass = match ($size) {
        'lg' => 'w-48 h-48 sm:w-56 sm:h-56 -right-4 -bottom-6',
        'sm' => 'w-32 h-32 -right-3 -bottom-4',
        default => 'w-40 h-40 -right-3 -bottom-5',
    };
@endphp

<!-- Halo radial sutil del color de especie -->
<div
    class="pointer-events-none select-none absolute -right-10 -bottom-10 h-48 w-48 rounded-full blur-2xl"
    style="background: {{ $accent }}; opacity: 0.12;"
    aria-hidden="true"
></div>

@if($showPhoto)
    <!-- Fotografía real de la mascota integrada a la derecha manteniendo su proporción natural -->
    <div
        class="pointer-events-none select-none absolute top-0 right-0 h-full overflow-hidden"
        style="-webkit-mask-image: linear-gradient(to left, rgba(0,0,0,0.88) 40%, rgba(0,0,0,0) 100%); mask-image: linear-gradient(to left, rgba(0,0,0,0.88) 40%, rgba(0,0,0,0) 100%);"
        aria-hidden="true"
    >
        <img
            src="{{ $avatarUrl }}"
            alt=""
            loading="lazy"
            decoding="async"
            class="h-full w-auto max-w-none object-cover"
        >
    </div>
@elseif($imageUrl)
    <!-- Grabado fino zoológico WebP (adaptado a Modo Oscuro, Claro y Morado) -->
    <div class="pointer-events-none select-none absolute {{ $sizeClass }}" aria-hidden="true">
        <img
            src="{{ $imageUrl }}"
            alt=""
            loading="lazy"
            decoding="async"
            class="vetco-species-engraving w-full h-full object-contain"
        >
    </div>
@else
<!-- Silueta vectorial de respaldo mientras no exista grabado WebP específico -->
<div
    class="pointer-events-none select-none absolute {{ $sizeClass }}"
    style="color: {{ $accent }}; opacity: 0.18;"
    aria-hidden="true"
>
    @switch($key)
        @case('canino')
            <svg viewBox="0 0 220 200" fill="none" class="w-full h-full">
                <path d="M62 66C50 48 33 43 26 52c-8 10-3 36 11 52 3 4 4 8 3 13-5 17-7 36-3 59h25l5-30c10 6 24 9 43 9 19 0 34-4 44-10l6 31h25c5-25 1-48-7-66-2-5-1-9 3-13 13-14 20-35 12-46-8-10-26-3-38 15-12-7-27-11-45-11-18 0-34 4-48 11z" fill="currentColor"/>
                <path d="M40 58c-5 12-2 29 8 40M180 58c5 12 2 29-8 40" stroke="var(--surface-card)" stroke-width="4" stroke-linecap="round" opacity="0.55"/>
                <circle cx="88" cy="96" r="6" fill="var(--surface-card)" opacity="0.8"/>
                <circle cx="132" cy="96" r="6" fill="var(--surface-card)" opacity="0.8"/>
                <path d="M110 107c-8 0-13 4-13 9 0 4 5 8 13 8s13-4 13-8c0-5-5-9-13-9z" fill="var(--surface-card)" opacity="0.75"/>
                <path d="M110 124v9m-12-3c4 6 20 6 24 0" stroke="var(--surface-card)" stroke-width="4" stroke-linecap="round" opacity="0.7"/>
            </svg>
            @break

        @case('felino')
            <svg viewBox="0 0 220 200" fill="none" class="w-full h-full">
                <path d="M56 26l14 42c11-6 24-9 40-9s29 3 40 9l14-42c3-9 16-6 17 4l4 52c8 12 12 27 12 43 0 26-12 45-29 55H52c-17-10-29-29-29-55 0-16 4-31 12-43l4-52c1-10 14-13 17-4z" fill="currentColor"/>
                <path d="M58 44l6 24M162 44l-6 24" stroke="var(--surface-card)" stroke-width="4" stroke-linecap="round" opacity="0.55"/>
                <ellipse cx="86" cy="106" rx="8" ry="11" fill="var(--surface-card)" opacity="0.8"/>
                <ellipse cx="134" cy="106" rx="8" ry="11" fill="var(--surface-card)" opacity="0.8"/>
                <ellipse cx="86" cy="106" rx="2.5" ry="8" fill="currentColor"/>
                <ellipse cx="134" cy="106" rx="2.5" ry="8" fill="currentColor"/>
                <polygon points="110,127 102,118 118,118" fill="var(--surface-card)" opacity="0.8"/>
                <path d="M40 120l26 4M36 132l28-1M180 120l-26 4M184 132l-28-1" stroke="var(--surface-card)" stroke-width="3.5" stroke-linecap="round" opacity="0.65"/>
            </svg>
            @break

        @case('conejo')
            <svg viewBox="0 0 220 200" fill="none" class="w-full h-full">
                <path d="M78 16c-12 2-16 30-8 62 1 5 2 10 2 13-16 11-26 29-26 50 0 20 8 36 20 46h88c12-10 20-26 20-46 0-21-10-39-26-50 0-3 1-8 2-13 8-32 4-60-8-62-11-2-23 21-27 52-1 6-4 7-5 7s-4-1-5-7C101 37 89 14 78 16z" fill="currentColor"/>
                <path d="M80 30c-4 14-3 34 2 50M140 30c4 14 3 34-2 50" stroke="var(--surface-card)" stroke-width="5" stroke-linecap="round" opacity="0.5"/>
                <circle cx="90" cy="126" r="6" fill="var(--surface-card)" opacity="0.85"/>
                <circle cx="130" cy="126" r="6" fill="var(--surface-card)" opacity="0.85"/>
                <ellipse cx="110" cy="140" rx="7" ry="5" fill="var(--surface-card)" opacity="0.8"/>
                <path d="M110 145v7m-9 2c4 4 14 4 18 0" stroke="var(--surface-card)" stroke-width="3.5" stroke-linecap="round" opacity="0.7"/>
            </svg>
            @break

        @case('tucan')
            <svg viewBox="0 0 220 200" fill="none" class="w-full h-full">
                <!-- Cuerpo y cola de tucán -->
                <path d="M98 40c-22 0-38 16-42 38-6 30-16 62-34 94h34l18-24c8 6 19 10 31 10 28 0 46-22 46-56 0-26-10-62-53-62z" fill="currentColor"/>
                <!-- Pico grande y curvo característico del tucán -->
                <path d="M134 46c36 0 64 12 72 34 2 6-3 10-9 8-18-6-38-8-63-6V46z" fill="currentColor"/>
                <path d="M138 66c22-1 42 2 58 10" stroke="var(--surface-card)" stroke-width="3.5" stroke-linecap="round" opacity="0.7"/>
                <circle cx="118" cy="64" r="7" fill="var(--surface-card)" opacity="0.85"/>
                <circle cx="120" cy="64" r="3" fill="currentColor"/>
                <path d="M74 102c10 18 26 26 44 22" stroke="var(--surface-card)" stroke-width="4" stroke-linecap="round" opacity="0.5"/>
            </svg>
            @break

        @case('perico')
            <svg viewBox="0 0 220 200" fill="none" class="w-full h-full">
                <!-- Cresta y cuerpo estilizado de perico/guacamaya -->
                <path d="M116 20c-8 6-12 14-12 20-16 4-28 16-32 34-12 24-28 58-46 98h26l22-30c8 6 18 10 30 10 28 0 48-22 48-56 0-18-6-34-15-45 14-2 26 6 30 19 4-16-4-34-24-38-4-6-14-14-27-12z" fill="currentColor"/>
                <!-- Pico curvo de loro/perico -->
                <path d="M148 56c18 2 28 14 24 30-4-8-12-12-22-12" fill="currentColor"/>
                <circle cx="132" cy="60" r="6" fill="var(--surface-card)" opacity="0.85"/>
                <circle cx="133" cy="60" r="2.5" fill="currentColor"/>
                <!-- Detalle de plumas de ala -->
                <path d="M84 96c16 14 34 18 52 10M74 114c14 12 30 14 44 8" stroke="var(--surface-card)" stroke-width="4" stroke-linecap="round" opacity="0.55"/>
            </svg>
            @break

        @case('camaleon')
            <svg viewBox="0 0 220 200" fill="none" class="w-full h-full">
                <!-- Cuerpo arqueado, casco y cola en espiral de camaleón -->
                <path d="M148 44c14 0 28 12 34 26 4 10-2 20-12 22h-16c-6 18-24 32-48 34-18 2-32 10-38 22-5 11 4 22 16 20 9-1 14-9 10-16-3-5-10-4-12 1" stroke="currentColor" stroke-width="18" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M138 44c6-12 18-16 24-8 6 8 4 22-8 28" fill="currentColor"/>
                <!-- Cresta dorsal -->
                <path d="M126 52l-6-8m-12 10l-6-8m-12 12l-6-8m-10 16l-6-7" stroke="currentColor" stroke-width="5" stroke-linecap="round"/>
                <!-- Ojo giratorio de camaleón -->
                <circle cx="160" cy="68" r="8" fill="var(--surface-card)" opacity="0.85"/>
                <circle cx="161" cy="68" r="3.5" fill="currentColor"/>
                <!-- Patas -->
                <path d="M134 94l6 24m-32-12l-6 22" stroke="currentColor" stroke-width="8" stroke-linecap="round"/>
            </svg>
            @break

        @case('serpiente')
            <svg viewBox="0 0 220 200" fill="none" class="w-full h-full">
                <path d="M162 46c-26-18-68-14-82 10-16 26 14 40 48 45 36 5 56 20 44 44-12 24-58 32-104 20-26-7-42-20-46-34" stroke="currentColor" stroke-width="20" stroke-linecap="round" stroke-linejoin="round"/>
                <!-- Patrón dorsal sutil -->
                <path d="M134 40c-16-4-32-2-44 8M104 94c16 4 32 6 46 12M148 152c-16 10-40 14-64 10" stroke="var(--surface-card)" stroke-width="4" stroke-dasharray="8 10" stroke-linecap="round" opacity="0.55"/>
                <!-- Cabeza y lengua bífida -->
                <ellipse cx="168" cy="48" rx="18" ry="13" fill="currentColor"/>
                <circle cx="174" cy="44" r="3.5" fill="var(--surface-card)" opacity="0.9"/>
                <path d="M185 50h14l6-5m-6 5l6 5" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            @break

        @case('tortuga')
            <svg viewBox="0 0 220 200" fill="none" class="w-full h-full">
                <!-- Caparazón -->
                <path d="M40 128c4-46 34-76 74-76s70 30 74 76H40z" fill="currentColor"/>
                <!-- Placas hexagonales del caparazón -->
                <path d="M84 74h60M68 102h92M94 56l-10 46M134 56l10 46M114 74v54" stroke="var(--surface-card)" stroke-width="4" stroke-linecap="round" opacity="0.55"/>
                <!-- Cabeza y patas -->
                <path d="M178 112c16-4 28 2 30 12 2 10-8 18-24 18h-16" fill="currentColor"/>
                <circle cx="196" cy="120" r="3.5" fill="var(--surface-card)" opacity="0.9"/>
                <path d="M56 130l-8 28h22l6-22M152 130l8 28h-22l-6-22" fill="currentColor"/>
                <path d="M40 128l-16 8" stroke="currentColor" stroke-width="8" stroke-linecap="round"/>
            </svg>
            @break

        @case('gecko')
            <svg viewBox="0 0 220 200" fill="none" class="w-full h-full">
                <!-- Cuerpo y cola de gecko/iguana -->
                <path d="M164 44c-14 6-24 22-34 38-12 20-26 36-48 48-20 10-38 14-56 10" stroke="currentColor" stroke-width="22" stroke-linecap="round"/>
                <ellipse cx="170" cy="40" rx="20" ry="15" transform="rotate(-25 170 40)" fill="currentColor"/>
                <circle cx="176" cy="36" r="4" fill="var(--surface-card)" opacity="0.9"/>
                <!-- 4 patas con deditos -->
                <path d="M144 68l22 14m-22-14l-20-14M104 110l18 22m-18-22l-24-12" stroke="currentColor" stroke-width="9" stroke-linecap="round"/>
                <!-- Puntos dorsales de gecko -->
                <circle cx="144" cy="64" r="3.5" fill="var(--surface-card)" opacity="0.6"/>
                <circle cx="128" cy="84" r="3.5" fill="var(--surface-card)" opacity="0.6"/>
                <circle cx="110" cy="104" r="3.5" fill="var(--surface-card)" opacity="0.6"/>
            </svg>
            @break

        @case('hamster')
            <svg viewBox="0 0 220 200" fill="none" class="w-full h-full">
                <!-- Orejas redondas + cuerpo regordete -->
                <circle cx="70" cy="58" r="18" fill="currentColor"/>
                <circle cx="150" cy="58" r="18" fill="currentColor"/>
                <ellipse cx="110" cy="116" rx="68" ry="60" fill="currentColor"/>
                <circle cx="70" cy="58" r="8" fill="var(--surface-card)" opacity="0.5"/>
                <circle cx="150" cy="58" r="8" fill="var(--surface-card)" opacity="0.5"/>
                <circle cx="86" cy="100" r="6" fill="var(--surface-card)" opacity="0.85"/>
                <circle cx="134" cy="100" r="6" fill="var(--surface-card)" opacity="0.85"/>
                <ellipse cx="110" cy="114" rx="7" ry="5" fill="var(--surface-card)" opacity="0.8"/>
                <path d="M62 122c-10 4-10 18 4 20M158 122c10 4 10 18-4 20" stroke="var(--surface-card)" stroke-width="4" stroke-linecap="round" opacity="0.55"/>
            </svg>
            @break

        @case('huron')
            <svg viewBox="0 0 220 200" fill="none" class="w-full h-full">
                <!-- Cuerpo alargado de hurón -->
                <path d="M168 62c-18 0-30 14-36 32-8 24-22 44-52 46-22 2-38 10-48 22" stroke="currentColor" stroke-width="26" stroke-linecap="round"/>
                <circle cx="158" cy="48" r="10" fill="currentColor"/>
                <ellipse cx="176" cy="64" rx="22" ry="16" fill="currentColor"/>
                <circle cx="182" cy="60" r="3.5" fill="var(--surface-card)" opacity="0.9"/>
                <path d="M164 60c4 8 10 12 18 12" stroke="var(--surface-card)" stroke-width="4" stroke-linecap="round" opacity="0.55"/>
                <path d="M142 104l10 34M94 140l6 28" stroke="currentColor" stroke-width="11" stroke-linecap="round"/>
            </svg>
            @break

        @case('ajolote')
            <svg viewBox="0 0 220 200" fill="none" class="w-full h-full">
                <!-- Branquias externas características del ajolote -->
                <path d="M64 78l-24-18M60 94l-26-4M64 110l-22 14M156 78l24-18M160 94l26-4M156 110l22 14" stroke="currentColor" stroke-width="9" stroke-linecap="round"/>
                <ellipse cx="110" cy="100" rx="52" ry="40" fill="currentColor"/>
                <path d="M110 136v40" stroke="currentColor" stroke-width="28" stroke-linecap="round"/>
                <circle cx="90" cy="94" r="5.5" fill="var(--surface-card)" opacity="0.9"/>
                <circle cx="130" cy="94" r="5.5" fill="var(--surface-card)" opacity="0.9"/>
                <path d="M94 114c8 7 24 7 32 0" stroke="var(--surface-card)" stroke-width="4" stroke-linecap="round" opacity="0.8"/>
            </svg>
            @break

        @default
            <!-- Huella veterinaria detallada para cualquier otra especie exótica -->
            <svg viewBox="0 0 220 200" fill="currentColor" class="w-full h-full">
                <ellipse cx="64" cy="76" rx="18" ry="24" transform="rotate(-18 64 76)"/>
                <ellipse cx="96" cy="52" rx="17" ry="24" transform="rotate(-6 96 52)"/>
                <ellipse cx="132" cy="52" rx="17" ry="24" transform="rotate(6 132 52)"/>
                <ellipse cx="162" cy="78" rx="18" ry="24" transform="rotate(18 162 78)"/>
                <path d="M112 94c-26 0-48 22-48 46 0 18 14 30 30 30 10 0 14-4 18-4s8 4 18 4c16 0 30-12 30-30 0-24-22-46-48-46z"/>
            </svg>
    @endswitch
</div>
@endif
