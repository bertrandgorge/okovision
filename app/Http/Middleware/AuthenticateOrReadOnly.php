<?php

namespace App\Http\Middleware;

use App\Support\ReadOnlyMode;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;

/**
 * Remplace le middleware Authenticate de Filament. Si la démo est activée (DEMO_MODE=true), un visiteur non connecté
 * n'est plus renvoyé vers la connexion : il consulte le site en lecture seule ; le profil et les paramètres (secrets)
 * exigent toujours une session. Sinon, comportement standard de Filament.
 * Middleware persistant : il s'applique aussi aux requêtes Livewire de la page.
 */
class AuthenticateOrReadOnly extends Authenticate
{
    protected function authenticate($request, array $guards): void
    {
        if (config('okovision.demo') && ! Filament::auth()->check() && ! $request->routeIs('filament.*.auth.*', 'filament.*.pages.parametres')) {
            app(ReadOnlyMode::class)->enable();

            return;
        }

        parent::authenticate($request, $guards);
    }
}
