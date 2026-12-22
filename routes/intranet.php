<?php

use App\Enums\Permission;
use App\Http\Controllers\AvailableGpsDeviceOptionsController;
use App\Http\Controllers\BranchSessionController;
use App\Http\Controllers\BulkDispatchController;
use App\Http\Controllers\CertificationController;
use App\Http\Controllers\CertificationPhotoController;
use App\Http\Controllers\CheckpointController;
use App\Http\Controllers\CheckpointPhotoController;
use App\Http\Controllers\ClientOptionsController;
use App\Http\Controllers\DispatchedKitOptionsController;
use App\Http\Controllers\GpsDeviceController;
use App\Http\Controllers\GpsDeviceModelOptionsController;
use App\Http\Controllers\GpsDevicePhotoController;
use App\Http\Controllers\InspectionController;
use App\Http\Controllers\KitController;
use App\Http\Controllers\KitDispatchController;
use App\Http\Controllers\ProviderOptionsController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SecurityDeviceAnnouncementController;
use App\Http\Controllers\SecurityDeviceDiscardPhotoController;
use App\Http\Controllers\SecurityDeviceLotController;
use App\Http\Controllers\SecurityDeviceStockReportController;
use App\Http\Controllers\VesselOptionsController;
use App\Http\Controllers\WorkerOptionsController;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Middleware\PermissionMiddleware;

/**
 * The middleware that lets in only the users with one of these permissions (H24, criterion 8).
 */
$can = fn (Permission ...$permissions): string => PermissionMiddleware::using($permissions);

Route::middleware(['auth', 'verified'])->group(function () use ($can) {
    Route::view('dashboard', 'dashboard')->name('dashboard');

    Route::view('users', 'pages.users.index')->name('users.index')->middleware($can(Permission::UsersManage));

    Route::view('roles', 'pages.roles.index')->name('roles.index')->middleware($can(Permission::RolesManage));

    Route::view('roles/create', 'pages.roles.create')->name('roles.create')->middleware($can(Permission::RolesManage));

    Route::get('roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit')->middleware($can(Permission::RolesManage));

    Route::view('company', 'pages.company.edit')->name('company.edit')->middleware($can(Permission::CompanyManage));

    Route::view('branches', 'pages.branches.index')->name('branches.index')->middleware($can(Permission::BranchesManage));

    Route::get('branches/choose', [BranchSessionController::class, 'edit'])->name('branches.choose')->middleware($can(Permission::BranchesSwitch));

    Route::post('branches/{branch}/choose', [BranchSessionController::class, 'update'])->name('branches.switch')->middleware($can(Permission::BranchesSwitch));

    Route::view('shipping-lines', 'pages.shipping-lines.index')->name('shipping-lines.index')->middleware($can(Permission::ShippingLinesManage, Permission::ShippingLinesDeactivate));

    Route::view('vessels', 'pages.vessels.index')->name('vessels.index')->middleware($can(Permission::VesselsManage, Permission::VesselsDeactivate));

    Route::view('providers', 'pages.providers.index')->name('providers.index')->middleware($can(Permission::ProvidersManage, Permission::ProvidersDeactivate));

    Route::post('providers/options', ProviderOptionsController::class)->name('providers.options')->middleware($can(Permission::ProvidersManage, Permission::GpsDeviceModelsManage, Permission::GpsDevicesManage, Permission::GpsDevicesMaintenance, Permission::WorkersManage));

    Route::view('clients', 'pages.clients.index')->name('clients.index')->middleware($can(Permission::ClientsManage, Permission::ClientsDeactivate));

    Route::view('shippers', 'pages.shippers.index')->name('shippers.index')->middleware($can(Permission::ShippersManage, Permission::ShippersDeactivate));

    Route::view('workers', 'pages.workers.index')->name('workers.index')->middleware($can(Permission::WorkersManage, Permission::WorkersDeactivate));

    Route::view('yard-zones', 'pages.yard-zones.index')->name('yard-zones.index')->middleware($can(Permission::YardZonesManage, Permission::YardZonesDeactivate));

    Route::view('gps-device-models', 'pages.gps-device-models.index')->name('gps-device-models.index')->middleware($can(Permission::GpsDeviceModelsManage, Permission::GpsDeviceModelsDeactivate));

    Route::post('gps-device-models/options', GpsDeviceModelOptionsController::class)->name('gps-device-models.options')->middleware($can(Permission::GpsDevicesManage));

    Route::view('gps-devices', 'pages.gps-devices.index')->name('gps-devices.index')->middleware($can(Permission::GpsDevicesView));

    Route::view('gps-devices/removed', 'pages.gps-devices.removed')->name('gps-devices.removed')->middleware($can(Permission::GpsDevicesView));

    Route::view('gps-devices/movements', 'pages.gps-devices.movements')->name('gps-devices.movements')->middleware($can(Permission::GpsDevicesView));

    Route::get('gps-devices/{gpsDevice}', [GpsDeviceController::class, 'show'])->withTrashed()->whereNumber('gpsDevice')->name('gps-devices.show')->middleware($can(Permission::GpsDevicesView));

    Route::post('gps-devices/available-options', AvailableGpsDeviceOptionsController::class)->name('gps-devices.available-options')->middleware($can(Permission::KitDispatchesCreate, Permission::GpsDevicesReassign));

    Route::get('gps-devices/{gpsDevice}/photo', [GpsDevicePhotoController::class, 'show'])->withTrashed()->name('gps-devices.photo')->middleware($can(Permission::GpsDevicesView));

    Route::get('gps-devices/{gpsDevice}/photo/thumbnail', [GpsDevicePhotoController::class, 'thumbnail'])->withTrashed()->name('gps-devices.photo.thumbnail')->middleware($can(Permission::GpsDevicesView));

    Route::view('security-device-announcements', 'pages.security-device-announcements.index')->name('security-device-announcements.index')->middleware($can(Permission::AnnouncementsView));

    Route::view('security-device-announcements/create', 'pages.security-device-announcements.create')->name('security-device-announcements.create')->middleware($can(Permission::AnnouncementsCreate));

    Route::get('security-device-announcements/stock-report/pdf', [SecurityDeviceStockReportController::class, 'pdf'])->name('security-device-announcements.stock-report.pdf')->middleware($can(Permission::AnnouncementsStockReport));

    Route::get('security-device-announcements/stock-report/excel', [SecurityDeviceStockReportController::class, 'excel'])->name('security-device-announcements.stock-report.excel')->middleware($can(Permission::AnnouncementsStockReport));

    Route::get('security-device-announcements/{securityDeviceAnnouncement}', [SecurityDeviceAnnouncementController::class, 'show'])->name('security-device-announcements.show')->middleware($can(Permission::AnnouncementsView));

    Route::get('security-device-announcements/{securityDeviceAnnouncement}/edit', [SecurityDeviceAnnouncementController::class, 'edit'])->name('security-device-announcements.edit')->middleware($can(Permission::AnnouncementsUpdate));

    Route::get('security-device-announcements/{securityDeviceAnnouncement}/lots/create', [SecurityDeviceAnnouncementController::class, 'createLots'])->name('security-device-announcements.lots.create')->middleware($can(Permission::AnnouncementsCreate));

    Route::get('security-device-lots/{securityDeviceLot}', [SecurityDeviceLotController::class, 'show'])->name('security-device-lots.show')->middleware($can(Permission::AnnouncementsView));

    Route::get('security-device-lots/{securityDeviceLot}/edit', [SecurityDeviceLotController::class, 'edit'])->name('security-device-lots.edit')->middleware($can(Permission::AnnouncementsUpdate));

    Route::get('security-devices/{securityDevice}/discard-photo', [SecurityDeviceDiscardPhotoController::class, 'show'])->name('security-devices.discard-photo')->middleware($can(Permission::AnnouncementsView));

    Route::get('security-devices/{securityDevice}/discard-photo/thumbnail', [SecurityDeviceDiscardPhotoController::class, 'thumbnail'])->name('security-devices.discard-photo.thumbnail')->middleware($can(Permission::AnnouncementsView));

    Route::view('security-device-types', 'pages.security-device-types.index')->name('security-device-types.index')->middleware($can(Permission::SecurityDeviceTypesManage, Permission::SecurityDeviceTypesDeactivate));

    Route::view('kit-types', 'pages.kit-types.index')->name('kit-types.index')->middleware($can(Permission::KitTypesManage, Permission::KitTypesDeactivate));

    Route::view('kits', 'pages.kits.index')->name('kits.index')->middleware($can(Permission::KitsView));

    Route::view('kits/create', 'pages.kits.create')->name('kits.create')->middleware($can(Permission::KitsCreate));

    Route::get('kits/{kit}', [KitController::class, 'show'])->name('kits.show')->middleware($can(Permission::KitsView));

    Route::get('kits/{kit}/pdf', [KitController::class, 'pdf'])->name('kits.pdf')->middleware($can(Permission::KitsView));

    Route::view('kit-dispatches', 'pages.kit-dispatches.index')->name('kit-dispatches.index')->middleware($can(Permission::DispatchesView));

    Route::get('kit-dispatches/{kitDispatch}/pdf', [KitDispatchController::class, 'pdf'])->name('kit-dispatches.pdf')->middleware($can(Permission::DispatchesView));

    Route::view('bulk-dispatches', 'pages.bulk-dispatches.index')->name('bulk-dispatches.index')->middleware($can(Permission::DispatchesView));

    Route::get('bulk-dispatches/{bulkDispatch}', [BulkDispatchController::class, 'show'])->name('bulk-dispatches.show')->middleware($can(Permission::DispatchesView));

    Route::get('bulk-dispatches/{bulkDispatch}/pdf', [BulkDispatchController::class, 'pdf'])->name('bulk-dispatches.pdf')->middleware($can(Permission::DispatchesView));

    Route::post('kits/dispatched-options', DispatchedKitOptionsController::class)->name('kits.dispatched-options')->middleware($can(Permission::BulkDispatchesCreate));

    Route::post('clients/options', ClientOptionsController::class)->name('clients.options')->middleware($can(Permission::BulkDispatchesCreate));

    Route::post('workers/options', WorkerOptionsController::class)->name('workers.options')->middleware($can(Permission::KitDispatchesCreate, Permission::BulkDispatchesCreate));

    Route::view('vessel-calls', 'pages.vessel-calls.index')->name('vessel-calls.index')->middleware($can(Permission::VesselCallsManage));

    Route::post('vessels/options', VesselOptionsController::class)->name('vessels.options')->middleware($can(Permission::VesselCallsManage));

    Route::view('gate-out-requests', 'pages.gate-out-requests.index')->name('gate-out-requests.index')->middleware($can(Permission::GateOutRequestsView));

    Route::get('certifications', [CertificationController::class, 'index'])->name('certifications.index')->middleware($can(Permission::CertificationsStart, Permission::CertificationsInspect, Permission::CertificationsView));

    Route::view('certifications/create', 'pages.certifications.create')->name('certifications.create')->middleware($can(Permission::CertificationsStart));

    Route::view('certifications/list', 'pages.certifications.list')->name('certifications.list')->middleware($can(Permission::CertificationsView));

    Route::get('inspections/{type}', [InspectionController::class, 'index'])->whereIn('type', ['internal', 'external'])->name('inspections.index')->middleware($can(Permission::CertificationsInspect));

    Route::get('inspections/{type}/{certification}', [InspectionController::class, 'show'])->whereIn('type', ['internal', 'external'])->name('inspections.show')->middleware($can(Permission::CertificationsInspect));

    Route::post('certification-steps/{certificationStep}/photos', [CertificationPhotoController::class, 'store'])->name('certification-photos.store')->middleware([$can(Permission::CertificationsInspect), 'throttle:photo-uploads']);

    Route::get('certification-photos/{certificationPhoto}', [CertificationPhotoController::class, 'show'])->name('certification-photos.show')->middleware($can(Permission::CertificationsView, Permission::CertificationsInspect));

    Route::get('certification-photos/{certificationPhoto}/thumbnail', [CertificationPhotoController::class, 'thumbnail'])->name('certification-photos.thumbnail')->middleware($can(Permission::CertificationsView, Permission::CertificationsInspect));

    Route::view('checkpoints/pending', 'pages.checkpoints.pending')->name('checkpoints.pending')->middleware($can(Permission::CheckpointsRecord));

    Route::view('checkpoints', 'pages.checkpoints.index')->name('checkpoints.index')->middleware($can(Permission::CheckpointsView));

    Route::get('checkpoints/{checkpoint}/details', [CheckpointController::class, 'details'])->whereNumber('checkpoint')->name('checkpoints.details')->middleware($can(Permission::CheckpointsView));

    Route::get('checkpoints/{checkpoint}', [CheckpointController::class, 'show'])->whereNumber('checkpoint')->name('checkpoints.show')->middleware($can(Permission::CheckpointsRecord));

    Route::get('checkpoints/{checkpoint}/container-photo', [CheckpointPhotoController::class, 'container'])->name('checkpoints.container-photo')->middleware($can(Permission::CheckpointsView, Permission::CheckpointsRecord));

    Route::get('checkpoints/{checkpoint}/container-photo/thumbnail', [CheckpointPhotoController::class, 'containerThumbnail'])->name('checkpoints.container-photo.thumbnail')->middleware($can(Permission::CheckpointsView, Permission::CheckpointsRecord));

    Route::post('checkpoints/{checkpoint}/photos', [CheckpointPhotoController::class, 'store'])->whereNumber('checkpoint')->name('checkpoint-photos.store')->middleware([$can(Permission::CheckpointsRecord), 'throttle:photo-uploads']);

    Route::get('checkpoint-photos/{checkpointPhoto}', [CheckpointPhotoController::class, 'show'])->name('checkpoint-photos.show')->middleware($can(Permission::CheckpointsView, Permission::CheckpointsRecord));

    Route::get('checkpoint-photos/{checkpointPhoto}/thumbnail', [CheckpointPhotoController::class, 'thumbnail'])->name('checkpoint-photos.thumbnail')->middleware($can(Permission::CheckpointsView, Permission::CheckpointsRecord));

    Route::get('certifications/{certification}', [CertificationController::class, 'show'])->name('certifications.show')->middleware($can(Permission::CertificationsView));

    Route::view('reports/certifications', 'pages.reports.certifications')->name('reports.certifications')->middleware($can(Permission::ReportsCertificationsView));

    Route::view('reports/kit-dispatches', 'pages.reports.kit-dispatches')->name('reports.kit-dispatches')->middleware($can(Permission::ReportsKitDispatchesView));

    Route::get('certifications/{certification}/pdf', [CertificationController::class, 'pdf'])->name('certifications.pdf')->middleware($can(Permission::CertificationsView));

    Route::get('certifications/{certification}/photos', [CertificationController::class, 'photos'])->name('certifications.photos')->middleware($can(Permission::CertificationsDownloadPhotos));

    Route::view('certification-sections', 'pages.certification-sections.index')->name('certification-sections.index')->middleware($can(Permission::CertificationSectionsManage, Permission::CertificationSectionsDeactivate));

    Route::view('shipping-report-sections', 'pages.shipping-report-sections.index')->name('shipping-report-sections.index')->middleware($can(Permission::ShippingReportSectionsManage, Permission::ShippingReportSectionsDeactivate));

    Route::view('carriers', 'pages.carriers.index')->name('carriers.index')->middleware($can(Permission::CarriersManage, Permission::CarriersDeactivate));

    Route::view('vehicles', 'pages.vehicles.index')->name('vehicles.index')->middleware($can(Permission::VehiclesManage, Permission::VehiclesDeactivate));

    Route::view('vehicle-bodies', 'pages.vehicle-bodies.index')->name('vehicle-bodies.index')->middleware($can(Permission::VehicleBodiesManage, Permission::VehicleBodiesDeactivate));
});
