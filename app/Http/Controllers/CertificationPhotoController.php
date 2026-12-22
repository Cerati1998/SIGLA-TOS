<?php

namespace App\Http\Controllers;

use App\Actions\Certifications\ReceiveCertificationPhoto;
use App\Http\Requests\StorePhotoRequest;
use App\Models\CertificationPhoto;
use App\Models\CertificationStep;
use App\Models\User;
use App\Services\PhotoStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serves the photos of the certifications from the S3 of SILO, only with a session (H18). A purged photo is gone (H43),
 * and so is the photo of a certification of another branch (T144).
 */
class CertificationPhotoController extends Controller
{
    /**
     * Save a photo that the phone uploads in the background (T147).
     */
    public function store(StorePhotoRequest $request, CertificationStep $certificationStep, ReceiveCertificationPhoto $receivePhoto): JsonResponse
    {
        // The certification of another branch is not found (T144).
        $certificationStep->certification ?? abort(404);
        /** @var User $user */
        $user = $request->user();

        return response()->json(['id' => $receivePhoto->handle($certificationStep, $request, $user)->id]);
    }

    /**
     * Show a photo at its full size.
     */
    public function show(CertificationPhoto $certificationPhoto, PhotoStorage $photoStorage): StreamedResponse
    {
        Gate::authorize('viewPhotos', $certificationPhoto->step->certification ?? abort(404));
        abort_if($certificationPhoto->isPurged(), 404);

        return $photoStorage->response($certificationPhoto->path);
    }

    /**
     * Show the thumbnail of a photo.
     */
    public function thumbnail(CertificationPhoto $certificationPhoto, PhotoStorage $photoStorage): StreamedResponse
    {
        Gate::authorize('viewPhotos', $certificationPhoto->step->certification ?? abort(404));
        abort_if($certificationPhoto->isPurged(), 404);

        return $photoStorage->response($certificationPhoto->thumbnail_path);
    }
}
