<?php

namespace App\Filament\Concerns;

use App\Okofen\BoilerClient;

/**
 * Pages qui s'affichent sans attendre la chaudière : le chargement initial et les rendus ordinaires (changement de jour,
 * saisie…) n'utilisent que le cache ; la vue appelle loadBoiler() en JS (wire:init, éventuellement wire:poll) pour lire
 * la chaudière et compléter la page. Les actions explicites (Relire, Appliquer…) lisent et écrivent normalement.
 */
trait DefersBoilerReads
{
    /** Des valeurs n'ont pas pu être servies par le cache : la lecture différée doit les charger */
    public bool $boilerPending = false;

    /** Vrai seulement pendant l'appel loadBoiler() (non persisté entre requêtes) */
    private bool $fetching = false;

    /** Appelé en JS après l'affichage : lit la chaudière pour ce qui manquait au cache, puis la page se met à jour */
    public function loadBoiler(): void
    {
        if (read_only()) {
            return; // démo : la chaudière n'est jamais interrogée, la page garde les dernières valeurs connues
        }
        $this->fetching = true;
        $pending = $this->boilerPending;
        $this->boilerPending = false;
        $this->boilerLoaded($pending);
    }

    /** @param  bool  $pending  des lectures du rendu initial n'avaient pas pu être servies par le cache */
    protected function boilerLoaded(bool $pending): void {}

    /**
     * Exécute $fn en « cache seul » hors de loadBoiler() : une lecture absente du cache lève BoilerOffline.
     *
     * @template T
     *
     * @param  callable(): T  $fn
     * @return T
     */
    protected function boiler(callable $fn): mixed
    {
        return $this->fetching ? $fn() : BoilerClient::cacheOnly($fn);
    }
}
