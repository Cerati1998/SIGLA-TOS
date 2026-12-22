<?php

namespace App\Actions\Checkpoints;

use App\Models\Checkpoint;

/**
 * Tell why a checkpoint cannot be edited now, or null when it can: it was closed (H34, criterion 11) or it waits for a
 * reinspection (H35).
 */
class FindCheckpointLock
{
    /**
     * @return array{title: string, text: string}|null
     */
    public function handle(Checkpoint $checkpoint): ?array
    {
        if ($checkpoint->isClosed()) {
            return ['title' => 'Checkpoint cerrado', 'text' => 'No se puede editar: el checkpoint ya está cerrado.'];
        }

        if ($checkpoint->isInReinspection()) {
            return ['title' => 'Checkpoint en reinspección', 'text' => 'No se puede editar hasta que se cierre la reinspección.'];
        }

        return null;
    }
}
