<?php

namespace App\Providers;

use App\Support\ReadOnlyMode;
use Filament\Actions\Action;
use Filament\Tables\Columns\ToggleColumn;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Livewire\Features\SupportEvents\SupportEvents;

use function Livewire\before;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // État propre à chaque requête (et à chaque requête d'un serveur longue durée)
        $this->app->scoped(ReadOnlyMode::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->readOnlyGuards();
    }

    /** Démo en lecture seule : garde-fous serveur et boutons désactivés (voir ReadOnlyMode). */
    private function readOnlyGuards(): void
    {
        // 1. Base de données : aucune écriture hors sessions et cache, quel que soit le chemin (Eloquent ou requête brute)
        DB::beforeExecuting(function (string $query) {
            if (read_only() && ReadOnlyMode::isForbiddenQuery($query)) {
                ReadOnlyMode::deny();
            }
        });

        // 2. Livewire : les méthodes écrites dans l'application (appliquer, enregistrer, activer…) sont refusées, sauf la
        //    navigation, y compris appelées comme écouteur d'événement (__dispatch). Les méthodes de Filament et Livewire
        //    (tables, actions…) restent : les actions sont refusées en 3. Le téléversement de fichiers de Livewire est
        //    refusé ici (un visiteur ne dépose rien, même temporairement). « before » : avant l'exécution des écouteurs.
        before('call', function ($component, string $method, $params) {
            if (! read_only()) {
                return;
            }
            if (in_array($method, ReadOnlyMode::FORBIDDEN_FRAMEWORK_METHODS, true)) {
                ReadOnlyMode::deny();
            }
            if ($method === '__dispatch') {
                $method = (string) SupportEvents::getListenerMethodName($component, $params[0] ?? '');
            }
            if (str_starts_with($method, '$') || in_array($method, ReadOnlyMode::SAFE_METHODS, true)
                || ! method_exists($component, $method)) {
                return;
            }
            $file = (new \ReflectionMethod($component, $method))->getFileName();
            if ($file !== false && str_starts_with($file, app_path())) {
                ReadOnlyMode::deny();
            }
        });

        // 3. Actions Filament : désactivées (avec info-bulle) et non exécutables, sauf filtres et fermeture des fenêtres.
        //    « Important » : appliqué après la configuration propre à chaque action (EditAction, DeleteAction…).
        Action::configureUsing(function (Action $action) {
            if (read_only() && ! in_array($action->getName(), ReadOnlyMode::SAFE_ACTIONS, true)) {
                $action->authorize(fn () => Response::deny(ReadOnlyMode::MESSAGE))->authorizationTooltip();
            }
        }, isImportant: true);

        ToggleColumn::configureUsing(fn (ToggleColumn $column) => $column->disabled(fn () => read_only()), isImportant: true);
    }
}
