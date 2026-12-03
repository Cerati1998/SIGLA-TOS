<?php

namespace App\Services;

use App\Enums\GpsTripReportStatus;
use App\Models\GpsDeviceMovement;
use App\Models\GpsTripReport;

/**
 * A trip of a GPS lock with a unit, from its installation to its removal, with its report (H50). It is not over while
 * the lock is still installed.
 */
readonly class GpsTrip
{
    public const string WITHOUT_ID = 'El candado no tenía ID de 24HM al despacharse.';

    public function __construct(
        public GpsDeviceMovement $installation,
        public ?GpsDeviceMovement $removal,
        public ?GpsTripReport $report,
    ) {}

    /**
     * Describe how the lock is in the trip. One that left by a reassignment does not say its reason here (H48).
     */
    public function description(): ?string
    {
        $movement = $this->removal ?? $this->installation;

        return $movement->description()
            ?? ($movement === $this->removal ? "{$movement->to_status->label()} el {$movement->happenedAt()} · reasignación" : null);
    }

    /**
     * Get whether the lock left with an id of the monitoring platform.
     */
    public function isMonitored(): bool
    {
        return $this->installation->assignment?->monitoring_asset_id !== null;
    }

    /**
     * Get whether the report can be asked for, even again.
     */
    public function canBeRequested(): bool
    {
        return $this->removal !== null && $this->isMonitored();
    }

    /**
     * Get the name of how its report is, as shown on screen.
     */
    public function label(): string
    {
        return match (true) {
            ! $this->isMonitored() => 'No disponible',
            $this->removal === null => 'En viaje',
            default => $this->report?->status->label() ?? 'Sin consultar',
        };
    }

    /**
     * Get the variant of the badge of how its report is.
     */
    public function badge(): string
    {
        return $this->canBeRequested() ? $this->report?->status->badge() ?? 'muted' : 'muted';
    }

    /**
     * Get what is told about its report on screen, with how many points go in the PDF.
     */
    public function note(int $points): string
    {
        return match (true) {
            ! $this->isMonitored() => self::WITHOUT_ID,
            $this->removal === null => 'Se pide a 24HM cuando el candado se retira.',
            $this->report === null => 'Todavía no se consultó a 24HM.',
            default => match ($this->report->status) {
                GpsTripReportStatus::Pending => "Se pidió a 24HM el {$this->date($this->report->requested_at)}. Puede tardar unos minutos.",
                GpsTripReportStatus::Ready => sprintf(
                    '%s en el PDF, de %s y %s. Consultado el %s.',
                    trans_choice(':count punto|:count puntos', $points),
                    trans_choice(':count posición|:count posiciones', count($this->report->positions ?? [])),
                    trans_choice(':count evento|:count eventos', count($this->report->events ?? [])),
                    $this->date($this->report->fetched_at),
                ),
                GpsTripReportStatus::Empty => "24HM no tiene posiciones entre el {$this->installation->happenedAt()} y el {$this->removal->happenedAt()}.",
                GpsTripReportStatus::Failed => "{$this->report->failure} Se pidió el {$this->date($this->report->requested_at)}."
                    .($this->report->hasPoints() ? " El PDF lleva lo consultado el {$this->date($this->report->fetched_at)}." : ''),
            },
        };
    }

    /**
     * Get why the PDF has no points of the trip.
     */
    public function missingPointsReason(): string
    {
        return match (true) {
            ! $this->isMonitored() => self::WITHOUT_ID,
            $this->report?->status === GpsTripReportStatus::Empty => '24HM no tiene posiciones en ese período.',
            default => 'El reporte GPS todavía no está disponible.',
        };
    }

    /**
     * Get how long the lock was installed, as in "1 día, 4 horas y 5 minutos".
     */
    public function duration(): string
    {
        $minutes = (int) abs(($this->installation->created_at ?? now())->diffInMinutes($this->removal->created_at ?? now()));

        return sprintf(
            '%s, %s y %s',
            trans_choice(':count día|:count días', intdiv($minutes, 1440)),
            trans_choice(':count hora|:count horas', intdiv($minutes % 1440, 60)),
            trans_choice(':count minuto|:count minutos', $minutes % 60),
        );
    }

    /**
     * Get a moment in Lima time, as in "03/12/2026 a las 04:47".
     */
    private function date(?\DateTimeInterface $moment): string
    {
        return $moment === null ? '—' : now()->setTimestamp($moment->getTimestamp())->timezone(config('app.display_timezone'))->format('d/m/Y \a \l\a\s H:i');
    }
}
