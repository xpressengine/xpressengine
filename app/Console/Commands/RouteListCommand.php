<?php

namespace App\Console\Commands;

use Illuminate\Foundation\Console\RouteListCommand as BaseRouteListCommand;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Input\InputOption;

#[AsCommand(name: 'route:list')]
final class RouteListCommand extends BaseRouteListCommand
{
    protected function getOptions(): array
    {
        $options = parent::getOptions();

        foreach ($options as $option) {
            $name = $option instanceof InputOption ? $option->getName() : $option[0];

            if ($name === 'compact') {
                return $options;
            }
        }

        $options[] = [
            'compact',
            null,
            InputOption::VALUE_NONE,
            'Show the method, URI and action on one line',
        ];

        return $options;
    }

    protected function forCli($routes): array
    {
        if (! $this->option('compact')) {
            return parent::forCli($routes);
        }

        return $routes->map(static function (array $route) {
            $uri = $route['domain'] ? $route['domain'].'/'.ltrim($route['uri'], '/') : $route['uri'];

            return OutputFormatter::escape($route['method'].' '.$uri.' '.$route['action']);
        })->all();
    }
}
