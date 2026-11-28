<?php

namespace Tests\Feature;

use App\Filament\Pages\AppSettings;
use App\Filament\Pages\DataArchives;
use App\Filament\Pages\HotWaterPage;
use App\Filament\Pages\Silo;
use App\Filament\Pages\TimePrograms;
use App\Http\Middleware\AuthenticateOrReadOnly;
use App\Models\Setting;
use App\Models\StockEvent;
use App\Models\User;
use App\Support\ReadOnlyMode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Tests\TestCase;

/** Démo en lecture seule : un visiteur non connecté voit tout, ne modifie rien, ne sollicite pas la chaudière. */
class ReadOnlyDemoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['okovision.demo' => true]);
    }

    /** @return list<string> */
    private function panelUrls(): array
    {
        return collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($r) => in_array('GET', $r->methods(), true)
                && preg_match('/^filament\.admin\.(pages\.|resources\..+\.index$)/', (string) $r->getName()))
            ->map(fn ($r) => '/'.ltrim($r->uri(), '/'))
            ->values()->all();
    }

    public function test_guest_sees_every_page_read_only_without_calling_the_boiler(): void
    {
        settings()->set('boiler.url', 'http://boiler.test');
        Http::fake(['*' => Http::response('', 500)]);

        $urls = $this->panelUrls();
        $this->assertGreaterThan(10, count($urls));
        $this->assertContains('/parametres', $urls);
        foreach (array_diff($urls, ['/parametres']) as $url) {
            $this->get($url)->assertOk()->assertSee('Démo en lecture seule')->assertDontSee('wire:init="loadBoiler"', false);
        }
        Http::assertNothingSent();
    }

    public function test_logged_in_user_has_no_banner(): void
    {
        $this->actingAs(User::factory()->create())->get('/')->assertOk()->assertDontSee('Démo en lecture seule');
    }

    public function test_guest_middleware_also_applies_to_livewire_requests(): void
    {
        $this->assertContains(AuthenticateOrReadOnly::class, Livewire::getPersistentMiddleware());
    }

    public function test_settings_page_is_not_shown_to_guests(): void
    {
        settings()->set('boiler.url', 'http://maison.example.net:8041');
        settings()->set('boiler.user', 'proprietaire');
        settings()->set('diagnostic.token', 'jeton-secret-123');

        $this->get('/parametres')->assertRedirect('/login');
        $this->get('/')->assertOk()->assertDontSee('/parametres')
            ->assertDontSee('maison.example.net')->assertDontSee('proprietaire')->assertDontSee('jeton-secret-123');

        app(ReadOnlyMode::class)->enable();
        $this->assertFalse(AppSettings::canAccess());
    }

    public function test_guest_dashboard_shows_last_known_live_values(): void
    {
        Cache::put('okofen.live.last', ['at' => now()->toIso8601String(), 'values' => ['boiler_temp' => 63.4], 'labels' => [], 'error' => null]);

        $this->get('/')->assertOk()->assertSee('63,4')->assertDontSee('lecture de la chaudière…');
    }

    public function test_database_writes_are_refused_except_sessions_and_cache(): void
    {
        app(ReadOnlyMode::class)->enable();

        Cache::put('demo.key', 1, 60); // le cache reste utilisable
        $this->assertSame(1, Cache::get('demo.key'));

        $this->expectException(AccessDeniedHttpException::class);
        Setting::query()->create(['key' => 'x', 'value' => 'y']);
    }

    public function test_forbidden_queries(): void
    {
        $this->assertTrue(ReadOnlyMode::isForbiddenQuery('insert into `settings` (`key`) values (?)'));
        $this->assertTrue(ReadOnlyMode::isForbiddenQuery('update "stock_events" set "kg" = ?'));
        $this->assertTrue(ReadOnlyMode::isForbiddenQuery('delete from `alert_rule_notification_channel` where 1'));
        $this->assertTrue(ReadOnlyMode::isForbiddenQuery('truncate table `measurements`'));
        $this->assertFalse(ReadOnlyMode::isForbiddenQuery('select * from `settings`'));
        $this->assertFalse(ReadOnlyMode::isForbiddenQuery('insert into `cache` (`key`) values (?) on duplicate key update `value` = values(`value`)'));
        $this->assertFalse(ReadOnlyMode::isForbiddenQuery('update `sessions` set `payload` = ?'));
        $this->assertFalse(ReadOnlyMode::isForbiddenQuery('delete from "cache_locks" where "key" = ?'));
    }

    public function test_application_livewire_methods_are_refused_but_navigation_works(): void
    {
        app(ReadOnlyMode::class)->enable();

        $page = Livewire::test(TimePrograms::class);
        $page->call('loadBoiler')->assertOk();

        $page->call('startParty')->assertForbidden();
    }

    public function test_guests_cannot_upload_files(): void
    {
        app(ReadOnlyMode::class)->enable();

        Livewire::test(DataArchives::class)
            ->call('_startUpload', 'mountedActions.0.data.files', [['name' => 'x.csv', 'size' => 10, 'type' => 'text/csv']], true)
            ->assertForbidden();
    }

    public function test_application_event_listeners_are_refused(): void
    {
        app(ReadOnlyMode::class)->enable();

        Livewire::test(HotWaterPage::class)->dispatch('time-program-saved')->assertForbidden();
    }

    public function test_filament_actions_are_disabled_for_guests(): void
    {
        app(ReadOnlyMode::class)->enable();

        Livewire::test(Silo::class)
            ->assertActionVisible('refill')
            ->assertActionDisabled('refill');
    }

    public function test_disabled_filament_action_cannot_be_forced(): void
    {
        $data = ['occurred_on' => now()->format('Y-m-d'), 'quantity_kg' => 3000, 'remaining_kg' => 200];

        app(ReadOnlyMode::class)->enable();
        Livewire::test(Silo::class)->callAction('refill', $data);
        $this->assertSame(0, StockEvent::query()->count());

        // Témoin : connecté, la même action enregistre bien la livraison
        $this->app->forgetScopedInstances();
        $this->actingAs(User::factory()->create());
        Livewire::test(Silo::class)->callAction('refill', $data)->assertHasNoActionErrors();
        $this->assertSame(1, StockEvent::query()->count());
    }
}
