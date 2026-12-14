<?php

namespace Database\Seeders;

use App\Models\SecurityDeviceType;
use App\Models\ShippingReportSection;
use Illuminate\Database\Seeder;

/**
 * The sections of the shipping line report that the user gave on 2026-12-14 (H61, criterion 7), in their order and
 * with the type of device each one takes from the kit. A section that already exists with the same name is kept as it
 * is, even if it was deactivated, so running it again adds nothing. A section whose type is not in the catalog is left
 * out. The migration that creates the table runs it.
 */
class ShippingReportSectionSeeder extends Seeder
{
    /**
     * Each section, as the shipping line names it, with the name of its type of device.
     *
     * @var array<string, string>
     */
    public const array SECTIONS = [
        'Damper1 Superior' => 'Cinta de inspección',
        'Damper1 Inferior' => 'Cinta de inspección',
        'Damper2 Superior' => 'Cinta de inspección',
        'Damper2 Inferior' => 'Cinta de inspección',
        'Exterior Inferior 1' => 'Cinta de inspección',
        'Exterior Inferior/Centro 2' => 'Cinta de inspección',
        'Exterior Inferior 3 (Panel Eléctrico)' => 'Cinta de inspección',
        'Exterior Inferior 4 (Panel Eléctrico)' => 'Cinta de inspección',
        'Interior Superior Izquierdo' => 'Cinta de inspección',
        'Interior Centro' => 'Cinta de inspección',
        'Interior Inferior Derecho' => 'Cinta de inspección',
        'SELLO DE NAVIERA (CBP)' => 'Precinto de naviera',
        'SELLO DE NAVIERA (GWF)' => 'Precinto de naviera',
        'CINTA EMPTY (PNB)' => 'Cinta puerta empty',
        'CINTA FULL (PQV)' => 'Cinta puerta full',
        'SELLO PLASTICO (PLA)' => 'Sello plástico',
        'Bolsas de Seguridad (YMMF)' => 'Funda',
        'Precinto Vacio candado' => 'Sello botella',
        'Precinto Retorno Full Candado' => 'Sello botella',
    ];

    /**
     * Load the sections that are missing, at the end of the order.
     */
    public function run(): void
    {
        $types = SecurityDeviceType::withTrashed()->pluck('id', 'name');

        foreach (self::SECTIONS as $name => $typeName) {
            if (! $types->has($typeName) || ShippingReportSection::withTrashed()->where('name', $name)->exists()) {
                continue;
            }

            ShippingReportSection::query()->create([
                'name' => $name,
                'security_device_type_id' => $types[$typeName],
                'sort_order' => (int) ShippingReportSection::query()->max('sort_order') + 1,
            ]);
        }
    }
}
