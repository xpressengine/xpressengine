<?php

namespace Tests\Feature;

use Illuminate\Routing\Route;
use Tests\TestCase;

class RouteCacheTest extends TestCase
{
    public function createApplication()
    {
        // HTTP에서 route:cache가 새 앱을 부팅할 때와 같은 조건이다.
        $previous = $_SERVER['APP_RUNNING_IN_CONSOLE'] ?? null;
        $_SERVER['APP_RUNNING_IN_CONSOLE'] = 'false';

        try {
            return parent::createApplication();
        } finally {
            if ($previous === null) {
                unset($_SERVER['APP_RUNNING_IN_CONSOLE']);
            } else {
                $_SERVER['APP_RUNNING_IN_CONSOLE'] = $previous;
            }
        }
    }

    public function testNonConsoleCacheOnlyCompilesRoutesRegisteredBeforePluginBoot(): void
    {
        $this->assertFalse($this->app->runningInConsole());
        $routes = $this->app->make('router')->getRoutes();

        foreach ([
            'first',
            'second',
        ] as $module) {
            $routes->add(new Route('GET', "{$module}/posts", [
                'module' => $module,
                'as' => 'posts',
                'uses' => 'PostsController@index',
            ]));
        }

        $routes->refreshNameLookups();
        $cached = $routes->compile()['attributes'];

        $this->assertArrayHasKey('auth.register.add.store', $cached);
        $this->assertArrayNotHasKey('posts', $cached);
        $this->assertSame('first/posts', $routes->getByName('first.posts')->uri());
        $this->assertSame('second/posts', $routes->getByName('second.posts')->uri());
    }
}
