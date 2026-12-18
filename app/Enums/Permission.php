<?php

namespace App\Enums;

/**
 * The permissions of the intranet (H24). Each one is checked on screen with `@can` and again on the server. Its label
 * and its module are the ones of the permission table the user approved on 2026-12-10 (T117), shown on the roles screen.
 */
enum Permission: string
{
    case AnnouncementsView = 'announcements.view';
    case AnnouncementsCreate = 'announcements.create';
    case AnnouncementsUpdate = 'announcements.update';
    case AnnouncementsStockReport = 'announcements.stock-report';
    case LotsApprove = 'lots.approve';
    case SecurityDevicesDiscard = 'security-devices.discard';
    case SecurityDevicesSearch = 'security-devices.search';
    case KitsView = 'kits.view';
    case KitsCreate = 'kits.create';
    case KitTypesManage = 'kit-types.manage';
    case KitTypesDeactivate = 'kit-types.deactivate';
    case GpsDevicesView = 'gps-devices.view';
    case GpsDevicesManage = 'gps-devices.manage';
    case GpsDevicesDeactivate = 'gps-devices.deactivate';
    case GpsDevicesCheckConnectivity = 'gps-devices.check-connectivity';
    case GpsDevicesConfirmReturn = 'gps-devices.confirm-return';
    case GpsDevicesMaintenance = 'gps-devices.maintenance';
    case GpsDevicesReassign = 'gps-devices.reassign';
    case GpsDevicesRemove = 'gps-devices.remove';
    case GpsDevicesReserve = 'gps-devices.reserve';
    case DispatchesView = 'dispatches.view';
    case KitDispatchesCreate = 'kit-dispatches.create';
    case BulkDispatchesCreate = 'bulk-dispatches.create';
    case GateOutRequestsView = 'gate-out-requests.view';
    case CertificationsStart = 'certifications.start';
    case CertificationsInspect = 'certifications.inspect';
    case CertificationsReplaceDevice = 'certifications.replace-device';
    case CertificationsClose = 'certifications.close';
    case CertificationsConfirmGpsInstalled = 'certifications.confirm-gps-installed';
    case CertificationsReopen = 'certifications.reopen';
    case CertificationsAnnul = 'certifications.annul';
    case CertificationsView = 'certifications.view';
    case CertificationsViewAll = 'certifications.view-all';
    case CertificationsDownloadPhotos = 'certifications.download-photos';
    case VesselCallsManage = 'vessel-calls.manage';
    case CheckpointsRecord = 'checkpoints.record';
    case CheckpointsStartReinspection = 'checkpoints.start-reinspection';
    case CheckpointsView = 'checkpoints.view';
    case CheckpointsViewAll = 'checkpoints.view-all';
    case ShippingLinesManage = 'shipping-lines.manage';
    case ShippingLinesDeactivate = 'shipping-lines.deactivate';
    case VesselsManage = 'vessels.manage';
    case VesselsDeactivate = 'vessels.deactivate';
    case ProvidersManage = 'providers.manage';
    case ProvidersDeactivate = 'providers.deactivate';
    case ClientsManage = 'clients.manage';
    case ClientsDeactivate = 'clients.deactivate';
    case ShippersManage = 'shippers.manage';
    case ShippersDeactivate = 'shippers.deactivate';
    case WorkersManage = 'workers.manage';
    case WorkersDeactivate = 'workers.deactivate';
    case YardZonesManage = 'yard-zones.manage';
    case YardZonesDeactivate = 'yard-zones.deactivate';
    case SecurityDeviceTypesManage = 'security-device-types.manage';
    case SecurityDeviceTypesDeactivate = 'security-device-types.deactivate';
    case GpsDeviceModelsManage = 'gps-device-models.manage';
    case GpsDeviceModelsDeactivate = 'gps-device-models.deactivate';
    case CertificationSectionsManage = 'certification-sections.manage';
    case CertificationSectionsDeactivate = 'certification-sections.deactivate';
    case ShippingReportSectionsManage = 'shipping-report-sections.manage';
    case ShippingReportSectionsDeactivate = 'shipping-report-sections.deactivate';
    case CarriersManage = 'carriers.manage';
    case CarriersDeactivate = 'carriers.deactivate';
    case VehiclesManage = 'vehicles.manage';
    case VehiclesDeactivate = 'vehicles.deactivate';
    case VehicleBodiesManage = 'vehicle-bodies.manage';
    case VehicleBodiesDeactivate = 'vehicle-bodies.deactivate';
    case DriversViewDocuments = 'drivers.view-documents';
    case WorkersViewDocuments = 'workers.view-documents';
    case UsersManage = 'users.manage';
    case RolesManage = 'roles.manage';
    case BranchesManage = 'branches.manage';
    case BranchesSwitch = 'branches.switch';
    case CompanyManage = 'company.manage';
    case DashboardView = 'dashboard.view';
    case ReportsCertificationsView = 'reports.certifications.view';
    case ReportsKitDispatchesView = 'reports.kit-dispatches.view';

    /**
     * Get the text shown on the roles screen.
     */
    public function label(): string
    {
        return match ($this) {
            self::AnnouncementsView => 'Consultar los ingresos de dispositivos',
            self::AnnouncementsCreate => 'Registrar un ingreso de dispositivos',
            self::AnnouncementsUpdate => 'Modificar un ingreso y corregir sus lotes',
            self::AnnouncementsStockReport => 'Bajar el reporte de stock de dispositivos en PDF y Excel',
            self::LotsApprove => 'Aprobar un lote',
            self::SecurityDevicesDiscard => 'Descartar un dispositivo',
            self::SecurityDevicesSearch => 'Buscar un dispositivo por su número de serie',
            self::KitsView => 'Consultar kits',
            self::KitsCreate => 'Armar kits',
            self::KitTypesManage => 'Crear y modificar tipos de kit',
            self::KitTypesDeactivate => 'Desactivar o reactivar tipos de kit',
            self::GpsDevicesView => 'Consultar dispositivos GPS, con su ficha, sus movimientos y los retirados',
            self::GpsDevicesManage => 'Registrar y modificar dispositivos GPS',
            self::GpsDevicesDeactivate => 'Desactivar o reactivar dispositivos GPS',
            self::GpsDevicesCheckConnectivity => 'Probar si un GPS está reportando',
            self::GpsDevicesConfirmReturn => 'Confirmar el retorno de un candado a bodega',
            self::GpsDevicesMaintenance => 'Enviar un candado a mantenimiento y registrar su regreso',
            self::GpsDevicesReassign => 'Reasignar el candado de un kit despachado',
            self::GpsDevicesRemove => 'Retirar un candado desde el inventario',
            self::GpsDevicesReserve => 'Reservar un candado y liberar la reserva',
            self::DispatchesView => 'Consultar despachos',
            self::KitDispatchesCreate => 'Despachar kits, con su candado',
            self::BulkDispatchesCreate => 'Despachar dispositivos sueltos (a granel)',
            self::GateOutRequestsView => 'Consultar una solicitud de retiro',
            self::CertificationsStart => 'Iniciar una certificación',
            self::CertificationsInspect => 'Hacer la inspección interna y externa, también la de una reinspección',
            self::CertificationsReplaceDevice => 'Reemplazar un dispositivo del kit',
            self::CertificationsClose => 'Cerrar una certificación o una reinspección',
            self::CertificationsConfirmGpsInstalled => 'Confirmar que el candado quedó instalado',
            self::CertificationsReopen => 'Reabrir una certificación cerrada',
            self::CertificationsAnnul => 'Anular la asignación de un kit',
            self::CertificationsView => 'Consultar certificaciones, con su PDF, su reporte GPS y el mapa del candado',
            self::CertificationsViewAll => 'Ver las certificaciones de todos los inspectores',
            self::CertificationsDownloadPhotos => 'Descargar en un zip las fotos de una asignación',
            self::VesselCallsManage => 'Consultar, registrar y modificar anuncios de nave',
            self::CheckpointsRecord => 'Registrar el checkpoint de una unidad, con el retiro del candado',
            self::CheckpointsStartReinspection => 'Iniciar una reinspección desde el checkpoint',
            self::CheckpointsView => 'Consultar checkpoints',
            self::CheckpointsViewAll => 'Ver los checkpoints de todos los inspectores',
            self::ShippingLinesManage => 'Registrar y modificar líneas navieras',
            self::ShippingLinesDeactivate => 'Desactivar o reactivar líneas navieras',
            self::VesselsManage => 'Registrar y modificar naves',
            self::VesselsDeactivate => 'Desactivar o reactivar naves',
            self::ProvidersManage => 'Registrar y modificar proveedores',
            self::ProvidersDeactivate => 'Desactivar o reactivar proveedores',
            self::ClientsManage => 'Registrar y modificar clientes',
            self::ClientsDeactivate => 'Desactivar o reactivar clientes',
            self::ShippersManage => 'Registrar y modificar embarcadores',
            self::ShippersDeactivate => 'Desactivar o reactivar embarcadores',
            self::WorkersManage => 'Registrar y modificar trabajadores',
            self::WorkersDeactivate => 'Desactivar o reactivar trabajadores',
            self::YardZonesManage => 'Registrar y modificar zonas de patio',
            self::YardZonesDeactivate => 'Desactivar o reactivar zonas de patio',
            self::SecurityDeviceTypesManage => 'Registrar y modificar tipos de dispositivo de seguridad',
            self::SecurityDeviceTypesDeactivate => 'Desactivar o reactivar tipos de dispositivo de seguridad',
            self::GpsDeviceModelsManage => 'Registrar y modificar modelos de GPS',
            self::GpsDeviceModelsDeactivate => 'Desactivar o reactivar modelos de GPS',
            self::CertificationSectionsManage => 'Registrar y modificar secciones de certificación',
            self::CertificationSectionsDeactivate => 'Desactivar o reactivar secciones de certificación',
            self::ShippingReportSectionsManage => 'Consultar, registrar y modificar secciones de reporte naviera',
            self::ShippingReportSectionsDeactivate => 'Desactivar y reactivar secciones de reporte naviera',
            self::CarriersManage => 'Registrar y modificar transportistas y sus conductores',
            self::CarriersDeactivate => 'Desactivar o reactivar transportistas y sus conductores',
            self::VehiclesManage => 'Registrar y modificar vehículos',
            self::VehiclesDeactivate => 'Desactivar o reactivar vehículos',
            self::VehicleBodiesManage => 'Registrar y modificar carrocerías',
            self::VehicleBodiesDeactivate => 'Desactivar o reactivar carrocerías',
            self::DriversViewDocuments => 'Ver el DNI y el brevete de los conductores',
            self::WorkersViewDocuments => 'Ver el documento de identidad de los trabajadores',
            self::UsersManage => 'Gestionar usuarios',
            self::RolesManage => 'Gestionar roles',
            self::BranchesManage => 'Gestionar sucursales',
            self::BranchesSwitch => 'Cambiar de sucursal para trabajar en otra',
            self::CompanyManage => 'Modificar los datos de la empresa, incluida la retención de fotos y el plazo de certificación',
            self::DashboardView => 'Ver el dashboard de Inicio, con sus indicadores y gráficos',
            self::ReportsCertificationsView => 'Consultar y exportar el reporte de certificaciones',
            self::ReportsKitDispatchesView => 'Consultar y exportar el reporte de despachos de kits',
        };
    }

    /**
     * Get the module the permission is grouped in on the roles screen.
     */
    public function module(): string
    {
        return match ($this) {
            self::AnnouncementsView, self::AnnouncementsCreate, self::AnnouncementsUpdate, self::AnnouncementsStockReport, self::LotsApprove, self::SecurityDevicesDiscard, self::SecurityDevicesSearch => 'Bodega · Ingresos',
            self::KitsView, self::KitsCreate, self::KitTypesManage, self::KitTypesDeactivate => 'Bodega · Kits',
            self::GpsDevicesView, self::GpsDevicesManage, self::GpsDevicesDeactivate, self::GpsDevicesCheckConnectivity, self::GpsDevicesConfirmReturn, self::GpsDevicesMaintenance, self::GpsDevicesReassign, self::GpsDevicesRemove, self::GpsDevicesReserve => 'Bodega · Dispositivos GPS',
            self::DispatchesView, self::KitDispatchesCreate, self::BulkDispatchesCreate => 'Bodega · Despachos',
            self::GateOutRequestsView, self::CertificationsStart, self::CertificationsInspect, self::CertificationsReplaceDevice, self::CertificationsClose, self::CertificationsConfirmGpsInstalled, self::CertificationsReopen, self::CertificationsAnnul, self::CertificationsView, self::CertificationsViewAll, self::CertificationsDownloadPhotos, self::VesselCallsManage => 'Certificación · Inspección',
            self::CheckpointsRecord, self::CheckpointsStartReinspection, self::CheckpointsView, self::CheckpointsViewAll => 'Certificación · Checkpoint',
            self::ShippingLinesManage, self::ShippingLinesDeactivate, self::VesselsManage, self::VesselsDeactivate, self::ProvidersManage, self::ProvidersDeactivate, self::ClientsManage, self::ClientsDeactivate, self::ShippersManage, self::ShippersDeactivate, self::WorkersManage, self::WorkersDeactivate, self::YardZonesManage, self::YardZonesDeactivate, self::SecurityDeviceTypesManage, self::SecurityDeviceTypesDeactivate, self::GpsDeviceModelsManage, self::GpsDeviceModelsDeactivate, self::CertificationSectionsManage, self::CertificationSectionsDeactivate, self::ShippingReportSectionsManage, self::ShippingReportSectionsDeactivate, self::CarriersManage, self::CarriersDeactivate, self::VehiclesManage, self::VehiclesDeactivate, self::VehicleBodiesManage, self::VehicleBodiesDeactivate => 'Datos maestros',
            self::DriversViewDocuments, self::WorkersViewDocuments => 'Datos personales',
            self::UsersManage, self::RolesManage, self::BranchesManage, self::BranchesSwitch, self::CompanyManage => 'Administración',
            self::DashboardView, self::ReportsCertificationsView, self::ReportsKitDispatchesView => 'Reportes',
        };
    }
}
