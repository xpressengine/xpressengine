<?php

/**
 * @author    XE Developers <developers@xpressengine.com>
 * @copyright 2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license   http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link      https://xpressengine.io
 */

namespace Xpressengine\Tests\Database;

use Illuminate\Database\Capsule\Manager;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\TestCase;
use Xpressengine\Database\Eloquent\DynamicModel;

abstract class ModelTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $database = new Manager;
        $database->addConnection([
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]);
        $container = $database->getContainer();
        $container->instance('db', $database->getDatabaseManager());
        $container->bind('db.schema', fn () => $database->getDatabaseManager()->getSchemaBuilder());
        DynamicModel::setConnectionResolver($database->getDatabaseManager());
        DynamicModel::setEventDispatcher(new Dispatcher($container));

        // XE migrations use the global Schema alias normally registered by Laravel.
        Facade::setFacadeApplication($container);
        class_alias(Schema::class, 'Schema');
    }
}
