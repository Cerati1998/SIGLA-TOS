<?php

namespace Database\Seeders;

use App\Enums\VesselType;
use App\Models\Vessel;
use Illuminate\Database\Seeder;

/**
 * The vessels the company already had in the table `naves` of SIGLA 1.0, given by the user on 2026-12-14 (H57). A vessel
 * that already exists with the same name is kept as it is, even if it was deactivated, so running it again adds nothing.
 * A vessel whose IMO number another vessel already has is left out, because the IMO number does not repeat.
 */
class VesselSeeder extends Seeder
{
    /**
     * Each vessel with its kind, its IMO number and its call sign, as SIGLA 1.0 keeps them. REGAL BAY goes without a call
     * sign: SIGLA 1.0 has 311907000, nine digits, which is not a call sign of up to seven letters and digits.
     *
     * @var list<array{name: string, type: VesselType, imo_number: string, call_sign: string|null}>
     */
    public const array VESSELS = [
        ['name' => 'ATLANTIC REEFER', 'type' => VesselType::Container, 'imo_number' => '9179256', 'call_sign' => 'D5FE2'],
        ['name' => 'ALBEMARLE ISLAND', 'type' => VesselType::Container, 'imo_number' => '9059602', 'call_sign' => 'C6LU3'],
        ['name' => 'BARRINGTON ISLAND', 'type' => VesselType::Container, 'imo_number' => '9059614', 'call_sign' => 'C6QK'],
        ['name' => 'DUNCAN ISLAND', 'type' => VesselType::Container, 'imo_number' => '9059638', 'call_sign' => 'C6JS'],
        ['name' => 'HELLAS STREAM', 'type' => VesselType::Container, 'imo_number' => '9015187', 'call_sign' => 'C6KD8'],
        ['name' => 'HOOD ISLAND', 'type' => VesselType::Container, 'imo_number' => '9059640', 'call_sign' => 'C6LU4'],
        ['name' => 'ITALIA STREAM', 'type' => VesselType::Container, 'imo_number' => '9030137', 'call_sign' => 'C6KD5'],
        ['name' => 'PACIFIC REEFER', 'type' => VesselType::Container, 'imo_number' => '9179268', 'call_sign' => 'PBBS'],
        ['name' => 'SWEDISH STREAM', 'type' => VesselType::Container, 'imo_number' => '9030149', 'call_sign' => 'C6KD4'],
        ['name' => 'CS SERVICE', 'type' => VesselType::Container, 'imo_number' => '9438482', 'call_sign' => '9V9398'],
        ['name' => 'ANNIE B', 'type' => VesselType::Container, 'imo_number' => '9253026', 'call_sign' => 'A8FR5'],
        ['name' => 'OCEANA', 'type' => VesselType::Container, 'imo_number' => '9634684', 'call_sign' => 'V2GK4'],
        ['name' => 'AS FELICIA', 'type' => VesselType::Container, 'imo_number' => '9395020', 'call_sign' => 'CQIY5'],
        ['name' => 'ECO MARIN', 'type' => VesselType::Container, 'imo_number' => '9959553', 'call_sign' => '9HA5802'],
        ['name' => 'HALSTED', 'type' => VesselType::Container, 'imo_number' => '9337262', 'call_sign' => 'A8LN3'],
        ['name' => 'DEL MONTE VALIANT', 'type' => VesselType::Container, 'imo_number' => '9869681', 'call_sign' => '3FMK8'],
        ['name' => 'BOX ENDURANCE', 'type' => VesselType::Container, 'imo_number' => '9733820', 'call_sign' => 'D5GM5'],
        ['name' => 'CONTSHIP CUP', 'type' => VesselType::Container, 'imo_number' => '9509803', 'call_sign' => '5BMJ3'],
        ['name' => 'X-PRESS MOY', 'type' => VesselType::Container, 'imo_number' => '9629419', 'call_sign' => '9V7939'],
        ['name' => 'JENS MAERSK', 'type' => VesselType::Container, 'imo_number' => '9215177', 'call_sign' => 'OYYK2'],
        ['name' => 'REGAL BAY', 'type' => VesselType::Bulk, 'imo_number' => '9053658', 'call_sign' => null],
        ['name' => 'ECO SIROCCO', 'type' => VesselType::Container, 'imo_number' => '1020617', 'call_sign' => '9HA6289'],
        ['name' => 'CHARLES ISLAND', 'type' => VesselType::Container, 'imo_number' => '9059626', 'call_sign' => 'C6JT'],
        ['name' => 'DEL MONTE HARVESTER', 'type' => VesselType::Container, 'imo_number' => '9869667', 'call_sign' => 'V7A4894'],
        ['name' => 'DEL MONTE PRIDE', 'type' => VesselType::Container, 'imo_number' => '9869693', 'call_sign' => 'V7A4893'],
    ];

    /**
     * Load the vessels that are missing.
     */
    public function run(): void
    {
        foreach (self::VESSELS as $vessel) {
            $name = Vessel::normalizeName($vessel['name']);

            if (Vessel::withTrashed()->where('name', $name)->orWhere('imo_number', $vessel['imo_number'])->exists()) {
                continue;
            }

            Vessel::query()->create([...$vessel, 'name' => $name]);
        }
    }
}
