<?php

namespace App\Actions\GpsDevices;

use App\Enums\GpsDeviceMovementOrigin;
use App\Enums\GpsDeviceMovementType;
use App\Enums\GpsDeviceStatus;
use App\Models\Certification;
use App\Models\Checkpoint;
use App\Models\GpsDevice;
use App\Models\GpsDeviceAssignment;
use App\Models\GpsDeviceMaintenance;
use App\Models\GpsDeviceMovement;
use App\Models\Reinspection;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * Describe where a GPS lock has been (H49): its trips, one for each assignment to a kit, with their milestones, and its
 * maintenances and reservations (H53) between them, the last one first. The milestones are in order; the certification, the checkpoint and the
 * reinspection are of the unit and come from their own records, and the others are movements of the lock.
 *
 * @phpstan-type Milestone array{at: CarbonInterface, title: string, url: string|null, badge: array{label: string, variant: string}|null, detail: string, isMovement: bool}
 * @phpstan-type Entry array{startedAt: CarbonInterface, title: string, period: string, isOverdue: bool, milestones: list<Milestone>}
 */
class DescribeGpsDeviceHistory
{
    /**
     * @return list<Entry>
     */
    public function handle(GpsDevice $gpsDevice): array
    {
        $assignments = $gpsDevice->assignments()
            ->with([
                'movements.user',
                'kitDispatch.receiver',
                'kit.gpsDeviceAssignments.gpsDevice',
                'kit.certifications.certifier',
                'kit.certifications.closer',
                'kit.certifications.annuller',
                'kit.certifications.checkpoint.starter',
                'kit.certifications.checkpoint.closer',
                'kit.certifications.checkpoint.reinspections.starter',
                'kit.certifications.checkpoint.reinspections.closer',
            ])
            ->orderBy('id')
            ->get();
        $maintenances = $gpsDevice->maintenances()->with(['provider', 'departureUser', 'returnUser'])->orderBy('id')->get();

        $entries = [
            ...$assignments->values()->map(fn (GpsDeviceAssignment $assignment, int $index): array => $this->trip($assignment, $index + 1))->all(),
            ...$maintenances->map(fn (GpsDeviceMaintenance $maintenance): array => $this->maintenance($maintenance))->all(),
            ...$this->reservations($gpsDevice->reservationMovements()->with('user')->get()),
        ];
        usort($entries, fn (array $first, array $second): int => $second['startedAt'] <=> $first['startedAt']);

        return $entries;
    }

    /**
     * @return Entry
     */
    private function trip(GpsDeviceAssignment $assignment, int $number): array
    {
        $startedAt = $assignment->created_at ?? now();
        $return = $assignment->movements->firstWhere('type', GpsDeviceMovementType::WarehouseReturn);
        $movements = $assignment->movements->sortBy('id')->map(fn (GpsDeviceMovement $movement): array => $this->movementMilestone($movement, $assignment))->values()->all();

        // The first movement starts the trip and, at the same time, the unit goes before what happened to its lock.
        $milestones = [...array_slice($movements, 0, 1), ...$this->unitMilestones($assignment), ...array_slice($movements, 1)];
        usort($milestones, fn (array $first, array $second): int => $first['at'] <=> $second['at']);

        return [
            'startedAt' => $startedAt,
            'title' => "Viaje {$number}".($assignment->kit === null ? '' : " · {$assignment->kit->pouch_code}"),
            'period' => $return === null ? 'En curso desde el '.$this->day($startedAt) : $this->day($startedAt).' a '.$this->day($return->created_at ?? now()),
            'isOverdue' => false,
            'milestones' => $milestones,
        ];
    }

    /**
     * Get the milestones of the unit the lock travelled with that began before it was released.
     *
     * @return list<Milestone>
     */
    private function unitMilestones(GpsDeviceAssignment $assignment): array
    {
        $startedAt = $assignment->created_at ?? now();
        $releasedAt = $assignment->released_at;
        $happened = fn (?CarbonInterface $at): bool => $at !== null && ($releasedAt === null || $at->lessThanOrEqualTo($releasedAt));
        $milestones = [];

        foreach ($assignment->kit->certifications ?? new Collection as $certification) {
            if (! $happened($certification->started_at) || $certification->annulled_at?->lessThan($startedAt)) {
                continue;
            }

            $milestones[] = $this->certificationMilestone($certification);
            $checkpoint = $certification->checkpoint;

            if ($checkpoint === null || ! $happened($checkpoint->created_at)) {
                continue;
            }

            $milestones[] = $this->checkpointMilestone($checkpoint);

            foreach ($checkpoint->reinspections->filter(fn (Reinspection $reinspection): bool => $happened($reinspection->created_at)) as $reinspection) {
                $milestones[] = $this->reinspectionMilestone($reinspection, $checkpoint);
            }
        }

        return $milestones;
    }

    /**
     * @return Milestone
     */
    private function certificationMilestone(Certification $certification): array
    {
        return [
            'at' => $certification->started_at,
            'title' => "Certificación {$certification->container}",
            'url' => route('intranet.certifications.show', $certification),
            'badge' => $certification->isAnnulled() ? ['label' => 'Anulada', 'variant' => 'danger'] : null,
            'detail' => $this->join([
                "Iniciada el {$this->time($certification->started_at)}",
                $certification->certifier->name,
                $certification->closed_at === null ? null : "cerrada el {$this->time($certification->closed_at)} por {$certification->closer?->name}",
                $certification->annulled_at === null ? null : "anulada el {$this->time($certification->annulled_at)} por {$certification->annuller?->name}",
            ]),
            'isMovement' => false,
        ];
    }

    /**
     * @return Milestone
     */
    private function checkpointMilestone(Checkpoint $checkpoint): array
    {
        $startedAt = $checkpoint->created_at ?? now();

        return [
            'at' => $startedAt,
            'title' => 'Checkpoint',
            'url' => route('intranet.checkpoints.show', $checkpoint),
            'badge' => null,
            'detail' => $this->join([
                "Iniciado el {$this->time($startedAt)}",
                $checkpoint->starter?->name,
                $checkpoint->closed_at === null ? null : "cerrado el {$this->time($checkpoint->closed_at)} por {$checkpoint->closer?->name}",
            ]),
            'isMovement' => false,
        ];
    }

    /**
     * @return Milestone
     */
    private function reinspectionMilestone(Reinspection $reinspection, Checkpoint $checkpoint): array
    {
        $startedAt = $reinspection->created_at ?? now();

        return [
            'at' => $startedAt,
            'title' => 'Reinspección',
            'url' => route('intranet.checkpoints.show', $checkpoint),
            'badge' => null,
            'detail' => $this->join([
                $this->time($startedAt),
                $reinspection->starter->name,
                "Motivo: {$reinspection->reason}",
                $reinspection->closed_at === null ? null : "cerrada el {$this->time($reinspection->closed_at)} por {$reinspection->closer?->name}",
            ]),
            'isMovement' => false,
        ];
    }

    /**
     * @return Milestone
     */
    private function movementMilestone(GpsDeviceMovement $movement, GpsDeviceAssignment $assignment): array
    {
        $movement->setRelation('assignment', $assignment);
        $receiver = $movement->type === GpsDeviceMovementType::Dispatch ? $assignment->kitDispatch?->receiver->full_name : null;

        return [
            'at' => $movement->created_at ?? now(),
            'title' => $movement->title(),
            'url' => null,
            'badge' => $this->movementBadge($movement),
            'detail' => $this->join([
                $movement->happenedAt(),
                $movement->user->name.($movement->assumedWhen() === null ? '' : ", {$movement->assumedWhen()}"),
                $receiver === null ? null : "a {$receiver}",
                $this->otherLock($movement, $assignment),
                $this->reason($movement),
            ]),
            'isMovement' => true,
        ];
    }

    /**
     * @return array{label: string, variant: string}|null
     */
    private function movementBadge(GpsDeviceMovement $movement): ?array
    {
        if ($movement->type === GpsDeviceMovementType::WarehouseReturn && $movement->to_status === GpsDeviceStatus::InMaintenance) {
            return ['label' => 'A mantenimiento', 'variant' => 'purple'];
        }

        $label = $movement->originLabel();

        // A removal by hand already says so in its title.
        if ($label === null || $movement->origin === GpsDeviceMovementOrigin::Manual) {
            return null;
        }

        return ['label' => $label, 'variant' => $movement->origin === GpsDeviceMovementOrigin::Confirmed ? 'success' : 'muted'];
    }

    /**
     * Get the lock that replaced this one, or the one this one replaced, in a reassignment of their kit.
     */
    private function otherLock(GpsDeviceMovement $movement, GpsDeviceAssignment $assignment): ?string
    {
        $ofKit = $assignment->kit?->gpsDeviceAssignments;

        return match ($movement->type) {
            GpsDeviceMovementType::ReassignmentRemoval => $this->withCode('entró', $ofKit?->where('id', '>', $assignment->id)->sortBy('id')->first()),
            GpsDeviceMovementType::ReassignmentEntry => $this->withCode('salió', $ofKit?->where('id', '<', $assignment->id)->sortByDesc('id')->first()),
            default => null,
        };
    }

    private function withCode(string $verb, ?GpsDeviceAssignment $assignment): ?string
    {
        return $assignment === null ? null : "{$verb} {$assignment->gpsDevice->code}";
    }

    /**
     * Get the reason of a movement, which in a return is an observation.
     */
    private function reason(GpsDeviceMovement $movement): ?string
    {
        if ($movement->reason === null) {
            return null;
        }

        return ($movement->type === GpsDeviceMovementType::WarehouseReturn ? 'Observación' : 'Motivo').": {$movement->reason}";
    }

    /**
     * @return Entry
     */
    private function maintenance(GpsDeviceMaintenance $maintenance): array
    {
        $startedAt = $maintenance->created_at ?? now();
        $departedOn = $maintenance->departed_on;
        $returnedOn = $maintenance->returned_on;
        $milestones = [[
            'at' => $startedAt,
            'title' => 'Salida a mantenimiento',
            'url' => null,
            'badge' => null,
            'detail' => $this->join([
                $departedOn->format('d/m/Y'),
                $maintenance->expected_return_on === null ? null : "prevista {$maintenance->expected_return_on->format('d/m/Y')}",
                $maintenance->provider?->business_name,
                $maintenance->departureUser->name,
                "Motivo: {$maintenance->reason}",
            ]),
            'isMovement' => true,
        ]];

        if ($returnedOn !== null) {
            $milestones[] = [
                'at' => $maintenance->updated_at ?? now(),
                'title' => 'Retorno de mantenimiento',
                'url' => null,
                'badge' => null,
                'detail' => $this->join([
                    $returnedOn->format('d/m/Y'),
                    $maintenance->returnUser?->name,
                    $maintenance->return_notes === null ? null : "Observación: {$maintenance->return_notes}",
                ]),
                'isMovement' => true,
            ];
        }

        return [
            'startedAt' => $startedAt,
            'title' => 'Mantenimiento',
            'period' => $returnedOn === null
                ? "En curso desde el {$departedOn->format('d/m/Y')}"
                : "{$departedOn->format('d/m/Y')} a {$returnedOn->format('d/m/Y')} · ".trans_choice('{1} :count día|[0,*] :count días', (int) $departedOn->diffInDays($returnedOn)),
            'isOverdue' => $maintenance->isOverdue(),
            'milestones' => $milestones,
        ];
    }

    /**
     * Get one entry for each reservation, with its release when it was released (H53).
     *
     * @param  Collection<int, GpsDeviceMovement>  $movements
     * @return list<Entry>
     */
    private function reservations(Collection $movements): array
    {
        $entries = [];
        $reservation = null;

        foreach ($movements as $movement) {
            if ($movement->type === GpsDeviceMovementType::Reservation) {
                $reservation = $movement;
                $entries[] = $this->reservation($movement, null);
            } elseif ($reservation !== null) {
                $entries[array_key_last($entries)] = $this->reservation($reservation, $movement);
                $reservation = null;
            }
        }

        return $entries;
    }

    /**
     * @return Entry
     */
    private function reservation(GpsDeviceMovement $reservation, ?GpsDeviceMovement $release): array
    {
        $startedAt = $reservation->created_at ?? now();
        $milestones = array_map(fn (GpsDeviceMovement $movement): array => [
            'at' => $movement->created_at ?? now(),
            'title' => $movement->title(),
            'url' => null,
            'badge' => null,
            'detail' => $this->join([$movement->happenedAt(), $movement->user->name, $this->reason($movement)]),
            'isMovement' => true,
        ], $release === null ? [$reservation] : [$reservation, $release]);

        if ($release === null) {
            $period = "Desde el {$this->day($startedAt)}";
        } else {
            $releasedAt = $release->created_at ?? now();
            $days = (int) $this->localDay($startedAt)->diffInDays($this->localDay($releasedAt));
            $period = "{$this->day($startedAt)} a {$this->day($releasedAt)} · ".trans_choice('{1} :count día|[0,*] :count días', $days);
        }

        return [
            'startedAt' => $startedAt,
            'title' => 'Reserva',
            'period' => $period,
            'isOverdue' => false,
            'milestones' => $milestones,
        ];
    }

    /**
     * Get the start of the day in Lima of a moment, to count whole days.
     */
    private function localDay(CarbonInterface $at): CarbonInterface
    {
        return $at->copy()->timezone(config('app.display_timezone'))->startOfDay();
    }

    private function day(CarbonInterface $at): string
    {
        return $at->copy()->timezone(config('app.display_timezone'))->format('d/m/Y');
    }

    private function time(CarbonInterface $at): string
    {
        return $at->copy()->timezone(config('app.display_timezone'))->format('d/m/Y H:i');
    }

    /**
     * @param  list<string|null>  $parts
     */
    private function join(array $parts): string
    {
        return implode(' · ', array_filter($parts, fn (?string $part): bool => $part !== null));
    }
}
