{{-- Bandeau de la démo en lecture seule (visiteur non connecté) --}}
<div class="flex flex-wrap items-center justify-center gap-x-3 gap-y-1 bg-primary-600 px-4 py-2 text-center text-sm text-white">
    <span><strong>Démo en lecture seule</strong> : données réelles d'une installation, consultables librement ; les boutons de modification sont désactivés.</span>
    <a href="{{ filament()->getLoginUrl() }}" class="rounded-md bg-white/15 px-2 py-0.5 font-medium underline-offset-2 hover:bg-white/25 hover:underline">Se connecter</a>
</div>
