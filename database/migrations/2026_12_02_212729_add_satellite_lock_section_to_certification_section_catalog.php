<?php

use App\Enums\CertificationSectionType;
use App\Enums\CheckpointSectionKind;
use App\Models\CertificationSection;
use App\Services\CertificationSectionOrder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The checkpoint section that joined the catalog on 2026-12-02 (T107), and the one it goes right after.
     */
    private const string SECTION = 'Candado satelital y sello';

    private const string PREVIOUS = 'Verificación de sello cable';

    /**
     * Run the migrations. Add the section to a database whose catalog was loaded before T107, right after the section
     * it follows in the catalog. Nothing changes where it already exists, even deactivated, nor where there is no
     * catalog, like a new database for the automated tests; a database built from scratch gets it from the catalog.
     */
    public function up(): void
    {
        $previous = CertificationSection::withTrashed()
            ->where('name', self::PREVIOUS)
            ->where('type', CertificationSectionType::Checkpoint)
            ->first();

        $exists = CertificationSection::withTrashed()
            ->where('name', self::SECTION)
            ->where('type', CertificationSectionType::Checkpoint)
            ->exists();

        if ($previous === null || $exists) {
            return;
        }

        DB::transaction(function () use ($previous): void {
            $order = app(CertificationSectionOrder::class);

            $section = CertificationSection::query()->create([
                'name' => self::SECTION,
                'type' => CertificationSectionType::Checkpoint,
                'checkpoint_kind' => CheckpointSectionKind::Photos,
                'sort_order' => $order->nextPosition(),
            ]);

            $others = $order->activeSections()->reject(fn (CertificationSection $active): bool => $active->is($section))->values();
            $previousPosition = $others->search(fn (CertificationSection $active): bool => $active->is($previous));

            // A deactivated previous section has no place in the order: the new one stays at the end.
            if ($previousPosition !== false) {
                $order->moveTo($section, $previousPosition + 1);
            }
        });
    }

    /**
     * Reverse the migrations. The section stays: by then checkpoints may use it.
     */
    public function down(): void
    {
        //
    }
};
