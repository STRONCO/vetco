@extends('layouts.app')

@section('title', 'Personal y Usuarios')
@section('page_title', 'Personal y Usuarios')

@section('content')
    <div class="space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-xl font-bold">Equipo de la Clínica</h2>
                <p class="text-sm" style="color: var(--text-muted);">Administra médicos veterinarios, recepción, estilistas y administradores con acceso RBAC.</p>
            </div>
            <button type="button" onclick="document.getElementById('modal-create-user').showModal()" class="vetco-btn vetco-btn-primary">
                + Nuevo Usuario
            </button>
        </div>

        <!-- Filtros -->
        <form method="GET" action="{{ route('app.users.index') }}" class="vetco-card p-4 grid grid-cols-1 sm:grid-cols-3 gap-3">
            <input
                type="search"
                name="q"
                value="{{ $search }}"
                class="vetco-input"
                placeholder="Buscar por nombre, correo o cédula..."
            >
            <select name="role" class="vetco-input">
                <option value="">Todos los roles</option>
                @foreach($staffRoles as $roleKey => $def)
                    <option value="{{ $roleKey }}" @selected($roleFilter === $roleKey)>{{ $def['label'] }}</option>
                @endforeach
            </select>
            <div class="flex gap-2">
                <button type="submit" class="vetco-btn vetco-btn-primary flex-1">Filtrar</button>
                @if($search !== '' || $roleFilter !== '')
                    <a href="{{ route('app.users.index') }}" class="vetco-btn vetco-btn-outline">Limpiar</a>
                @endif
            </div>
        </form>

        <!-- Tabla responsiva (escritorio) + Tarjetas (móvil) -->
        <div class="vetco-card overflow-hidden">
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="border-b text-xs uppercase tracking-wider" style="border-color: var(--border-subtle); color: var(--text-muted); background-color: var(--surface-subtle);">
                            <th class="px-4 py-3 font-semibold">Nombre / Correo</th>
                            <th class="px-4 py-3 font-semibold">Rol</th>
                            <th class="px-4 py-3 font-semibold">Sucursal</th>
                            <th class="px-4 py-3 font-semibold">Cédula / Especialidad</th>
                            <th class="px-4 py-3 font-semibold">Estado</th>
                            <th class="px-4 py-3 font-semibold text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y" style="border-color: var(--border-subtle);">
                        @forelse($users as $member)
                            @php $memberRole = $member->roles->first()?->name ?? ''; @endphp
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="font-semibold">{{ $member->name }}</div>
                                    <div class="text-xs" style="color: var(--text-muted);">{{ $member->email }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="vetco-badge" style="background: var(--brand-primary-soft); color: var(--brand-primary);">
                                        {{ \App\Modules\AuthRbac\Support\RoleCatalog::label($memberRole) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-xs">{{ $member->defaultBranch?->name ?? '—' }}</td>
                                <td class="px-4 py-3 text-xs">
                                    <div>{{ $member->professional_license ?: '—' }}</div>
                                    <div style="color: var(--text-muted);">{{ $member->specialty ?: '' }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    @if($member->is_active)
                                        <span class="vetco-badge" style="background: var(--status-ok-bg); color: var(--status-ok);">Activo</span>
                                    @else
                                        <span class="vetco-badge" style="background: var(--status-danger-bg); color: var(--status-danger);">Inactivo</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    @can('update', $member)
                                        <button
                                            type="button"
                                            class="vetco-btn vetco-btn-outline text-xs py-1 px-3 min-h-[34px]"
                                            onclick="openEditUserModal({{ Js::from([
                                                'id' => $member->id,
                                                'url' => route('app.users.update', $member),
                                                'name' => $member->name,
                                                'email' => $member->email,
                                                'phone' => $member->phone,
                                                'role' => $memberRole,
                                                'branch_id' => $member->default_branch_id,
                                                'professional_license' => $member->professional_license,
                                                'specialty' => $member->specialty,
                                                'is_active' => $member->is_active,
                                            ]) }})"
                                        >
                                            Editar
                                        </button>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-sm" style="color: var(--text-muted);">No se encontraron usuarios con esos filtros.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Vista Móvil (Tarjetas) -->
            <div class="md:hidden divide-y" style="border-color: var(--border-subtle);">
                @forelse($users as $member)
                    @php $memberRole = $member->roles->first()?->name ?? ''; @endphp
                    <div class="p-4 space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="font-semibold">{{ $member->name }}</div>
                                <div class="text-xs" style="color: var(--text-muted);">{{ $member->email }}</div>
                            </div>
                            <span class="vetco-badge" style="background: {{ $member->is_active ? 'var(--status-ok-bg)' : 'var(--status-danger-bg)' }}; color: {{ $member->is_active ? 'var(--status-ok)' : 'var(--status-danger)' }};">
                                {{ $member->is_active ? 'Activo' : 'Inactivo' }}
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="vetco-badge" style="background: var(--brand-primary-soft); color: var(--brand-primary);">
                                {{ \App\Modules\AuthRbac\Support\RoleCatalog::label($memberRole) }}
                            </span>
                            <span style="color: var(--text-muted);">{{ $member->defaultBranch?->name ?? '—' }}</span>
                            @if($member->professional_license)
                                <span style="color: var(--text-muted);">· {{ $member->professional_license }}</span>
                            @endif
                        </div>
                        @can('update', $member)
                            <button
                                type="button"
                                class="vetco-btn vetco-btn-outline w-full text-xs"
                                onclick="openEditUserModal({{ Js::from([
                                    'id' => $member->id,
                                    'url' => route('app.users.update', $member),
                                    'name' => $member->name,
                                    'email' => $member->email,
                                    'phone' => $member->phone,
                                    'role' => $memberRole,
                                    'branch_id' => $member->default_branch_id,
                                    'professional_license' => $member->professional_license,
                                    'specialty' => $member->specialty,
                                    'is_active' => $member->is_active,
                                ]) }})"
                            >
                                Editar usuario
                            </button>
                        @endcan
                    </div>
                @empty
                    <div class="p-6 text-center text-sm" style="color: var(--text-muted);">No se encontraron usuarios.</div>
                @endforelse
            </div>

            @if($users->hasPages())
                <div class="px-4 py-3 border-t" style="border-color: var(--border-subtle);">
                    {{ $users->links() }}
                </div>
            @endif
        </div>
    </div>

    <!-- Modal Crear Usuario -->
    <dialog id="modal-create-user" class="vetco-dialog max-w-lg w-[calc(100%-2rem)]">
        <form method="POST" action="{{ route('app.users.store') }}" class="p-6 space-y-4">
            @csrf
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-bold">Nuevo Miembro del Personal</h3>
                <button type="button" onclick="this.closest('dialog').close()" class="text-sm px-2 py-1" style="color: var(--text-muted);">✕</button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold mb-1">Nombre completo *</label>
                    <input type="text" name="name" required minlength="3" maxlength="150" class="vetco-input" placeholder="Dr. / Dra. Nombre Apellido">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Correo electrónico *</label>
                    <input type="email" name="email" required maxlength="150" class="vetco-input" placeholder="medico@vetco.mx">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Teléfono</label>
                    <input type="tel" name="phone" maxlength="30" class="vetco-input" placeholder="618 367 8303">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Rol *</label>
                    <select name="role" required class="vetco-input">
                        @foreach($staffRoles as $roleKey => $def)
                            <option value="{{ $roleKey }}">{{ $def['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Sucursal *</label>
                    <select name="branch_id" required class="vetco-input">
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}">{{ $branch->name }} ({{ $branch->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Cédula / Matrícula</label>
                    <input type="text" name="professional_license" maxlength="60" class="vetco-input" placeholder="CED-8424819">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Especialidad</label>
                    <input type="text" name="specialty" maxlength="120" class="vetco-input" placeholder="Cirugía, Medicina Interna...">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Contraseña *</label>
                    <input type="password" name="password" required minlength="8" autocomplete="new-password" class="vetco-input" placeholder="Mín. 8 chars, Mayús + Núm">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Confirmar contraseña *</label>
                    <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" class="vetco-input">
                </div>
            </div>

            <input type="hidden" name="is_active" value="1">

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="this.closest('dialog').close()" class="vetco-btn vetco-btn-outline">Cancelar</button>
                <button type="submit" class="vetco-btn vetco-btn-primary">Guardar Usuario</button>
            </div>
        </form>
    </dialog>

    <!-- Modal Editar Usuario -->
    <dialog id="modal-edit-user" class="vetco-dialog max-w-lg w-[calc(100%-2rem)]">
        <form id="form-edit-user" method="POST" action="" class="p-6 space-y-4">
            @csrf
            @method('PUT')
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-bold">Editar Usuario</h3>
                <button type="button" onclick="this.closest('dialog').close()" class="text-sm px-2 py-1" style="color: var(--text-muted);">✕</button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold mb-1">Nombre completo *</label>
                    <input type="text" id="edit-name" name="name" required minlength="3" maxlength="150" class="vetco-input">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Correo electrónico *</label>
                    <input type="email" id="edit-email" name="email" required maxlength="150" class="vetco-input">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Teléfono</label>
                    <input type="tel" id="edit-phone" name="phone" maxlength="30" class="vetco-input">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Rol *</label>
                    <select id="edit-role" name="role" required class="vetco-input">
                        @foreach($staffRoles as $roleKey => $def)
                            <option value="{{ $roleKey }}">{{ $def['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Sucursal *</label>
                    <select id="edit-branch" name="branch_id" required class="vetco-input">
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}">{{ $branch->name }} ({{ $branch->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Cédula / Matrícula</label>
                    <input type="text" id="edit-license" name="professional_license" maxlength="60" class="vetco-input">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Especialidad</label>
                    <input type="text" id="edit-specialty" name="specialty" maxlength="120" class="vetco-input">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Nueva contraseña (opcional)</label>
                    <input type="password" id="edit-password" name="password" minlength="8" autocomplete="new-password" class="vetco-input" placeholder="Dejar vacío para conservar">
                    <p class="mt-1 text-[11px]" style="color: var(--text-muted);">Si la cambias: mín. 8 caracteres, mayúscula, minúscula y número.</p>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Confirmar contraseña</label>
                    <input type="password" id="edit-password-confirmation" name="password_confirmation" minlength="8" autocomplete="new-password" class="vetco-input" placeholder="Repite la nueva contraseña">
                </div>
            </div>

            <label class="flex items-center gap-2 text-sm cursor-pointer">
                <input type="checkbox" id="edit-active" name="is_active" value="1" class="h-4 w-4 accent-blue-500">
                <span>Cuenta activa</span>
            </label>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="this.closest('dialog').close()" class="vetco-btn vetco-btn-outline">Cancelar</button>
                <button type="submit" class="vetco-btn vetco-btn-primary">Guardar Cambios</button>
            </div>
        </form>
    </dialog>

    <script>
        function openEditUserModal(user) {
            const form = document.getElementById('form-edit-user');
            form.action = user.url;
            document.getElementById('edit-name').value = user.name || '';
            document.getElementById('edit-email').value = user.email || '';
            document.getElementById('edit-phone').value = user.phone || '';
            document.getElementById('edit-role').value = user.role || '';
            document.getElementById('edit-branch').value = user.branch_id || '';
            document.getElementById('edit-license').value = user.professional_license || '';
            document.getElementById('edit-specialty').value = user.specialty || '';
            document.getElementById('edit-password').value = '';
            document.getElementById('edit-password-confirmation').value = '';
            document.getElementById('edit-active').checked = Boolean(user.is_active);
            document.getElementById('modal-edit-user').showModal();
        }
    </script>
@endsection
