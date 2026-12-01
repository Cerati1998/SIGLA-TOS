<?php

namespace App\Console\Commands;

use App\Actions\Photos\PurgeExpiredPhotos as PurgeExpiredPhotosAction;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Purges the photos of evidence whose retention ran out (H43). The schedule runs it every day at 03:00, Lima time, and
 * it can also be run by hand over SSH.
 */
#[Signature('photos:purge-expired')]
#[Description('Borra del S3 de SILO las fotos de evidencia cuyo plazo de retención venció (H43)')]
class PurgeExpiredPhotos extends Command
{
    /**
     * Execute the console command. It fails when a photo could not be deleted, so the schedule leaves it in its log.
     */
    public function handle(PurgeExpiredPhotosAction $purgeExpiredPhotos): int
    {
        $result = $purgeExpiredPhotos->handle();

        $this->info("Fotos vencidas borradas: {$result['purged']}.");

        if ($result['failed'] > 0) {
            $this->error("Fotos que no se pudieron borrar: {$result['failed']}. Se vuelven a intentar en la próxima ejecución.");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
