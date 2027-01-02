<?php

/**
 * Class DynamicFieldMigration
 *
 * @category    Migrations
 * @package     Xpressengine\Migrations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Migrations;

use App\Facades\XeConfig;
use Generator;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Config\ConfigManager;
use Xpressengine\DynamicField\ConfigHandler;
use Xpressengine\DynamicField\DynamicFieldHandler;
use Xpressengine\Support\Migration;

/**
 * Class DynamicFieldMigration
 *
 * @category    Migrations
 * @package     Xpressengine\Migrations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class DynamicFieldMigration extends Migration
{
    private const string MIGRATION_FLAG = 'migration';

    private const string PROTECT_KEY = 'protect';

    private const array DYNAMIC_FIELD_CONFIG_VARS = [
        'required' => false,
        'sortable' => false,
        'searchable' => false,
        'use' => true,
        'tableMethod' => false,
        'protect' => false,
    ];

    public function installed(string $siteKey = 'default'): void
    {
        DB::table('config')->insertOrIgnore([
            'name' => 'dynamicField',
            'vars' => json_encode(self::DYNAMIC_FIELD_CONFIG_VARS, flags: JSON_THROW_ON_ERROR),
            'site_key' => $siteKey,
        ]);
    }

    public function checkUpdated($installedVersion = null): bool
    {
        return $this->needsProtectInDefault() === false
            && $this->needsTableMerge() === false
            && ! $this->tablesWithoutUniqueIdentity()->valid();
    }

    public function update($installedVersion = null): void
    {
        if ($this->needsProtectInDefault()) {
            $this->addProtectInDefault();
        }

        if ($this->needsTableMerge()) {
            $this->migrateTypeTables();
        }

        $connection = app(DynamicFieldHandler::class)->connection();

        foreach ($this->tablesWithoutUniqueIdentity() as $table) {
            $identity = ['group', 'field_id', 'target_id'];
            $connection->transaction(function () use ($connection, $table, $identity) {
                $duplicates = $connection->table($table)->select($identity)
                    ->groupBy(...$identity)->havingRaw('count(*) > 1')->get();

                foreach ($duplicates as $key) {
                    $rows = $connection->table($table)->where((array) $key);
                    $retained = null;

                    foreach ((clone $rows)->lockForUpdate()->cursor() as $row) {
                        $retained ??= (array) $row;

                        if ((array) $row !== $retained) {
                            throw new RuntimeException("Resolve conflicting current field values in {$table} before retrying.");
                        }
                    }

                    if ($retained !== null) {
                        $rows->delete();
                        $connection->table($table)->insert($retained);
                    }
                }
            });

            $connection->getSchemaBuilder()->table($table, function (Blueprint $blueprint) use ($identity) {
                $blueprint->unique($identity, 'field_identity_'.md5($blueprint->getTable()));
            });
        }

        parent::update($installedVersion);
    }

    /**
     * @return Generator<int, ConfigEntity>
     */
    private function fieldsAcrossSites(DynamicFieldHandler $handler): Generator
    {
        $configs = app(ConfigManager::class);
        $sites = $handler->connection()->table('config')
            ->where('name', ConfigHandler::CONFIG_NAME)
            ->orderBy('site_key')
            ->pluck('site_key');

        foreach ($sites as $site) {
            $root = $configs->get(ConfigHandler::CONFIG_NAME, siteKey: $site)
                ?? throw new RuntimeException("Missing dynamic field root for {$site}.");

            yield from $this->listFieldConfigs($configs, $root);
        }
    }

    private function tablesWithoutUniqueIdentity(): Generator
    {
        $handler = app(DynamicFieldHandler::class);
        $schema = $handler->connection()->getSchemaBuilder();
        $seen = [];

        foreach ($this->fieldsAcrossSites($handler) as $config) {
            $typeId = $config->get('typeId');

            if (! $handler->hasDynamicField($typeId)) {
                Log::warning(
                    "Deferred index check for [{$config->name}] on site [{$config->site_key}]: field type [{$typeId}] is not registered. "
                    .'Run php artisan xe:update --migrations-only after reactivating the plugin.',
                );

                continue;
            }

            // getType(group, id) would resolve the field on the current site instead.
            $type = $handler->getRegisterHandler()->getType($handler, $typeId);
            $type->setConfig($config);
            $table = $type->getTableName();

            if (isset($seen[$table])) {
                continue;
            }

            $seen[$table] = true;

            if ($schema->hasTable($table) && ! $schema->hasIndex($table, ['group', 'field_id', 'target_id'], 'unique')) {
                yield $table;
            }
        }
    }

    private function needsTableMerge(): bool
    {
        $dynamicFieldHandler = app(DynamicFieldHandler::class);
        $configHandler = $dynamicFieldHandler->getConfigHandler();
        $configManager = app(ConfigManager::class);

        foreach ($this->listFieldConfigs(
            $configManager,
            $configHandler->getDefault(),
        ) as $fieldConfig) {
            if ($fieldConfig->get(self::MIGRATION_FLAG, false) === false) {
                return true;
            }
        }

        return false;
    }

    private function needsProtectInDefault(): bool
    {
        $dynamicFieldConfigHandler = app(DynamicFieldHandler::class)->getConfigHandler();
        $defaultConfigEntity = $dynamicFieldConfigHandler->getDefault();

        return $defaultConfigEntity->offsetExists(self::PROTECT_KEY) === false;
    }

    private function migrateTypeTables(): void
    {
        $dynamicFieldHandler = app(DynamicFieldHandler::class);
        $configHandler = $dynamicFieldHandler->getConfigHandler();
        $configManager = app(ConfigManager::class);

        foreach ($this->listFieldConfigs(
            $configManager,
            $configHandler->getDefault(),
        ) as $fieldConfig) {
            $type = $dynamicFieldHandler->getType(
                $fieldConfig->get('group'),
                $fieldConfig->get('id'),
            );

            if ($type->checkExistTypeTables() === false) {
                $type->createTypeTable();
            }

            if ($fieldConfig->get(self::MIGRATION_FLAG, false) === true) {
                continue;
            }

            $columns = $type->getColumns();

            $dynamicFieldHandler->connection()->transaction(function () use (
                $dynamicFieldHandler,
                $configHandler,
                $fieldConfig,
                $type,
                $columns
            ): void {
                $this->migrateFieldRecords(
                    $dynamicFieldHandler->connection()->table($this->getOriginalTable($fieldConfig)),
                    $dynamicFieldHandler->connection()->table($type->getTableName()),
                    $fieldConfig,
                    $columns,
                );

                if ($fieldConfig->get('revision', false) === true) {
                    $this->migrateFieldRecords(
                        $dynamicFieldHandler->connection()->table($this->getOriginalRevisionTable($fieldConfig)),
                        $dynamicFieldHandler->connection()->table($type->getRevisionTableName()),
                        $fieldConfig,
                        $columns,
                        true,
                    );
                }

                $fieldConfig->set(self::MIGRATION_FLAG, true);
                $configHandler->put($fieldConfig);
            });
        }
    }

    private function listFieldConfigs($configManager, ConfigEntity $configEntity): iterable
    {
        foreach ($configManager->children($configEntity) as $config) {
            foreach ($configManager->children($config) as $fieldConfig) {
                yield $fieldConfig;
            }
        }
    }

    private function migrateFieldRecords(
        $originTable,
        $targetTable,
        ConfigEntity $configEntity,
        array $columns,
        bool $isRevision = false,
    ): void {
        $fieldId = $configEntity->get('id');
        $group = $configEntity->get('group');
        $joinColumn = $configEntity->get('joinColumnName', 'id');
        $sourceRows = $originTable->orderBy('dynamic_field_target_'.$joinColumn)->lazy();

        foreach ($sourceRows as $sourceRow) {
            $insertValues = [];
            $insertValues['field_id'] = $fieldId;
            $insertValues['group'] = $group;
            $insertValues['target_id'] = $sourceRow->{'dynamic_field_target_'.$joinColumn};

            if ($isRevision) {
                $insertValues['revision_id'] = $sourceRow->{'revision_id'};
                $insertValues['revision_no'] = $sourceRow->{'revision_no'};
            }

            foreach ($columns as $column) {
                $key = $fieldId.'_'.$column->name;

                if (property_exists($sourceRow, $key)) {
                    $insertValues[$column->name] = $sourceRow->{$key};
                }
            }

            $identity = [
                'field_id' => $fieldId,
                'group' => $group,
                'target_id' => $insertValues['target_id'],
            ];

            if ($isRevision) {
                $identity['revision_id'] = $insertValues['revision_id'];
                $identity['revision_no'] = $insertValues['revision_no'];
            }

            if (! (clone $targetTable)->where($identity)->exists()) {
                $targetTable->insert($insertValues);
            }
        }
    }

    private function getOriginalTable(ConfigEntity $configEntity): string
    {
        return sprintf(
            'field_%s_%s',
            $configEntity->get('group'),
            $configEntity->get('id'),
        );
    }

    private function getOriginalRevisionTable(ConfigEntity $configEntity): string
    {
        return sprintf(
            'field_revision_%s_%s',
            $configEntity->get('group'),
            $configEntity->get('id'),
        );
    }

    private function addProtectInDefault(): void
    {
        $dynamicFieldConfigHandler = app(DynamicFieldHandler::class)->getConfigHandler();
        $defaultConfigEntity = $dynamicFieldConfigHandler->getDefault();

        $defaultConfigEntity->set(self::PROTECT_KEY, false);
        XeConfig::modify($defaultConfigEntity);
    }
}
