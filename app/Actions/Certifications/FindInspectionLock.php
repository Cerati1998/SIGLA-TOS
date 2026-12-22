<?php

namespace App\Actions\Certifications;

use App\Models\Certification;

/**
 * Tell why a section of a certification cannot be edited now, or null when it can: its assignment was annulled (H32) or
 * it was closed (H18, criterion 11), unless a reinspection reopened the section (H35).
 */
class FindInspectionLock
{
    /**
     * @return array{title: string, text: string}|null
     */
    public function handle(Certification $certification, int $stepId): ?array
    {
        if ($certification->isAnnulled()) {
            return ['title' => 'Asignación anulada', 'text' => 'No se puede editar: se anuló la asignación de su kit.'];
        }

        if (! $certification->isClosed()) {
            return null;
        }

        if (in_array($stepId, $certification->openReinspection()->first()?->reopenedStepIds() ?? [], true)) {
            return null;
        }

        return ['title' => 'Certificación cerrada', 'text' => 'No se puede editar. Para corregir sus fotos, reapertúrala desde Asignaciones.'];
    }
}
