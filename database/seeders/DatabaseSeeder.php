<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * The users created here, who start with the admin role (H24). The migration that loads the roles gives it to them
     * too, so that nobody is left out when it is deployed.
     *
     * @var list<string>
     */
    public const ADMIN_EMAILS = ['eddy.barranzuela@grupomacromar.com', 'richard.sanchez@grupomacromar.com'];

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        $this->call([IdentitySeeder::class, CompanySeeder::class, BranchSeeder::class, VehicleBodySeeder::class, ShippingLineSeeder::class, SecurityDeviceTypeSeeder::class, CertificationSectionDeviceSeeder::class, ShippingReportSectionSeeder::class, VesselSeeder::class, ContainerTypeSeeder::class, YardZoneSeeder::class, ProviderSeeder::class, GpsDeviceModelSeeder::class, RolesAndPermissionsSeeder::class]);

        User::firstOrCreate(
            [
                'email' => 'eddy.barranzuela@grupomacromar.com',
            ],
            [
                'name' => 'Eddy Barranzuela',
                'identity_id' => '1',
                'document_number' => '00000000',
                'branch_id' => Branch::query()
                    ->where('code', BranchSeeder::MAIN_BRANCH_CODE)
                    ->value('id'),
                'password' => bcrypt('12345678'),
            ]
        );

        User::firstOrCreate(
            [
                'email' => 'richard.sanchez@grupomacromar.com',
            ],
            [
                'name' => 'Richard Sanchez',
                'identity_id' => '2',
                'document_number' => '00000000',
                'branch_id' => Branch::query()
                    ->where('code', BranchSeeder::MAIN_BRANCH_CODE)
                    ->value('id'),
                'password' => bcrypt('12345678'),
            ]
        );

        RolesAndPermissionsSeeder::giveAdminRoleTo(self::ADMIN_EMAILS);

        // Off so that a fresh database starts without test data (asked by the user on 2026-11-25). To load it locally:
        // php artisan db:seed --class=LocalTestingSeeder
        // if (app()->isLocal()) {
        //     $this->call(LocalTestingSeeder::class);
        // }
    }
}
