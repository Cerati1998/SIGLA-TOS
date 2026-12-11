<?php

namespace Tests\Feature;

use App\Models\CertificationPhoto;
use App\Models\Checkpoint;
use App\Models\CheckpointPhoto;
use App\Models\Company;
use App\Models\GpsDevice;
use App\Models\SecurityDevice;
use App\Models\User;
use App\Services\PhotoStorage;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Mockery\MockInterface;
use Tests\TestCase;

/**
 * The retention of the photos of evidence (H43): `photos:purge-expired` purges from the S3 of SILO the ones whose days
 * ran out, counted from when each photo was saved, and keeps their records.
 */
class PhotoRetentionTest extends TestCase
{
    use RefreshDatabase;

    public function test_without_a_retention_the_photos_older_than_730_days_are_purged_and_their_records_kept(): void
    {
        Storage::fake('s3');
        $this->freezeSecond();
        Company::factory()->create(['photo_retention_days' => null]);
        $expired = $this->certificationPhoto(daysAgo: 730);
        $recent = $this->certificationPhoto(daysAgo: 729);

        $this->artisan('photos:purge-expired')
            ->expectsOutput('Fotos vencidas borradas: 1.')
            ->assertSuccessful();

        Storage::disk('s3')->assertMissing([$expired->path, $expired->thumbnail_path]);
        Storage::disk('s3')->assertExists([$recent->path, $recent->thumbnail_path]);
        $this->assertTrue($expired->refresh()->isPurged());
        $this->assertEquals(now(), $expired->purged_at);
        $this->assertFalse($recent->refresh()->isPurged());
        $this->assertDatabaseCount('certification_photos', 2);
    }

    public function test_the_retention_of_the_company_sets_when_a_photo_expires(): void
    {
        Storage::fake('s3');
        $this->freezeSecond();
        Company::factory()->create(['photo_retention_days' => 400]);
        $expired = $this->certificationPhoto(daysAgo: 400);
        $recent = $this->certificationPhoto(daysAgo: 399);

        $this->artisan('photos:purge-expired')->assertSuccessful();

        $this->assertTrue($expired->refresh()->isPurged());
        $this->assertFalse($recent->refresh()->isPurged());
    }

    public function test_the_photos_of_the_checkpoint_and_its_container_are_purged(): void
    {
        Storage::fake('s3');
        $this->freezeSecond();
        Company::factory()->create(['photo_retention_days' => 360]);
        $photo = CheckpointPhoto::factory()->create(['created_at' => now()->subDays(360)]);
        Storage::disk('s3')->put($photo->path, 'foto');
        Storage::disk('s3')->put($photo->thumbnail_path, 'miniatura');
        $checkpoint = Checkpoint::factory()->create([
            'container_photo_path' => 'checkpoints/1/contenedor.jpg',
            'container_thumbnail_path' => 'checkpoints/1/thumbnails/contenedor.jpg',
            'container_photo_by' => User::factory()->withAllPermissions(),
            'container_photo_at' => now()->subDays(360),
        ]);
        Storage::disk('s3')->put('checkpoints/1/contenedor.jpg', 'foto');

        $this->artisan('photos:purge-expired')
            ->expectsOutput('Fotos vencidas borradas: 2.')
            ->assertSuccessful();

        Storage::disk('s3')->assertMissing([$photo->path, $photo->thumbnail_path, 'checkpoints/1/contenedor.jpg']);
        $this->assertTrue($photo->refresh()->isPurged());
        $this->assertTrue($checkpoint->refresh()->isContainerPhotoPurged());
        $this->assertSame('checkpoints/1/contenedor.jpg', $checkpoint->container_photo_path);
    }

    public function test_a_discard_photo_shared_by_the_devices_of_a_kit_is_deleted_once_and_marked_on_each_device(): void
    {
        Storage::fake('s3');
        $this->freezeSecond();
        Company::factory()->create();
        $shared = ['discard_photo_path' => 'security-devices/discards/kit.jpg', 'discard_thumbnail_path' => 'security-devices/discards/thumbnails/kit.jpg', 'discarded_at' => now()->subDays(731)];
        $devices = SecurityDevice::factory()->count(2)->create($shared);
        Storage::disk('s3')->put('security-devices/discards/kit.jpg', 'foto');

        $this->artisan('photos:purge-expired')
            ->expectsOutput('Fotos vencidas borradas: 1.')
            ->assertSuccessful();

        Storage::disk('s3')->assertMissing('security-devices/discards/kit.jpg');
        $devices->each(fn (SecurityDevice $device) => $this->assertTrue($device->refresh()->isDiscardPhotoPurged()));
    }

    public function test_the_photo_of_a_gps_device_is_never_purged(): void
    {
        Storage::fake('s3');
        $this->freezeSecond();
        Company::factory()->create(['photo_retention_days' => 360]);
        GpsDevice::factory()->create(['photo_path' => 'gps-devices/hbr140.jpg', 'thumbnail_path' => 'gps-devices/thumbnails/hbr140.jpg', 'created_at' => now()->subYears(3)]);
        Storage::disk('s3')->put('gps-devices/hbr140.jpg', 'foto');

        $this->artisan('photos:purge-expired')
            ->expectsOutput('Fotos vencidas borradas: 0.')
            ->assertSuccessful();

        Storage::disk('s3')->assertExists('gps-devices/hbr140.jpg');
    }

    public function test_a_photo_the_storage_could_not_delete_stays_unmarked_and_the_command_fails(): void
    {
        $this->freezeSecond();
        Company::factory()->create();
        $photo = CertificationPhoto::factory()->create(['created_at' => now()->subDays(800)]);
        $this->mock(PhotoStorage::class, fn (MockInterface $mock) => $mock->shouldReceive('delete')->once()->andReturnFalse());

        $this->artisan('photos:purge-expired')
            ->expectsOutput('Fotos que no se pudieron borrar: 1. Se vuelven a intentar en la próxima ejecución.')
            ->assertFailed();

        $this->assertFalse($photo->refresh()->isPurged());
    }

    public function test_the_command_runs_every_day_at_three_in_the_morning_lima_time(): void
    {
        $events = collect(app(Schedule::class)->events())
            ->filter(fn (Event $event): bool => str_contains((string) $event->command, 'photos:purge-expired'));

        $this->assertCount(1, $events);
        $this->assertSame('0 3 * * *', $events->first()->expression);
        $this->assertSame('America/Lima', $events->first()->timezone);
    }

    public function test_a_purged_photo_is_no_longer_served(): void
    {
        Storage::fake('s3');
        $certificationPhoto = CertificationPhoto::factory()->create(['purged_at' => now()]);
        $checkpointPhoto = CheckpointPhoto::factory()->create(['purged_at' => now()]);
        $device = SecurityDevice::factory()->create(['discard_photo_path' => 'd.jpg', 'discard_thumbnail_path' => 't.jpg', 'discard_photo_purged_at' => now()]);
        Storage::disk('s3')->put($certificationPhoto->path, 'foto');

        $this->actingAs(User::factory()->withAllPermissions()->create());

        $this->get(route('intranet.certification-photos.show', $certificationPhoto))->assertNotFound();
        $this->get(route('intranet.certification-photos.thumbnail', $certificationPhoto))->assertNotFound();
        $this->get(route('intranet.checkpoint-photos.thumbnail', $checkpointPhoto))->assertNotFound();
        $this->get(route('intranet.security-devices.discard-photo', $device))->assertNotFound();
    }

    /**
     * A photo of a section of a certification saved the given days ago, with its files on the S3 of SILO.
     */
    private function certificationPhoto(int $daysAgo): CertificationPhoto
    {
        $photo = CertificationPhoto::factory()->create(['created_at' => now()->subDays($daysAgo)]);
        Storage::disk('s3')->put($photo->path, 'foto');
        Storage::disk('s3')->put($photo->thumbnail_path, 'miniatura');

        return $photo;
    }
}
