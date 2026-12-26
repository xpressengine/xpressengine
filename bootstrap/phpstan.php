<?php

declare(strict_types=1);

// Larastan normally obtains this from the booted application.
if (! defined('LARAVEL_VERSION')) {
    define('LARAVEL_VERSION', Illuminate\Foundation\Application::VERSION);
}

// Load XE facade aliases without booting the application or connecting to a site database.
foreach ((require __DIR__.'/../config/app.php')['aliases'] as $alias => $class) {
    if (str_starts_with($class, 'App\\Facades\\') && ! class_exists($alias, false)) {
        class_alias($class, $alias);
    }
}
