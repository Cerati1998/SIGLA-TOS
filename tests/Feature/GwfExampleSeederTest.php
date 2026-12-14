<?php

namespace Tests\Feature;

use App\Enums\KitStatus;
use App\Models\Kit;
use App\Models\SecurityDevice;
use Database\Seeders\GwfExampleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GwfExampleSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_dispatches_the_twelve_kits_of_the_file_with_their_exact_devices(): void
    {
        $this->seed();

        $this->seed(GwfExampleSeeder::class);

        $this->assertSame(12, Kit::query()->where('status', KitStatus::Dispatched)->count());
        $kit = Kit::query()->where('pouch_code', 'SPJU019289')->firstOrFail();
        $this->assertSame('Maersk Line', $kit->shippingLine->name);
        $this->assertSame([
            '0886ANWB', 'CSP3733059B', 'CSP7891073F', 'GWF4641002H', 'PNB0645604', 'PQV0792015', 'SPJU019289',
            'WXG6414871', 'WXG6414872', 'WXG6414873', 'WXG6414874', 'WXG6414875', 'WXG6414876', 'WXG6414877',
            'WXG6414878', 'WXG6414879', 'WXG6414880', 'WXG6414881',
        ], $kit->devices->pluck('serial_number')->sort()->values()->all());
    }

    public function test_running_it_again_adds_nothing(): void
    {
        $this->seed();
        $this->seed(GwfExampleSeeder::class);
        $devices = SecurityDevice::query()->count();

        $this->seed(GwfExampleSeeder::class);

        $this->assertSame($devices, SecurityDevice::query()->count());
        $this->assertSame(12, Kit::query()->count());
    }
}
