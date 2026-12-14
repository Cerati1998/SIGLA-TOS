<?php

namespace Database\Seeders;

use App\Actions\BulkDispatches\DispatchBulkDevices;
use App\Actions\Checkpoints\MarkCheckpointSeries;
use App\Actions\Checkpoints\StartCheckpoint;
use App\Actions\GpsDevices\RemoveGpsDevice;
use App\Enums\BulkDispatchReason;
use App\Enums\SecurityDeviceStatus;
use App\Models\BulkDispatch;
use App\Models\Certification;
use App\Models\CertificationStep;
use App\Models\Checkpoint;
use App\Models\CheckpointMark;
use App\Models\Reinspection;
use App\Models\SecurityDevice;
use App\Models\SecurityDeviceReplacement;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * The checkpoints of the GWF report of week 43 (MAERSK JALAN 643N, ETA 23.10), to try the export of the GWF template
 * (H59) with the rows of the file of the company (asked by the user on 2026-12-14): each certification of
 * GwfExampleCertificationSeeder gets its checkpoint at the hours of the file, with every series correct, and the two
 * units with broken tapes get their reinspection, with the new tapes dispatched in bulk for their kit. Nothing has
 * photos, as the user asked: the steps that ask for one (closing the checkpoint and the reinspection, and the discard
 * of the replaced tape) are done here the same way, without checking photos. A broken tape that the certification did
 * not place in a section (WXG6414877) is linked to the first section with a tape, because a replacement always has
 * one. It only runs locally, after GwfExampleCertificationSeeder:
 * php artisan db:seed --class=GwfExampleCheckpointSeeder
 */
class GwfExampleCheckpointSeeder extends Seeder
{
    /**
     * The reason of the reinspections of the file.
     */
    public const string REINSPECTION_REASON = 'Cintas rotas';

    /**
     * Each checkpoint of the file, by its container: the day, the hours it started and ended in the time of Lima, its
     * comment and the tapes its reinspection changed, the broken one and the new one.
     *
     * @var array<string, array{day: string, from: string, until: string, comment?: string, replaced?: array<string, string>}>
     */
    public const array CHECKPOINTS = [
        'SILU7026941' => ['day' => '2026-10-18', 'from' => '02:40', 'until' => '02:47'],
        'TEMU9794648' => ['day' => '2026-10-17', 'from' => '18:57', 'until' => '19:00'],
        'MCDU1104565' => ['day' => '2026-10-17', 'from' => '22:56', 'until' => '23:00', 'replaced' => ['WXG6414877' => 'WXG6415778']],
        'TEMU9614427' => ['day' => '2026-10-17', 'from' => '21:00', 'until' => '21:15'],
        'SILU7046526' => ['day' => '2026-10-17', 'from' => '21:33', 'until' => '21:40'],
        'TEMU9606123' => ['day' => '2026-10-18', 'from' => '00:11', 'until' => '00:20'],
        'FBIU5426213' => ['day' => '2026-10-19', 'from' => '23:05', 'until' => '23:11'],
        'TEMU9797185' => ['day' => '2026-10-20', 'from' => '01:32', 'until' => '01:41'],
        'SILU7045480' => ['day' => '2026-10-22', 'from' => '03:30', 'until' => '03:41'],
        'SILU7020882' => ['day' => '2026-10-22', 'from' => '03:21', 'until' => '03:29'],
        'MCDU1105617' => ['day' => '2026-10-22', 'from' => '13:23', 'until' => '13:30', 'comment' => 'AGENTE DE ADUANA REALIZO EL CAMBIO DE PRECINTOS'],
        'TEMU9795789' => ['day' => '2026-10-22', 'from' => '22:28', 'until' => '22:35', 'replaced' => ['WXG6415756' => 'WXG6415924', 'WXG6415757' => 'WXG6415925']],
    ];

    private User $user;

    /**
     * Do and close the checkpoints of the file.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('GwfExampleCheckpointSeeder solo se usa en un entorno local.');
        }

        $certifications = Certification::query()
            ->where('gate_out_request_reference', 'like', GwfExampleCertificationSeeder::REFERENCE_PREFIX.'%')
            ->get()
            ->keyBy('container');

        if ($certifications->count() !== count(self::CHECKPOINTS)) {
            throw new RuntimeException('Faltan las certificaciones del reporte GWF de ejemplo: corre antes GwfExampleCertificationSeeder.');
        }

        if (Checkpoint::query()->whereIn('certification_id', $certifications->modelKeys())->exists()) {
            $this->command->warn('Los checkpoints del reporte GWF de ejemplo ya estaban cargados: no se agregó nada.');

            return;
        }

        $this->user = User::query()->orderBy('id')->firstOrFail();

        foreach (self::CHECKPOINTS as $container => $data) {
            try {
                $this->checkpoint($certifications[$container], $data);
            } finally {
                Carbon::setTestNow();
            }
        }

        $this->command->info(sprintf('Reporte GWF de ejemplo: %d checkpoints cerrados sin fotos, 2 con reinspección por cintas rotas.', count(self::CHECKPOINTS)));
    }

    /**
     * Start the checkpoint at its hour, mark its series, do its reinspection when it has one, and close it.
     *
     * @param  array{day: string, from: string, until: string, comment?: string, replaced?: array<string, string>}  $data
     */
    private function checkpoint(Certification $certification, array $data): void
    {
        $startedAt = $this->at($data['day'], $data['from']);
        Carbon::setTestNow($startedAt);
        $checkpoint = app(StartCheckpoint::class)->handle($certification, $this->user);
        $replaced = $data['replaced'] ?? [];
        $brokenIds = SecurityDevice::query()->whereIn('serial_number', array_keys($replaced))->pluck('id')->all();

        foreach ($checkpoint->steps()->with('marks')->get()->flatMap->marks as $mark) {
            app(MarkCheckpointSeries::class)->handle($mark, ! in_array($mark->security_device_id, $brokenIds, true), $this->user);
        }

        if ($replaced !== []) {
            Carbon::setTestNow($startedAt->copy()->addMinute());
            $this->reinspection($certification, $checkpoint, $replaced);
        }

        Carbon::setTestNow($this->at($data['day'], $data['until']));
        DB::transaction(function () use ($checkpoint, $data): void {
            $checkpoint->forceFill(['observations' => $data['comment'] ?? null, 'closed_at' => now(), 'closed_by' => $this->user->id])->save();
            app(RemoveGpsDevice::class)->assume($checkpoint, $this->user);
        });
    }

    /**
     * Do the reinspection of the broken tapes: dispatch the new ones in bulk for the kit, replace each broken one and
     * close it, giving the new series their marks, already correct.
     *
     * @param  array<string, string>  $replaced  The new tape of each broken one, by their serial numbers.
     */
    private function reinspection(Certification $certification, Checkpoint $checkpoint, array $replaced): void
    {
        $installedIds = array_values(SecurityDevice::query()
            ->whereIn('serial_number', array_values($replaced))
            ->get()
            ->map(fn (SecurityDevice $device): int => $device->id)
            ->all());
        $bulkDispatch = app(DispatchBulkDevices::class)->handle([
            'receiver_id' => Worker::query()->where('is_own', true)->orderBy('id')->firstOrFail()->id,
            'reason' => BulkDispatchReason::Operation->value,
            'client_id' => null,
            'kit_id' => $certification->kit_id,
            'yard_zone_id' => $certification->yard_zone_id,
            'notes' => 'Cintas para la reinspección de '.$certification->container,
        ], $installedIds, $this->user);

        DB::transaction(function () use ($certification, $checkpoint, $replaced, $bulkDispatch): void {
            $reinspection = $checkpoint->reinspections()->create([
                'certification_id' => $certification->id,
                'reason' => self::REINSPECTION_REASON,
                'started_by' => $this->user->id,
            ]);

            foreach ($replaced as $brokenSerial => $newSerial) {
                $broken = SecurityDevice::query()->with('lot')->where('serial_number', $brokenSerial)->firstOrFail();
                $new = SecurityDevice::query()->where('serial_number', $newSerial)->firstOrFail();
                $this->replace($certification, $reinspection, $bulkDispatch, $broken, $new);
            }

            $reinspection->forceFill(['closed_at' => now()->addMinute(), 'closed_by' => $this->user->id])->save();
        });
    }

    /**
     * Replace a broken tape by the new one, as ReplaceSecurityDevice does without the photo of the discard: the new
     * tape takes its place in the section, in the kit and in the marks of the checkpoint, and the broken one is
     * Descartado.
     */
    private function replace(Certification $certification, Reinspection $reinspection, BulkDispatch $bulkDispatch, SecurityDevice $broken, SecurityDevice $new): void
    {
        $step = $this->stepOf($certification, $broken);
        $reinspectionDevice = $reinspection->devices()->create(['certification_step_id' => $step->id, 'security_device_id' => $broken->id]);
        $replacement = SecurityDeviceReplacement::query()->create([
            'certification_id' => $certification->id,
            'certification_step_id' => $step->id,
            'removed_device_id' => $broken->id,
            'installed_device_id' => $new->id,
            'bulk_dispatch_id' => $bulkDispatch->id,
            'reinspection_id' => $reinspection->id,
            'reason' => self::REINSPECTION_REASON,
            'replaced_by' => $this->user->id,
        ]);
        $reinspectionDevice->forceFill(['security_device_replacement_id' => $replacement->id])->save();

        DB::table('certification_step_security_device')
            ->where('certification_step_id', $step->id)
            ->where('security_device_id', $broken->id)
            ->update(['security_device_id' => $new->id, 'updated_at' => now()]);
        DB::table('kit_security_device')
            ->where('kit_id', $certification->kit_id)
            ->where('security_device_id', $broken->id)
            ->update(['security_device_id' => $new->id, 'updated_at' => now()]);
        $new->update(['status' => $broken->status]);
        $broken->update([
            'status' => SecurityDeviceStatus::Discarded,
            'discarded_at' => now(),
            'discarded_by' => $this->user->id,
            'discard_reason' => self::REINSPECTION_REASON,
        ]);

        CheckpointMark::query()
            ->whereNull('superseded_by_reinspection_id')
            ->where('security_device_id', $broken->id)
            ->whereHas('step', fn ($steps) => $steps->where('checkpoint_id', $reinspection->checkpoint_id))
            ->get()
            ->each(function (CheckpointMark $mark) use ($reinspection, $new): void {
                $newMark = CheckpointMark::query()->create([
                    'checkpoint_step_id' => $mark->checkpoint_step_id,
                    'security_device_id' => $new->id,
                    'reinspection_id' => $reinspection->id,
                ]);
                app(MarkCheckpointSeries::class)->handle($newMark, true, $this->user);
                $mark->forceFill(['superseded_by_reinspection_id' => $reinspection->id])->save();
            });
    }

    /**
     * Get the section of the certification where the tape is placed or, when the certification left it out of the
     * sections, the first one with a device of its type, because a replacement always has a section.
     */
    private function stepOf(Certification $certification, SecurityDevice $device): CertificationStep
    {
        $withDevice = fn ($devices) => $devices->whereKey($device->id);
        $ofType = fn ($devices) => $devices->whereHas('lot', fn ($lots) => $lots->where('security_device_type_id', $device->lot->security_device_type_id));

        return $certification->steps()->whereHas('devices', $withDevice)->first()
            ?? $certification->steps()->whereHas('devices', $ofType)->orderBy('position')->firstOrFail();
    }

    /**
     * Get an hour of the file, in the time of Lima, as the time of the database.
     */
    private function at(string $day, string $hour): Carbon
    {
        return Carbon::parse("{$day} {$hour}", config('app.display_timezone'))->utc();
    }
}
