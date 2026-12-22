<?php

use PhpCsFixer\Config;
use PhpCsFixer\Finder;
$finder = Finder::create()
    ->in([__DIR__ . '/core/tests', __DIR__ . '/tests'])
    ->exclude(['fixtures', 'plugins', 'invalid_plugins']);

return (new Config())
    ->setRules([
        '@PSR12' => true,
        'php_unit_method_casing' => ['case' => 'snake_case'],
    ])
    ->setFinder($finder);
