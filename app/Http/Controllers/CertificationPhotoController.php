<?php

namespace App\Http\Controllers;

use App\Models\CertificationPhoto;
use App\Services\PhotoStorage;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serves the photos of the certifications from the S3 of SILO, only with a session (H18). A purged photo is gone (H43),
 * and so is the photo of a certification of another branch (T144).
 */
class CertificationPhotoController extends Controller
{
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
