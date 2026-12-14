<?php

namespace Tests\Feature;

use App\Enums\SecurityDeviceStatus;
use App\Livewire\SecurityDevices\SerialNumberSearch;
use App\Livewire\Tables\SecurityDeviceAnnouncementsTable;
use App\Livewire\Tables\SecurityDeviceLotsTable;
use App\Livewire\Tables\SecurityDevicesTable;
use App\Models\Provider;
use App\Models\SecurityDevice;
use App\Models\SecurityDeviceAnnouncement;
use App\Models\SecurityDeviceLot;
use App\Models\SecurityDeviceType;
use App\Models\ShippingLine;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class SecurityDeviceLotsQueryTest extends TestCase
{
    use RefreshDatabase;

    private SecurityDeviceLot $lot;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-20 15:00:00');
        $this->actingAs(User::factory()->withAllPermissions()->create());
        $this->app->setLocale('es');

        $announcement = SecurityDeviceAnnouncement::factory()->create([
            'shipping_line_id' => ShippingLine::factory()->create(['code' => 'MSK', 'name' => 'Maersk']),
            'provider_id' => Provider::factory()->create(['business_name' => 'Proveedor de Precintos S.A.C.']),
            'received_at' => '2026-11-09',
            'dispatch_number' => 'T001-000123',
            'created_by' => User::factory()->withAllPermissions()->create(['name' => 'Bodeguero Uno']),
        ]);

        $this->lot = SecurityDeviceLot::factory()->for($announcement, 'announcement')->create([
            'security_device_type_id' => SecurityDeviceType::factory()->create(['name' => 'Precinto ISO']),
            'series_prefix' => 'GSW',
            'min_digits' => 7,
            'series_start' => 200,
            'series_end' => 203,
            'quantity' => 4,
        ]);

        foreach ([
            'GSW0000200' => SecurityDeviceStatus::Available,
            'GSW0000201' => SecurityDeviceStatus::Available,
            'GSW0000202' => SecurityDeviceStatus::InKit,
            'GSW0000203' => SecurityDeviceStatus::Used,
        ] as $serialNumber => $status) {
            SecurityDevice::factory()->for($this->lot, 'lot')->create(['serial_number' => $serialNumber, 'status' => $status]);
        }
    }

    public function test_guests_cannot_open_the_announcements_nor_their_lots(): void
    {
        auth()->logout();

        $this->get(route('intranet.security-device-announcements.index'))->assertRedirect(route('login'));
        $this->get(route('intranet.security-device-announcements.show', $this->lot->announcement))->assertRedirect(route('login'));
        $this->get(route('intranet.security-device-lots.show', $this->lot))->assertRedirect(route('login'));
    }

    public function test_the_warehouse_menu_leads_to_the_list_of_announcements(): void
    {
        $this->get(route('intranet.security-device-announcements.index'))
            ->assertOk()
            ->assertSee('<title>Anuncios de ingreso de lotes | ', false)
            ->assertSeeInOrder(['Bodega', 'Ingreso de lotes', 'Administración'])
            ->assertSee(route('intranet.security-device-announcements.index'))
            ->assertSeeText('Buscar un dispositivo');
    }

    public function test_the_list_shows_each_announcement_with_its_origin_and_how_many_lots_and_devices_it_brings(): void
    {
        $announcement = $this->lot->announcement;
        SecurityDeviceLot::factory()->for($announcement, 'announcement')->create(['series_prefix' => 'CTA', 'quantity' => 10]);

        Livewire::test(SecurityDeviceAnnouncementsTable::class)
            ->assertSeeText($announcement->number())
            ->assertSeeText('MSK')
            ->assertSeeText('Proveedor de Precintos S.A.C.')
            ->assertSeeText('T001-000123')
            ->assertSeeText('09/11/2026')
            ->assertSeeInOrder([$announcement->number(), 'T001-000123', '09/11/2026', '2', '14'])
            ->assertSee(route('intranet.security-device-announcements.show', $announcement))
            ->assertSee(route('intranet.security-device-announcements.edit', $announcement))
            ->assertSee(route('intranet.security-device-announcements.create'));
    }

    public function test_the_list_filters_by_shipping_line_provider_and_reception_date(): void
    {
        $other = SecurityDeviceAnnouncement::factory()->create(['received_at' => '2026-10-01', 'dispatch_number' => 'E001-000777']);
        SecurityDeviceLot::factory()->for($other, 'announcement')->create(['series_prefix' => 'ZZZ']);

        $filters = [
            'shipping_line' => $other->shipping_line_id,
            'provider' => $other->provider_id,
            'received_until' => '2026-10-31',
        ];

        foreach ($filters as $filter => $value) {
            Livewire::test(SecurityDeviceAnnouncementsTable::class)
                ->set('filterComponents.received_from', '')
                ->set("filterComponents.{$filter}", (string) $value)
                ->assertSeeText('E001-000777')
                ->assertDontSeeText('T001-000123');
        }

        Livewire::test(SecurityDeviceAnnouncementsTable::class)
            ->set('filterComponents.received_from', '2026-11-01')
            ->assertSeeText('T001-000123')
            ->assertDontSeeText('E001-000777');
    }

    public function test_at_first_the_list_shows_the_last_30_days_and_the_older_announcements_with_lots_to_activate(): void
    {
        $this->assertSame('2026-10-22', Livewire::test(SecurityDeviceAnnouncementsTable::class)->get('appliedFilters.received_from'));

        $pending = SecurityDeviceAnnouncement::factory()->create(['received_at' => '2026-10-01', 'dispatch_number' => 'E001-000777']);
        SecurityDevice::factory()->for(SecurityDeviceLot::factory()->for($pending, 'announcement')->create(), 'lot')->create(['status' => SecurityDeviceStatus::Inactive]);
        $activated = SecurityDeviceAnnouncement::factory()->create(['received_at' => '2026-10-02', 'dispatch_number' => 'E001-000888']);
        SecurityDevice::factory()->for(SecurityDeviceLot::factory()->for($activated, 'announcement')->create(), 'lot')->create(['status' => SecurityDeviceStatus::Available]);

        Livewire::test(SecurityDeviceAnnouncementsTable::class)
            ->assertSeeText('T001-000123')
            ->assertSeeText('E001-000777')
            ->assertDontSeeText('E001-000888');
    }

    public function test_the_search_finds_an_announcement_by_its_dispatch_number_or_the_series_of_its_lots(): void
    {
        $other = SecurityDeviceAnnouncement::factory()->create(['dispatch_number' => 'E001-000777']);
        SecurityDeviceLot::factory()->for($other, 'announcement')->create(['series_prefix' => 'ZZZ']);

        foreach (['T001-000123', 'GSW0000202', 'gsw', 'GS'] as $search) {
            Livewire::test(SecurityDeviceAnnouncementsTable::class)
                ->set('search', $search)
                ->assertSeeText('T001-000123')
                ->assertDontSeeText('E001-000777');
        }

        Livewire::test(SecurityDeviceAnnouncementsTable::class)
            ->set('search', 'GSW0000999')
            ->assertDontSeeText('T001-000123');
    }

    public function test_the_detail_of_the_announcement_shows_its_header_and_its_lots(): void
    {
        $announcement = $this->lot->announcement;

        $this->get(route('intranet.security-device-announcements.show', $announcement))
            ->assertOk()
            ->assertSee('<title>Anuncio de ingreso de lotes '.$announcement->number().' | ', false)
            ->assertSeeText('MSK · Maersk')
            ->assertSeeText('T001-000123')
            ->assertSeeText('Bodeguero Uno')
            ->assertSeeText('Lotes del anuncio');

        Livewire::test(SecurityDeviceLotsTable::class, ['announcementId' => $announcement->id])
            ->assertSeeText('Precinto ISO')
            ->assertSeeText('GSW0000200 – GSW0000203')
            ->assertSeeText('4 de 4')
            ->assertSee(route('intranet.security-device-lots.show', $this->lot))
            ->assertSeeHtml('wire:key="lot-card-'.$this->lot->id.'"');
    }

    public function test_the_detail_shows_the_lot_who_entered_it_and_how_many_devices_are_in_each_status(): void
    {
        $this->get(route('intranet.security-device-lots.show', $this->lot))
            ->assertOk()
            ->assertSee('<title>Lote GSW 0000200 – 0000203 | ', false)
            ->assertSeeInOrder(['Anuncios de ingreso de lotes', $this->lot->announcement->number(), 'GSW 0000200 – 0000203'])
            ->assertSee(route('intranet.security-device-announcements.show', $this->lot->announcement))
            ->assertSeeText('MSK · Maersk')
            ->assertSeeText('T001-000123')
            ->assertSeeText('GSW0000200 – GSW0000203')
            ->assertSeeText('Bodeguero Uno')
            ->assertSeeText('Sin observaciones.')
            ->assertSeeInOrder(['2', 'Disponibles', '1', 'En un kit', '1', 'Usados', '0', 'Dañados'])
            ->assertSeeText('Dispositivos del lote');
    }

    public function test_the_devices_of_the_lot_can_be_searched_and_filtered_by_status(): void
    {
        SecurityDevice::factory()->create(['serial_number' => 'OTRO0000001']);

        Livewire::test(SecurityDevicesTable::class, ['lotId' => $this->lot->id])
            ->assertSeeText('GSW0000200')
            ->assertSeeText('GSW0000203')
            ->assertDontSeeText('OTRO0000001')
            ->set('search', '0202')
            ->assertSeeText('GSW0000202')
            ->assertDontSeeText('GSW0000200');

        Livewire::test(SecurityDevicesTable::class, ['lotId' => $this->lot->id])
            ->set('filterComponents.status', SecurityDeviceStatus::Used->value)
            ->assertSeeText('GSW0000203')
            ->assertDontSeeText('GSW0000201');
    }

    public function test_searching_a_serial_number_shows_its_status_and_lot(): void
    {
        Livewire::test(SerialNumberSearch::class)
            ->set('serialNumber', ' gsw0000202 ')
            ->call('search')
            ->assertSet('serialNumber', 'GSW0000202')
            ->assertSeeText('En un kit')
            ->assertSeeText('GSW 0000200 – 0000203')
            ->assertSee(route('intranet.security-device-lots.show', $this->lot));
    }

    public function test_searching_a_missing_serial_number_says_it_was_not_found(): void
    {
        Livewire::test(SerialNumberSearch::class)
            ->set('serialNumber', 'GSW0009999')
            ->call('search')
            ->assertSeeText('No encontramos un dispositivo con la serie GSW0009999.');

        Livewire::test(SerialNumberSearch::class)
            ->call('search')
            ->assertHasErrors(['serialNumber' => 'required']);
    }
}
