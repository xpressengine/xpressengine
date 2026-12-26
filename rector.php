<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\ValueObject\PhpVersion;

return RectorConfig::configure()
    ->withPaths([
        __DIR__.'/app',
        __DIR__.'/core/src/Xpressengine',
    ])
    ->withSkip([
        __DIR__.'/app/Console/Commands/Plugin/Scaffolds/stubs',
        '*.blade.php',
    ])
    ->withPhpVersion(PhpVersion::PHP_83)
    ->withPhpSets(php83: true);
