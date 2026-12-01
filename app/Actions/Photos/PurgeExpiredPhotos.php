<?php

namespace App\Actions\Photos;

use App\Models\CertificationPhoto;
use App\Models\Checkpoint;
use App\Models\CheckpointPhoto;
use App\Models\Company;
use App\Models\SecurityDevice;
use App\Services\PhotoStorage;
use App\Services\StoredPhoto;
use Carbon\CarbonInterface;

/**
 * Purges from the S3 of SILO the photos of evidence whose retention ran out (H43): the ones of the inspection, the
 * checkpoint with its container, and the discard of devices, which also holds the photos of the annulments and the
 * replacements. The days count from when each photo was saved. The record of the photo stays, without its files and
 * with the date of the purge. A photo the storage could not delete stays as it was, to be tried again the next day.
 * The photo of a GPS device is not evidence: it is never purged.
 */
class PurgeExpiredPhotos
{
    private const int CHUNK = 100;

    public function __construct(private PhotoStorage $photoStorage) {}

    /**
     * Purge the expired photos and count the purged ones and the ones that failed.
     *
     * @return array{purged: int, failed: int}
     */
    public function handle(): array
    {
        $now = now();
        $expiredBefore = $now->subDays($this->retentionDays());
        $result = ['purged' => 0, 'failed' => 0];

        foreach ([
            $this->purgeCertificationPhotos($expiredBefore, $now),
            $this->purgeCheckpointPhotos($expiredBefore, $now),
            $this->purgeContainerPhotos($expiredBefore, $now),
            $this->purgeDiscardPhotos($expiredBefore, $now),
        ] as $partial) {
            $result['purged'] += $partial['purged'];
            $result['failed'] += $partial['failed'];
        }

        return $result;
    }

    /**
     * Get the retention of the only company, or the default one when there is no company yet.
     */
    private function retentionDays(): int
    {
        return Company::query()->first()?->photoRetentionDays() ?? Company::DEFAULT_PHOTO_RETENTION_DAYS;
    }

    /**
     * Purge the expired photos of the sections of the certifications.
     *
     * @return array{purged: int, failed: int}
     */
    private function purgeCertificationPhotos(CarbonInterface $expiredBefore, CarbonInterface $now): array
    {
        $result = ['purged' => 0, 'failed' => 0];

        CertificationPhoto::query()
            ->whereNull('purged_at')
            ->where('created_at', '<=', $expiredBefore)
            ->chunkById(self::CHUNK, function ($photos) use ($now, &$result): void {
                foreach ($photos as $photo) {
                    $this->count($result, $this->purge($photo->storedPhoto(), fn () => $photo->forceFill(['purged_at' => $now])->save()));
                }
            });

        return $result;
    }

    /**
     * Purge the expired photos of the steps of the checkpoints and the extra ones.
     *
     * @return array{purged: int, failed: int}
     */
    private function purgeCheckpointPhotos(CarbonInterface $expiredBefore, CarbonInterface $now): array
    {
        $result = ['purged' => 0, 'failed' => 0];

        CheckpointPhoto::query()
            ->whereNull('purged_at')
            ->where('created_at', '<=', $expiredBefore)
            ->chunkById(self::CHUNK, function ($photos) use ($now, &$result): void {
                foreach ($photos as $photo) {
                    $this->count($result, $this->purge($photo->storedPhoto(), fn () => $photo->forceFill(['purged_at' => $now])->save()));
                }
            });

        return $result;
    }

    /**
     * Purge the expired photos of the containers of the checkpoints.
     *
     * @return array{purged: int, failed: int}
     */
    private function purgeContainerPhotos(CarbonInterface $expiredBefore, CarbonInterface $now): array
    {
        $result = ['purged' => 0, 'failed' => 0];

        Checkpoint::query()
            ->whereNotNull('container_photo_path')
            ->whereNull('container_photo_purged_at')
            ->where('container_photo_at', '<=', $expiredBefore)
            ->chunkById(self::CHUNK, function ($checkpoints) use ($now, &$result): void {
                foreach ($checkpoints as $checkpoint) {
                    $storedPhoto = $checkpoint->storedContainerPhoto();

                    if ($storedPhoto !== null) {
                        $this->count($result, $this->purge($storedPhoto, fn () => $checkpoint->forceFill(['container_photo_purged_at' => $now])->save()));
                    }
                }
            });

        return $result;
    }

    /**
     * Purge the expired photos of the discards. The devices of a kit disabled in an annulment share the photo of the
     * kit (T77): its files are deleted once and every device that shares them is marked.
     *
     * @return array{purged: int, failed: int}
     */
    private function purgeDiscardPhotos(CarbonInterface $expiredBefore, CarbonInterface $now): array
    {
        $result = ['purged' => 0, 'failed' => 0];
        $handledPaths = [];

        SecurityDevice::query()
            ->whereNotNull('discard_photo_path')
            ->whereNotNull('discard_thumbnail_path')
            ->whereNull('discard_photo_purged_at')
            ->where('discarded_at', '<=', $expiredBefore)
            ->chunkById(self::CHUNK, function ($devices) use ($now, &$result, &$handledPaths): void {
                foreach ($devices as $device) {
                    $path = (string) $device->discard_photo_path;

                    if (isset($handledPaths[$path])) {
                        continue;
                    }

                    $handledPaths[$path] = true;

                    $this->count($result, $this->purge(
                        new StoredPhoto($path, (string) $device->discard_thumbnail_path),
                        fn () => SecurityDevice::query()->where('discard_photo_path', $path)->update(['discard_photo_purged_at' => $now]),
                    ));
                }
            });

        return $result;
    }

    /**
     * Delete the files of a photo and, only when the storage took the order, mark its record as purged.
     *
     * @param  callable(): mixed  $markAsPurged
     */
    private function purge(StoredPhoto $storedPhoto, callable $markAsPurged): bool
    {
        if (! $this->photoStorage->delete($storedPhoto)) {
            return false;
        }

        $markAsPurged();

        return true;
    }

    /**
     * Add one purged or failed photo to the result.
     *
     * @param  array{purged: int, failed: int}  $result
     */
    private function count(array &$result, bool $purged): void
    {
        $result[$purged ? 'purged' : 'failed']++;
    }
}
