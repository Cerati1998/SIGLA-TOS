<?php

namespace Tests\Feature;

use App\Enums\CertificationSectionType;
use App\Enums\KitStatus;
use App\Enums\Permission;
use App\Livewire\Tables\CertificationsTable;
use App\Models\Certification;
use App\Models\CertificationPhoto;
use App\Models\CertificationSection;
use App\Models\CertificationStep;
use App\Models\Checkpoint;
use App\Models\CheckpointPhoto;
use App\Models\CheckpointStep;
use App\Models\Kit;
use App\Models\Reinspection;
use App\Models\ReinspectionDevice;
use App\Models\SecurityDeviceReplacement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\TestCase;
use ZipArchive;

/**
 * T142: the photos of an assignment are downloaded from the list in a zip, with a folder for each inspection and one
 * for the checkpoint, where the photos of its reinspections also go.
 */
class CertificationPhotosDownloadTest extends TestCase
{
    use RefreshDatabase;

    private User $inspector;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->setLocale('es');
        Storage::fake('s3');
        $this->inspector = User::factory()->withAllPermissions()->create();
    }

    public function test_the_zip_has_a_folder_for_each_inspection_and_the_checkpoint_with_the_reinspection_photos(): void
    {
        $this->travelTo('2026-12-17 08:00:00');
        $certification = $this->certification('MSKU7654321', closed: true);
        [$roof, $front] = $certification->steps()->orderBy('position')->get()->all();
        $this->photo($roof);
        $old = $this->photo($roof);
        $old->forceFill(['superseded_by_replacement_id' => SecurityDeviceReplacement::factory()->create(['certification_id' => $certification->id, 'certification_step_id' => $roof->id])->id])->save();
        $this->photo($front);
        $this->photo($front)->forceFill(['purged_at' => now()])->save();

        $checkpoint = Checkpoint::factory()->create(['certification_id' => $certification->id]);
        $checkpoint->forceFill(['container_photo_path' => $this->stored('checkpoints/contenedor.jpg')])->save();
        $plate = CheckpointStep::factory()->create([
            'checkpoint_id' => $checkpoint->id,
            'certification_section_id' => CertificationSection::factory()->checkpoint()->create(['name' => 'Placa, cédula y transporte'])->id,
            'position' => 1,
        ]);
        $this->stored(CheckpointPhoto::factory()->create(['checkpoint_id' => $checkpoint->id, 'checkpoint_step_id' => $plate->id])->path);
        $this->stored(CheckpointPhoto::factory()->create(['checkpoint_id' => $checkpoint->id])->path);

        $this->travelTo('2026-12-17 10:00:00');
        $reinspection = Reinspection::factory()->create(['checkpoint_id' => $checkpoint->id, 'certification_id' => $certification->id]);
        ReinspectionDevice::factory()->create(['reinspection_id' => $reinspection->id, 'certification_step_id' => $front->id]);
        $this->travelTo('2026-12-17 10:30:00');
        $this->photo($front);

        $response = $this->actingAs($this->inspector)->get(route('intranet.certifications.photos', $certification));

        $response->assertOk()->assertDownload('MSKU7654321-fotos.zip');
        $this->assertSame([
            '1 Inspección interna/01 Techo - 1.jpg',
            '1 Inspección interna/01 Techo - 2 (antes del reemplazo).jpg',
            '2 Inspección externa/01 Panel frontal - 1.jpg',
            '3 Checkpoint/00 Contenedor.jpg',
            '3 Checkpoint/01 Placa, cédula y transporte - 1.jpg',
            '3 Checkpoint/Extra - 1.jpg',
            '3 Checkpoint/Reinspección - 01 Panel frontal - 1.jpg',
        ], $this->namesIn($response->baseResponse));
    }

    public function test_without_photos_kept_it_goes_back_to_the_list_with_a_notice_and_the_button_is_off(): void
    {
        $certification = $this->certification('HLXU8889990');
        $this->photo($certification->steps()->firstOrFail())->forceFill(['purged_at' => now()])->save();

        $this->actingAs($this->inspector)
            ->from(route('intranet.certifications.list'))
            ->get(route('intranet.certifications.photos', $certification))
            ->assertRedirect(route('intranet.certifications.list'))
            ->assertSessionHas('toast', fn (array $toast): bool => $toast['icon'] === 'warning' && $toast['title'] === 'Sin fotos para descargar');

        $viewer = User::factory()->withPermissions(Permission::CertificationsView, Permission::CertificationsViewAll, Permission::CertificationsDownloadPhotos)->create(['branch_id' => $this->inspector->branch_id]);

        Livewire::actingAs($viewer)->test(CertificationsTable::class)
            ->assertSeeHtml('title="Descargar fotos: todavía no tiene fotos"')
            ->assertDontSee(route('intranet.certifications.photos', $certification));
    }

    public function test_when_a_photo_cannot_be_read_it_goes_back_with_an_error(): void
    {
        $certification = $this->certification('TGHU5550123');
        CertificationPhoto::factory()->create(['certification_step_id' => $certification->steps()->firstOrFail()->id]);

        $this->actingAs($this->inspector)
            ->from(route('intranet.certifications.list'))
            ->get(route('intranet.certifications.photos', $certification))
            ->assertRedirect(route('intranet.certifications.list'))
            ->assertSessionHas('toast', fn (array $toast): bool => $toast['icon'] === 'error' && $toast['title'] === 'No se pudieron descargar las fotos');
    }

    public function test_only_who_has_the_permission_downloads_and_only_the_assignments_they_see(): void
    {
        $certification = $this->certification('MSKU7654321');
        $this->photo($certification->steps()->firstOrFail());
        $viewer = User::factory()->withPermissions(Permission::CertificationsView, Permission::CertificationsViewAll)->create(['branch_id' => $this->inspector->branch_id]);
        $otherInspector = User::factory()->withPermissions(Permission::CertificationsView, Permission::CertificationsDownloadPhotos)->create(['branch_id' => $this->inspector->branch_id]);

        $this->actingAs($viewer)->get(route('intranet.certifications.photos', $certification))->assertForbidden();
        $this->actingAs($otherInspector)->get(route('intranet.certifications.photos', $certification))->assertForbidden();

        Livewire::actingAs($viewer)->test(CertificationsTable::class)
            ->assertSeeText('MSKU7654321')
            ->assertDontSeeHtml('Descargar fotos');
    }

    public function test_the_button_goes_beside_ver_and_four_actions_go_in_the_menu(): void
    {
        $closed = $this->certification('MSKU7654321', closed: true);
        $this->photo($closed->steps()->firstOrFail());
        $viewer = User::factory()->withPermissions(Permission::CertificationsView, Permission::CertificationsViewAll, Permission::CertificationsDownloadPhotos)->create(['branch_id' => $this->inspector->branch_id]);

        Livewire::actingAs($viewer)->test(CertificationsTable::class)
            ->assertSeeHtmlInOrder(['title="Ver"', 'title="Descargar fotos"', 'title="Descargar PDF"'])
            ->assertSee(route('intranet.certifications.photos', $closed))
            ->assertDontSeeHtml('title="Acciones"');

        Livewire::actingAs($this->inspector)->test(CertificationsTable::class)
            ->assertSeeHtml('title="Acciones"')
            ->assertSeeInOrder(['Ver', 'Descargar fotos', 'Descargar PDF', 'Reaperturar']);
    }

    /**
     * An assignment with one internal section and one external one, without photos.
     */
    private function certification(string $container, bool $closed = false): Certification
    {
        $certification = Certification::factory()->create([
            'container' => $container,
            'kit_id' => Kit::factory()->create(['status' => $closed ? KitStatus::Used : KitStatus::Dispatched])->id,
            'certified_by' => $this->inspector->id,
            'closed_at' => $closed ? now() : null,
            'closed_by' => $closed ? $this->inspector->id : null,
        ]);

        foreach ([[CertificationSectionType::Internal, 'Techo'], [CertificationSectionType::External, 'Panel frontal']] as $index => [$type, $name]) {
            CertificationStep::factory()->create([
                'certification_id' => $certification->id,
                'certification_section_id' => CertificationSection::factory()->create(['name' => $name, 'type' => $type])->id,
                'type' => $type,
                'position' => $index + 1,
            ]);
        }

        return $certification;
    }

    /**
     * A photo of a section, with its file in the S3 of SILO.
     */
    private function photo(CertificationStep $step): CertificationPhoto
    {
        $photo = CertificationPhoto::factory()->create(['certification_step_id' => $step->id, 'uploaded_by' => $this->inspector->id]);
        $this->stored($photo->path);

        return $photo;
    }

    /**
     * Put a file in the S3 of SILO and get its path.
     */
    private function stored(string $path): string
    {
        Storage::disk('s3')->put($path, 'jpeg de '.$path);

        return $path;
    }

    /**
     * The names of the files in the zip a response sends, in their order.
     *
     * @return list<string>
     */
    private function namesIn(mixed $response): array
    {
        $this->assertInstanceOf(BinaryFileResponse::class, $response);
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($response->getFile()->getPathname()));
        $names = [];

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $names[] = (string) $zip->getNameIndex($index);
        }

        $zip->close();

        return $names;
    }
}
