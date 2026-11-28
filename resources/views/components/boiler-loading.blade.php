{{-- Déclenche la lecture différée de la chaudière (DefersBoilerReads::loadBoiler) et l'indique pendant qu'elle dure --}}
@unless (read_only())
<div wire:init="loadBoiler" wire:loading.flex wire:target="loadBoiler" {{ $attributes->class('items-center gap-2 text-sm text-gray-500 dark:text-gray-400') }}>
    <x-filament::loading-indicator class="h-4 w-4" /> Lecture de la chaudière…
</div>
@endunless
