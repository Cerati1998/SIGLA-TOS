<?php

namespace App\Actions\Certifications;

use App\Http\Requests\StorePhotoRequest;
use App\Models\CertificationPhoto;
use App\Models\CertificationStep;
use App\Models\Reinspection;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Save a photo that the phone took in a section of an inspection and uploaded in the background (T147), as a new one or
 * in the place of another. A photo that already arrived is not saved again. If the photo it replaces is gone, it is
 * kept as a new one, so the evidence is not lost.
 */
class ReceiveCertificationPhoto
{
    public function __construct(
        private FindInspectionLock $findLock,
        private AddCertificationPhoto $addPhoto,
        private ReplaceCertificationPhoto $replacePhoto,
    ) {}

    /**
     * @throws ConflictHttpException When the section cannot take photos now.
     */
    public function handle(CertificationStep $step, StorePhotoRequest $request, User $uploader): CertificationPhoto
    {
        $uploadId = $request->uploadId();
        $received = $this->received($uploadId);

        if ($received !== null) {
            return $received;
        }

        $this->ensureItTakesPhotos($step);

        $replaced = $request->replacedPhotoId() === null ? null : $step->currentPhotos()->find($request->replacedPhotoId());

        try {
            return $replaced === null
                ? $this->addPhoto->handle($step, $request->photo(), $request->thumbnail(), $uploader, $uploadId, $request->takenAt())
                : $this->replacePhoto->handle($replaced, $request->photo(), $request->thumbnail(), $uploader, $uploadId);
        } catch (UniqueConstraintViolationException $exception) {
            return $this->received($uploadId) ?? throw $exception;
        }
    }

    private function received(string $uploadId): ?CertificationPhoto
    {
        return CertificationPhoto::query()->where('upload_id', $uploadId)->first();
    }

    /**
     * Refuse the photo when the section is locked, or when a reinspection still has an incorrect series to replace in
     * it: its new photos come after it (H35).
     */
    private function ensureItTakesPhotos(CertificationStep $step): void
    {
        $lock = $this->findLock->handle($step->certification, $step->id);

        if ($lock !== null) {
            throw new ConflictHttpException($lock['title'].'. '.$lock['text']);
        }

        /** @var Reinspection|null $reinspection */
        $reinspection = $step->certification->openReinspection()->first();

        if ($reinspection?->devices()->where('certification_step_id', $step->id)->whereNull('security_device_replacement_id')->exists()) {
            throw new ConflictHttpException('Reemplaza la serie incorrecta antes de tomar las fotos nuevas.');
        }
    }
}
