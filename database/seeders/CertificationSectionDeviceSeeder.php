<?php

namespace Database\Seeders;

use App\Enums\CertificationSectionType;
use App\Models\CertificationSection;
use App\Models\SecurityDeviceType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * The security devices of each section of the catalog, as the sheet «SECCIONES INTERNAS-EXTERNAS BMK» says (column D of
 * its sheets INTERNA and EXTERNA), and what each checkpoint section of verification verifies (T145, asked by the user
 * on 2026-12-18). Its «PRECINTO VACÍO» is the plastic seal, and the pouch goes with the floor kit.
 *
 * It leaves the catalog exactly as the sheet says: a catalog section outside the list carries nothing, and a device
 * type the sheet does not name is removed. The sections the admin created are not touched. It does nothing while there
 * are no device types, as when the migrations of a new database run before its seeders.
 */
class CertificationSectionDeviceSeeder extends Seeder
{
    /**
     * The device types of each internal and external section, with how many of each. Their names are not repeated
     * between the internal and the external sections.
     *
     * @var array<string, array<string, int>>
     */
    public const array DEVICES = [
        'Kit de precintos en piso' => ['Funda' => 1, 'Cinta puerta full' => 1, 'Precinto de naviera' => 1],
        'Cintas de pared interna' => ['Cinta de inspección' => 3],
        'Puerta cerrada y panorámica' => ['Sello plástico' => 1],
        'Candado GPS' => ['Sello botella' => 1],
        'Cinta unión vacío' => ['Cinta puerta empty' => 1],
        'Evaporador lado derecho' => ['Cinta de inspección' => 2],
        'Evaporador lado izquierdo' => ['Cinta de inspección' => 2],
        'Ventilador' => ['Cinta de inspección' => 4],
    ];

    /**
     * The device types whose series a checkpoint section of verification shows. A verification outside the list
     * shows all the series of the sections it verifies.
     *
     * @var array<string, list<string>>
     */
    public const array VERIFIED_DEVICE_TYPES = [
        'Verificación de cinta de puerta' => ['Cinta puerta full'],
    ];

    /**
     * Apply the devices and the verifications, all or nothing.
     */
    public function run(): void
    {
        $deviceTypeIds = SecurityDeviceType::withTrashed()->pluck('id', 'name');

        if ($deviceTypeIds->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($deviceTypeIds): void {
            $this->applyDevices($deviceTypeIds->all());
            $this->applyVerifications($deviceTypeIds->all());
        });
    }

    /**
     * Give each internal and external section of the catalog the devices of the sheet, and none to the others.
     *
     * @param  array<string, int>  $deviceTypeIds
     */
    private function applyDevices(array $deviceTypeIds): void
    {
        $catalog = [
            CertificationSectionType::Internal->value => CertificationSectionCatalogSeeder::INTERNAL,
            CertificationSectionType::External->value => CertificationSectionCatalogSeeder::EXTERNAL,
        ];

        foreach ($catalog as $type => $names) {
            foreach ($names as $name) {
                $section = $this->find($name, CertificationSectionType::from($type));

                if ($section === null) {
                    continue;
                }

                $rows = [];

                foreach (self::DEVICES[$name] ?? [] as $deviceTypeName => $quantity) {
                    if (isset($deviceTypeIds[$deviceTypeName])) {
                        $rows[$deviceTypeIds[$deviceTypeName]] = ['quantity' => $quantity];
                    }
                }

                $section->securityDeviceTypes()->sync($rows);
            }
        }
    }

    /**
     * Link each checkpoint section of verification of the catalog with the sections it verifies and the device types
     * it shows.
     *
     * @param  array<string, int>  $deviceTypeIds
     */
    private function applyVerifications(array $deviceTypeIds): void
    {
        foreach (CertificationSectionCatalogSeeder::CHECKPOINT as $name => $verified) {
            $section = $this->find($name, CertificationSectionType::Checkpoint);

            if ($section === null || $verified === []) {
                continue;
            }

            $section->verifiedSections()->sync(array_values(array_filter(array_map(
                fn (array $link): ?int => $this->find($link[0], $link[1])?->id,
                $verified,
            ))));

            $section->verifiedDeviceTypes()->sync(array_values(array_intersect_key(
                $deviceTypeIds,
                array_flip(self::VERIFIED_DEVICE_TYPES[$name] ?? []),
            )));
        }
    }

    /**
     * Get the catalog section with the given name and type, even deactivated.
     */
    private function find(string $name, CertificationSectionType $type): ?CertificationSection
    {
        return CertificationSection::withTrashed()->where('name', $name)->where('type', $type)->first();
    }
}
