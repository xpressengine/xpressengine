<?php

namespace Xpressengine\Tests\DynamicField;

use App\FieldTypes\Address;
use App\FieldTypes\Text;
use Illuminate\Database\SQLiteConnection;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use PDO;
use PHPUnit\Framework\TestCase;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Database\ProxyManager;
use Xpressengine\Database\VirtualConnection;
use Xpressengine\DynamicField\AbstractType;
use Xpressengine\DynamicField\ColumnDataType;
use Xpressengine\DynamicField\ColumnEntity;
use Xpressengine\DynamicField\DynamicFieldHandler;
use Xpressengine\DynamicField\RegisterHandler;

final class PartialUpdateTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private const TARGET = [['column' => 'id', 'operator' => '=', 'value' => 1]];

    private SQLiteConnection $db;

    private DynamicFieldHandler&m\MockInterface $handler;

    private RegisterHandler&m\MockInterface $register;

    public function test_update_events_bracket_first_write_clear_and_no_op_but_not_missing_target(): void
    {
        $address = new Address($this->handler);
        $this->configure($address);
        $events = [];
        $this->register->shouldReceive('fireEvent')->andReturnUsing(function ($event) use (&$events, $address) {
            $events[] = [$event, $this->db->table($address->getTableName())->value('postcode')];
        });

        $address->update(['field_postcode' => '01234'], []);
        $address->update(['field_postcode' => '01234'], self::TARGET);
        $address->update([], self::TARGET);
        $address->update(['field_postcode' => null], self::TARGET);

        $this->assertSame([
            ['dynamicField.user.field.before_update', null],
            ['dynamicField.user.field.after_update', '01234'],
            ['dynamicField.user.field.before_update', '01234'],
            ['dynamicField.user.field.after_update', '01234'],
            ['dynamicField.user.field.before_update', '01234'],
            ['dynamicField.user.field.after_update', ''],
        ], $events);
    }

    public function test_omitted_columns_use_typed_defaults_only_on_creation(): void
    {
        $type = new class($this->handler) extends Text
        {
            public function getColumns()
            {
                return parent::getColumns() + [
                    'rank' => (new ColumnEntity('rank', ColumnDataType::INTEGER))->setDefault(0),
                    'note' => (new ColumnEntity('note', ColumnDataType::STRING))->setNullAble(),
                ];
            }
        };
        $this->configure($type);
        $this->register->shouldReceive('fireEvent');
        $table = $this->db->table($type->getTableName());

        $type->update(['field_text' => 'first'], self::TARGET);
        $this->assertSame(['rank' => 0, 'note' => null], (array) $table->first(['rank', 'note']));

        $type->update(['field_text' => 'second', 'field_rank' => 5, 'field_note' => 'keep'], self::TARGET);
        $type->update(['field_text' => 'third'], self::TARGET);
        $type->update(['field_rank' => 6], self::TARGET);
        $this->assertSame(
            ['text' => 'third', 'rank' => 6, 'note' => 'keep'],
            (array) $table->first(['text', 'rank', 'note']),
        );
    }

    protected function setUp(): void
    {
        $this->db = new SQLiteConnection(new PDO('sqlite::memory:'));
        $this->handler = m::mock(DynamicFieldHandler::class);
        $this->register = m::mock(RegisterHandler::class);
        $this->handler->shouldReceive('getRegisterHandler')->andReturn($this->register);
        $this->handler->shouldReceive('connection')->andReturn(
            new VirtualConnection($this->db, m::mock(ProxyManager::class)),
        );
    }

    private function configure(AbstractType $type): void
    {
        $this->register->shouldReceive('getType')->andReturn($type);
        $config = new ConfigEntity;
        $config->set('id', 'field');
        $config->set('group', 'user');
        $config->set('typeId', $type::getId());
        $type->setConfig($config);
        $type->createTypeTable();
    }
}
