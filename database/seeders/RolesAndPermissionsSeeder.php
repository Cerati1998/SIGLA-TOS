<?php

namespace Database\Seeders;

use App\Enums\Permission as PermissionName;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * The roles and permissions of H24. It creates what is missing and gives a role its permissions only when it creates
 * that role, so it never overwrites what the admin changed on the roles screen (decision of the user of 2026-12-10).
 */
class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * The base roles, by key: their name and their initial permissions (the table of H24, approved on 2026-12-10).
     *
     * @var array<string, array{name: string, permissions: list<PermissionName>}>
     */
    public const ROLES = [
        'admin' => [
            'name' => 'Administrador',
            'permissions' => [
                PermissionName::DashboardView,
                PermissionName::ReportsCertificationsView,
                PermissionName::ReportsKitDispatchesView,
                PermissionName::AnnouncementsView,
                PermissionName::AnnouncementsStockReport,
                PermissionName::AnnouncementsCreate,
                PermissionName::AnnouncementsUpdate,
                PermissionName::LotsApprove,
                PermissionName::SecurityDevicesDiscard,
                PermissionName::SecurityDevicesSearch,
                PermissionName::KitsView,
                PermissionName::KitsCreate,
                PermissionName::KitTypesManage,
                PermissionName::KitTypesDeactivate,
                PermissionName::GpsDevicesView,
                PermissionName::GpsDevicesManage,
                PermissionName::GpsDevicesDeactivate,
                PermissionName::GpsDevicesCheckConnectivity,
                PermissionName::GpsDevicesConfirmReturn,
                PermissionName::GpsDevicesMaintenance,
                PermissionName::GpsDevicesReassign,
                PermissionName::GpsDevicesRemove,
                PermissionName::GpsDevicesReserve,
                PermissionName::DispatchesView,
                PermissionName::KitDispatchesCreate,
                PermissionName::BulkDispatchesCreate,
                PermissionName::CertificationsReopen,
                PermissionName::CertificationsAnnul,
                PermissionName::CertificationsView,
                PermissionName::CertificationsDownloadPhotos,
                PermissionName::CertificationsViewAll,
                PermissionName::VesselCallsManage,
                PermissionName::CheckpointsView,
                PermissionName::CheckpointsViewAll,
                PermissionName::ShippingLinesManage,
                PermissionName::ShippingLinesDeactivate,
                PermissionName::VesselsManage,
                PermissionName::VesselsDeactivate,
                PermissionName::ProvidersManage,
                PermissionName::ProvidersDeactivate,
                PermissionName::ClientsManage,
                PermissionName::ClientsDeactivate,
                PermissionName::ShippersManage,
                PermissionName::ShippersDeactivate,
                PermissionName::WorkersManage,
                PermissionName::WorkersDeactivate,
                PermissionName::YardZonesManage,
                PermissionName::YardZonesDeactivate,
                PermissionName::SecurityDeviceTypesManage,
                PermissionName::SecurityDeviceTypesDeactivate,
                PermissionName::GpsDeviceModelsManage,
                PermissionName::GpsDeviceModelsDeactivate,
                PermissionName::CertificationSectionsManage,
                PermissionName::CertificationSectionsDeactivate,
                PermissionName::ShippingReportSectionsManage,
                PermissionName::ShippingReportSectionsDeactivate,
                PermissionName::CarriersManage,
                PermissionName::CarriersDeactivate,
                PermissionName::VehiclesManage,
                PermissionName::VehiclesDeactivate,
                PermissionName::VehicleBodiesManage,
                PermissionName::VehicleBodiesDeactivate,
                PermissionName::DriversViewDocuments,
                PermissionName::WorkersViewDocuments,
                PermissionName::UsersManage,
                PermissionName::RolesManage,
                PermissionName::BranchesManage,
                PermissionName::BranchesSwitch,
                PermissionName::CompanyManage,
            ],
        ],
        'supervisor' => [
            'name' => 'Supervisor',
            'permissions' => [
                PermissionName::DashboardView,
                PermissionName::ReportsCertificationsView,
                PermissionName::ReportsKitDispatchesView,
                PermissionName::AnnouncementsView,
                PermissionName::AnnouncementsStockReport,
                PermissionName::AnnouncementsCreate,
                PermissionName::AnnouncementsUpdate,
                PermissionName::LotsApprove,
                PermissionName::SecurityDevicesDiscard,
                PermissionName::SecurityDevicesSearch,
                PermissionName::KitsView,
                PermissionName::KitsCreate,
                PermissionName::KitTypesManage,
                PermissionName::KitTypesDeactivate,
                PermissionName::GpsDevicesView,
                PermissionName::GpsDevicesManage,
                PermissionName::GpsDevicesDeactivate,
                PermissionName::GpsDevicesCheckConnectivity,
                PermissionName::GpsDevicesConfirmReturn,
                PermissionName::GpsDevicesMaintenance,
                PermissionName::GpsDevicesReassign,
                PermissionName::GpsDevicesRemove,
                PermissionName::GpsDevicesReserve,
                PermissionName::DispatchesView,
                PermissionName::KitDispatchesCreate,
                PermissionName::BulkDispatchesCreate,
                PermissionName::CertificationsReopen,
                PermissionName::CertificationsAnnul,
                PermissionName::CertificationsView,
                PermissionName::CertificationsDownloadPhotos,
                PermissionName::CertificationsViewAll,
                PermissionName::VesselCallsManage,
                PermissionName::CheckpointsView,
                PermissionName::CheckpointsViewAll,
                PermissionName::ProvidersManage,
                PermissionName::ClientsManage,
                PermissionName::ClientsDeactivate,
                PermissionName::ShippersManage,
                PermissionName::ShippersDeactivate,
                PermissionName::VesselsManage,
                PermissionName::VesselsDeactivate,
                PermissionName::SecurityDeviceTypesManage,
                PermissionName::GpsDeviceModelsManage,
                PermissionName::CertificationSectionsManage,
                PermissionName::CertificationSectionsDeactivate,
                PermissionName::ShippingReportSectionsManage,
                PermissionName::ShippingReportSectionsDeactivate,
                PermissionName::CarriersManage,
                PermissionName::CarriersDeactivate,
                PermissionName::VehiclesManage,
                PermissionName::VehiclesDeactivate,
                PermissionName::VehicleBodiesManage,
                PermissionName::VehicleBodiesDeactivate,
                PermissionName::DriversViewDocuments,
                PermissionName::WorkersViewDocuments,
            ],
        ],
        'warehouse' => [
            'name' => 'Usuario de bodega',
            'permissions' => [
                PermissionName::ReportsKitDispatchesView,
                PermissionName::AnnouncementsView,
                PermissionName::AnnouncementsStockReport,
                PermissionName::AnnouncementsCreate,
                PermissionName::AnnouncementsUpdate,
                PermissionName::LotsApprove,
                PermissionName::SecurityDevicesDiscard,
                PermissionName::SecurityDevicesSearch,
                PermissionName::KitsView,
                PermissionName::KitsCreate,
                PermissionName::KitTypesManage,
                PermissionName::KitTypesDeactivate,
                PermissionName::GpsDevicesView,
                PermissionName::GpsDevicesManage,
                PermissionName::GpsDevicesDeactivate,
                PermissionName::GpsDevicesCheckConnectivity,
                PermissionName::GpsDevicesConfirmReturn,
                PermissionName::GpsDevicesMaintenance,
                PermissionName::GpsDevicesReassign,
                PermissionName::GpsDevicesRemove,
                PermissionName::GpsDevicesReserve,
                PermissionName::DispatchesView,
                PermissionName::KitDispatchesCreate,
                PermissionName::BulkDispatchesCreate,
                PermissionName::SecurityDeviceTypesManage,
                PermissionName::GpsDeviceModelsManage,
            ],
        ],
        'certified_inspector' => [
            'name' => 'Inspector certificado',
            'permissions' => [
                PermissionName::GateOutRequestsView,
                PermissionName::CertificationsStart,
                PermissionName::CertificationsInspect,
                PermissionName::CertificationsReplaceDevice,
                PermissionName::CertificationsClose,
                PermissionName::CertificationsConfirmGpsInstalled,
                PermissionName::CertificationsAnnul,
                PermissionName::CertificationsView,
                PermissionName::CertificationsDownloadPhotos,
            ],
        ],
        'checkpoint_inspector' => [
            'name' => 'Inspector checkpoint',
            'permissions' => [
                PermissionName::CheckpointsRecord,
                PermissionName::CheckpointsStartReinspection,
                PermissionName::CheckpointsView,
            ],
        ],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (PermissionName::cases() as $permission) {
            Permission::findOrCreate($permission->value, 'web');
        }

        foreach (self::ROLES as $key => $definition) {
            if (Role::query()->where('key', $key)->exists()) {
                continue;
            }

            $role = Role::query()->create(['key' => $key, 'name' => $definition['name'], 'guard_name' => 'web']);
            $role->givePermissionTo(array_map(fn (PermissionName $permission): string => $permission->value, $definition['permissions']));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Give the admin role to the users with these emails who have no role yet, so that nobody is left out.
     *
     * @param  list<string>  $emails
     */
    public static function giveAdminRoleTo(array $emails): void
    {
        $admin = Role::query()->where('key', Role::ADMIN)->firstOrFail();

        User::query()->whereIn('email', $emails)->whereDoesntHave('roles')->get()
            ->each(fn (User $user): User => $user->assignRole($admin));
    }
}
