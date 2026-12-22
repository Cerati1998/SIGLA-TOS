<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Certification;
use App\Models\CertificationPhoto;
use App\Models\CertificationStep;
use App\Models\SecurityDeviceReplacement;
use App\Models\User;
use App\Services\PhotoStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\Concerns\UploadsPhotos;
use Tests\TestCase;

/**
 * What the background upload of the photos asks of the server (T147).
 */
class PhotoUploadTest extends TestCase
{
    use RefreshDatabase, UploadsPhotos;

    private User $inspector;

    private CertificationStep $step;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('s3');
        $branch = Branch::factory()->create();
        $this->inspector = User::factory()->withAllPermissions()->create(['branch_id' => $branch->id]);
        $this->step = CertificationStep::factory()->for(Certification::factory()->state(['branch_id' => $branch->id]))->create();
    }

    public function test_a_photo_sent_again_is_saved_only_once(): void
    {
        $uploadId = (string) Str::uuid();

        $first = $this->uploadInspectionPhoto($this->step, ['upload_id' => $uploadId])->assertOk()->json('id');
        $second = $this->uploadInspectionPhoto($this->step, ['upload_id' => $uploadId])->assertOk()->json('id');

        $this->assertSame($first, $second);
        $this->assertSame(1, CertificationPhoto::query()->count());
        $this->assertCount(2, Storage::disk('s3')->allFiles());
    }

    public function test_a_photo_sent_again_after_the_certification_was_closed_is_taken_as_saved(): void
    {
        $uploadId = (string) Str::uuid();
        $this->uploadInspectionPhoto($this->step, ['upload_id' => $uploadId])->assertOk();
        $this->step->certification->update(['closed_at' => now(), 'closed_by' => $this->inspector->id]);

        $this->uploadInspectionPhoto($this->step, ['upload_id' => $uploadId])->assertOk();
        $this->uploadInspectionPhoto($this->step)->assertConflict();

        $this->assertSame(1, CertificationPhoto::query()->count());
    }

    public function test_a_photo_whose_replaced_one_is_gone_is_kept_as_a_new_one(): void
    {
        $this->uploadInspectionPhoto($this->step, ['replaced_photo_id' => 999])->assertOk();

        $this->assertSame(1, $this->step->currentPhotos()->count());
    }

    public function test_a_photo_taken_before_a_replacement_that_arrives_after_it_does_not_count(): void
    {
        $this->travelTo(now()->startOfSecond());
        $replacement = SecurityDeviceReplacement::factory()->create([
            'certification_id' => $this->step->certification_id, 'certification_step_id' => $this->step->id, 'created_at' => now()->subMinute(),
        ]);

        $before = $this->uploadInspectionPhoto($this->step, ['age' => 300])->assertOk()->json('id');
        $after = $this->uploadInspectionPhoto($this->step, ['age' => 10])->assertOk()->json('id');

        $this->assertSame($replacement->id, CertificationPhoto::query()->findOrFail($before)->superseded_by_replacement_id);
        $this->assertSame([$after], $this->step->currentPhotos()->pluck('id')->all());
    }

    public function test_only_who_inspects_uploads_photos_and_only_of_their_branch(): void
    {
        $this->inspector = User::factory()->create(['branch_id' => $this->inspector->branch_id]);
        $this->uploadInspectionPhoto($this->step)->assertForbidden();

        $this->inspector = User::factory()->withAllPermissions()->create(['branch_id' => Branch::factory()->create()->id]);
        $this->flushSession();
        $this->uploadInspectionPhoto($this->step)->assertNotFound();

        $this->assertSame(0, CertificationPhoto::query()->count());
    }

    public function test_an_expired_session_answers_unauthorized_so_the_phone_keeps_the_photo(): void
    {
        $this->postJson(route('intranet.certification-photos.store', $this->step))->assertUnauthorized();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    #[DataProvider('invalidPhotos')]
    public function test_an_invalid_photo_is_refused(array $data, string $field): void
    {
        $this->uploadInspectionPhoto($this->step, $data)->assertUnprocessable()->assertJsonValidationErrorFor($field);

        $this->assertSame(0, CertificationPhoto::query()->count());
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidPhotos(): array
    {
        return [
            'not a JPEG' => [['photo' => UploadedFile::fake()->create('documento.pdf', 100, 'application/pdf')], 'photo'],
            'without its thumbnail' => [['thumbnail' => null], 'thumbnail'],
            'without its identifier' => [['upload_id' => 'foto-1'], 'upload_id'],
        ];
    }

    public function test_when_the_storage_fails_nothing_is_saved_and_the_same_photo_can_be_sent_again(): void
    {
        $uploadId = (string) Str::uuid();
        $this->mock(PhotoStorage::class)->shouldReceive('store')->once()->andThrow(new RuntimeException('S3'));

        $this->uploadInspectionPhoto($this->step, ['upload_id' => $uploadId])->assertServerError();
        $this->assertSame(0, CertificationPhoto::query()->count());

        $this->app->forgetInstance(PhotoStorage::class);
        $this->uploadInspectionPhoto($this->step, ['upload_id' => $uploadId])->assertOk();
    }
}
