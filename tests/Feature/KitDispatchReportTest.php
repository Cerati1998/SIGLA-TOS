<?php

namespace Tests\Feature;

use App\Enums\KitStatus;
use App\Exports\KitDispatchReportExport;
use App\Livewire\Tables\KitDispatchReportTable;
use App\Models\Certification;
use App\Models\GpsDevice;
use App\Models\GpsDeviceAssignment;
use App\Models\Kit;
use App\Models\KitDispatch;
use App\Models\KitType;
use App\Models\ShippingLine;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class KitDispatchReportTest extends TestCase
{
    use RefreshDatabase;

    private KitType $reefer;

    private KitType $seals;

    private ShippingLine $maersk;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-11 15:00:00');
        $this->actingAs(User::factory()->withAllPermissions()->create());
        $this->reefer = KitType::factory()->create(['name' => 'Kit de seguridad reefer']);
        $this->seals = KitType::factory()->create(['name' => 'Kit de cambio de sellos']);
        $this->maersk = ShippingLine::factory()->create(['code' => 'MAEU', 'name' => 'Maersk Line']);
    }

    public function test_the_report_is_in_the_menu_and_opens_with_its_title(): void
    {
        $this->get(route('intranet.reports.kit-dispatches'))
            ->assertOk()
            ->assertSeeText('Reporte de despachos de kits')
            ->assertSeeText('Exportar a Excel')
            ->assertSee(route('intranet.reports.kit-dispatches'), false);
    }

    public function test_it_opens_on_the_last_7_days_with_one_row_per_dispatch_and_its_summary(): void
    {
        $recent = $this->dispatch('2026-12-10 15:00:00', [$this->kit('KIT-000001', $this->reefer, certified: true), $this->kit('KIT-000002', $this->seals)]);
        $this->dispatch('2026-12-01 15:00:00', [$this->kit('KIT-000003', $this->reefer)]);

        Livewire::test(KitDispatchReportTable::class)
            ->assertSeeText($recent->number())
            ->assertSeeText('1 Kit de cambio de sellos · 1 Kit de seguridad reefer')
            ->assertDontSeeText('D-'.sprintf('%06d', $recent->id + 1))
            ->assertSeeText('Despachos del período')
            ->assertSeeText('Kits ya certificados')
            ->assertSee(route('intranet.kit-dispatches.pdf', $recent), false);
    }

    public function test_the_preview_is_filtered_by_receiver_kit_type_and_shipping_line(): void
    {
        $receiver = Worker::factory()->create(['full_name' => 'Trabajador Uno']);
        $first = $this->dispatch('2026-12-10 15:00:00', [$this->kit('KIT-000001', $this->reefer)], $receiver);
        $second = $this->dispatch('2026-12-10 16:00:00', [$this->kit('KIT-000002', $this->seals, shippingLine: $this->maersk)]);

        $table = Livewire::test(KitDispatchReportTable::class);

        $table->set('filterComponents.receiver', (string) $receiver->id)
            ->assertSeeText($first->number())->assertDontSeeText($second->number());
        $table->set('filterComponents.receiver', '')->set('filterComponents.kit_type', (string) $this->seals->id)
            ->assertSeeText($second->number())->assertDontSeeText($first->number());
        $table->set('filterComponents.kit_type', '')->set('filterComponents.shipping_line', (string) $this->maersk->id)
            ->assertSeeText($second->number())->assertDontSeeText($first->number());
    }

    public function test_the_excel_has_one_row_per_kit_with_its_lock_and_its_container(): void
    {
        Excel::fake();
        $certified = $this->kit('KIT-000001', $this->reefer, shippingLine: $this->maersk, certified: true);
        $dispatch = $this->dispatch('2026-12-10 15:00:00', [$certified, $this->kit('KIT-000002', $this->seals)]);
        GpsDeviceAssignment::factory()->create([
            'gps_device_id' => GpsDevice::factory()->dispatched()->create(['code' => 'HBR140'])->id,
            'kit_id' => $certified->id,
            'kit_dispatch_id' => $dispatch->id,
        ]);
        $this->dispatch('2026-12-01 15:00:00', [$this->kit('KIT-000003', $this->reefer)]);

        Livewire::test(KitDispatchReportTable::class)
            ->dispatch('export-kit-dispatch-report');

        Excel::assertDownloaded('despachos-de-kits_2026-12-05_2026-12-11.xlsx', function (KitDispatchReportExport $export) use ($dispatch): bool {
            $rows = $export->collection();
            $certifiedRow = $rows->firstWhere(4, 'KIT-000001');

            return $rows->count() === 2
                && $certifiedRow === [$dispatch->number(), '10/12/2026 10:00', $dispatch->receiver->full_name, $dispatch->creator->name, 'KIT-000001', 'Kit de seguridad reefer', 'Maersk Line', 'HBR140', 'ABCU1234567']
                && $rows->firstWhere(4, 'KIT-000002')[8] === '';
        });
    }

    /**
     * Create a kit of a kit type, and certify it if asked.
     */
    private function kit(string $pouchCode, KitType $kitType, ?ShippingLine $shippingLine = null, bool $certified = false): Kit
    {
        $kit = Kit::factory()->create([
            'pouch_code' => $pouchCode,
            'kit_type_id' => $kitType->id,
            'shipping_line_id' => ($shippingLine ?? ShippingLine::factory()->create())->id,
            'status' => KitStatus::Dispatched,
        ]);

        if ($certified) {
            Certification::factory()->create(['kit_id' => $kit->id, 'container' => 'ABCU1234567']);
        }

        return $kit;
    }

    /**
     * Create a dispatch of the given kits at a moment.
     *
     * @param  list<Kit>  $kits
     */
    private function dispatch(string $at, array $kits, ?Worker $receiver = null): KitDispatch
    {
        $dispatch = KitDispatch::factory()->create([
            'receiver_id' => ($receiver ?? Worker::factory()->create())->id,
            'created_at' => $at,
        ]);
        $dispatch->kits()->attach(collect($kits)->pluck('id')->all());

        return $dispatch;
    }
}
