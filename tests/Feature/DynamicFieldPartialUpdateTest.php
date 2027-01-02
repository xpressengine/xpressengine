<?php

namespace Tests\Feature;

use App\FieldTypes\Address;
use App\FieldTypes\Number;
use Illuminate\Database\MySqlConnection;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Database\DatabaseHandler;
use Xpressengine\Database\VirtualConnectionInterface;
use Xpressengine\DynamicField\AbstractType;
use Xpressengine\DynamicField\DynamicFieldHandler;

final class DynamicFieldPartialUpdateTest extends TestCase
{
    private const TARGET = [['column' => 'id', 'operator' => '=', 'value' => 'user-1']];

    private const ADDRESS = ['postcode' => '01234', 'address1' => 'Main St', 'address2' => 'Unit 2'];

    private VirtualConnectionInterface $db;

    private AbstractType $type;

    public static function addressChanges(): array
    {
        return [
            'postcode' => ['postcode', '09876'],
            'street' => ['address1', 'Broadway'],
            'unit' => ['address2', 'Unit 3'],
            'empty string clears' => ['address1', ''],
            'null clears' => ['address2', null],
        ];
    }

    #[DataProvider('addressChanges')]
    public function test_partial_address_update_preserves_omitted_columns(string $column, ?string $value): void
    {
        $this->useType(Address::class);
        $this->type->insert([
            'id' => 'user-1',
            'home_postcode' => self::ADDRESS['postcode'],
            'home_address1' => self::ADDRESS['address1'],
            'home_address2' => self::ADDRESS['address2'],
        ]);

        $this->type->update(['home_'.$column => $value], self::TARGET);

        $this->assertAddress([$column => $value ?? ''] + self::ADDRESS);
    }

    public function test_partial_first_write_and_later_edits_share_one_row(): void
    {
        $this->useType(Address::class);
        $this->type->update([], self::TARGET);
        $this->assertSame(0, $this->db->table($this->type->getTableName())->count());

        $this->type->update(['home_address2' => 'Unit 2'], self::TARGET);
        $this->assertAddress(['postcode' => '', 'address1' => '', 'address2' => 'Unit 2']);

        $this->type->update(['home_postcode' => '01234'], self::TARGET);
        $this->type->update(['home_address1' => 'Main St'], self::TARGET);
        $this->type->update(['other_address2' => 'ignored'], self::TARGET);
        $this->assertAddress(self::ADDRESS);
    }

    public function test_partial_address_insert_uses_the_same_initial_values(): void
    {
        $this->useType(Address::class);
        $this->type->insert(['id' => 'user-1', 'home_postcode' => '01234']);

        $this->assertAddress(['postcode' => '01234', 'address1' => '', 'address2' => '']);
    }

    public function test_address_revisions_apply_defaults_on_create_and_clear(): void
    {
        $this->useType(Address::class);
        $address = ['id' => 'user-1', 'home_postcode' => '01234', 'home_address1' => 'Main St'];
        $this->type->insert($address);
        $this->type->insertRevision($address + ['revision_id' => 'created', 'revision_no' => 0]);

        $withUnit = $address + ['home_address2' => 'Unit 2'];
        $this->type->update($withUnit, self::TARGET);
        $this->type->insertRevision($withUnit + ['revision_id' => 'edited', 'revision_no' => 1]);

        $cleared = $address + ['home_address2' => null];
        $this->type->update($cleared, self::TARGET);
        $this->type->insertRevision($cleared + ['revision_id' => 'cleared', 'revision_no' => 2]);

        $withoutUnit = array_replace(self::ADDRESS, ['address2' => '']);
        $this->assertAddress($withoutUnit);
        $revisions = $this->db->table($this->type->getRevisionTableName())
            ->orderBy('revision_no')->get(['revision_id', 'postcode', 'address1', 'address2']);

        $this->assertSame([
            ['revision_id' => 'created'] + $withoutUnit,
            ['revision_id' => 'edited'] + self::ADDRESS,
            ['revision_id' => 'cleared'] + $withoutUnit,
        ], $revisions->map(fn ($row) => (array) $row)->all());
    }

    public function test_numeric_zero_is_not_an_empty_string(): void
    {
        $this->useType(Number::class);
        $this->type->update(['home_num' => 12], self::TARGET);
        $this->type->update(['home_num' => 0], self::TARGET);

        $this->assertSame([0], $this->db->table($this->type->getTableName())->pluck('num')->all());
    }

    protected function tearDown(): void
    {
        if (isset($this->type)) {
            $schema = $this->db->getSchemaBuilder();
            $schema->dropIfExists($this->type->getTableName());
            $schema->dropIfExists($this->type->getRevisionTableName());
            DB::purge('field_partial');
        }

        parent::tearDown();
    }

    private function useType(string $class): void
    {
        $connection = DB::connection();

        if (! $connection instanceof MySqlConnection) {
            $this->markTestSkipped('Requires MySQL or MariaDB.');
        }

        $config = $connection->getConfig();
        unset($config['name'], $config['modes']);
        $config['strict'] = true;
        $config['prefix'] = 'xe_partial_'.bin2hex(random_bytes(5)).'_';
        config(['database.connections.field_partial' => $config]);
        $this->db = app(DatabaseHandler::class)->connection('field_partial');
        $handler = clone app(DynamicFieldHandler::class);
        $handler->setConnection($this->db);
        $this->type = new $class($handler);
        $field = new ConfigEntity;
        $field->set('group', 'user');
        $field->set('id', 'home');
        $field->set('typeId', $class::getId());
        $field->set('joinColumnName', 'id');
        $this->type->setConfig($field);
        $this->type->createTypeTable();
    }

    private function assertAddress(array $expected): void
    {
        $table = $this->db->table($this->type->getTableName());
        $this->assertSame(1, $table->count());
        $this->assertSame($expected, (array) $table->first(array_keys($expected)));
    }
}
