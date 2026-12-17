<?php

namespace App\Http\Controllers;

use App\Actions\Certifications\DescribeCertification;
use App\Actions\Certifications\ListPendingInspections;
use App\Actions\Certifications\ZipCertificationPhotos;
use App\Actions\Checkpoints\DescribeCheckpoint;
use App\Actions\GpsDevices\DescribeGpsTripReport;
use App\Actions\GpsDevices\ListGpsTrips;
use App\Enums\CertificationStatus;
use App\Models\Certification;
use App\Models\CertificationPhoto;
use App\Models\CheckpointPhoto;
use App\Models\User;
use App\Services\GpsTrip;
use App\Services\PhotoStorage;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class CertificationController extends Controller
{
    /**
     * The longest side, in px, of each photo in the PDF: three to a row of an A4 page, it still reads when zoomed.
     */
    private const int PDF_PHOTO_SIDE = 1024;

    /**
     * Show the panel of the certifications: the assignment, the internal and external inspections, with how many
     * units each inspection has pending (T58), and the list of assignments, with how many are ready to close.
     */
    public function index(ListPendingInspections $listPendingInspections): View
    {
        return view('pages.certifications.index', [
            'pending' => $listPendingInspections->counts(),
            'readyToClose' => Certification::query()->whereStatus(CertificationStatus::ReadyToClose)->count(),
        ]);
    }

    /**
     * Show the detail of a certification, only to read (H20, criterion 4). An inspector without the permission to see
     * those of all sees only the ones they started (H24, criterion 6).
     */
    public function show(Certification $certification): View
    {
        Gate::authorize('view', $certification);

        return view('pages.certifications.show', ['certification' => $certification]);
    }

    /**
     * Show the PDF of a closed certification: its header, the devices placed on the drawings of the container and the
     * photos of each section (H20, criteria 5 and 6). Each photo goes shrunk from the whole photo, not from its
     * thumbnail, so it stays sharp when zoomed and the PDF does not carry the photos as they are (T85). There is no PDF
     * while it is in reinspection (H35, criterion 9). Once its checkpoint is closed, the PDF ends with it: its data, the
     * series verified, its reinspections and its photos (T97).
     */
    public function pdf(Request $request, Certification $certification, DescribeCertification $describeCertification, DescribeCheckpoint $describeCheckpoint, ListGpsTrips $listGpsTrips, DescribeGpsTripReport $describeGpsTripReport, PhotoStorage $photoStorage): Response
    {
        Gate::authorize('view', $certification);
        abort_unless($certification->isClosed() && ! $certification->isInReinspection(), 404);

        /** @var User $user */
        $user = $request->user();
        $checkpoint = $certification->checkpoint;
        $closedCheckpoint = $checkpoint !== null && $checkpoint->isClosed() ? $checkpoint : null;

        return Pdf::loadView('pdf.certifications.certification', [
            ...$describeCertification->handle($certification),
            'certification' => $certification,
            'photoData' => fn (CertificationPhoto|CheckpointPhoto $photo): string => $photo->isPurged() ? '' : $photoStorage->resizedDataUri($photo->path, self::PDF_PHOTO_SIDE),
            'checkpoint' => $closedCheckpoint === null ? null : [
                ...$describeCheckpoint->handle($closedCheckpoint),
                'checkpoint' => $closedCheckpoint,
                'containerPhoto' => match (true) {
                    $closedCheckpoint->container_photo_path === null => null,
                    $closedCheckpoint->isContainerPhotoPurged() => '',
                    default => $photoStorage->resizedDataUri($closedCheckpoint->container_photo_path, self::PDF_PHOTO_SIDE),
                },
            ],
            'trips' => collect($listGpsTrips->handle($certification))
                ->filter(fn (GpsTrip $trip): bool => $trip->removal !== null)
                ->map(fn (GpsTrip $trip): array => ['trip' => $trip, 'report' => $trip->report?->hasPoints() ? $describeGpsTripReport->handle($trip->report) : null]),
            'generatedBy' => $user->name,
        ])
            ->setPaper('a4')
            ->stream(sprintf('Certificación %s.pdf', $certification->container));
    }

    /**
     * Download the photos of an assignment in a zip, one folder for each inspection and one for the checkpoint with its
     * reinspections (T142). An inspector without the permission to see those of all downloads only the ones they
     * started. Without photos, or when they cannot be read, it goes back to the list with a notice.
     */
    public function photos(Certification $certification, ZipCertificationPhotos $zipCertificationPhotos): BinaryFileResponse|RedirectResponse
    {
        Gate::authorize('view', $certification);

        try {
            $path = $zipCertificationPhotos->handle($certification);
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('toast', ['icon' => 'error', 'title' => 'No se pudieron descargar las fotos', 'text' => "No se pudieron leer las fotos de {$certification->container}. Intenta de nuevo."]);
        }

        if ($path === null) {
            return back()->with('toast', ['icon' => 'warning', 'title' => 'Sin fotos para descargar', 'text' => "{$certification->container} todavía no tiene fotos."]);
        }

        return response()->download($path, "{$certification->container}-fotos.zip", ['Content-Type' => 'application/zip'])->deleteFileAfterSend();
    }
}
