<?php

/**
 * Class ColumnEntityTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\DynamicField
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\DynamicField;

use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase;
use Xpressengine\DynamicField\ColumnDataType;
use Xpressengine\DynamicField\ColumnEntity;

/**
 * Class ColumnEntityTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\DynamicField
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ColumnEntityTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    /**
     * test column entity
     *
     * @return void
     */
    public function test_add_and_drop_column(): void
    {
        $connection = m::mock(\Illuminate\Database\Connection::class);
        $connection->shouldReceive('getSchemaGrammar')->andReturn(
            m::mock(\Illuminate\Database\Schema\Grammars\Grammar::class),
        );
        $table = new \Illuminate\Database\Schema\Blueprint($connection, 'fields');
        $column = (new ColumnEntity('data', ColumnDataType::STRING))->setParams([255]);
        $column->setUnsigned();
        $column->setNullAble();
        $column->setDefault('fallback');
        $column->add($table, 'field');

        (new ColumnEntity('data', ColumnDataType::STRING))->drop($table, 'field');

        $definition = $table->getColumns()[0];

        $this->assertSame('field_data', $definition->name);
        $this->assertSame(ColumnDataType::STRING, $definition->type);
        $this->assertSame(255, $definition->length);
        $this->assertTrue($definition->unsigned);
        $this->assertTrue($definition->nullable);
        $this->assertSame('fallback', $definition->default);

        $commands = $table->getCommands();
        $drop = end($commands);

        $this->assertSame('dropColumn', $drop->name);
        $this->assertSame(['field_data'], $drop->columns);
    }
}
