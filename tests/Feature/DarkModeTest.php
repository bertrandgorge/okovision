<?php

namespace Tests\Feature;

use App\Filament\Auth\EditProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Mode sombre : réglage du profil, jamais automatique, toujours clair en démo. */
class DarkModeTest extends TestCase
{
    use RefreshDatabase;

    private const LIGHT = "localStorage.setItem('filament:theme:mode', 'light')";

    private const DARK = "localStorage.setItem('filament:theme:mode', 'dark')";

    public function test_light_by_default_without_system_detection(): void
    {
        $this->actingAs(User::factory()->create())->get('/')->assertOk()
            ->assertSee(self::LIGHT, false)->assertDontSee('prefers-color-scheme', false);
    }

    public function test_dark_when_enabled_in_profile(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(EditProfile::class)->set('data.dark_mode', true)->call('save')->assertHasNoErrors();
        $this->assertTrue($user->fresh()->dark_mode);

        $this->get('/')->assertOk()->assertSee(self::DARK, false);
    }

    public function test_demo_stays_light(): void
    {
        config(['okovision.demo' => true]);

        $this->get('/')->assertOk()->assertSee(self::LIGHT, false);
    }
}
