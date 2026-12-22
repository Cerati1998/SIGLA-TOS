<?php

namespace Tests\Concerns;

use App\Models\CertificationStep;
use App\Models\Checkpoint;
use App\Models\CheckpointStep;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

/**
 * Uploads photos as the photo queue of the phone does (T147), with the signed-in inspector of the test.
 */
trait UploadsPhotos
{
    /**
     * @param  array<string, mixed>  $data
     */
    protected function uploadInspectionPhoto(CertificationStep $step, array $data = []): TestResponse
    {
        return $this->uploadPhoto(route('intranet.certification-photos.store', $step), $data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function uploadCheckpointPhoto(Checkpoint $checkpoint, ?CheckpointStep $step, array $data = []): TestResponse
    {
        return $this->uploadPhoto(route('intranet.checkpoint-photos.store', $checkpoint), ['step_id' => $step?->id, ...$data]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function uploadPhoto(string $url, array $data): TestResponse
    {
        return $this->actingAs($this->inspector)->post($url, [
            'upload_id' => (string) Str::uuid(),
            'photo' => UploadedFile::fake()->image('foto.jpg'),
            'thumbnail' => UploadedFile::fake()->image('miniatura.jpg'),
            'age' => 0,
            ...$data,
        ], ['Accept' => 'application/json']);
    }
}
