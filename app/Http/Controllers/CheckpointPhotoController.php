<?php

namespace App\Http\Controllers;

use App\Actions\Checkpoints\ReceiveCheckpointPhoto;
use App\Http\Requests\StorePhotoRequest;
use App\Models\Checkpoint;
use App\Models\CheckpointPhoto;
use App\Models\User;
use App\Services\PhotoStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CheckpointPhotoController extends Controller
{
    /**
     * Save a photo that the phone uploads in the background (T147).
     */
    public function store(StorePhotoRequest $request, Checkpoint $checkpoint, ReceiveCheckpointPhoto $receivePhoto): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json(['id' => $receivePhoto->handle($checkpoint, $request, $user)->id]);
    }

    /**
     * Show a photo of a checkpoint at its full size.
     */
    public function show(CheckpointPhoto $checkpointPhoto, PhotoStorage $photoStorage): StreamedResponse
    {
        Gate::authorize('viewPhotos', $checkpointPhoto->checkpoint ?? abort(404));
        abort_if($checkpointPhoto->isPurged(), 404);

        return $photoStorage->response($checkpointPhoto->path);
    }

    /**
     * Show the thumbnail of a photo of a checkpoint.
     */
    public function thumbnail(CheckpointPhoto $checkpointPhoto, PhotoStorage $photoStorage): StreamedResponse
    {
        Gate::authorize('viewPhotos', $checkpointPhoto->checkpoint ?? abort(404));
        abort_if($checkpointPhoto->isPurged(), 404);

        return $photoStorage->response($checkpointPhoto->thumbnail_path);
    }

    /**
     * Show the photo of the container of a checkpoint at its full size.
     */
    public function container(Checkpoint $checkpoint, PhotoStorage $photoStorage): StreamedResponse
    {
        Gate::authorize('viewPhotos', $checkpoint);
        abort_if($checkpoint->container_photo_path === null || $checkpoint->isContainerPhotoPurged(), 404);

        return $photoStorage->response($checkpoint->container_photo_path);
    }

    /**
     * Show the thumbnail of the photo of the container of a checkpoint.
     */
    public function containerThumbnail(Checkpoint $checkpoint, PhotoStorage $photoStorage): StreamedResponse
    {
        Gate::authorize('viewPhotos', $checkpoint);
        abort_if($checkpoint->container_thumbnail_path === null || $checkpoint->isContainerPhotoPurged(), 404);

        return $photoStorage->response($checkpoint->container_thumbnail_path);
    }
}
