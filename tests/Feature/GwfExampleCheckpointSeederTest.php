<?php

namespace Tests\Feature;

use App\Enums\CertificationSectionType;
use App\Models\CertificationSection;
use App\Models\Checkpoint;
use App\Models\SecurityDeviceType;
use App\Services\Reports\GwfReport;
use Database\Seeders\CertificationSectionCatalogSeeder;
use Database\Seeders\GwfExampleCertificationSeeder;
use Database\Seeders\GwfExampleCheckpointSeeder;
use Database\Seeders\GwfExampleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GwfExampleCheckpointSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_closes_the_twelve_checkpoints_with_the_two_reinspections_of_the_file(): void
    {
        $this->seed();
        $this->seed(CertificationSectionCatalogSeeder::class);
        $tape = SecurityDeviceType::query()->where('name', 'Cinta de inspección')->firstOrFail();
        foreach (['Evaporadores cerrados', 'Ventilador'] as $name) {
            CertificationSection::query()->where('name', $name)->where('type', CertificationSectionType::External)->firstOrFail()->securityDeviceTypes()->attach($tape, ['quantity' => 1]);
        }
        $this->seed(GwfExampleSeeder::class);
        $this->seed(GwfExampleCertificationSeeder::class);

        $this->seed(GwfExampleCheckpointSeeder::class);

        $this->assertSame(12, Checkpoint::query()->whereNotNull('closed_at')->count());
        $rows = app(GwfReport::class)->rows(['from' => '2026-10-16', 'until' => '2026-10-22'])->keyBy(fn (array $row): string => $row['certification']->container);
        $this->assertSame(['Reinspección OK', ['WXG6415756', 'WXG6415757'], ['WXG6415924', 'WXG6415925']], [$rows['TEMU9795789']['observation'], $rows['TEMU9795789']['broken'], $rows['TEMU9795789']['installed']]);
        $this->assertSame(['Reinspección OK', ['WXG6414877'], ['WXG6415778']], [$rows['MCDU1104565']['observation'], $rows['MCDU1104565']['broken'], $rows['MCDU1104565']['installed']]);
        $this->assertSame('Checkpoint OK', $rows['SILU7026941']['observation']);
        $this->assertContains('WXG6415778', $rows['MCDU1104565']['final']);
        $this->assertNotContains('WXG6414877', $rows['MCDU1104565']['final']);
        $this->assertContains('WXG6414877', $rows['MCDU1104565']['certified']);
    }
}
