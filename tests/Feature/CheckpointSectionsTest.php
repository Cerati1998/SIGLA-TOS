<?php

namespace Tests\Feature;

use App\Actions\Certifications\DistributeKitDevices;
use App\Enums\CertificationSectionType;
use App\Enums\CheckpointSectionKind;
use App\Livewire\CertificationSections\CreateModal;
use App\Livewire\CertificationSections\EditModal;
use App\Livewire\Tables\CertificationSectionsTable;
use App\Models\CertificationSection;
use App\Models\Kit;
use App\Models\SecurityDeviceType;
use App\Models\User;
use Database\Seeders\CertificationSectionCatalogSeeder;
use Database\Seeders\CertificationSectionDeviceSeeder;
use Database\Seeders\SecurityDeviceTypeSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * H33 · Secciones de checkpoint.
 */
class CheckpointSectionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->withAllPermissions()->create());
        $this->app->setLocale('es');
    }

    public function test_a_checkpoint_section_of_photos_goes_at_the_end_and_carries_no_devices(): void
    {
        $this->section('Evaporadores cerrados', 1, CertificationSectionType::External);
        $deviceType = SecurityDeviceType::factory()->create();

        Livewire::test(CreateModal::class)
            ->set('form.name', 'Placa, cédula y transporte')
            ->set('form.type', 'checkpoint')
            ->set('form.checkpointKind', 'photos')
            ->set('form.devices', [['id' => $deviceType->id, 'quantity' => 2]])
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('toast', icon: 'success', title: 'Sección creada');

        $section = CertificationSection::query()->where('type', CertificationSectionType::Checkpoint)->sole();

        $this->assertSame(CheckpointSectionKind::Photos, $section->checkpoint_kind);
        $this->assertSame(2, $section->sort_order);
        $this->assertCount(0, $section->securityDeviceTypes);
        $this->assertCount(0, $section->verifiedSections);
    }

    public function test_a_verification_is_linked_to_internal_and_external_sections_and_the_list_shows_them(): void
    {
        $evaporators = $this->section('Evaporadores cerrados', 1, CertificationSectionType::External);
        $floorKit = $this->section('Kit de precintos en piso', 2, CertificationSectionType::Internal);

        Livewire::test(CreateModal::class)
            ->set('form.name', 'Verificación de cintas')
            ->set('form.type', 'checkpoint')
            ->set('form.checkpointKind', 'verification')
            ->set('form.verifiedSectionIds', [$evaporators->id, $floorKit->id])
            ->call('save')
            ->assertHasNoErrors();

        $verification = CertificationSection::query()->where('name', 'Verificación de cintas')->sole();

        $this->assertSame(CheckpointSectionKind::Verification, $verification->checkpoint_kind);
        $this->assertEqualsCanonicalizing([$evaporators->id, $floorKit->id], $verification->verifiedSections->modelKeys());

        Livewire::test(CertificationSectionsTable::class)
            ->set('filterComponents.type', 'checkpoint')
            ->assertSeeText('Verificación de cintas')
            ->assertSeeText('Verifica: Evaporadores cerrados, Kit de precintos en piso');
    }

    public function test_a_checkpoint_section_needs_what_it_asks_for_and_a_verification_at_least_one_section(): void
    {
        Livewire::test(CreateModal::class)
            ->set('form.name', 'Paso sin clase')
            ->set('form.type', 'checkpoint')
            ->call('save')
            ->assertHasErrors(['form.checkpointKind' => 'required'])
            ->assertSeeText('Elige si el paso pide fotos o verifica series.');

        Livewire::test(CreateModal::class)
            ->set('form.name', 'Verificación vacía')
            ->set('form.type', 'checkpoint')
            ->set('form.checkpointKind', 'verification')
            ->call('save')
            ->assertHasErrors(['form.verifiedSectionIds' => 'required'])
            ->assertSeeText('Elige al menos una sección que este paso verifique.');

        $this->assertDatabaseCount('certification_sections', 0);
    }

    public function test_a_verification_only_links_active_internal_or_external_sections(): void
    {
        $otherStep = CertificationSection::factory()->checkpoint()->create(['name' => 'Otro paso', 'sort_order' => 1]);
        $deactivated = CertificationSection::factory()->deactivated()->create(['name' => 'Sección antigua']);

        foreach ([$otherStep, $deactivated] as $notVerifiable) {
            Livewire::test(CreateModal::class)
                ->set('form.name', 'Verificación')
                ->set('form.type', 'checkpoint')
                ->set('form.checkpointKind', 'verification')
                ->set('form.verifiedSectionIds', [$notVerifiable->id])
                ->call('save')
                ->assertHasErrors(['form.verifiedSectionIds'])
                ->assertSeeText('Elige solo secciones internas o externas activas.');
        }

        $this->assertDatabaseCount('certification_section_verifications', 0);
    }

    public function test_a_deactivated_section_stays_linked_until_the_admin_removes_it(): void
    {
        $evaporators = $this->section('Evaporadores cerrados', 1, CertificationSectionType::External);
        $fan = $this->section('Ventilador', 2, CertificationSectionType::External);
        $verification = CertificationSection::factory()->checkpoint([$evaporators, $fan])->create(['name' => 'Verificación de cintas', 'sort_order' => 3]);

        Livewire::test(CertificationSectionsTable::class)->call('deactivate', $fan->id);

        Livewire::test(CertificationSectionsTable::class)
            ->set('filterComponents.type', 'checkpoint')
            ->assertSeeText('Verifica: Evaporadores cerrados, Ventilador (desactivada)');

        Livewire::test(EditModal::class)
            ->dispatch('edit-certification-section', certificationSectionId: $verification->id)
            ->assertSet('form.checkpointKind', 'verification')
            ->assertSet('form.verifiedSectionIds', [$evaporators->id, $fan->id])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertEqualsCanonicalizing([$evaporators->id, $fan->id], $verification->refresh()->verifiedSections->modelKeys());

        Livewire::test(EditModal::class)
            ->dispatch('edit-certification-section', certificationSectionId: $verification->id)
            ->set('form.verifiedSectionIds', [$evaporators->id])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame([$evaporators->id], $verification->refresh()->verifiedSections->modelKeys());
    }

    public function test_a_name_cannot_be_repeated_among_checkpoint_sections_but_can_with_another_type(): void
    {
        $this->section('Panorámica de puertas', 1, CertificationSectionType::External);
        CertificationSection::factory()->checkpoint()->create(['name' => 'Sello cable', 'sort_order' => 2]);

        Livewire::test(CreateModal::class)
            ->set('form.name', 'Sello cable')
            ->set('form.type', 'checkpoint')
            ->set('form.checkpointKind', 'photos')
            ->call('save')
            ->assertHasErrors(['form.name' => 'unique'])
            ->assertSeeText('Ya existe una sección de checkpoint con este nombre, aunque esté desactivada.');

        Livewire::test(CreateModal::class)
            ->set('form.name', 'Panorámica de puertas')
            ->set('form.type', 'checkpoint')
            ->set('form.checkpointKind', 'photos')
            ->call('save')
            ->assertHasNoErrors();
    }

    public function test_a_section_a_verification_uses_cannot_become_a_checkpoint_section(): void
    {
        $evaporators = $this->section('Evaporadores cerrados', 1, CertificationSectionType::External);
        CertificationSection::factory()->checkpoint([$evaporators])->create(['sort_order' => 2]);

        Livewire::test(EditModal::class)
            ->dispatch('edit-certification-section', certificationSectionId: $evaporators->id)
            ->set('form.type', 'checkpoint')
            ->set('form.checkpointKind', 'photos')
            ->call('save')
            ->assertHasErrors(['form.type'])
            ->assertSeeText('Un paso del checkpoint verifica esta sección: quítala de ese paso antes de cambiarla a Checkpoint.');

        $this->assertSame(CertificationSectionType::External, $evaporators->refresh()->type);
    }

    public function test_turning_a_checkpoint_section_into_an_internal_one_drops_its_links(): void
    {
        $evaporators = $this->section('Evaporadores cerrados', 1, CertificationSectionType::External);
        $verification = CertificationSection::factory()->checkpoint([$evaporators])->create(['sort_order' => 2]);

        Livewire::test(EditModal::class)
            ->dispatch('edit-certification-section', certificationSectionId: $verification->id)
            ->set('form.type', 'internal')
            ->call('save')
            ->assertHasNoErrors();

        $verification->refresh();

        $this->assertSame(CertificationSectionType::Internal, $verification->type);
        $this->assertNull($verification->checkpoint_kind);
        $this->assertCount(0, $verification->verifiedSections);
    }

    public function test_a_verification_limits_its_series_to_device_types_its_sections_carry(): void
    {
        $pouch = SecurityDeviceType::factory()->pouch()->create(['name' => 'Funda']);
        $doorTape = SecurityDeviceType::factory()->create(['name' => 'Cinta puerta full']);
        $plasticSeal = SecurityDeviceType::factory()->create(['name' => 'Sello plástico']);
        $floorKit = CertificationSection::factory()->carrying($pouch, 1)->carrying($doorTape, 1)
            ->create(['name' => 'Kit de precintos en piso', 'type' => CertificationSectionType::Internal, 'sort_order' => 1]);
        $verification = CertificationSection::factory()->checkpoint([$floorKit])->create(['name' => 'Verificación de cinta de puerta', 'sort_order' => 2]);

        Livewire::test(EditModal::class)
            ->call('edit', $verification->id)
            ->set('form.verifiedDeviceTypeIds', [$plasticSeal->id])
            ->call('save')
            ->assertHasErrors(['form.verifiedDeviceTypeIds' => 'Elige solo tipos de dispositivo que lleven las secciones que verifica.'])
            ->set('form.verifiedDeviceTypeIds', [$doorTape->id])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame([$doorTape->id], $verification->refresh()->verifiedDeviceTypes->modelKeys());

        Livewire::test(EditModal::class)
            ->call('edit', $verification->id)
            ->assertSet('form.verifiedDeviceTypeIds', [$doorTape->id])
            ->set('form.checkpointKind', 'photos')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertCount(0, $verification->refresh()->verifiedDeviceTypes);
    }

    public function test_checkpoint_sections_stay_out_of_the_certification(): void
    {
        $internal = $this->section('Piso', 1, CertificationSectionType::Internal);
        $external = $this->section('Techo', 2, CertificationSectionType::External);
        CertificationSection::factory()->checkpoint([$external])->create(['sort_order' => 3]);

        $steps = app(DistributeKitDevices::class)->handle(Kit::factory()->create())['steps'];

        $this->assertSame([$internal->id, $external->id], array_map(fn (array $step): int => $step['section']->id, $steps));

        $this->get(route('intranet.inspections.index', 'internal'))->assertOk();
        $this->get('/intranet/inspections/checkpoint')->assertNotFound();
    }

    public function test_the_catalog_loads_the_agreed_sections_once_and_keeps_the_existing_ones(): void
    {
        $existing = $this->section('Techo', 7, CertificationSectionType::External);

        app(CertificationSectionCatalogSeeder::class)->run();
        app(CertificationSectionCatalogSeeder::class)->run();

        $this->assertSame(17, CertificationSection::query()->where('type', CertificationSectionType::Internal)->count());
        $this->assertSame(16, CertificationSection::query()->where('type', CertificationSectionType::External)->count());
        $this->assertSame(13, CertificationSection::query()->where('type', CertificationSectionType::Checkpoint)->count());
        $this->assertSame(7, $existing->refresh()->sort_order);
        $this->assertSame(
            ['Verificación de sello cable', 'Candado satelital y sello', 'Cintas de puerta y checkpoint'],
            CertificationSection::query()->where('type', CertificationSectionType::Checkpoint)->orderBy('sort_order')->pluck('name')->slice(9, 3)->values()->all(),
        );

        $verification = CertificationSection::query()->where('name', 'Verificación de cintas de evaporadores')->sole();

        $this->assertSame(CheckpointSectionKind::Verification, $verification->checkpoint_kind);
        $this->assertSame(['Evaporador lado derecho', 'Evaporador lado izquierdo', 'Ventilador'], $verification->verifiedSections->pluck('name')->sort()->values()->all());
        $this->assertSame(CheckpointSectionKind::Photos, CertificationSection::query()->where('name', 'Sello cable')->sole()->checkpoint_kind);
        $this->assertDatabaseCount('certification_section_verifications', 5);
        $this->assertSame(['Verificación de cinta de puerta'], CertificationSection::query()->where('skips_reinspection', true)->pluck('name')->all());
    }

    public function test_the_devices_of_the_bmk_sheet_replace_the_ones_of_the_catalog_and_the_door_tape_verification_shows_only_the_full_tape(): void
    {
        $this->seed(SecurityDeviceTypeSeeder::class);
        app(CertificationSectionCatalogSeeder::class)->run();
        $type = fn (string $name): SecurityDeviceType => SecurityDeviceType::query()->where('name', $name)->sole();
        $section = fn (string $name, CertificationSectionType $sectionType): CertificationSection => CertificationSection::query()->where('name', $name)->where('type', $sectionType)->sole();
        $section('Kit de precintos en piso', CertificationSectionType::Internal)->securityDeviceTypes()->attach($type('Cinta de inspección'), ['quantity' => 1]);
        $section('Techo', CertificationSectionType::External)->securityDeviceTypes()->attach($type('Sello cable'), ['quantity' => 1]);
        $ownSection = CertificationSection::factory()->carrying($type('Sello cable'), 1)->create(['name' => 'Sección propia', 'type' => CertificationSectionType::Internal]);

        app(CertificationSectionDeviceSeeder::class)->run();
        app(CertificationSectionDeviceSeeder::class)->run();

        $carried = fn (CertificationSection $carrier): array => $carrier->securityDeviceTypes->mapWithKeys(fn (SecurityDeviceType $deviceType): array => [
            $deviceType->name => (int) $deviceType->getRelationValue('pivot')->getAttribute('quantity'),
        ])->all();

        $this->assertSame(['Cinta puerta full' => 1, 'Funda' => 1, 'Precinto de naviera' => 1], $carried($section('Kit de precintos en piso', CertificationSectionType::Internal)));
        $this->assertSame(['Cinta de inspección' => 4], $carried($section('Ventilador', CertificationSectionType::External)));
        $this->assertSame([], $carried($section('Techo', CertificationSectionType::External)));
        $this->assertSame(['Sello cable' => 1], $carried($ownSection));
        $this->assertSame(['Cinta puerta full'], $section('Verificación de cinta de puerta', CertificationSectionType::Checkpoint)->verifiedDeviceTypes->pluck('name')->all());
        $this->assertSame([], $section('Verificación de sello cable', CertificationSectionType::Checkpoint)->verifiedDeviceTypes->pluck('name')->all());
    }

    public function test_the_devices_of_the_bmk_sheet_wait_for_the_device_types(): void
    {
        app(CertificationSectionCatalogSeeder::class)->run();

        app(CertificationSectionDeviceSeeder::class)->run();

        $this->assertDatabaseCount('certification_section_security_device_type', 0);
    }

    public function test_the_migration_of_t111_adds_the_satellite_lock_section_after_its_previous_one_only_once(): void
    {
        $previous = CertificationSection::factory()->checkpoint()->create(['name' => 'Verificación de sello cable', 'sort_order' => 1]);
        $next = CertificationSection::factory()->checkpoint()->create(['name' => 'Cintas de puerta y checkpoint', 'sort_order' => 2]);

        $this->satelliteLockMigration()->up();
        $this->satelliteLockMigration()->up();

        $section = CertificationSection::query()->where('name', 'Candado satelital y sello')->sole();

        $this->assertSame(CertificationSectionType::Checkpoint, $section->type);
        $this->assertSame(CheckpointSectionKind::Photos, $section->checkpoint_kind);
        $this->assertSame([1, 2, 3], [$previous->refresh()->sort_order, $section->sort_order, $next->refresh()->sort_order]);
    }

    public function test_the_migration_of_t111_does_nothing_without_the_catalog(): void
    {
        $this->satelliteLockMigration()->up();

        $this->assertDatabaseCount('certification_sections', 0);
    }

    private function satelliteLockMigration(): Migration
    {
        return require database_path('migrations/2026_12_02_212729_add_satellite_lock_section_to_certification_section_catalog.php');
    }

    /**
     * Create an active section at the given place of the order.
     */
    private function section(string $name, int $sortOrder, CertificationSectionType $type): CertificationSection
    {
        return CertificationSection::factory()->create(['name' => $name, 'sort_order' => $sortOrder, 'type' => $type]);
    }
}
