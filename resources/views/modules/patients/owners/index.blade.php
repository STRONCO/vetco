@extends('layouts.app')

@section('title', 'Propietarios')
@section('page_title', 'Propietarios')

@section('content')
    <div class="space-y-4">
        <x-ui.page-header
            title="Directorio de Propietarios"
            subtitle="Gestiona clientes, contacto WhatsApp, datos fiscales y acceso al Portal de Propietarios."
        >
            <x-slot:actions>
                @can('patients.patients.view')
                    <nav class="inline-flex items-center gap-1 p-1 rounded-xl border" style="background: var(--surface-card); border-color: var(--border-subtle);" aria-label="Cambiar vista entre Pacientes y Propietarios">
                        <a
                            href="{{ route('app.patients.index') }}"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition hover:opacity-85"
                            style="color: var(--text-secondary);"
                        >
                            <x-ui.icon name="heart" class="h-3.5 w-3.5" />
                            <span>Pacientes</span>
                        </a>
                        <a
                            href="{{ route('app.owners.index') }}"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition"
                            style="background: var(--brand-primary); color: #fff;"
                            aria-current="page"
                        >
                            <x-ui.icon name="users" class="h-3.5 w-3.5" />
                            <span>Propietarios</span>
                            <span class="px-1.5 py-0.2 rounded-full text-[10.5px] tabular-nums bg-white/20 text-white">{{ $owners->total() }}</span>
                        </a>
                    </nav>
                @endcan
                @can('patients.owners.manage')
                    <button type="button" onclick="openOwnerModal(null)" class="vetco-btn vetco-btn-primary text-xs min-h-[38px]">
                        + Nuevo Propietario
                    </button>
                @endcan
            </x-slot:actions>
        </x-ui.page-header>

        <form method="GET" action="{{ route('app.owners.index') }}" class="vetco-card p-3 grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-center">
            <div class="sm:col-span-5">
                <input type="search" name="q" value="{{ $search }}" class="vetco-input text-xs" placeholder="Buscar por nombre, teléfono, documento o correo...">
            </div>
            <div class="sm:col-span-2">
                <select name="portal" class="vetco-input text-xs">
                    <option value="">Todos (Portal)</option>
                    <option value="enabled" @selected($portalFilter === 'enabled')>Con Portal Activo</option>
                    <option value="disabled" @selected($portalFilter === 'disabled')>Sin Portal</option>
                </select>
            </div>
            <div class="sm:col-span-2">
                <select name="status" class="vetco-input text-xs" aria-label="Estado de propietarios">
                    <option value="active" @selected($statusFilter === 'active')>Activos</option>
                    <option value="inactive" @selected($statusFilter === 'inactive')>Inactivos</option>
                    <option value="all" @selected($statusFilter === 'all')>Todos</option>
                </select>
            </div>
            <div class="sm:col-span-3 flex gap-2">
                <button type="submit" class="vetco-btn vetco-btn-primary flex-1 text-xs min-h-[38px]">Filtrar</button>
                @if($search !== '' || $portalFilter !== '' || $statusFilter !== 'active')
                    <a href="{{ route('app.owners.index') }}" class="vetco-btn vetco-btn-outline text-xs min-h-[38px]">Limpiar</a>
                @endif
            </div>
        </form>

        <div class="vetco-card overflow-hidden">
            <div class="hidden md:block overflow-x-auto">
                <table class="vetco-table">
                    <thead>
                        <tr>
                            <th>Propietario</th>
                            <th>Contacto</th>
                            <th>Mascotas</th>
                            <th>Portal</th>
                            <th class="text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($owners as $owner)
                            <tr class="{{ $owner->is_active ? '' : 'opacity-75' }}">
                                <td>
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-bold text-sm">{{ $owner->full_name }}</span>
                                        @if(! $owner->is_active)
                                            <x-ui.badge tone="warning">Inactivo</x-ui.badge>
                                        @endif
                                    </div>
                                    <div class="text-[11px]" style="color: var(--text-muted);">{{ $owner->document_id ?: 'Sin documento' }}</div>
                                </td>
                                <td class="text-xs">
                                    <div class="font-medium">{{ $owner->phone }}</div>
                                    <div class="text-[11px]" style="color: var(--text-muted);">{{ $owner->email ?: 'Sin correo' }}</div>
                                </td>
                                <td>
                                    <div class="flex flex-wrap gap-1.5">
                                        @forelse($owner->patients as $pet)
                                            <a
                                                href="{{ route('app.patients.show', $pet) }}"
                                                class="vetco-badge hover:underline"
                                                style="{{ $pet->is_active
                                                    ? 'background: var(--brand-primary-soft); color: var(--brand-primary-light);'
                                                    : 'background: var(--surface-elevated); color: var(--text-muted);' }}"
                                            >
                                                {{ $pet->name }} · {{ $pet->species }}@if(! $pet->is_active) (Inactiva)@endif
                                            </a>
                                        @empty
                                            <span class="text-xs" style="color: var(--text-muted);">Sin mascotas</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td>
                                    @if($owner->portal_enabled && $owner->is_active)
                                        <x-ui.badge tone="success">Activo</x-ui.badge>
                                    @elseif($owner->portal_enabled && ! $owner->is_active)
                                        <x-ui.badge tone="warning">Pausado</x-ui.badge>
                                    @else
                                        <x-ui.badge tone="neutral">Inactivo</x-ui.badge>
                                    @endif
                                </td>
                                <td class="text-right">
                                    @can('update', $owner)
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            <button type="button" class="vetco-btn vetco-btn-outline text-xs py-1 px-3 min-h-[32px]" onclick="openOwnerModal({{ Js::from([
                                                'url' => route('app.owners.update', $owner),
                                                'full_name' => $owner->full_name,
                                                'document_id' => $owner->document_id,
                                                'phone' => $owner->phone,
                                                'secondary_phone' => $owner->secondary_phone,
                                                'email' => $owner->email,
                                                'address' => $owner->address,
                                                'tax_id' => $owner->tax_id,
                                                'tax_name' => $owner->tax_name,
                                                'notes' => $owner->notes,
                                                'portal_enabled' => $owner->portal_enabled,
                                                'has_user' => $owner->user_id !== null,
                                            ]) }})">Editar</button>

                                            @if($owner->is_active && $owner->active_patients_count > 0)
                                                <button
                                                    type="button"
                                                    disabled
                                                    class="vetco-btn vetco-btn-outline text-xs py-1 px-2.5 min-h-[32px] opacity-40 cursor-not-allowed"
                                                    title="Desactiva primero sus {{ $owner->active_patients_count }} mascota(s) activa(s)"
                                                >
                                                    Desactivar
                                                </button>
                                            @else
                                                <form
                                                    method="POST"
                                                    action="{{ route('app.owners.toggle-status', $owner) }}"
                                                    data-confirm="{{ $owner->is_active ? '¿Marcar a '.$owner->full_name.' como inactivo? Su acceso al portal también se pausará.' : '¿Reactivar a '.$owner->full_name.'? Después podrás reactivar manualmente las mascotas que necesites.' }}"
                                                >
                                                    @csrf
                                                    @method('PATCH')
                                                    <button
                                                        type="submit"
                                                        class="vetco-btn {{ $owner->is_active ? 'vetco-btn-outline' : 'vetco-btn-primary' }} text-xs py-1 px-2.5 min-h-[32px]"
                                                        @if($owner->is_active) style="border-color: var(--status-danger); color: var(--status-danger);" @endif
                                                    >
                                                        {{ $owner->is_active ? 'Desactivar' : 'Reactivar' }}
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-sm" style="color: var(--text-muted);">No hay propietarios registrados con esos filtros.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="md:hidden divide-y" style="border-color: var(--border-subtle);">
                @forelse($owners as $owner)
                    <div class="p-4 space-y-2.5 {{ $owner->is_active ? '' : 'opacity-75' }}">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="flex items-center gap-1.5">
                                    <span class="font-semibold">{{ $owner->full_name }}</span>
                                    @if(! $owner->is_active)
                                        <x-ui.badge tone="warning">Inactivo</x-ui.badge>
                                    @endif
                                </div>
                                <div class="text-xs" style="color: var(--text-muted);">{{ $owner->phone }} · {{ $owner->email ?: 'Sin correo' }}</div>
                            </div>
                            <span class="vetco-badge" style="background: {{ $owner->portal_enabled && $owner->is_active ? 'var(--status-ok-bg)' : 'var(--surface-elevated)' }}; color: {{ $owner->portal_enabled && $owner->is_active ? 'var(--status-ok)' : 'var(--text-muted)' }};">
                                {{ $owner->portal_enabled ? ($owner->is_active ? 'Portal' : 'Portal pausado') : 'Sin portal' }}
                            </span>
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach($owner->patients as $pet)
                                <a
                                    href="{{ route('app.patients.show', $pet) }}"
                                    class="vetco-badge"
                                    style="{{ $pet->is_active
                                        ? 'background: var(--brand-primary-soft); color: var(--brand-primary-light);'
                                        : 'background: var(--surface-elevated); color: var(--text-muted);' }}"
                                >
                                    {{ $pet->name }}@if(! $pet->is_active) (Inactiva)@endif
                                </a>
                            @endforeach
                        </div>
                        @can('update', $owner)
                            <div class="grid grid-cols-2 gap-2">
                                <button type="button" class="vetco-btn vetco-btn-outline text-xs" onclick="openOwnerModal({{ Js::from([
                                    'url' => route('app.owners.update', $owner),
                                    'full_name' => $owner->full_name,
                                    'document_id' => $owner->document_id,
                                    'phone' => $owner->phone,
                                    'secondary_phone' => $owner->secondary_phone,
                                    'email' => $owner->email,
                                    'address' => $owner->address,
                                    'tax_id' => $owner->tax_id,
                                    'tax_name' => $owner->tax_name,
                                    'notes' => $owner->notes,
                                    'portal_enabled' => $owner->portal_enabled,
                                    'has_user' => $owner->user_id !== null,
                                ]) }})">Editar</button>

                                @if($owner->is_active && $owner->active_patients_count > 0)
                                    <button type="button" disabled class="vetco-btn vetco-btn-outline text-xs opacity-40 cursor-not-allowed" title="Desactiva primero sus mascotas activas">
                                        Desactivar
                                    </button>
                                @else
                                    <form
                                        method="POST"
                                        action="{{ route('app.owners.toggle-status', $owner) }}"
                                        data-confirm="{{ $owner->is_active ? '¿Marcar a '.$owner->full_name.' como inactivo?' : '¿Reactivar a '.$owner->full_name.'?' }}"
                                    >
                                        @csrf
                                        @method('PATCH')
                                        <button
                                            type="submit"
                                            class="vetco-btn {{ $owner->is_active ? 'vetco-btn-outline' : 'vetco-btn-primary' }} w-full text-xs"
                                            @if($owner->is_active) style="border-color: var(--status-danger); color: var(--status-danger);" @endif
                                        >
                                            {{ $owner->is_active ? 'Desactivar' : 'Reactivar' }}
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @endcan
                    </div>
                @empty
                    <div class="p-6 text-center text-sm" style="color: var(--text-muted);">Sin propietarios registrados.</div>
                @endforelse
            </div>

            @if($owners->hasPages())
                <div class="px-4 py-3 border-t" style="border-color: var(--border-subtle);">{{ $owners->links() }}</div>
            @endif
        </div>
    </div>

    <dialog id="modal-owner" class="vetco-dialog max-w-xl w-[calc(100%-2rem)]">
        <form id="form-owner" method="POST" action="{{ route('app.owners.store') }}" class="p-6 space-y-4">
            @csrf
            <input type="hidden" id="owner-method" name="_method" value="POST" disabled>
            <div class="flex items-center justify-between">
                <h3 id="modal-owner-title" class="text-lg font-bold">Nuevo Propietario</h3>
                <button type="button" onclick="this.closest('dialog').close()" class="text-sm px-2 py-1" style="color: var(--text-muted);">✕</button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold mb-1">Nombre completo *</label>
                    <input type="text" id="ow-name" name="full_name" required minlength="3" maxlength="180" class="vetco-input">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Teléfono / WhatsApp *</label>
                    <input type="tel" id="ow-phone" name="phone" required minlength="7" maxlength="30" class="vetco-input" placeholder="618 367 8303">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Documento / ID (INE / CURP)</label>
                    <input type="text" id="ow-doc" name="document_id" maxlength="50" class="vetco-input">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Correo electrónico</label>
                    <input type="email" id="ow-email" name="email" maxlength="150" class="vetco-input">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Teléfono secundario</label>
                    <input type="tel" id="ow-phone2" name="secondary_phone" maxlength="30" class="vetco-input">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold mb-1">Dirección</label>
                    <input type="text" id="ow-address" name="address" maxlength="255" class="vetco-input">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">RFC (opcional)</label>
                    <input type="text" id="ow-tax-id" name="tax_id" maxlength="30" class="vetco-input">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Razón social (opcional)</label>
                    <input type="text" id="ow-tax-name" name="tax_name" maxlength="200" class="vetco-input">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold mb-1">Notas internas</label>
                    <textarea id="ow-notes" name="notes" rows="2" class="vetco-input"></textarea>
                </div>
            </div>

            <div class="rounded-xl p-3.5 border space-y-2.5" style="background-color: var(--surface-subtle); border-color: var(--border-subtle);">
                <x-ui.toggle id="ow-portal" name="portal_enabled" label="Habilitar acceso al Portal de Propietarios" hint="Permite al dueño ver citas, vacunas y resúmenes autorizados." />
                <div>
                    <label class="block text-xs font-semibold mb-1">Contraseña del Portal <span id="ow-pass-hint" style="color: var(--text-muted);">(requerida al activar por primera vez)</span></label>
                    <input type="password" id="ow-portal-pass" name="portal_password" minlength="8" class="vetco-input" placeholder="Mínimo 8 caracteres">
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="this.closest('dialog').close()" class="vetco-btn vetco-btn-outline">Cancelar</button>
                <button type="submit" class="vetco-btn vetco-btn-primary">Guardar Propietario</button>
            </div>
        </form>
    </dialog>

    <script>
        function openOwnerModal(owner) {
            const form = document.getElementById('form-owner');
            const method = document.getElementById('owner-method');
            const title = document.getElementById('modal-owner-title');
            const passHint = document.getElementById('ow-pass-hint');

            if (owner) {
                title.textContent = 'Editar Propietario';
                form.action = owner.url;
                method.value = 'PUT';
                method.disabled = false;
                document.getElementById('ow-name').value = owner.full_name || '';
                document.getElementById('ow-phone').value = owner.phone || '';
                document.getElementById('ow-doc').value = owner.document_id || '';
                document.getElementById('ow-email').value = owner.email || '';
                document.getElementById('ow-phone2').value = owner.secondary_phone || '';
                document.getElementById('ow-address').value = owner.address || '';
                document.getElementById('ow-tax-id').value = owner.tax_id || '';
                document.getElementById('ow-tax-name').value = owner.tax_name || '';
                document.getElementById('ow-notes').value = owner.notes || '';
                document.getElementById('ow-portal').checked = Boolean(owner.portal_enabled);
                passHint.textContent = owner.has_user ? '(dejar vacío para conservar)' : '(requerida al activar)';
            } else {
                title.textContent = 'Nuevo Propietario';
                form.action = @js(route('app.owners.store'));
                method.disabled = true;
                form.reset();
                passHint.textContent = '(requerida al activar)';
            }
            document.getElementById('ow-portal-pass').value = '';
            document.getElementById('modal-owner').showModal();
        }
    </script>
@endsection
