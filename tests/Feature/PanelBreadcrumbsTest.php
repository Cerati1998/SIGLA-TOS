<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelBreadcrumbsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_single_breadcrumb_only_shows_the_title(): void
    {
        $response = $this->actingAs(User::factory()->withAllPermissions()->create())->get(route('intranet.dashboard'));

        $response->assertOk()
            ->assertSee('font-heading', false)
            ->assertDontSee('data-flux-breadcrumbs-item', false);
    }

    public function test_the_layout_links_every_breadcrumb_with_a_route_and_keeps_the_last_as_text(): void
    {
        $view = $this->blade(
            '<x-panel.page-header title="Kits" :breadcrumbs="$breadcrumbs" />',
            ['breadcrumbs' => [
                ['name' => 'Inicio', 'route' => '/inicio'],
                ['name' => 'Kits'],
            ]],
        );

        $view->assertSee('href="/inicio"', false)
            ->assertSeeInOrder(['Inicio', 'Kits'])
            ->assertDontSee('href="/kits"', false);
    }

    public function test_pages_pass_their_title_and_breadcrumbs_to_the_layout(): void
    {
        $user = User::factory()->withAllPermissions()->create();
        $user->branch->company->update(['trade_name' => 'Macromar']);

        $this->actingAs($user)->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('<title>Perfil | Macromar | '.config('app.name').'</title>', false)
            ->assertSee('data-flux-breadcrumbs-item', false)
            ->assertSeeInOrder(['Inicio', 'Perfil']);

        $this->actingAs($user)->get(route('intranet.users.index'))
            ->assertOk()
            ->assertSee('<title>Usuarios | Macromar | '.config('app.name').'</title>', false)
            ->assertSee('data-flux-breadcrumbs-item', false)
            ->assertSeeInOrder(['Inicio', 'Usuarios']);

        $this->actingAs($user)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->get(route('security.edit'))
            ->assertOk()
            ->assertSee('<title>Seguridad | Macromar | '.config('app.name').'</title>', false)
            ->assertSee('data-flux-breadcrumbs-item', false)
            ->assertSeeInOrder(['Inicio', 'Seguridad']);
    }
}
