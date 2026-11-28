<?php

namespace Tests\Feature;

use App\Filament\Pages\Dashboard;
use App\Models\User;
use App\Okofen\BoilerClient;
use App\Okofen\BoilerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_live_value_is_included_in_the_day_min_max(): void
    {
        $today = now()->format('Y-m-d');
        DB::table('measurements')->insert([
            ['ts' => $today.' 06:00:00', 'outside_temp' => 8.6, 'hc1_room_temp' => 18.4],
            ['ts' => $today.' 08:00:00', 'outside_temp' => 10.2, 'hc1_room_temp' => 19.6],
        ]);

        // Lecture directe plus récente que les CSV : il fait plus chaud que le max des mesures
        $this->mock(BoilerService::class, fn ($m) => $m->shouldReceive('live')->andReturn([
            'at' => now()->toIso8601String(), 'error' => null, 'labels' => [],
            'values' => ['outside_temp' => 12.4, 'hc1_room_temp' => 18.1],
        ]));

        $this->actingAs(User::factory()->create())->get('/')
            ->assertOk()
            ->assertSee('min 8,6 · max 12,4 °C')
            ->assertSee('min 18,1 · max 19,6 °C');
    }

    public function test_page_renders_without_calling_the_boiler_then_reads_it_deferred(): void
    {
        settings()->set('boiler.url', 'http://boiler.test');
        Http::fake(['*' => Http::response('', 500)]);
        $user = User::factory()->create();

        // Premier rendu : aucune requête vers la chaudière, la lecture est annoncée en attente
        $this->actingAs($user)->get('/')->assertOk()->assertSee('lecture de la chaudière…');
        Http::assertNothingSent();

        // Appel différé (wire:init) : la chaudière est interrogée
        Livewire::actingAs($user)->test(Dashboard::class)
            ->call('loadBoiler')
            ->assertSee('Chaudière injoignable')
            ->assertDontSee('lecture de la chaudière…');
        Http::assertSent(fn ($r) => str_starts_with($r->url(), 'http://boiler.test'));
    }

    public function test_cache_only_mode_never_reaches_the_boiler(): void
    {
        Http::fake();
        $live = BoilerClient::cacheOnly(fn () => app(BoilerService::class)->live());

        $this->assertTrue($live['pending']);
        Http::assertNothingSent();
    }

    /** Aucune page de suivi ou de réglage n'attend la chaudière pour s'afficher : la lecture se fait en différé. */
    public function test_boiler_pages_render_without_calling_the_boiler(): void
    {
        settings()->set('boiler.url', 'http://boiler.test');
        Http::fake(['*' => Http::response('', 500)]);
        $this->actingAs(User::factory()->create());

        foreach (['/', '/eau-chaude', '/chauffage', '/reglages', '/programmes'] as $url) {
            $this->get($url)->assertOk()->assertSee('wire:init="loadBoiler"', false);
        }
        Http::assertNothingSent();
    }
}
