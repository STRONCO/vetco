@extends('layouts.app')

@section('title', 'Roles y Permisos (RBAC)')
@section('page_title', 'Roles y Permisos (RBAC)')

@section('content')
    @php
        $totalStaffPermissions = collect($permissionGroups)
            ->except('portal')
            ->sum(fn (array $g): int => count($g['permissions']));
    @endphp

    <div class="space-y-6">
        <x-ui.page-header
            title="Matriz Modular de Roles y Permisos"
            subtitle="Asigna o ajusta permisos por módulo para cada rol de la clínica. Cada modificación queda registrada en la bitácora de auditoría."
        >
            <x-slot:actions>
                <a href="{{ route('app.users.index') }}" class="vetco-btn vetco-btn-outline text-xs">
                    <x-ui.icon name="staff" class="h-4 w-4" />
                    <span>Ver Personal y Usuarios</span>
                </a>
            </x-slot:actions>
        </x-ui.page-header>

        <div class="space-y-4">
            @foreach($roles as $role)
                @php
                    $def = $roleDefinitions[$role->name] ?? ['label' => $role->name, 'description' => '', 'staff' => true];
                    $assigned = $role->permissions->pluck('name')->all();
                    $isSuperAdmin = $role->name === \App\Modules\AuthRbac\Support\RoleCatalog::SUPER_ADMIN;
                    $isOwner = $role->name === \App\Modules\AuthRbac\Support\RoleCatalog::OWNER;
                    $isLocked = $isSuperAdmin || $isOwner;
                    $visibleGroups = $isOwner
                        ? collect($permissionGroups)->only('portal')
                        : collect($permissionGroups)->except('portal');
                    $totalForRole = $isOwner ? 1 : $totalStaffPermissions;
                @endphp

                <details class="vetco-card overflow-hidden group" @if(! $isLocked && $loop->index < 3) open @endif>
                    <summary class="list-none cursor-pointer p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 transition hover:opacity-95" style="background: var(--surface-subtle);">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-sm sm:text-base font-extrabold">{{ $def['label'] }}</h3>
                                <code class="text-[11px] px-2 py-0.5 rounded-md border" style="background: var(--surface-card); border-color: var(--border-subtle);">{{ $role->name }}</code>
                                <x-ui.badge :tone="$isOwner ? 'info' : ($isSuperAdmin ? 'warning' : 'primary')">
                                    {{ count($assigned) }} / {{ $totalForRole }} permisos
                                </x-ui.badge>
                            </div>
                            <p class="text-xs mt-1" style="color: var(--text-muted);">{{ $def['description'] }}</p>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            @if($isSuperAdmin)
                                <x-ui.badge tone="warning">Protegido · Acceso Total</x-ui.badge>
                            @elseif($isOwner)
                                <x-ui.badge tone="info">Aislado · Solo Portal</x-ui.badge>
                            @else
                                <span class="text-xs font-semibold" style="color: var(--brand-primary-light);">Configurar permisos ▾</span>
                            @endif
                        </div>
                    </summary>

                    <form method="POST" action="{{ route('app.roles.update', $role) }}" class="p-4 sm:p-5 border-t space-y-4" style="border-color: var(--border-subtle);" data-role-form>
                        @csrf
                        @method('PUT')

                        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3.5">
                            @foreach($visibleGroups as $moduleKey => $group)
                                @php
                                    $groupPermNames = array_keys($group['permissions']);
                                    $groupCheckedCount = count(array_intersect($groupPermNames, $assigned));
                                @endphp
                                <div class="rounded-xl p-3.5 border space-y-2.5" style="background-color: var(--surface-subtle); border-color: var(--border-subtle);" data-perm-group>
                                    <div class="flex items-center justify-between gap-2 pb-1.5 border-b" style="border-color: var(--border-subtle);">
                                        <div class="text-xs font-bold uppercase tracking-wider truncate" style="color: var(--brand-primary-light);">
                                            {{ $group['label'] }}
                                            <span class="font-normal opacity-75">({{ $groupCheckedCount }}/{{ count($groupPermNames) }})</span>
                                        </div>
                                        @unless($isLocked)
                                            <button
                                                type="button"
                                                data-toggle-group
                                                class="text-[11px] font-semibold hover:underline shrink-0 cursor-pointer"
                                                style="color: var(--text-secondary);"
                                            >
                                                {{ $groupCheckedCount === count($groupPermNames) ? 'Quitar' : 'Todos' }}
                                            </button>
                                        @endunless
                                    </div>
                                    <div class="space-y-2">
                                        @foreach($group['permissions'] as $permName => $permLabel)
                                            <label class="flex items-start gap-2.5 text-xs {{ $isLocked ? 'opacity-80' : 'cursor-pointer' }}">
                                                <input
                                                    type="checkbox"
                                                    name="permissions[]"
                                                    value="{{ $permName }}"
                                                    @checked(in_array($permName, $assigned, true))
                                                    @disabled($isLocked)
                                                    class="mt-0.5 h-4 w-4 rounded accent-blue-500 shrink-0"
                                                >
                                                <span class="leading-snug">{{ $permLabel }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        @unless($isLocked)
                            <div class="flex items-center justify-end gap-2 pt-2 border-t" style="border-color: var(--border-subtle);">
                                <button type="submit" data-loading-text="Guardando..." class="vetco-btn vetco-btn-primary text-xs">
                                    Guardar permisos de {{ $def['label'] }}
                                </button>
                            </div>
                        @endunless
                    </form>
                </details>
            @endforeach
        </div>
    </div>

    <script>
        document.addEventListener('click', function (event) {
            const btn = event.target.closest('[data-toggle-group]');
            if (!btn) return;
            const group = btn.closest('[data-perm-group]');
            if (!group) return;
            const boxes = Array.from(group.querySelectorAll('input[type="checkbox"]:not(:disabled)'));
            const allChecked = boxes.every(function (cb) { return cb.checked; });
            boxes.forEach(function (cb) { cb.checked = !allChecked; });
            btn.textContent = allChecked ? 'Todos' : 'Quitar';
        });
    </script>
@endsection
