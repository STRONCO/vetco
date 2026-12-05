<?php

namespace App\Core\Navigation;

use App\Core\Context\ClinicContext;
use App\Models\User;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\Grooming\Models\GroomingOrder;
use App\Modules\Hospitalization\Models\Hospitalization;
use App\Modules\Inventory\Models\Product;
use Illuminate\Support\Facades\Cache;

class NavigationRegistry
{
    private const COUNTS_TTL_SECONDS = 45;

    public function __construct(private readonly ClinicContext $context) {}

    public static function forgetCountsCache(int $clinicId, int $branchId): void
    {
        Cache::forget(self::countsCacheKey($clinicId, $branchId));
    }

    private static function countsCacheKey(int $clinicId, int $branchId): string
    {
        return sprintf('vetco:nav_counts:%d:%d:%s', $clinicId, $branchId, today()->toDateString());
    }

    /**
     * Construye dinámicamente los grupos y elementos del menú lateral
     * según los módulos activos y los permisos del usuario autenticado.
     *
     * @return list<array{label: string, items: list<array<string, mixed>>}>
     */
    public function sidebarGroups(User $user): array
    {
        $clinicId = (int) ($this->context->clinicId() ?? 0);
        $branchId = (int) ($this->context->branchId() ?? 0);

        $needsAnyCount = $user->can('appointments.view')
            || $user->can('hospitalization.view')
            || $user->can('grooming.orders.view')
            || $user->can('inventory.products.view');

        $counts = ($needsAnyCount && $clinicId > 0)
            ? Cache::remember(
                self::countsCacheKey($clinicId, $branchId),
                self::COUNTS_TTL_SECONDS,
                static function () use ($branchId): array {
                    return [
                        'today_appointments' => Appointment::query()
                            ->whereDate('scheduled_start', today())
                            ->whereIn('status', ['programada', 'confirmada', 'en_consulta'])
                            ->count(),
                        'admitted' => $branchId > 0
                            ? Hospitalization::query()
                                ->where('branch_id', $branchId)
                                ->where('status', 'admitted')
                                ->count()
                            : 0,
                        'active_grooming' => $branchId > 0
                            ? GroomingOrder::query()
                                ->where('branch_id', $branchId)
                                ->whereIn('status', ['scheduled', 'checked_in', 'in_progress', 'ready_for_pickup'])
                                ->count()
                            : 0,
                        'low_stock' => $branchId > 0
                            ? Product::query()
                                ->where('is_active', true)
                                ->where('track_inventory', true)
                                ->whereRaw(
                                    'COALESCE((SELECT SUM(quantity_on_hand) FROM product_batches WHERE product_batches.product_id = products.id AND product_batches.branch_id = ? AND product_batches.deleted_at IS NULL), 0) <= products.min_stock',
                                    [$branchId]
                                )
                                ->count()
                            : 0,
                    ];
                }
            )
            : ['today_appointments' => 0, 'admitted' => 0, 'active_grooming' => 0, 'low_stock' => 0];

        $todayAppointments = $user->can('appointments.view') ? (int) $counts['today_appointments'] : 0;
        $admittedCount = $user->can('hospitalization.view') ? (int) $counts['admitted'] : 0;
        $activeGroomingCount = $user->can('grooming.orders.view') ? (int) $counts['active_grooming'] : 0;
        $lowStockCount = $user->can('inventory.products.view') ? (int) $counts['low_stock'] : 0;

        $groups = [
            [
                'label' => 'Clínica',
                'items' => array_values(array_filter([
                    [
                        'label' => 'Panel de Control',
                        'route' => 'app.dashboard',
                        'active' => 'app.dashboard',
                        'icon' => 'dashboard',
                        'badge' => null,
                        'badge_tone' => 'primary',
                    ],
                    $user->can('appointments.view') ? [
                        'label' => 'Agenda y Citas',
                        'route' => 'app.appointments.index',
                        'active' => 'app.appointments.*',
                        'icon' => 'calendar',
                        'badge' => $todayAppointments > 0 ? (string) $todayAppointments : null,
                        'badge_tone' => 'primary',
                    ] : null,
                    $this->patientsNavItem($user),
                    $user->can('clinical.records.view') ? [
                        'label' => 'Historias Clínicas',
                        'route' => 'app.clinical.index',
                        'active' => 'app.clinical.*',
                        'icon' => 'file-medical',
                        'badge' => null,
                        'badge_tone' => 'neutral',
                    ] : null,
                    $user->can('hospitalization.view') ? [
                        'label' => 'Hospitalización',
                        'route' => 'app.hospitalization.index',
                        'active' => 'app.hospitalization.*',
                        'icon' => 'hospital',
                        'badge' => $admittedCount > 0 ? (string) $admittedCount : null,
                        'badge_tone' => 'primary',
                    ] : null,
                    $user->can('grooming.orders.view') ? [
                        'label' => 'Estética y Peluquería',
                        'route' => 'app.grooming.index',
                        'active' => 'app.grooming.*',
                        'icon' => 'scissors',
                        'badge' => $activeGroomingCount > 0 ? (string) $activeGroomingCount : null,
                        'badge_tone' => 'neutral',
                    ] : null,
                ])),
            ],
            [
                'label' => 'Farmacia y Caja',
                'items' => array_values(array_filter([
                    $user->can('inventory.products.view') ? [
                        'label' => 'Inventario y Farmacia',
                        'route' => 'app.inventory.index',
                        'active' => 'app.inventory.*',
                        'icon' => 'box',
                        'badge' => $lowStockCount > 0 ? (string) $lowStockCount : null,
                        'badge_tone' => 'warning',
                        'children' => array_values(array_filter([
                            [
                                'label' => 'Catálogo',
                                'route' => 'app.inventory.index',
                                'active' => 'app.inventory.index',
                            ],
                            $user->can('inventory.purchases.manage') ? [
                                'label' => 'Compras',
                                'route' => 'app.inventory.purchases',
                                'active' => 'app.inventory.purchases',
                            ] : null,
                            $user->can('inventory.kardex.view') ? [
                                'label' => 'Kardex',
                                'route' => 'app.inventory.kardex',
                                'active' => 'app.inventory.kardex',
                            ] : null,
                        ])),
                    ] : null,
                    ($user->can('billing.invoices.create') || $user->can('billing.cash_register.operate')) ? [
                        'label' => 'Punto de Venta (POS)',
                        'route' => $user->can('billing.invoices.create') ? 'app.billing.pos.index' : 'app.billing.cash.index',
                        'active' => ['app.billing.pos.*', 'app.billing.cash.index'],
                        'icon' => 'pos',
                        'badge' => null,
                        'badge_tone' => 'primary',
                        'children' => array_values(array_filter([
                            $user->can('billing.invoices.create') ? [
                                'label' => 'Cobrar (POS)',
                                'route' => 'app.billing.pos.index',
                                'active' => 'app.billing.pos.*',
                            ] : null,
                            $user->can('billing.cash_register.operate') ? [
                                'label' => 'Mi Caja (Turno Actual)',
                                'route' => 'app.billing.cash.index',
                                'active' => 'app.billing.cash.index',
                            ] : null,
                        ])),
                    ] : null,
                    ($user->can('billing.invoices.create') || $user->can('billing.reports.view') || $user->can('billing.cash_register.close_any')) ? [
                        'label' => 'Facturación y Ventas',
                        'route' => 'app.billing.invoices.index',
                        'active' => ['app.billing.invoices.*', 'app.billing.cash.history', 'app.billing.cash.show'],
                        'icon' => 'receipt',
                        'badge' => null,
                        'badge_tone' => 'neutral',
                        'children' => array_values(array_filter([
                            [
                                'label' => 'Comprobantes y Abonos',
                                'route' => 'app.billing.invoices.index',
                                'active' => ['app.billing.invoices.index', 'app.billing.invoices.show'],
                            ],
                            ($user->can('billing.reports.view') || $user->can('billing.cash_register.close_any')) ? [
                                'label' => 'Cortes de Caja',
                                'route' => 'app.billing.cash.history',
                                'active' => ['app.billing.cash.history', 'app.billing.cash.show'],
                            ] : null,
                        ])),
                    ] : null,
                ])),
            ],
            [
                'label' => 'Administración',
                'items' => array_values(array_filter([
                    [
                        'label' => 'Ajustes del Sistema',
                        'route' => 'app.settings.index',
                        'active' => 'app.settings.*',
                        'icon' => 'settings',
                        'badge' => null,
                        'badge_tone' => 'neutral',
                        'children' => array_values(array_filter([
                            [
                                'label' => 'Ajustes Generales',
                                'route' => 'app.settings.index',
                                'active' => 'app.settings.index',
                            ],
                            ($user->can('patients.patients.manage') || $user->can('core.clinic.manage')) ? [
                                'label' => 'Grabados de Especies',
                                'route' => 'app.settings.species-visuals.index',
                                'active' => 'app.settings.species-visuals.*',
                            ] : null,
                        ])),
                    ],
                    $user->can('core.users.manage') ? [
                        'label' => 'Personal y Usuarios',
                        'route' => 'app.users.index',
                        'active' => 'app.users.*',
                        'icon' => 'staff',
                        'badge' => null,
                        'badge_tone' => 'neutral',
                    ] : null,
                    $user->can('core.roles.manage') ? [
                        'label' => 'Roles y Permisos',
                        'route' => 'app.roles.index',
                        'active' => 'app.roles.*',
                        'icon' => 'shield',
                        'badge' => null,
                        'badge_tone' => 'neutral',
                    ] : null,
                    $user->can('core.audit.view') ? [
                        'label' => 'Bitácora Auditoría',
                        'route' => 'app.audit.index',
                        'active' => 'app.audit.*',
                        'icon' => 'activity',
                        'badge' => null,
                        'badge_tone' => 'neutral',
                    ] : null,
                ])),
            ],
        ];

        return array_values(array_filter($groups, static fn (array $g): bool => count($g['items']) > 0));
    }

    /**
     * Devuelve los elementos de sub-navegación (pestañas del sub-header) para el módulo activo.
     * Solo se muestra cuando hay al menos 2 sub-vistas disponibles para el usuario.
     *
     * @param  list<array{label: string, items: list<array<string, mixed>>}>  $navGroups
     * @return list<array{label: string, url: string, is_active: bool}>
     */
    public function activeSubNav(array $navGroups, \Illuminate\Http\Request $request): array
    {
        foreach ($navGroups as $group) {
            foreach ($group['items'] as $item) {
                if (! $request->routeIs($item['active']) || empty($item['children'])) {
                    continue;
                }

                $tabs = array_values(array_map(
                    static fn (array $child): array => [
                        'label' => (string) $child['label'],
                        'url' => route((string) $child['route']),
                        'is_active' => $request->routeIs($child['active']),
                    ],
                    $item['children']
                ));

                return count($tabs) > 1 ? $tabs : [];
            }
        }

        return [];
    }

    /**
     * Agrupa Pacientes y Propietarios en un solo menú con submenús según permisos.
     *
     * @return array<string, mixed>|null
     */
    private function patientsNavItem(User $user): ?array
    {
        $canPatients = $user->can('patients.patients.view');
        $canOwners = $user->can('patients.owners.view');

        if (! $canPatients && ! $canOwners) {
            return null;
        }

        if ($canPatients && $canOwners) {
            return [
                'label' => 'Pacientes y Propietarios',
                'route' => 'app.patients.index',
                'active' => ['app.patients.*', 'app.owners.*'],
                'icon' => 'heart',
                'badge' => null,
                'badge_tone' => 'neutral',
            ];
        }

        if ($canPatients) {
            return [
                'label' => 'Pacientes',
                'route' => 'app.patients.index',
                'active' => 'app.patients.*',
                'icon' => 'heart',
                'badge' => null,
                'badge_tone' => 'neutral',
            ];
        }

        return [
            'label' => 'Propietarios',
            'route' => 'app.owners.index',
            'active' => 'app.owners.*',
            'icon' => 'users',
            'badge' => null,
            'badge_tone' => 'neutral',
        ];
    }

    /**
     * Resuelve la ruta de regreso (fallback seguro) para la barra superior en cada vista.
     * Devuelve null en el Panel de Control principal.
     *
     * @return array{url: string, title: string}|null
     */
    public function backNavigationFor(\Illuminate\Http\Request $request): ?array
    {
        $routeName = $request->route()?->getName();

        if ($routeName === null || $routeName === 'app.dashboard') {
            return null;
        }

        if ($routeName === 'app.clinical.edit') {
            $record = $request->route('record');

            return [
                'url' => $record !== null
                    ? route('app.clinical.show', $record)
                    : route('app.clinical.index'),
                'title' => 'Volver a la Historia Clínica',
            ];
        }

        $parents = [
            'app.patients.show' => ['route' => 'app.patients.index', 'title' => 'Volver a Pacientes'],
            'app.clinical.create' => ['route' => 'app.clinical.index', 'title' => 'Volver a Historias Clínicas'],
            'app.clinical.show' => ['route' => 'app.clinical.index', 'title' => 'Volver a Historias Clínicas'],
            'app.hospitalization.show' => ['route' => 'app.hospitalization.index', 'title' => 'Volver al Tablero'],
            'app.grooming.show' => ['route' => 'app.grooming.index', 'title' => 'Volver a Estética'],
            'app.grooming.services.index' => ['route' => 'app.grooming.index', 'title' => 'Volver a Órdenes'],
            'app.inventory.kardex' => ['route' => 'app.inventory.index', 'title' => 'Volver a Inventario'],
            'app.inventory.purchases' => ['route' => 'app.inventory.index', 'title' => 'Volver a Inventario'],
            'app.billing.invoices.show' => ['route' => 'app.billing.invoices.index', 'title' => 'Volver a Facturación y Ventas'],
            'app.billing.cash.index' => ['route' => 'app.billing.pos.index', 'title' => 'Volver al Punto de Venta (POS)'],
            'app.billing.cash.history' => ['route' => 'app.billing.invoices.index', 'title' => 'Volver a Facturación y Ventas'],
            'app.billing.cash.show' => ['route' => 'app.billing.cash.history', 'title' => 'Volver a Cortes de Caja'],
            'app.settings.species-visuals.index' => ['route' => 'app.settings.index', 'title' => 'Volver a Ajustes'],
        ];

        if (isset($parents[$routeName])) {
            return [
                'url' => route($parents[$routeName]['route']),
                'title' => $parents[$routeName]['title'],
            ];
        }

        return [
            'url' => route('app.dashboard'),
            'title' => 'Volver al Panel de Control',
        ];
    }
}
