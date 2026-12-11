<?php

namespace Tests\Feature;

use App\Enums\CertificationSectionType;
use App\Exports\CertificationReportExport;
use App\Livewire\Tables\CertificationReportTable;
use App\Models\Certification;
use App\Models\CertificationPhoto;
use App\Models\CertificationSection;
use App\Models\CertificationStep;
use App\Models\Company;
use App\Models\ShippingLine;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class CertificationReportTest extends TestCase
{
    use RefreshDatabase;

    private User $inspector;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-11 15:00:00');
        Company::factory()->create(['certification_time_limit_minutes' => 45]);
        $this->inspector = User::factory()->withAllPermissions()->create(['name' => 'Inspector Uno']);
        $this->actingAs($this->inspector);
    }

    public function test_the_report_is_in_the_menu_and_opens_with_its_title(): void
    {
        $this->get(route('intranet.reports.certifications'))
            ->assertOk()
            ->assertSeeText('Reporte de certificaciones')
            ->assertSeeText('Exportar a Excel')
            ->assertSee(route('intranet.reports.certifications'), false);
    }

    public function test_it_opens_on_today_with_every_assignment_but_the_annulled(): void
    {
        $inProgress = $this->certification('ABCU1234567', ['started_at' => '2026-12-11 13:30:00']);
        $this->certification('TGHU5550123', ['started_at' => '2026-12-11 13:00:00', 'closed_at' => '2026-12-11 13:37:00']);
        $this->certification('MSKU7654321', ['started_at' => '2026-12-11 12:00:00', 'annulled_at' => '2026-12-11 12:30:00']);
        $this->certification('SEGU3332211', ['started_at' => '2026-12-10 13:00:00']);

        Livewire::test(CertificationReportTable::class)
            ->assertSeeText('ABCU1234567')
            ->assertSeeText('TGHU5550123')
            ->assertDontSeeText('MSKU7654321')
            ->assertDontSeeText('SEGU3332211')
            ->assertSee(route('intranet.certifications.show', $inProgress), false);
    }

    public function test_the_preview_is_filtered_by_dates_shipping_line_inspector_and_status(): void
    {
        $other = User::factory()->create(['name' => 'Otro Inspector']);
        $seatrade = ShippingLine::factory()->create(['code' => 'SEAT']);
        $this->certification('ABCU1234567', ['started_at' => '2026-12-11 13:00:00', 'closed_at' => '2026-12-11 13:40:00']);
        $this->certification('TGHU5550123', ['started_at' => '2026-12-11 14:00:00', 'shipping_line_id' => $seatrade->id, 'certified_by' => $other->id]);
        $this->certification('SEGU3332211', ['started_at' => '2026-12-09 14:00:00']);

        $table = Livewire::test(CertificationReportTable::class);

        $table->set('filterComponents.from', '2026-12-09')->set('filterComponents.until', '2026-12-09')
            ->assertSeeText('SEGU3332211')->assertDontSeeText('ABCU1234567');
        $table->set('filterComponents.from', '2026-12-11')->set('filterComponents.until', '2026-12-11')
            ->set('filterComponents.shipping_line', (string) $seatrade->id)
            ->assertSeeText('TGHU5550123')->assertDontSeeText('ABCU1234567');
        $table->set('filterComponents.shipping_line', '')->set('filterComponents.inspector', (string) $other->id)
            ->assertSeeText('TGHU5550123')->assertDontSeeText('ABCU1234567');
        $table->set('filterComponents.inspector', '')->set('filterComponents.status', 'closed')
            ->assertSeeText('ABCU1234567')->assertDontSeeText('TGHU5550123')
            ->assertSeeHtml('title="Descargar PDF"');
    }

    public function test_the_summary_and_the_duration_follow_the_time_limit_of_the_company(): void
    {
        $this->certification('ABCU1234567', ['started_at' => '2026-12-11 13:00:00', 'closed_at' => '2026-12-11 13:37:00']);
        $this->certification('TGHU5550123', ['started_at' => '2026-12-11 13:10:00', 'closed_at' => '2026-12-11 14:02:00']);
        $this->certification('CMAU1122334', ['started_at' => '2026-12-11 14:00:00']);

        Livewire::test(CertificationReportTable::class)
            ->assertSeeText('Asignaciones del período')
            ->assertSeeText('45 min')
            ->assertSeeText('1 de 2')
            ->assertSeeText('Dentro del plazo de 45 min')
            ->assertSeeText('52 min')
            ->assertSeeText('Fuera del plazo')
            ->assertSeeText('Sin cerrar');

        Company::query()->update(['certification_time_limit_minutes' => 60]);

        Livewire::test(CertificationReportTable::class)
            ->assertSeeText('2 de 2')
            ->assertDontSeeText('Fuera del plazo');
    }

    public function test_the_excel_has_the_rows_and_filters_of_the_preview_with_their_columns(): void
    {
        Excel::fake();
        $this->certification('ABCU1234567', ['started_at' => '2026-12-11 13:10:00', 'closed_at' => '2026-12-11 14:02:00', 'booking' => 'BKG000000001', 'client' => 'Cliente Uno']);
        $this->certification('TGHU5550123', ['started_at' => '2026-12-11 14:00:00']);
        $this->certification('SEGU3332211', ['started_at' => '2026-12-09 14:00:00']);

        Livewire::test(CertificationReportTable::class)
            ->dispatch('export-certification-report');

        Excel::assertDownloaded('certificaciones_2026-12-11_2026-12-11.xlsx', function (CertificationReportExport $export): bool {
            $rows = $export->query()->get()->map(fn (Certification $certification): array => $export->map($certification));
            $closed = $rows->firstWhere(0, 'ABCU1234567');

            return $rows->count() === 2
                && $closed !== null
                && $closed[3] === 'BKG000000001'
                && $closed[4] === 'Cliente Uno'
                && $closed[7] === '11/12/2026 08:10'
                && $closed[8] === '11/12/2026 09:02'
                && $closed[9] === 52
                && $closed[10] === 'Fuera del plazo'
                && $rows->firstWhere(0, 'TGHU5550123')[10] === 'Sin cerrar';
        });
    }

    /**
     * Create an assignment with one internal and one external section, both with a photo.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function certification(string $container, array $attributes = []): Certification
    {
        $certification = Certification::factory()->create([
            'container' => $container,
            'certified_by' => $this->inspector->id,
            ...$attributes,
        ]);

        foreach ([CertificationSectionType::Internal, CertificationSectionType::External] as $index => $type) {
            $step = CertificationStep::factory()->create([
                'certification_id' => $certification->id,
                'certification_section_id' => CertificationSection::factory()->create(['type' => $type])->id,
                'type' => $type,
                'position' => $index + 1,
            ]);
            CertificationPhoto::factory()->create(['certification_step_id' => $step->id, 'uploaded_by' => $this->inspector->id]);
        }

        return $certification;
    }
}
