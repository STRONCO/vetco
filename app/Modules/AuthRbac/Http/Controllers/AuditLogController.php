<?php

namespace App\Modules\AuthRbac\Http\Controllers;

use App\Core\Context\ClinicContext;
use App\Core\Services\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\AuthRbac\Models\AuditLog;
use App\Modules\AuthRbac\Models\Clinic;
use App\Modules\AuthRbac\Support\AuditLogPresenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogController extends Controller
{
    public function index(Request $request, ClinicContext $context): View
    {
        abort_unless($request->user()->can('core.audit.view'), 403);

        $clinicId = (int) $context->clinicId();
        $filters = $this->extractFilters($request);
        $categories = AuditLogPresenter::categories();

        $query = $this->buildFilteredQuery($clinicId, $filters);

        $logs = (clone $query)
            ->with('user:id,name,email')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $presentedLogs = $logs->getCollection()->map(static function (AuditLog $log): array {
            $meta = AuditLogPresenter::present($log);

            return [
                'id' => $log->id,
                'created_at' => $log->created_at?->format('d/m/Y H:i:s') ?? '—',
                'event_code' => $log->event,
                'event_label' => $meta['event_label'],
                'event_tone' => $meta['event_tone'],
                'user_name' => $log->user?->name ?? 'Sistema',
                'user_email' => $log->user?->email ?? '',
                'entity_label' => $meta['entity_label'],
                'entity_url' => $meta['entity_url'],
                'changes' => $meta['changes'],
                'ip_address' => $log->ip_address ?? '—',
            ];
        });

        $staffUsers = User::query()
            ->where('default_clinic_id', $clinicId)
            ->where('user_type', 'staff')
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        $totalAuditCount = AuditLog::query()->where('clinic_id', $clinicId)->count();

        $hasFilters = $filters['search'] !== ''
            || $filters['category'] !== ''
            || $filters['user_id'] > 0
            || $filters['date_from'] !== ''
            || $filters['date_to'] !== '';

        return view('modules.auth.audit.index', [
            'logs' => $logs,
            'presentedLogs' => $presentedLogs,
            'categories' => $categories,
            'staffUsers' => $staffUsers,
            'totalAuditCount' => $totalAuditCount,
            'search' => $filters['search'],
            'category' => $filters['category'],
            'userId' => $filters['user_id'],
            'dateFrom' => $filters['date_from'],
            'dateTo' => $filters['date_to'],
            'hasFilters' => $hasFilters,
            'canPrune' => $request->user()->can('core.clinic.manage'),
        ]);
    }

    public function export(Request $request, ClinicContext $context): StreamedResponse
    {
        abort_unless($request->user()->can('core.audit.view'), 403);

        $clinicId = (int) $context->clinicId();
        $pruneDays = (int) $request->integer('prune_days', 0);

        if ($pruneDays > 0) {
            abort_unless($request->user()->can('core.clinic.manage'), 403);
            $days = max(7, min(3650, $pruneDays));
            $cutoff = now()->subDays($days);
            $query = AuditLog::query()
                ->where('clinic_id', $clinicId)
                ->where('created_at', '<', $cutoff);
            $filename = sprintf('respaldo-auditoria-mayores-%dd-%s.csv', $days, now()->format('Y-m-d_Hi'));
        } else {
            $filters = $this->extractFilters($request);
            $query = $this->buildFilteredQuery($clinicId, $filters);
            $filename = sprintf('bitacora-auditoria-%s.csv', now()->format('Y-m-d_Hi'));
        }

        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'wb');
            if ($out === false) {
                return;
            }

            // BOM UTF-8 para compatibilidad directa con Excel en español
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'ID',
                'Fecha y Hora',
                'Evento',
                'Codigo Tecnico',
                'Usuario',
                'Correo',
                'Entidad',
                'Detalle / Cambios',
                'IP',
            ]);

            (clone $query)
                ->with('user:id,name,email')
                ->orderBy('id')
                ->chunk(500, static function ($chunk) use ($out): void {
                    foreach ($chunk as $log) {
                        $meta = AuditLogPresenter::present($log);
                        $changesText = collect($meta['changes'])
                            ->map(static function (array $ch): string {
                                if ($ch['old'] !== null && $ch['new'] !== null) {
                                    return "{$ch['field']}: {$ch['old']} -> {$ch['new']}";
                                }

                                return "{$ch['field']}: ".($ch['new'] ?? $ch['old'] ?? '');
                            })
                            ->implode(' | ');

                        fputcsv($out, [
                            $log->id,
                            $log->created_at?->format('d/m/Y H:i:s') ?? '',
                            $meta['event_label'],
                            $log->event,
                            $log->user?->name ?? 'Sistema',
                            $log->user?->email ?? '',
                            $meta['entity_label'],
                            $changesText,
                            $log->ip_address ?? '',
                        ]);
                    }
                });

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function prunePreview(Request $request, ClinicContext $context): JsonResponse
    {
        abort_unless($request->user()->can('core.audit.view') && $request->user()->can('core.clinic.manage'), 403);

        $validated = $request->validate([
            'days' => ['required', 'integer', 'min:7', 'max:3650'],
        ]);

        $clinicId = (int) $context->clinicId();
        $days = (int) $validated['days'];
        $cutoff = now()->subDays($days);

        $baseQuery = AuditLog::query()
            ->where('clinic_id', $clinicId)
            ->where('created_at', '<', $cutoff);

        $count = (clone $baseQuery)->count();
        $oldest = $count > 0 ? (clone $baseQuery)->min('created_at') : null;
        $newest = $count > 0 ? (clone $baseQuery)->max('created_at') : null;

        return response()->json([
            'days' => $days,
            'count' => $count,
            'cutoff_label' => $cutoff->format('d/m/Y H:i'),
            'oldest_label' => $oldest ? Carbon::parse($oldest)->format('d/m/Y H:i') : null,
            'newest_label' => $newest ? Carbon::parse($newest)->format('d/m/Y H:i') : null,
            'export_url' => route('app.audit.export', ['prune_days' => $days]),
        ]);
    }

    public function prune(Request $request, ClinicContext $context, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($request->user()->can('core.audit.view') && $request->user()->can('core.clinic.manage'), 403);

        $validated = $request->validate([
            'days' => ['required', 'integer', 'min:7', 'max:3650'],
        ], [
            'days.min' => 'Por seguridad debes conservar al menos los últimos 7 días de auditoría.',
        ]);

        $clinicId = (int) $context->clinicId();
        $days = (int) $validated['days'];
        $cutoff = now()->subDays($days);

        $deleted = AuditLog::query()
            ->where('clinic_id', $clinicId)
            ->where('created_at', '<', $cutoff)
            ->delete();

        if ($deleted > 0) {
            $clinic = Clinic::query()->find($clinicId);
            if ($clinic !== null) {
                $auditLogger->log(
                    'audit.pruned',
                    $clinic,
                    newValues: [
                        'registros_eliminados' => $deleted,
                        'anteriores_a' => $cutoff->format('d/m/Y H:i'),
                        'dias_conservados' => $days,
                    ],
                    clinicId: $clinicId
                );
            }
        }

        return redirect()
            ->route('app.audit.index')
            ->with('toast', [
                'type' => 'success',
                'message' => $deleted > 0
                    ? "Se depuraron {$deleted} registros anteriores al {$cutoff->format('d/m/Y H:i')}."
                    : "No había registros anteriores al {$cutoff->format('d/m/Y H:i')} para depurar.",
            ]);
    }

    /**
     * @return array{search: string, category: string, user_id: int, date_from: string, date_to: string}
     */
    private function extractFilters(Request $request): array
    {
        $categories = AuditLogPresenter::categories();
        $category = trim((string) $request->string('category'));
        if ($category !== '' && ! array_key_exists($category, $categories)) {
            $category = '';
        }

        return [
            'search' => trim((string) $request->string('q', (string) $request->string('event'))),
            'category' => $category,
            'user_id' => max(0, (int) $request->integer('user_id', 0)),
            'date_from' => $this->sanitizeDate((string) $request->string('date_from')),
            'date_to' => $this->sanitizeDate((string) $request->string('date_to')),
        ];
    }

    /**
     * @param  array{search: string, category: string, user_id: int, date_from: string, date_to: string}  $filters
     * @return Builder<AuditLog>
     */
    private function buildFilteredQuery(int $clinicId, array $filters): Builder
    {
        return AuditLog::query()
            ->where('clinic_id', $clinicId)
            ->when($filters['category'] !== '', function (Builder $query) use ($filters): void {
                $prefixes = AuditLogPresenter::eventPrefixesForCategory($filters['category']);
                if ($prefixes !== []) {
                    $query->where(function (Builder $sub) use ($prefixes): void {
                        foreach ($prefixes as $prefix) {
                            $sub->orWhere('event', 'like', $prefix.'%');
                        }
                    });
                }
            })
            ->when($filters['user_id'] > 0, fn (Builder $q) => $q->where('user_id', $filters['user_id']))
            ->when($filters['search'] !== '', function (Builder $query) use ($filters): void {
                $like = '%'.mb_strtolower($filters['search']).'%';
                $query->where(function (Builder $sub) use ($like): void {
                    $sub->whereRaw('LOWER(event) LIKE ?', [$like])
                        ->orWhereRaw("LOWER(COALESCE(ip_address, '')) LIKE ?", [$like])
                        ->orWhereRaw("LOWER(COALESCE(auditable_type, '')) LIKE ?", [$like])
                        ->orWhereHas('user', function (Builder $u) use ($like): void {
                            $u->whereRaw('LOWER(name) LIKE ?', [$like])
                                ->orWhereRaw('LOWER(email) LIKE ?', [$like]);
                        });
                });
            })
            ->when($filters['date_from'] !== '', fn (Builder $q) => $q->whereDate('created_at', '>=', $filters['date_from']))
            ->when($filters['date_to'] !== '', fn (Builder $q) => $q->whereDate('created_at', '<=', $filters['date_to']));
    }

    private function sanitizeDate(string $value): string
    {
        $trimmed = trim($value);
        if ($trimmed === '' || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed)) {
            return '';
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $trimmed)?->toDateString() ?? '';
        } catch (\Throwable) {
            return '';
        }
    }
}
