<?php

namespace App\Support;

use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Démo en lecture seule : un visiteur non connecté voit toutes les pages, mais rien ne peut être modifié.
 * Activé par App\Http\Middleware\AuthenticateOrReadOnly pour la requête en cours (jamais en console).
 *
 * Garde-fous côté serveur (AppServiceProvider) : aucune écriture SQL hors sessions et cache, aucune méthode Livewire
 * de l'application hors navigation, aucune action Filament autorisée, aucune requête vers la chaudière (les pages
 * affichent les dernières valeurs connues). L'interface, elle, désactive les boutons.
 */
class ReadOnlyMode
{
    public const MESSAGE = 'Démo en lecture seule : connectez-vous pour modifier.';

    /** Tables que la simple consultation écrit (session, cache applicatif et ses verrous) */
    public const WRITABLE_TABLES = ['sessions', 'cache', 'cache_locks'];

    /** Méthodes Livewire de l'application qui ne modifient rien (navigation, lecture différée, saisie locale) */
    public const SAFE_METHODS = ['loadBoiler', 'previous', 'next', 'resetEdit', 'resetOne'];

    /** Méthodes de Livewire refusées bien que hors de l'application : téléversement de fichiers sur le serveur */
    public const FORBIDDEN_FRAMEWORK_METHODS = ['_startUpload', '_finishUpload', '_uploadErrored', '_removeUpload'];

    /** Actions Filament internes sans effet (filtres, colonnes, fermeture des fenêtres) */
    public const SAFE_ACTIONS = ['cancel', 'close', 'openFilters', 'applyFilters', 'resetFilters', 'removeAllFilters',
        'openColumnManager', 'applyTableColumnManager', 'resetColumnManager', 'groupRecords'];

    private bool $active = false;

    public function active(): bool
    {
        return $this->active;
    }

    public function enable(): void
    {
        $this->active = true;
    }

    public static function deny(): never
    {
        throw new AccessDeniedHttpException(self::MESSAGE);
    }

    /** Requête SQL refusée en lecture seule : toute écriture, sauf sur les tables de session et de cache. */
    public static function isForbiddenQuery(string $sql): bool
    {
        if (! preg_match('/^\s*(insert|update|delete|replace|upsert|truncate|alter|drop|create|rename)\b/i', $sql)) {
            return false;
        }
        if (preg_match('/^\s*(?:insert(?:\s+ignore)?\s+into|replace\s+into|update|delete\s+from)\s+[`"\[]?(\w+)[`"\]]?/i', $sql, $m)) {
            return ! in_array(strtolower($m[1]), self::WRITABLE_TABLES, true);
        }

        return true;
    }
}
