<?php

namespace Tests;

use App\Bootstrappers\LoadConfiguration;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\RegisterProviders;

abstract class ExceptionRenderingTestCase extends TestCase
{
    public function createApplication(): Application
    {
        $app = require __DIR__.'/../bootstrap/app.php';
        $app->afterBootstrapping(LoadConfiguration::class, static function ($app): void {
            $app['config']->set([
                'database.default' => 'sqlite',
                'database.connections.sqlite' => [
                    'driver' => 'sqlite',
                    'database' => ':memory:',
                    'prefix' => '',
                ],
                'cache.default' => 'array',
                'session.driver' => 'array',
            ]);
        });

        // SiteServiceProvider reads the site during boot and again on request rebinding.
        $app->afterBootstrapping(RegisterProviders::class, static function ($app): void {
            $db = $app['db']->connection('sqlite');
            $schema = $db->getSchemaBuilder();
            $schema->create('site', static function ($table): void {
                $table->string('site_key')->primary();
                $table->string('host');
            });
            $db->table('site')->insert(['site_key' => 'default', 'host' => 'localhost']);
            $schema->create('config', static function ($table): void {
                $table->string('site_key', 50)->default('default');
                $table->string('name');
                $table->longText('vars')->default('');
                $table->primary(['site_key', 'name']);
            });
            $schema->create('translation', static function ($table): void {
                $table->id();
                $table->string('namespace');
                $table->string('item');
                $table->string('locale');
                $table->text('value');
            });
            $messages = require resource_path('lang/common.php');

            foreach (['tryAfterLogin', 'goToHome', 'back'] as $item) {
                $db->table('translation')->insert([
                    'namespace' => 'xe',
                    'item' => $item,
                    'locale' => 'ko',
                    'value' => $messages[$item]['ko'],
                ]);
            }
            $schema->create('menu_item', static function ($table): void {
                $table->string('id')->primary();
                $table->string('site_key');
                $table->string('menu_id');
                $table->string('url');
            });
        });
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }
}
