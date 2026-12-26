<?php

declare(strict_types=1);

// Load XE facade aliases without booting the application or connecting to a site database.
foreach ((require __DIR__.'/../config/app.php')['aliases'] as $alias => $class) {
    if (str_starts_with($class, 'App\\Facades\\') && ! class_exists($alias, false)) {
        class_alias($class, $alias);
    }
}
