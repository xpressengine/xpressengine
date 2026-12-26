<?php

/**
 * Class ConfigHandler
 *
 * @category    DynamicField
 * @package     Xpressengine\DynamicField
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\DynamicField;

use App\Facades\XeSite;
use InvalidArgumentException;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Database\VirtualConnectionInterface;

/**
 * Class ConfigHandler
 *
 * @category    DynamicField
 * @package     Xpressengine\DynamicField
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class ConfigHandler
{
    public const string CONFIG_NAME = 'dynamicField';

    public const bool CREATE_TABLE_METHOD = false;

    public const bool ALTER_TABLE_METHOD = true;

    public const string DEFAULT_JOIN_COLUMN_NAME = 'id';

    protected $tablePrefix = 'field';

    protected $connection;

    protected $configManager;

    protected $default = [
        'group' => null, 'id' => null, 'label' => null, 'labelDescription' => null,
        'typeId' => null, 'typeName' => null, 'skinId' => null, 'skinName' => null,
        'joinColumnName' => null, 'required' => false, 'sortable' => false,
        'searchable' => false, 'use' => true, 'revision' => false,
        'tableMethod' => self::CREATE_TABLE_METHOD,
    ];

    public function __construct(VirtualConnectionInterface $connection, ConfigManager $configManager)
    {
        $this->connection = $connection;
        $this->configManager = $configManager;
    }

    public function getDefault()
    {
        $config = $this->configManager->get(self::CONFIG_NAME);

        if ($config === null) {
            $config = new ConfigEntity($this->default);
        }

        return $config;
    }

    public function add(ConfigEntity $config, $siteKey = null)
    {
        $siteKey = $siteKey == null ? XeSite::getCurrentSiteKey() : $siteKey;
        $this->connection->transaction(function () use ($config, $siteKey) {
            $group = $config->get('group');

            if ($this->parent($group, $siteKey) === null) {
                $this->setParent($group, $siteKey);
            }
            $this->configManager->add(
                $this->getConfigName($config),
                $config->getPureAll(),
                $siteKey,
            );
        });
    }

    public function put(ConfigEntity $config, $siteKey = null)
    {
        $siteKey = $siteKey == null ? XeSite::getCurrentSiteKey() : $siteKey;
        $this->configManager->put(
            $this->getConfigName($config),
            $config->getPureAll(),
            false,
            null,
            $siteKey,
        );
    }

    public function remove(ConfigEntity $config)
    {
        $this->configManager->remove($config);
    }

    public function get($group, $id, $siteKey = null)
    {
        $siteKey = $siteKey == null ? XeSite::getCurrentSiteKey() : $siteKey;

        return $this->configManager->get(
            sprintf('%s.%s.%s', self::CONFIG_NAME, $group, $id),
            false,
            $siteKey,
        );
    }

    public function gets($group, $siteKey = null)
    {
        $siteKey = $siteKey == null ? XeSite::getCurrentSiteKey() : $siteKey;
        $config = $this->parent($group, $siteKey);

        if ($config === null) {
            return [];
        }

        return $this->configManager->children($config);
    }

    public function parent($group, $siteKey = null)
    {
        $siteKey = $siteKey == null ? XeSite::getCurrentSiteKey() : $siteKey;

        return $this->configManager->get(
            sprintf('%s.%s', self::CONFIG_NAME, $group),
            false,
            $siteKey,
        );
    }

    public function setParent($group, $siteKey = null)
    {
        $siteKey = $siteKey == null ? XeSite::getCurrentSiteKey() : $siteKey;
        $this->configManager->add(sprintf('%s.%s', self::CONFIG_NAME, $group), [], $siteKey);
    }

    public function setTablePrefix($tablePrefix)
    {
        $this->tablePrefix = $tablePrefix;
    }

    public static function fieldId(mixed $id): string
    {
        if (! is_string($id) || ! preg_match('/\A[A-Za-z0-9_-]+\z/', $id)) {
            throw new InvalidArgumentException('Invalid dynamic field identifier.');
        }

        return $id;
    }

    public function getConfigName(ConfigEntity $config)
    {
        if ($config->get('id') === null) {
            return sprintf('%s.%s', self::CONFIG_NAME, $config->get('group'));
        } else {
            return sprintf(
                '%s.%s.%s',
                self::CONFIG_NAME,
                $config->get('group'),
                self::fieldId($config->get('id')),
            );
        }
    }

    public function getTableName(ConfigEntity $config)
    {
        return sprintf('%s_%s_%s', $this->tablePrefix, $config->get('group'), $config->get('id'));
    }

    public function getRevisionTableName(ConfigEntity $config)
    {
        return sprintf(
            '%s_revision_%s_%s',
            $this->tablePrefix,
            $config->get('group'),
            $config->get('id'),
        );
    }

    public function isTableMethodCreate(ConfigEntity $config)
    {
        return $config->get('tableMethod') === self::CREATE_TABLE_METHOD;
    }

    public function rules()
    {
        return [];
    }
}
