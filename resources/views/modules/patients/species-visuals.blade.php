@extends('layouts.app')

@section('title', 'Grabados de Especies')
@section('page_title', 'Catálogo Visual de Especies y Razas')

@section('content')
    <div class="space-y-6">
        <x-ui.page-header
            title="Grabados de Especies y Razas"
            subtitle="Sube grabados zoológicos personalizados para razas o especies específicas"
        />

        <!-- GUÍA PASO A PASO + GENERADOR DE PROMPT PARA GOOGLE FLOW / GEMINI -->
        <section class="vetco-card overflow-hidden">
            <div class="px-5 py-4 border-b flex flex-wrap items-center justify-between gap-3" style="border-color: var(--border-subtle); background: var(--surface-subtle);">
                <div>
                    <h3 class="text-sm font-bold">Guía rápida para generar grabados con Google Flow / Gemini</h3>
                    <p class="text-xs" style="color: var(--text-muted);">
                        Sigue estos 3 pasos para que cualquier usuario genere grabados con el mismo estilo profesional.
                    </p>
                </div>
                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-[11px] font-semibold" style="background: rgba(59, 130, 246, 0.14); color: #60a5fa;">
                    Conversión automática a WebP 480×480
                </span>
            </div>

            <div class="p-5 grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                <ol class="lg:col-span-5 space-y-3 text-xs" style="color: var(--text-secondary);">
                    <li class="flex gap-3">
                        <span class="h-6 w-6 shrink-0 rounded-full flex items-center justify-center font-bold text-[11px] text-white" style="background: var(--brand-primary);">1</span>
                        <div>
                            <p class="font-bold" style="color: var(--text-primary);">Genera el prompt abajo y cópialo</p>
                            <p style="color: var(--text-muted);">Escribe el animal o raza en inglés (ej. <em>Golden Retriever</em>, <em>Leopard Gecko</em>, <em>Scarlet Macaw</em>) y haz clic en <strong>Copiar prompt</strong>.</p>
                        </div>
                    </li>
                    <li class="flex gap-3">
                        <span class="h-6 w-6 shrink-0 rounded-full flex items-center justify-center font-bold text-[11px] text-white" style="background: var(--brand-primary);">2</span>
                        <div>
                            <p class="font-bold" style="color: var(--text-primary);">Crea la imagen en Google Flow (1:1)</p>
                            <p style="color: var(--text-muted);">Pega el prompt en formato cuadrado <strong>1:1</strong>. Verifica que el resultado sea <strong>trazo blanco fino sobre fondo negro puro</strong> para que funcione en modo oscuro y claro.</p>
                        </div>
                    </li>
                    <li class="flex gap-3">
                        <span class="h-6 w-6 shrink-0 rounded-full flex items-center justify-center font-bold text-[11px] text-white" style="background: var(--brand-primary);">3</span>
                        <div>
                            <p class="font-bold" style="color: var(--text-primary);">Sube la imagen directo (PNG, JPG o WebP)</p>
                            <p style="color: var(--text-muted);">No necesitas convertirla manualmente. VETCO la centra en <strong>480×480 WebP</strong> y la aplica al instante en tarjetas, expedientes y portal.</p>
                        </div>
                    </li>
                </ol>

                <div class="lg:col-span-7 rounded-xl p-4 border space-y-3" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label for="sv-prompt-animal" class="text-xs font-bold uppercase tracking-wider" style="color: var(--text-secondary);">
                            Generador de Prompt (Google Flow / Imagen)
                        </label>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach([
                                'golden retriever dog' => 'Golden',
                                'scarlet macaw parrot' => 'Guacamaya',
                                'leopard gecko lizard' => 'Gecko',
                                'coiled ball python snake' => 'Serpiente',
                                'sulcata tortoise' => 'Tortuga',
                                'french bulldog' => 'Bulldog Fr.',
                            ] as $en => $chip)
                                <button
                                    type="button"
                                    data-prompt-chip="{{ $en }}"
                                    class="px-2 py-0.5 rounded-full text-[11px] font-medium border cursor-pointer transition hover:opacity-80"
                                    style="background: var(--surface-card); border-color: var(--border-strong); color: var(--text-secondary);"
                                >
                                    {{ $chip }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row gap-2">
                        <input
                            id="sv-prompt-animal"
                            type="text"
                            value="golden retriever dog"
                            placeholder="Ej. golden retriever dog, pug dog, siamese cat, sulcata tortoise..."
                            class="vetco-input flex-1 text-sm"
                        >
                        <button
                            id="sv-copy-prompt-btn"
                            type="button"
                            class="vetco-btn vetco-btn-primary shrink-0 text-xs font-semibold px-4"
                        >
                            Copiar prompt
                        </button>
                    </div>

                    <textarea
                        id="sv-prompt-output"
                        rows="5"
                        readonly
                        data-template="{{ $promptTemplate }}"
                        class="vetco-input w-full text-xs font-mono leading-relaxed"
                        style="background: var(--surface-card); color: var(--text-secondary);"
                    >{{ str_replace('[ANIMAL]', 'golden retriever dog', $promptTemplate) }}</textarea>
                </div>
            </div>
        </section>

        <!-- FORMULARIO NUEVA VARIANTE + VISTA PREVIA EN VIVO (OSCURO Y CLARO) -->
        <section id="sv-create-section" class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
            <div class="xl:col-span-7 vetco-card overflow-hidden">
                <div class="px-5 py-4 border-b" style="border-color: var(--border-subtle); background: var(--surface-subtle);">
                    <h3 class="text-sm font-bold">Agregar nuevo grabado o variante de raza</h3>
                    <p class="text-xs" style="color: var(--text-muted);">
                        Las variantes que agregues aquí tienen prioridad sobre los grabados genéricos (por ejemplo, <em>Golden Retriever</em> reemplaza al <em>Canino</em> genérico).
                    </p>
                </div>

                <form
                    method="POST"
                    action="{{ route('app.settings.species-visuals.store') }}"
                    enctype="multipart/form-data"
                    class="p-5 space-y-4"
                >
                    @csrf

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="sv-label" class="block text-xs font-semibold mb-1.5" style="color: var(--text-secondary);">
                                Nombre de la variante *
                            </label>
                            <input
                                id="sv-label"
                                name="label"
                                type="text"
                                required
                                value="{{ old('label') }}"
                                placeholder="Ej. Golden Retriever, Tortuga Sulcata, Guacamaya"
                                class="vetco-input w-full text-sm"
                            >
                        </div>

                        <div>
                            <label for="sv-species" class="block text-xs font-semibold mb-1.5" style="color: var(--text-secondary);">
                                Especie base (para autocompletado)
                            </label>
                            <input
                                id="sv-species"
                                name="species_name"
                                type="text"
                                list="sv-species-list"
                                value="{{ old('species_name') }}"
                                placeholder="Ej. Canino, Felino, Tortuga, Ave..."
                                class="vetco-input w-full text-sm"
                            >
                            <datalist id="sv-species-list">
                                @foreach($suggestedSpecies as $sp)
                                    <option value="{{ $sp }}">
                                @endforeach
                            </datalist>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="sv-breed" class="block text-xs font-semibold mb-1.5" style="color: var(--text-secondary);">
                                Raza sugerida (opcional)
                            </label>
                            <input
                                id="sv-breed"
                                name="breed_name"
                                type="text"
                                value="{{ old('breed_name') }}"
                                placeholder="Ej. Golden Retriever (se añade al listado de razas)"
                                class="vetco-input w-full text-sm"
                            >
                        </div>

                        <div>
                            <label for="sv-priority" class="block text-xs font-semibold mb-1.5" style="color: var(--text-secondary);">
                                Prioridad (mayor gana)
                            </label>
                            <input
                                id="sv-priority"
                                name="priority"
                                type="number"
                                min="1"
                                max="999"
                                step="1"
                                value="{{ old('priority', 100) }}"
                                class="vetco-input w-full text-sm"
                            >
                        </div>
                    </div>

                    <div>
                        <label for="sv-terms" class="block text-xs font-semibold mb-1.5" style="color: var(--text-secondary);">
                            Palabras clave de coincidencia (separadas por coma) *
                        </label>
                        <input
                            id="sv-terms"
                            name="match_terms"
                            type="text"
                            required
                            value="{{ old('match_terms') }}"
                            placeholder="Ej. golden, golden retriever"
                            class="vetco-input w-full text-sm"
                        >
                        <p class="mt-1 text-[11px]" style="color: var(--text-muted);">
                            Si la especie o raza del paciente contiene cualquiera de estas palabras (sin importar mayúsculas o acentos), se usará este grabado.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-start">
                        <div>
                            <label for="sv-image" class="block text-xs font-semibold mb-1.5" style="color: var(--text-secondary);">
                                Imagen del grabado (PNG, JPG o WebP) *
                            </label>
                            <input
                                id="sv-image"
                                name="image"
                                type="file"
                                required
                                accept="image/png,image/jpeg,image/webp"
                                class="vetco-input w-full text-xs file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:cursor-pointer"
                            >
                            <p class="mt-1 text-[11px]" style="color: var(--text-muted);">
                                Máx. 15 MB. Fondo negro puro con trazos blancos.
                            </p>
                        </div>

                        <div>
                            <label for="sv-accent" class="block text-xs font-semibold mb-1.5" style="color: var(--text-secondary);">
                                Color de acento en tarjeta
                            </label>
                            <div class="flex flex-wrap items-center gap-1.5">
                                @foreach($accentPresets as $hex => $name)
                                    <button
                                        type="button"
                                        data-sv-accent="{{ $hex }}"
                                        title="{{ $name }}"
                                        class="h-6 w-6 rounded-full border border-black/20 cursor-pointer transition hover:scale-110"
                                        style="background: {{ $hex }};"
                                    ></button>
                                @endforeach
                                <input
                                    id="sv-accent"
                                    name="accent_color"
                                    type="color"
                                    value="{{ old('accent_color', '#3b82f6') }}"
                                    class="h-7 w-9 rounded cursor-pointer border ml-auto"
                                    style="border-color: var(--border-strong);"
                                >
                            </div>
                        </div>
                    </div>

                    <div class="pt-2 flex justify-end">
                        <button type="submit" class="vetco-btn vetco-btn-primary text-xs font-semibold px-5">
                            Guardar y optimizar grabado
                        </button>
                    </div>
                </form>
            </div>

            <!-- VISTA PREVIA EN VIVO (TEMA OSCURO + TEMA CLARO) -->
            <div class="xl:col-span-5 vetco-card overflow-hidden">
                <div class="px-5 py-4 border-b" style="border-color: var(--border-subtle); background: var(--surface-subtle);">
                    <h3 class="text-sm font-bold">Vista previa en vivo</h3>
                    <p class="text-xs" style="color: var(--text-muted);">
                        Comprueba cómo se verá tu grabado en la tarjeta del paciente en ambos temas antes de guardarlo.
                    </p>
                </div>

                <div class="p-5 space-y-4">
                    <!-- Tarjeta simulada Modo Oscuro -->
                    <div class="space-y-1.5">
                        <span class="text-[11px] font-bold uppercase tracking-wider" style="color: var(--text-muted);">Tema Oscuro</span>
                        <div class="relative overflow-hidden rounded-2xl p-4 border" style="background: #141925; border-color: rgba(255,255,255,0.09); color: #f1f5f9;">
                            <div class="pointer-events-none select-none absolute inset-y-0 right-0 flex items-center justify-end overflow-hidden" style="width: 148px; right: -8px;">
                                <img
                                    id="sv-preview-dark"
                                    src="{{ asset('images/species/canino.webp') }}"
                                    alt="Vista previa oscuro"
                                    class="h-[138px] w-[138px] object-contain"
                                    style="mix-blend-mode: screen; opacity: 0.24; -webkit-mask-image: radial-gradient(circle at center, #000 58%, transparent 98%); mask-image: radial-gradient(circle at center, #000 58%, transparent 98%);"
                                >
                            </div>
                            <div class="relative z-10 flex items-center gap-3">
                                <div id="sv-preview-avatar-dark" class="h-10 w-10 rounded-xl flex items-center justify-center font-bold text-sm text-white" style="background: #3b82f6;">
                                    M
                                </div>
                                <div>
                                    <div class="text-sm font-bold">Max</div>
                                    <div id="sv-preview-sub-dark" class="text-xs" style="color: #94a3b8;">Canino · Golden Retriever</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tarjeta simulada Modo Claro -->
                    <div class="space-y-1.5">
                        <span class="text-[11px] font-bold uppercase tracking-wider" style="color: var(--text-muted);">Tema Claro</span>
                        <div class="relative overflow-hidden rounded-2xl p-4 border" style="background: #ffffff; border-color: #e2e8f0; color: #0f172a;">
                            <div class="pointer-events-none select-none absolute inset-y-0 right-0 flex items-center justify-end overflow-hidden" style="width: 148px; right: -8px;">
                                <img
                                    id="sv-preview-light"
                                    src="{{ asset('images/species/canino.webp') }}"
                                    alt="Vista previa claro"
                                    class="h-[138px] w-[138px] object-contain"
                                    style="filter: invert(1) contrast(1.45); mix-blend-mode: multiply; opacity: 0.24; -webkit-mask-image: radial-gradient(circle at center, #000 58%, transparent 98%); mask-image: radial-gradient(circle at center, #000 58%, transparent 98%);"
                                >
                            </div>
                            <div class="relative z-10 flex items-center gap-3">
                                <div id="sv-preview-avatar-light" class="h-10 w-10 rounded-xl flex items-center justify-center font-bold text-sm text-white" style="background: #3b82f6;">
                                    M
                                </div>
                                <div>
                                    <div class="text-sm font-bold">Max</div>
                                    <div id="sv-preview-sub-light" class="text-xs" style="color: #64748b;">Canino · Golden Retriever</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <p class="text-[11px] leading-relaxed" style="color: var(--text-muted);">
                        <strong>Tip:</strong> Si en el tema claro notas un recuadro gris alrededor del animal, significa que el fondo de la imagen no era negro puro (<code>#000000</code>). Vuelve a generarla insistiendo en <em>pure solid flat black background</em>.
                    </p>
                </div>
            </div>
        </section>

        <!-- VARIANTES PERSONALIZADAS DE LA CLÍNICA -->
        <section class="vetco-card overflow-hidden">
            <div class="px-5 py-4 border-b flex flex-wrap items-center justify-between gap-2" style="border-color: var(--border-subtle); background: var(--surface-subtle);">
                <div>
                    <h3 class="text-sm font-bold">Grabados personalizados de tu clínica ({{ $customVisuals->count() }})</h3>
                    <p class="text-xs" style="color: var(--text-muted);">Se evalúan antes que el catálogo base, ordenados de mayor a menor prioridad.</p>
                </div>
            </div>

            @if($customVisuals->isEmpty())
                <div class="p-8 text-center text-xs" style="color: var(--text-muted);">
                    Aún no has agregado grabados personalizados. Sube arriba tu primer grabado de raza o especie (por ejemplo <strong>Golden Retriever</strong>, <strong>Tortuga</strong> o <strong>Guacamaya</strong>).
                </div>
            @else
                <div class="p-5 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                    @foreach($customVisuals as $visual)
                        <div class="relative overflow-hidden rounded-2xl border p-4 flex flex-col justify-between gap-3" style="background: var(--surface-card); border-color: var(--border-subtle);">
                            <div class="flex items-start gap-3">
                                <div class="h-16 w-16 shrink-0 rounded-xl overflow-hidden border flex items-center justify-center" style="background: #0b0f19; border-color: var(--border-strong);">
                                    @if($visual->imageUrl())
                                        <img src="{{ $visual->imageUrl() }}" alt="{{ $visual->label }}" class="h-full w-full object-contain">
                                    @endif
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2">
                                        <span class="h-2.5 w-2.5 rounded-full shrink-0" style="background: {{ $visual->accent_color }};"></span>
                                        <h4 class="text-sm font-bold truncate">{{ $visual->label }}</h4>
                                    </div>
                                    <div class="text-[11px] mt-0.5" style="color: var(--text-muted);">
                                        {{ $visual->species_name ?: 'Todas las especies' }}
                                        @if($visual->breed_name)
                                            · {{ $visual->breed_name }}
                                        @endif
                                    </div>
                                    <div class="mt-1.5 flex flex-wrap gap-1">
                                        @foreach(array_slice($visual->normalizedTerms(), 0, 5) as $term)
                                            <span class="px-2 py-0.5 rounded-md text-[10px] font-mono" style="background: var(--surface-subtle); color: var(--text-secondary);">
                                                {{ $term }}
                                            </span>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            <div class="pt-2.5 border-t flex items-center justify-between gap-2 text-[11px]" style="border-color: var(--border-subtle); color: var(--text-muted);">
                                <span>
                                    Prioridad: <strong>{{ $visual->priority }}</strong>
                                    @if(! $visual->is_active)
                                        · <span class="text-amber-400 font-semibold">Inactivo</span>
                                    @endif
                                </span>

                                <div class="flex items-center gap-2">
                                    <button
                                        type="button"
                                        data-sv-edit
                                        data-action="{{ route('app.settings.species-visuals.update', $visual) }}"
                                        data-label="{{ $visual->label }}"
                                        data-species="{{ $visual->species_name }}"
                                        data-breed="{{ $visual->breed_name }}"
                                        data-terms="{{ $visual->match_terms }}"
                                        data-accent="{{ $visual->accent_color }}"
                                        data-priority="{{ $visual->priority }}"
                                        data-active="{{ $visual->is_active ? '1' : '0' }}"
                                        class="px-2.5 py-1 rounded-lg border font-semibold cursor-pointer transition hover:opacity-80"
                                        style="border-color: var(--border-strong); color: var(--text-primary);"
                                    >
                                        Editar
                                    </button>

                                    <form method="POST" action="{{ route('app.settings.species-visuals.destroy', $visual) }}" onsubmit="return confirm('¿Eliminar el grabado «{{ addslashes($visual->label) }}» y su archivo del disco?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg border font-semibold cursor-pointer text-rose-400 hover:bg-rose-500/10" style="border-color: rgba(244,63,94,0.35);">
                                            Eliminar
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <!-- CATÁLOGO BASE DEL SISTEMA -->
        <section class="vetco-card overflow-hidden">
            <div class="px-5 py-4 border-b flex flex-wrap items-center justify-between gap-2" style="border-color: var(--border-subtle); background: var(--surface-subtle);">
                <div>
                    <h3 class="text-sm font-bold">Catálogo base incluido en VETCO</h3>
                    <p class="text-xs" style="color: var(--text-muted);">
                        Se usa como respaldo automático cuando no hay una variante personalizada que coincida.
                        @if($missingBuiltInCount > 0)
                            Hay <strong>{{ $missingBuiltInCount }}</strong> categorías usando respaldo SVG que puedes mejorar subiendo un grabado personalizado.
                        @endif
                    </p>
                </div>
            </div>

            <div class="p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3">
                @foreach($builtInCatalog as $item)
                    <div class="rounded-xl border p-3.5 flex items-center gap-3" style="background: var(--surface-card); border-color: var(--border-subtle);">
                        <div class="h-12 w-12 shrink-0 rounded-lg overflow-hidden border flex items-center justify-center" style="background: #0b0f19; border-color: var(--border-strong);">
                            @if($item['has_image'])
                                <img src="{{ $item['image_url'] }}" alt="{{ $item['label'] }}" class="h-full w-full object-contain">
                            @else
                                <span class="text-[10px] font-bold uppercase tracking-wider" style="color: #94a3b8;">SVG</span>
                            @endif
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1.5">
                                <span class="h-2 w-2 rounded-full shrink-0" style="background: {{ $item['accent'] }};"></span>
                                <div class="text-xs font-bold truncate">{{ $item['label'] }}</div>
                            </div>
                            <div class="mt-0.5 flex items-center gap-1.5">
                                @if($item['has_image'])
                                    <span class="text-[10px] font-semibold text-emerald-400">Grabado WebP activo</span>
                                @else
                                    <span class="text-[10px] font-semibold text-amber-400">Respaldo SVG</span>
                                @endif
                                @if($item['is_customized'])
                                    <span class="text-[10px] font-semibold text-sky-400">· Editado</span>
                                @endif
                            </div>
                            <div class="mt-1.5 flex items-center gap-3">
                                <button
                                    type="button"
                                    data-sv-edit-builtin
                                    data-action="{{ route('app.settings.species-visuals.builtin.update', $item['key']) }}"
                                    data-label="{{ $item['label'] }}"
                                    data-terms="{{ $item['terms_raw'] }}"
                                    data-accent="{{ $item['accent'] }}"
                                    class="text-[11px] font-semibold cursor-pointer hover:underline"
                                    style="color: var(--text-primary);"
                                >
                                    Editar
                                </button>
                                <button
                                    type="button"
                                    data-sv-prefill
                                    data-label="{{ $item['label'] }}"
                                    data-terms="{{ implode(', ', array_slice($item['terms'], 0, 6)) }}"
                                    data-accent="{{ $item['accent'] }}"
                                    class="text-[11px] font-semibold cursor-pointer hover:underline"
                                    style="color: var(--brand-primary-light);"
                                >
                                    + Variante
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    <!-- MODAL DE EDICIÓN -->
    <div id="sv-edit-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/65 backdrop-blur-sm">
        <div class="vetco-card w-full max-w-lg overflow-hidden">
            <div class="px-5 py-4 border-b flex items-center justify-between" style="border-color: var(--border-subtle); background: var(--surface-subtle);">
                <h3 id="sv-edit-title" class="text-sm font-bold">Editar grabado personalizado</h3>
                <button type="button" id="sv-edit-close" class="text-xs font-bold px-2 py-1 rounded cursor-pointer" style="color: var(--text-muted);">✕</button>
            </div>

            <form id="sv-edit-form" method="POST" action="" enctype="multipart/form-data" class="p-5 space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="sv-edit-label" class="block text-xs font-semibold mb-1" style="color: var(--text-secondary);">Nombre *</label>
                        <input id="sv-edit-label" name="label" type="text" required class="vetco-input w-full text-sm">
                    </div>
                    <div data-sv-custom-only>
                        <label for="sv-edit-species" class="block text-xs font-semibold mb-1" style="color: var(--text-secondary);">Especie</label>
                        <input id="sv-edit-species" name="species_name" type="text" list="sv-species-list" class="vetco-input w-full text-sm">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div data-sv-custom-only>
                        <label for="sv-edit-breed" class="block text-xs font-semibold mb-1" style="color: var(--text-secondary);">Raza sugerida</label>
                        <input id="sv-edit-breed" name="breed_name" type="text" class="vetco-input w-full text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div data-sv-custom-only>
                            <label for="sv-edit-priority" class="block text-xs font-semibold mb-1" style="color: var(--text-secondary);">Prioridad</label>
                            <input id="sv-edit-priority" name="priority" type="number" min="1" max="999" step="1" class="vetco-input w-full text-sm">
                        </div>
                        <div>
                            <label for="sv-edit-accent" class="block text-xs font-semibold mb-1" style="color: var(--text-secondary);">Color</label>
                            <input id="sv-edit-accent" name="accent_color" type="color" class="h-9 w-full rounded cursor-pointer border" style="border-color: var(--border-strong);">
                        </div>
                    </div>
                </div>

                <div>
                    <label for="sv-edit-terms" class="block text-xs font-semibold mb-1" style="color: var(--text-secondary);">Palabras clave (separadas por coma) *</label>
                    <input id="sv-edit-terms" name="match_terms" type="text" required class="vetco-input w-full text-sm">
                </div>

                <div>
                    <label for="sv-edit-image" class="block text-xs font-semibold mb-1" style="color: var(--text-secondary);">Reemplazar imagen (opcional, PNG/JPG/WebP)</label>
                    <input id="sv-edit-image" name="image" type="file" accept="image/png,image/jpeg,image/webp" class="vetco-input w-full text-xs">
                </div>

                <label data-sv-custom-only class="inline-flex items-center gap-2 text-xs font-semibold cursor-pointer">
                    <input type="hidden" name="is_active" value="0">
                    <input id="sv-edit-active" type="checkbox" name="is_active" value="1" class="rounded">
                    Activo en tarjetas de pacientes y portal
                </label>

                <div class="pt-2 flex justify-end gap-2">
                    <button type="button" id="sv-edit-cancel" class="vetco-btn vetco-btn-secondary text-xs">Cancelar</button>
                    <button type="submit" class="vetco-btn vetco-btn-primary text-xs font-semibold">Guardar cambios</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // 1. Generador de Prompt + Copiar
            var animalInput = document.getElementById('sv-prompt-animal');
            var promptOutput = document.getElementById('sv-prompt-output');
            var copyBtn = document.getElementById('sv-copy-prompt-btn');

            function refreshPrompt() {
                if (!animalInput || !promptOutput) return;
                var tpl = promptOutput.getAttribute('data-template') || '';
                var val = animalInput.value.trim() || 'golden retriever dog';
                promptOutput.value = tpl.replace('[ANIMAL]', val);
            }

            if (animalInput) {
                animalInput.addEventListener('input', refreshPrompt);
            }

            document.querySelectorAll('[data-prompt-chip]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    if (!animalInput) return;
                    animalInput.value = btn.getAttribute('data-prompt-chip') || '';
                    refreshPrompt();
                });
            });

            if (copyBtn && promptOutput) {
                copyBtn.addEventListener('click', function () {
                    var text = promptOutput.value;
                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        navigator.clipboard.writeText(text).then(function () {
                            var orig = copyBtn.textContent;
                            copyBtn.textContent = '¡Prompt copiado!';
                            setTimeout(function () { copyBtn.textContent = orig; }, 1800);
                        });
                    } else {
                        promptOutput.select();
                        document.execCommand('copy');
                    }
                });
            }

            // 2. Vista previa en vivo (imagen, texto y color)
            var labelInput = document.getElementById('sv-label');
            var speciesInput = document.getElementById('sv-species');
            var termsInput = document.getElementById('sv-terms');
            var accentInput = document.getElementById('sv-accent');
            var imageInput = document.getElementById('sv-image');
            var previewDark = document.getElementById('sv-preview-dark');
            var previewLight = document.getElementById('sv-preview-light');
            var subDark = document.getElementById('sv-preview-sub-dark');
            var subLight = document.getElementById('sv-preview-sub-light');
            var avatarDark = document.getElementById('sv-preview-avatar-dark');
            var avatarLight = document.getElementById('sv-preview-avatar-light');
            var termsTouched = false;

            if (termsInput) {
                termsInput.addEventListener('input', function () {
                    termsTouched = termsInput.value.trim() !== '';
                });
            }

            function syncPreviewText() {
                var sp = (speciesInput && speciesInput.value.trim()) || 'Canino';
                var lb = (labelInput && labelInput.value.trim()) || 'Golden Retriever';
                var sub = sp + ' · ' + lb;
                if (subDark) subDark.textContent = sub;
                if (subLight) subLight.textContent = sub;
            }

            if (labelInput) {
                labelInput.addEventListener('input', function () {
                    if (!termsTouched && termsInput) {
                        termsInput.value = labelInput.value.trim().toLowerCase();
                    }
                    syncPreviewText();
                });
            }
            if (speciesInput) {
                speciesInput.addEventListener('input', syncPreviewText);
            }

            function syncAccent(hex) {
                if (accentInput) accentInput.value = hex;
                if (avatarDark) avatarDark.style.background = hex;
                if (avatarLight) avatarLight.style.background = hex;
            }

            document.querySelectorAll('[data-sv-accent]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    syncAccent(btn.getAttribute('data-sv-accent') || '#3b82f6');
                });
            });
            if (accentInput) {
                accentInput.addEventListener('input', function () { syncAccent(accentInput.value); });
            }

            if (imageInput) {
                imageInput.addEventListener('change', function () {
                    var file = imageInput.files && imageInput.files[0];
                    if (!file) return;
                    var url = URL.createObjectURL(file);
                    if (previewDark) previewDark.src = url;
                    if (previewLight) previewLight.src = url;
                });
            }

            // 3. Prefill desde catálogo base
            document.querySelectorAll('[data-sv-prefill]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var label = btn.getAttribute('data-label') || '';
                    var terms = btn.getAttribute('data-terms') || '';
                    var accent = btn.getAttribute('data-accent') || '#3b82f6';
                    if (labelInput) labelInput.value = label;
                    if (termsInput) { termsInput.value = terms; termsTouched = true; }
                    syncAccent(accent);
                    syncPreviewText();
                    var section = document.getElementById('sv-create-section');
                    if (section) section.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    if (labelInput) labelInput.focus();
                });
            });

            // 4. Modal de edición (personalizados y grabados base)
            var editModal = document.getElementById('sv-edit-modal');
            var editForm = document.getElementById('sv-edit-form');
            var editTitle = document.getElementById('sv-edit-title');
            var customOnlyNodes = document.querySelectorAll('[data-sv-custom-only]');
            var closeEdit = function () { if (editModal) editModal.classList.add('hidden'); };

            function toggleCustomFields(show) {
                customOnlyNodes.forEach(function (node) {
                    node.classList.toggle('hidden', !show);
                });
            }

            document.querySelectorAll('[data-sv-edit]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    if (!editModal || !editForm) return;
                    toggleCustomFields(true);
                    if (editTitle) editTitle.textContent = 'Editar grabado personalizado';
                    editForm.action = btn.getAttribute('data-action') || '';
                    document.getElementById('sv-edit-label').value = btn.getAttribute('data-label') || '';
                    document.getElementById('sv-edit-species').value = btn.getAttribute('data-species') || '';
                    document.getElementById('sv-edit-breed').value = btn.getAttribute('data-breed') || '';
                    document.getElementById('sv-edit-terms').value = btn.getAttribute('data-terms') || '';
                    document.getElementById('sv-edit-accent').value = btn.getAttribute('data-accent') || '#3b82f6';
                    document.getElementById('sv-edit-priority').value = btn.getAttribute('data-priority') || '100';
                    document.getElementById('sv-edit-active').checked = btn.getAttribute('data-active') === '1';
                    document.getElementById('sv-edit-image').value = '';
                    editModal.classList.remove('hidden');
                });
            });

            document.querySelectorAll('[data-sv-edit-builtin]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    if (!editModal || !editForm) return;
                    toggleCustomFields(false);
                    if (editTitle) editTitle.textContent = 'Editar grabado base';
                    editForm.action = btn.getAttribute('data-action') || '';
                    document.getElementById('sv-edit-label').value = btn.getAttribute('data-label') || '';
                    document.getElementById('sv-edit-terms').value = btn.getAttribute('data-terms') || '';
                    document.getElementById('sv-edit-accent').value = btn.getAttribute('data-accent') || '#3b82f6';
                    document.getElementById('sv-edit-image').value = '';
                    editModal.classList.remove('hidden');
                });
            });

            var btnClose = document.getElementById('sv-edit-close');
            var btnCancel = document.getElementById('sv-edit-cancel');
            if (btnClose) btnClose.addEventListener('click', closeEdit);
            if (btnCancel) btnCancel.addEventListener('click', closeEdit);
            if (editModal) {
                editModal.addEventListener('click', function (e) {
                    if (e.target === editModal) closeEdit();
                });
            }
        });
    </script>
@endsection
