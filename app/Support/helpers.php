<?php

use App\Support\ReadOnlyMode;
use App\Support\Settings;

if (! function_exists('settings')) {
    /** Lecture d'un paramètre applicatif (base > config/okovision.php). */
    function settings(?string $key = null, mixed $default = null): mixed
    {
        $settings = app(Settings::class);

        return $key === null ? $settings : $settings->get($key, $default);
    }
}

if (! function_exists('read_only')) {
    /** Démo en lecture seule (visiteur non connecté), voir App\Support\ReadOnlyMode. */
    function read_only(): bool
    {
        return app(ReadOnlyMode::class)->active();
    }
}
