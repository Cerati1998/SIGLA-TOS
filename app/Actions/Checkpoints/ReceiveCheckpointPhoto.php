<?php

namespace App\Actions\Checkpoints;

use App\Enums\CheckpointSectionKind;
use App\Http\Requests\StorePhotoRequest;
use App\Models\Checkpoint;
use App\Models\CheckpointPhoto;
use App\Models\CheckpointStep;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Save a photo that the phone took in a checkpoint and uploaded in the background (T147): of a photo step, or an extra
 * one without a step, as a new one or in the place of another. A photo that already arrived is not saved again. If the
 * photo it replaces is gone, it is kept as a new one, so the evidence is not lost.
 */
class ReceiveCheckpointPhoto
{
    public function __construct(
        private FindCheckpointLock $findLock,
        private AddCheckpointPhoto $addPhoto,
        private ReplaceCheckpointPhoto $replacePhoto,
    ) {}

    /**
     * @throws ConflictHttpException When the checkpoint cannot be edited now.
     */
    public function handle(Checkpoint $checkpoint, StorePhotoRequest $request, User $uploader): CheckpointPhoto
    {
        $uploadId = $request->uploadId();
        $received = $this->received($uploadId);

        if ($received !== null) {
            return $received;
        }

        $lock = $this->findLock->handle($checkpoint);

        if ($lock !== null) {
            throw new ConflictHttpException($lock['title'].'. '.$lock['text']);
        }

        $step = $request->stepId() === null
            ? null
            : $checkpoint->steps()->where('kind', CheckpointSectionKind::Photos)->findOrFail($request->stepId());
        $replaced = $this->replacedPhoto($checkpoint, $step, $request->replacedPhotoId());

        try {
            return $replaced === null
                ? $this->addPhoto->handle($checkpoint, $step, $request->photo(), $request->thumbnail(), $uploader, $uploadId)
                : $this->replacePhoto->handle($replaced, $request->photo(), $request->thumbnail(), $uploader, $uploadId);
        } catch (UniqueConstraintViolationException $exception) {
            return $this->received($uploadId) ?? throw $exception;
        }
    }

    private function received(string $uploadId): ?CheckpointPhoto
    {
        return CheckpointPhoto::query()->where('upload_id', $uploadId)->first();
    }

    private function replacedPhoto(Checkpoint $checkpoint, ?CheckpointStep $step, ?int $photoId): ?CheckpointPhoto
    {
        return $photoId === null ? null : $checkpoint->photos()->where('checkpoint_step_id', $step?->id)->find($photoId);
    }
}
