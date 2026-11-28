<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_can_access_the_panel_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->actingAs(User::factory()->create())
            ->get('/donnees')
            ->assertOk();
    }

    public function test_guests_must_log_in_by_default(): void
    {
        $this->assertFalse(config('okovision.demo'));

        foreach (['/', '/donnees', '/chauffage', '/parametres'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
        $this->assertFalse(read_only());
    }

    public function test_with_demo_mode_guests_browse_read_only_but_need_a_session_for_their_profile(): void
    {
        config(['okovision.demo' => true]);

        $this->get('/donnees')->assertOk()->assertSee('Démo en lecture seule');
        $this->get('/profile')->assertRedirect('/login');
    }
}
