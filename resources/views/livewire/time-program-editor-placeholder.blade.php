<div>
    <x-filament::section :heading="$label ? 'Programme horaire : '.mb_strtolower($label) : 'Programme horaire'" icon="heroicon-o-clock">
        <div class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400">
            <x-filament::loading-indicator class="h-4 w-4" /> Lecture du programme sur la chaudière…
        </div>
    </x-filament::section>
</div>
