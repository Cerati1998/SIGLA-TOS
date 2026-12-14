@use('App\Enums\Permission')

@php
    $links = [
        [
            'name' => 'Inicio',
            'icon' => 'home',
            'route' => route('intranet.dashboard'),
            'active' => request()->routeIs('intranet.dashboard'),
        ],
        ['header' => 'Bodega'],
        [
            'name' => 'Ingreso de lotes',
            'icon' => 'package',
            'route' => route('intranet.security-device-announcements.index'),
            'can' => Permission::AnnouncementsView->value,
            'active' => request()->routeIs('intranet.security-device-announcements.*', 'intranet.security-device-lots.*'),
        ],
        [
            'name' => 'Tipos de kit',
            'icon' => 'box',
            'route' => route('intranet.kit-types.index'),
            'can' => [Permission::KitTypesManage->value, Permission::KitTypesDeactivate->value],
            'active' => request()->routeIs('intranet.kit-types.*'),
        ],
        [
            'name' => 'Kits',
            'icon' => 'briefcase',
            'route' => route('intranet.kits.index'),
            'can' => Permission::KitsView->value,
            'active' => request()->routeIs('intranet.kits.*'),
        ],
        [
            'name' => 'Dispositivos GPS',
            'icon' => 'radio',
            'route' => route('intranet.gps-devices.index'),
            'can' => Permission::GpsDevicesView->value,
            'active' => request()->routeIs('intranet.gps-devices.*'),
        ],
        [
            'name' => 'Despachos',
            'icon' => 'send',
            'active' => request()->routeIs('intranet.kit-dispatches.*', 'intranet.bulk-dispatches.*'),
            'submenu' => [
                [
                    'name' => 'Kits',
                    'route' => route('intranet.kit-dispatches.index'),
                    'can' => Permission::DispatchesView->value,
                    'active' => request()->routeIs('intranet.kit-dispatches.*'),
                ],
                [
                    'name' => 'A granel',
                    'route' => route('intranet.bulk-dispatches.index'),
                    'can' => Permission::DispatchesView->value,
                    'active' => request()->routeIs('intranet.bulk-dispatches.*'),
                ],
            ],
        ],
        ['header' => 'Certificación'],
        [
            'name' => 'Solicitudes de retiro',
            'icon' => 'file-text',
            'route' => route('intranet.gate-out-requests.index'),
            'can' => Permission::GateOutRequestsView->value,
            'active' => request()->routeIs('intranet.gate-out-requests.*'),
        ],
        [
            'name' => 'Anuncios',
            'icon' => 'calendar',
            'route' => route('intranet.vessel-calls.index'),
            'can' => Permission::VesselCallsManage->value,
            'active' => request()->routeIs('intranet.vessel-calls.*'),
        ],
        [
            'name' => 'Inspección',
            'icon' => 'clipboard',
            'active' => request()->routeIs('intranet.certifications.*', 'intranet.inspections.*'),
            'submenu' => [
                [
                    'name' => 'Certificaciones',
                    'route' => route('intranet.certifications.index'),
                    'can' => [Permission::CertificationsStart->value, Permission::CertificationsInspect->value, Permission::CertificationsView->value],
                    'active' => request()->routeIs('intranet.certifications.*', 'intranet.inspections.*'),
                ],
            ],
        ],
        [
            'name' => 'Checkpoint',
            'icon' => 'check-square',
            'active' => request()->routeIs('intranet.checkpoints.*'),
            'submenu' => [
                [
                    'name' => 'Registrar checkpoint',
                    'route' => route('intranet.checkpoints.pending'),
                    'can' => Permission::CheckpointsRecord->value,
                    'active' => request()->routeIs('intranet.checkpoints.pending', 'intranet.checkpoints.show'),
                ],
                [
                    'name' => 'Checkpoints',
                    'route' => route('intranet.checkpoints.index'),
                    'can' => Permission::CheckpointsView->value,
                    'active' => request()->routeIs('intranet.checkpoints.index', 'intranet.checkpoints.details'),
                ],
            ],
        ],
        ['header' => 'Reportes'],
        [
            'name' => 'Certificaciones',
            'icon' => 'bar-chart-2',
            'route' => route('intranet.reports.certifications'),
            'can' => Permission::ReportsCertificationsView->value,
            'active' => request()->routeIs('intranet.reports.certifications'),
        ],
        [
            'name' => 'Despachos de kits',
            'icon' => 'bar-chart-2',
            'route' => route('intranet.reports.kit-dispatches'),
            'can' => Permission::ReportsKitDispatchesView->value,
            'active' => request()->routeIs('intranet.reports.kit-dispatches'),
        ],
        ['header' => 'Maestros'],
        [
            'name' => 'Líneas navieras',
            'icon' => 'anchor',
            'route' => route('intranet.shipping-lines.index'),
            'can' => [Permission::ShippingLinesManage->value, Permission::ShippingLinesDeactivate->value],
            'active' => request()->routeIs('intranet.shipping-lines.*'),
        ],
        [
            'name' => 'Naves',
            'icon' => 'navigation-2',
            'route' => route('intranet.vessels.index'),
            'can' => [Permission::VesselsManage->value, Permission::VesselsDeactivate->value],
            'active' => request()->routeIs('intranet.vessels.*'),
        ],
        [
            'name' => 'Terceros',
            'icon' => 'book',
            'active' => request()->routeIs('intranet.providers.*', 'intranet.clients.*', 'intranet.shippers.*'),
            'submenu' => [
                [
                    'name' => 'Proveedores',
                    'route' => route('intranet.providers.index'),
                    'can' => [Permission::ProvidersManage->value, Permission::ProvidersDeactivate->value],
                    'active' => request()->routeIs('intranet.providers.*'),
                ],
                [
                    'name' => 'Clientes',
                    'route' => route('intranet.clients.index'),
                    'can' => [Permission::ClientsManage->value, Permission::ClientsDeactivate->value],
                    'active' => request()->routeIs('intranet.clients.*'),
                ],
                [
                    'name' => 'Embarcadores',
                    'route' => route('intranet.shippers.index'),
                    'can' => [Permission::ShippersManage->value, Permission::ShippersDeactivate->value],
                    'active' => request()->routeIs('intranet.shippers.*'),
                ],
            ],
        ],
        [
            'name' => 'Trabajadores',
            'icon' => 'user-check',
            'route' => route('intranet.workers.index'),
            'can' => [Permission::WorkersManage->value, Permission::WorkersDeactivate->value],
            'active' => request()->routeIs('intranet.workers.*'),
        ],
        [
            'name' => 'Zonas de patio',
            'icon' => 'map',
            'route' => route('intranet.yard-zones.index'),
            'can' => [Permission::YardZonesManage->value, Permission::YardZonesDeactivate->value],
            'active' => request()->routeIs('intranet.yard-zones.*'),
        ],
        [
            'name' => 'Tipos de dispositivo',
            'icon' => 'shield',
            'route' => route('intranet.security-device-types.index'),
            'can' => [Permission::SecurityDeviceTypesManage->value, Permission::SecurityDeviceTypesDeactivate->value],
            'active' => request()->routeIs('intranet.security-device-types.*'),
        ],
        [
            'name' => 'Modelos GPS',
            'icon' => 'lock',
            'route' => route('intranet.gps-device-models.index'),
            'can' => [Permission::GpsDeviceModelsManage->value, Permission::GpsDeviceModelsDeactivate->value],
            'active' => request()->routeIs('intranet.gps-device-models.*'),
        ],
        [
            'name' => 'Secciones',
            'icon' => 'layers',
            'active' => request()->routeIs('intranet.certification-sections.*', 'intranet.shipping-report-sections.*'),
            'submenu' => [
                [
                    'name' => 'Certificación',
                    'route' => route('intranet.certification-sections.index'),
                    'can' => [Permission::CertificationSectionsManage->value, Permission::CertificationSectionsDeactivate->value],
                    'active' => request()->routeIs('intranet.certification-sections.*'),
                ],
                [
                    'name' => 'Reporte naviera',
                    'route' => route('intranet.shipping-report-sections.index'),
                    'can' => [Permission::ShippingReportSectionsManage->value, Permission::ShippingReportSectionsDeactivate->value],
                    'active' => request()->routeIs('intranet.shipping-report-sections.*'),
                ],
            ],
        ],
        [
            'name' => 'Transporte',
            'icon' => 'navigation',
            'active' => request()->routeIs('intranet.carriers.*','intranet.vehicles.*', 'intranet.vehicle-bodies.*'),
            'submenu' => [
                [
                    'name' => 'Transportistas',
                    'route' => route('intranet.carriers.index'),
                    'can' => [Permission::CarriersManage->value, Permission::CarriersDeactivate->value],
                    'active' => request()->routeIs('intranet.carriers.*'),
                ],
                [
                    'name' => 'Vehículos',
                    'route' => route('intranet.vehicles.index'),
                    'can' => [Permission::VehiclesManage->value, Permission::VehiclesDeactivate->value],
                    'active' => request()->routeIs('intranet.vehicles.*'),
                ],
                [
                    'name' => 'Carrocerías',
                    'route' => route('intranet.vehicle-bodies.index'),
                    'can' => [Permission::VehicleBodiesManage->value, Permission::VehicleBodiesDeactivate->value],
                    'active' => request()->routeIs('intranet.vehicle-bodies.*'),
                ],
            ],
        ],
        ['header' => 'Administración'],
        [
            'name' => 'Usuarios',
            'icon' => 'users',
            'route' => route('intranet.users.index'),
            'can' => Permission::UsersManage->value,
            'active' => request()->routeIs('intranet.users.*'),
        ],
        [
            'name' => 'Roles',
            'icon' => 'key',
            'route' => route('intranet.roles.index'),
            'can' => Permission::RolesManage->value,
            'active' => request()->routeIs('intranet.roles.*'),
        ],
        [
            'name' => 'Sucursales',
            'icon' => 'map-pin',
            'route' => route('intranet.branches.index'),
            'can' => Permission::BranchesManage->value,
            'active' => request()->routeIs('intranet.branches.*'),
        ],
        ['header' => 'Configuración'],
        [
            'name' => 'Empresa',
            'icon' => 'briefcase',
            'route' => route('intranet.company.edit'),
            'can' => Permission::CompanyManage->value,
            'active' => request()->routeIs('intranet.company.*'),
        ],
    ];
@endphp

<aside
    :data-open="menuOpen"
    aria-label="Menú principal"
    class="fixed top-header bottom-0 left-0 z-20 w-sidebar overflow-y-auto bg-brand transition-[width,translate] duration-300 ease-in-out md:group-data-collapsed/panel:w-sidebar-mini max-md:not-data-open:-translate-x-full"
>
    <nav class="flex flex-col gap-1.25 py-1.25">
        <x-panel.menu :links="$links" />
    </nav>
</aside>
