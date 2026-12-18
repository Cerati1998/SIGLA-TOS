<?php

namespace Tests\Feature;

use App\Enums\GpsDeviceStatus;
use App\Enums\KitStatus;
use App\Livewire\Dashboard\Overview;
use App\Models\Branch;
use App\Models\Certification;
use App\Models\Company;
use App\Models\GpsDevice;
use App\Models\Kit;
use App\Models\KitDispatch;
use App\Models\ShippingLine;
use App\Models\User;
use App\Models\YardZone;
use App\Services\Reports\Dashboard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get(route('intranet.dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_dashboard(): void
    {
        $user = User::factory()->withAllPermissions()->create();
        $this->actingAs($user);

        $this->get(route('intranet.dashboard'))
            ->assertOk()
            ->assertSeeText('Certificaciones cerradas')
            ->assertSeeText('Candados GPS por estado')
            ->assertSeeText('Sin datos en este período');
    }

    public function test_a_user_without_the_permissions_sees_the_welcome_and_cannot_open_the_reports(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('intranet.dashboard'))
            ->assertOk()
            ->assertSeeText('Bienvenido a SIGLA 2.0.')
            ->assertDontSeeText('Candados GPS por estado');
        $this->get(route('intranet.reports.certifications'))->assertForbidden();
        $this->get(route('intranet.reports.kit-dispatches'))->assertForbidden();
    }

    public function test_the_indicators_and_the_charts_follow_the_branch_the_period_and_the_time_limit(): void
    {
        Carbon::setTestNow('2026-12-11 15:00:00');
        $branch = Branch::factory()->create();
        $zone = YardZone::factory()->create(['branch_id' => $branch->id]);
        $user = User::factory()->create(['branch_id' => $branch->id, 'name' => 'Inspector Uno']);
        $other = YardZone::factory()->create();

        Certification::factory()->create(['yard_zone_id' => $zone->id, 'certified_by' => $user->id, 'started_at' => '2026-12-10 13:00:00', 'closed_at' => '2026-12-10 13:37:00']);
        Certification::factory()->create(['yard_zone_id' => $zone->id, 'certified_by' => $user->id, 'started_at' => '2026-12-11 13:00:00', 'closed_at' => '2026-12-11 13:52:00']);
        Certification::factory()->create(['yard_zone_id' => $zone->id, 'started_at' => '2026-12-11 13:00:00', 'closed_at' => '2026-12-11 13:20:00', 'annulled_at' => '2026-12-11 14:00:00']);
        Certification::factory()->create(['yard_zone_id' => $other->id, 'started_at' => '2026-12-11 13:00:00', 'closed_at' => '2026-12-11 13:20:00']);
        Certification::factory()->create(['yard_zone_id' => $zone->id, 'started_at' => '2026-11-01 13:00:00', 'closed_at' => '2026-11-01 13:20:00']);

        GpsDevice::factory()->create(['branch_id' => $branch->id, 'status' => GpsDeviceStatus::Installed, 'last_reported_at' => now()->subHour()]);
        GpsDevice::factory()->create(['branch_id' => $branch->id, 'status' => GpsDeviceStatus::Installed, 'last_reported_at' => now()->subDays(3)]);
        GpsDevice::factory()->create(['branch_id' => $branch->id, 'status' => GpsDeviceStatus::Available]);
        GpsDevice::factory()->create(['branch_id' => $branch->id, 'status' => GpsDeviceStatus::Available])->delete();

        $maersk = ShippingLine::factory()->create(['code' => 'MAEU']);
        Kit::factory()->count(2)->create(['status' => KitStatus::Built, 'shipping_line_id' => $maersk->id, 'created_by' => $user->id]);
        $dispatch = KitDispatch::factory()->create(['created_by' => $user->id, 'created_at' => '2026-12-11 14:00:00']);
        $dispatch->kits()->attach(Kit::factory()->count(3)->create(['created_by' => $user->id])->pluck('id')->all());

        $data = app(Dashboard::class)->data($branch->id, '2026-12-10', '2026-12-11', 45);

        $this->assertSame(['closed' => 2, 'averageMinutes' => 45, 'withinPercent' => 50, 'installed' => 2, 'connected' => 1, 'noSignal' => 1], $data['indicators']);
        $this->assertSame(['10/12', '11/12'], $data['daily']['labels']);
        $this->assertSame([1, 0], $data['daily']['within']);
        $this->assertSame([0, 1], $data['daily']['outside']);
        $this->assertSame([37, 52], $data['daily']['averageMinutes']);
        $this->assertSame([0, 3], $data['daily']['dispatchedKits']);
        $this->assertContains(['Instalado', 2], $data['gpsStatuses']);
        $this->assertContains(['Disponible', 1], $data['gpsStatuses']);
        $this->assertContains(['Desactivado', 1], $data['gpsStatuses']);
        $this->assertSame([['Conectado', 1], ['Sin señal', 1]], $data['connectivity']);
        $this->assertSame([['MAEU', 2]], $data['kitsByShippingLine']);
        $this->assertSame([['Inspector Uno', 2]], $data['inspectors']);

        $this->assertSame(100, app(Dashboard::class)->data($branch->id, '2026-12-10', '2026-12-11', 60)['indicators']['withinPercent']);
    }

    public function test_it_opens_on_the_branch_of_the_session_and_the_last_14_days_and_recalculates_with_the_filters(): void
    {
        Carbon::setTestNow('2026-12-11 15:00:00');
        Company::factory()->create(['certification_time_limit_minutes' => 45]);
        $branch = Branch::factory()->create(['name' => 'Depot Callao']);
        $zone = YardZone::factory()->create(['branch_id' => $branch->id]);
        $this->actingAs(User::factory()->withAllPermissions()->create());
        session(['branch' => ['id' => $branch->id, 'name' => $branch->name]]);
        Certification::factory()->create(['yard_zone_id' => $zone->id, 'started_at' => '2026-11-20 13:00:00', 'closed_at' => '2026-11-20 13:30:00']);
        Certification::factory()->create(['branch_id' => Branch::factory()->create()->id, 'started_at' => '2026-11-20 13:00:00', 'closed_at' => '2026-11-20 15:00:00']);

        Livewire::test(Overview::class)
            ->assertSeeText('Sucursal de la sesión: Depot Callao')
            ->assertDontSee('wire:model.live="branchId"', false)
            ->assertSet('from', '2026-11-28')
            ->assertSet('until', '2026-12-11')
            ->assertSeeText('Plazo de 45 min')
            ->assertSeeText('Sin datos en este período')
            ->set('from', '2026-11-20')
            ->assertSeeText('30 min')
            ->assertSeeText('100 %');
    }
}
