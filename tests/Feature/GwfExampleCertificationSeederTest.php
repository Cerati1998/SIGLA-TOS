<?php

namespace Tests\Feature;

use App\Enums\KitStatus;
use App\Models\Certification;
use App\Models\Kit;
use Database\Seeders\GwfExampleCertificationSeeder;
use Database\Seeders\GwfExampleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GwfExampleCertificationSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_closes_the_twelve_certifications_of_the_file_without_photos(): void
    {
        $this->seed();
        $this->seed(GwfExampleSeeder::class);

        $this->seed(GwfExampleCertificationSeeder::class);

        $this->assertSame(12, Certification::query()->whereNotNull('closed_at')->count());
        $this->assertSame(12, Kit::query()->where('status', KitStatus::Used)->count());
        $certification = Certification::query()->where('container', 'MCDU1104565')->firstOrFail();
        $this->assertSame(['PENL2643012', 'SPJU019289', 'ADF869', 'MIGUEL OCTAVIO PANTA ESPINOZA'], [$certification->booking, $certification->kit->pouch_code, $certification->tractor?->plate, $certification->driver?->full_name]);
        $this->assertSame(['MAERSK JALAN', '643N', '2026-10-23'], [$certification->vesselCall?->vessel->name, $certification->vesselCall?->voyage, $certification->vesselCall?->eta?->toDateString()]);
        $this->assertSame(['2026-10-17 17:52', '2026-10-17 18:04'], [$certification->started_at->utc()->format('Y-m-d H:i'), $certification->closed_at?->utc()->format('Y-m-d H:i')]);
    }

    public function test_running_it_again_adds_nothing(): void
    {
        $this->seed();
        $this->seed(GwfExampleSeeder::class);
        $this->seed(GwfExampleCertificationSeeder::class);

        $this->seed(GwfExampleCertificationSeeder::class);

        $this->assertSame(12, Certification::query()->count());
    }
}
