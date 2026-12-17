<?php

namespace App\Actions\Certifications;

use App\Enums\CertificationSectionType;
use App\Models\Certification;
use App\Models\CertificationPhoto;
use App\Models\CertificationStep;
use App\Models\Checkpoint;
use App\Models\CheckpointPhoto;
use App\Models\CheckpointStep;
use App\Models\Reinspection;
use App\Services\PhotoStorage;
use Illuminate\Database\Eloquent\Collection;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * Puts the photos of an assignment in a zip (T142), one folder for each inspection and one for the checkpoint, where
 * the new photos of its reinspections also go (decision of the user of 2026-12-17). Each file is named after the number
 * and the name of its section. The purged photos (H43) are left out, and the ones a replacement left out of date (H38)
 * go marked.
 *
 * @phpstan-type ZipFile array{name: string, path: string}
 */
class ZipCertificationPhotos
{
    private const string CHECKPOINT_FOLDER = '3 Checkpoint';

    /**
     * How many photos already went with each name, to number the next one.
     *
     * @var array<string, int>
     */
    private array $taken = [];

    public function __construct(private PhotoStorage $photoStorage) {}

    /**
     * Write the zip in a temporary file and get its path, or null when there is no photo to put in it. A photo that
     * cannot be read stops it, and the temporary file is deleted.
     */
    public function handle(Certification $certification): ?string
    {
        $files = $this->files($certification);

        if ($files === []) {
            return null;
        }

        $path = (string) tempnam(sys_get_temp_dir(), 'photos');
        $zip = new ZipArchive;

        try {
            if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('No se pudo crear el zip.');
            }

            foreach ($files as $file) {
                $contents = $this->photoStorage->contents($file['path']) ?? throw new RuntimeException("No se encontró la foto {$file['path']}.");
                $zip->addFromString($file['name'], $contents);
                $zip->setCompressionName($file['name'], ZipArchive::CM_STORE);
            }

            $zip->close();
        } catch (Throwable $exception) {
            @unlink($path);

            throw $exception;
        }

        return $path;
    }

    /**
     * Get the photos that go in the zip, each with its name inside the zip and its path in the storage.
     *
     * @return list<ZipFile>
     */
    public function files(Certification $certification): array
    {
        $this->taken = [];
        $steps = $certification->steps()->with(['section', 'photos.supersedingReplacement'])->orderBy('position')->orderBy('id')->get();
        $reinspectionPhotos = $this->reinspectionPhotoIds($certification->reinspections()->with('devices')->get(), $steps);
        $files = [];
        $reinspectionFiles = [];

        foreach (CertificationSectionType::inspectionTypes() as $type) {
            foreach ($steps->where('type', $type)->values() as $index => $step) {
                $section = sprintf('%02d %s', $index + 1, $this->clean($step->section->name));

                foreach ($step->photos->reject(fn (CertificationPhoto $photo): bool => $photo->isPurged()) as $photo) {
                    if (in_array($photo->id, $reinspectionPhotos, true)) {
                        $reinspectionFiles[] = $this->file(self::CHECKPOINT_FOLDER, "Reinspección - {$section}", $photo->path, $this->oldLabel($photo));
                    } else {
                        $files[] = $this->file($this->folder($type), $section, $photo->path, $this->oldLabel($photo));
                    }
                }
            }
        }

        $checkpoint = $certification->checkpoint;

        return [...$files, ...($checkpoint === null ? [] : $this->checkpointFiles($checkpoint)), ...$reinspectionFiles];
    }

    /**
     * Get the photos of the checkpoint: the one of the container, the ones of each photo step and the extra ones.
     *
     * @return list<ZipFile>
     */
    private function checkpointFiles(Checkpoint $checkpoint): array
    {
        $files = [];

        if ($checkpoint->container_photo_path !== null && ! $checkpoint->isContainerPhotoPurged()) {
            $files[] = ['name' => self::CHECKPOINT_FOLDER.'/00 Contenedor.jpg', 'path' => $checkpoint->container_photo_path];
        }

        /** @var Collection<int, CheckpointStep> $steps */
        $steps = $checkpoint->steps()->with(['section', 'photos'])->orderBy('position')->orderBy('id')->get();

        foreach ($steps->values() as $index => $step) {
            $section = sprintf('%02d %s', $index + 1, $this->clean($step->section->name));

            foreach ($step->photos->reject(fn (CheckpointPhoto $photo): bool => $photo->isPurged()) as $photo) {
                $files[] = $this->file(self::CHECKPOINT_FOLDER, $section, $photo->path);
            }
        }

        foreach ($checkpoint->extraPhotos()->get()->reject(fn (CheckpointPhoto $photo): bool => $photo->isPurged()) as $photo) {
            $files[] = $this->file(self::CHECKPOINT_FOLDER, 'Extra', $photo->path);
        }

        return $files;
    }

    /**
     * Get the ids of the photos taken in a reinspection: the ones of its reopened sections taken once it started.
     *
     * @param  Collection<int, Reinspection>  $reinspections
     * @param  Collection<int, CertificationStep>  $steps
     * @return list<int>
     */
    private function reinspectionPhotoIds(Collection $reinspections, Collection $steps): array
    {
        $ids = [];

        foreach ($reinspections as $reinspection) {
            foreach ($steps->whereIn('id', $reinspection->reopenedStepIds()) as $step) {
                foreach ($step->photos as $photo) {
                    if ($photo->created_at !== null && $reinspection->created_at !== null && $photo->created_at->gte($reinspection->created_at)) {
                        $ids[] = $photo->id;
                    }
                }
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * Get the file of a photo inside its folder, numbered after the photos that already went with the same name.
     *
     * @return ZipFile
     */
    private function file(string $folder, string $name, string $path, string $suffix = ''): array
    {
        $key = "{$folder}/{$name}";
        $this->taken[$key] = ($this->taken[$key] ?? 0) + 1;

        return ['name' => "{$key} - {$this->taken[$key]}{$suffix}.jpg", 'path' => $path];
    }

    /**
     * Get the folder of the photos of a type of section, numbered so the folders show in this order.
     */
    private function folder(CertificationSectionType $type): string
    {
        return match ($type) {
            CertificationSectionType::Internal => '1 Inspección interna',
            CertificationSectionType::External => '2 Inspección externa',
            CertificationSectionType::Checkpoint => self::CHECKPOINT_FOLDER,
        };
    }

    /**
     * Get the mark of a photo a replacement left out of date, the same the screens show (H38 and H35).
     */
    private function oldLabel(CertificationPhoto $photo): string
    {
        return match (true) {
            ! $photo->isSuperseded() => '',
            (bool) $photo->supersedingReplacement?->isFromReinspection() => ' (antes de la reinspección)',
            default => ' (antes del reemplazo)',
        };
    }

    /**
     * Get the name of a section without the characters a file name cannot carry.
     */
    private function clean(string $name): string
    {
        return trim((string) preg_replace('/[\\\\\/:*?"<>|]+/', '-', $name));
    }
}
