@extends('layouts.app')

@section('title', 'Bitácora de Auditoría')
@section('page_title', 'Bitácora de Auditoría')

@section('content')
    <div class="space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-xl font-bold">Registro Inmutable de Actividad</h2>
                <p class="text-sm" style="color: var(--text-muted);">Trazabilidad completa de accesos, cambios de roles, usuarios y operaciones críticas.</p>
            </div>
            <form method="GET" action="{{ route('app.audit.index') }}" class="flex gap-2">
                <input type="search" name="event" value="{{ $event }}" class="vetco-input max-w-xs" placeholder="Filtrar evento (ej. login, user)...">
                <button type="submit" class="vetco-btn vetco-btn-outline">Filtrar</button>
            </form>
        </div>

        <div class="vetco-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="border-b text-xs uppercase tracking-wider" style="border-color: var(--border-subtle); color: var(--text-muted); background-color: var(--surface-subtle);">
                            <th class="px-4 py-3">Fecha y Hora</th>
                            <th class="px-4 py-3">Evento</th>
                            <th class="px-4 py-3">Usuario</th>
                            <th class="px-4 py-3">Entidad</th>
                            <th class="px-4 py-3">IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y" style="border-color: var(--border-subtle);">
                        @forelse($logs as $log)
                            <tr>
                                <td class="px-4 py-3 text-xs tabular-nums whitespace-nowrap">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                                <td class="px-4 py-3">
                                    <span class="vetco-badge" style="background: var(--brand-primary-soft); color: var(--brand-primary);">{{ $log->event }}</span>
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    <div class="font-medium">{{ $log->user?->name ?? 'Sistema' }}</div>
                                    <div style="color: var(--text-muted);">{{ $log->user?->email ?? '' }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs font-mono">{{ class_basename($log->auditable_type) }} #{{ $log->auditable_id }}</td>
                                <td class="px-4 py-3 text-xs tabular-nums" style="color: var(--text-muted);">{{ $log->ip_address ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-sm" style="color: var(--text-muted);">Sin registros de auditoría.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($logs->hasPages())
                <div class="px-4 py-3 border-t" style="border-color: var(--border-subtle);">
                    {{ $logs->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
