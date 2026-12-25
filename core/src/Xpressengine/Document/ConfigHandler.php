<?php

/**
 * Class ConfigHandler
 *
 * @category    Document
 * @package     Xpressengine\Document
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @mainpage
 */

namespace Xpressengine\Document;

use App\Facades\XeSite;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Document\Exceptions\ConfigNotFoundException;

/**
 * Class ConfigHandler
 *
 * @category    Document
 * @package     Xpressengine\Document
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class ConfigHandler
{
    public const string CONFIG_NAME = 'document';

    protected $configManager;

    protected $default = [
        'instanceId' => '',
        'group' => '',
        'division' => false,
        'revision' => false,
    ];

    public function __construct(ConfigManager $configManager)
    {
        $this->configManager = $configManager;
    }

    public function getConfigManager()
    {
        return $this->configManager;
    }

    public function getDefault()
    {
        return new ConfigEntity($this->default);
    }

    public function get($instanceId = null, $site_key = null)
    {
        $site_key = $site_key == null ? XeSite::getCurrentSiteKey() : $site_key;

        if ($instanceId === null) {
            return $this->configManager->get(self::CONFIG_NAME, false, $site_key);
        } else {
            return $this->configManager->get(
                sprintf('%s.%s', self::CONFIG_NAME, $instanceId),
                false,
                $site_key
            );
        }
    }

    public function getOrDefault($instanceId, $site_key = null)
    {
        $site_key = $site_key == null ? XeSite::getCurrentSiteKey() : $site_key;
        $config = $this->get($instanceId, $site_key);

        if ($config === null) {
            $config = $this->getDefault();
        }

        return $config;
    }

    public function gets()
    {
        return $this->configManager->children($this->get());
    }

    public function make($instanceId, array $params)
    {
        $config = [
            'instanceId' => $instanceId,
            'group' => 'documents_'.$instanceId,
        ];
        $config = array_merge($config, $params);

        foreach ($this->getDefault() as $name => $value) {
            if (isset($params[$name]) === true) {
                $value = $params[$name];
            }
            $config[$name] = $value;
        }
        $configEntity = new ConfigEntity();

        foreach ($config as $name => $value) {
            $configEntity->set($name, $value);
        }

        return $configEntity;
    }

    public function add(ConfigEntity $config)
    {
        $saved = $this->configManager->add(
            sprintf('%s.%s', self::CONFIG_NAME, $config->get('instanceId')),
            $config->getPureAll(),
        );
        $config->name = $saved->name;
        $config->site_key = $saved->site_key;

        return $config;
    }

    public function put(ConfigEntity $config)
    {
        if ($this->get($config->get('instanceId')) === null) {
            throw new ConfigNotFoundException(['instanceId' => $config->get('instanceId')]);
        }

        $this->configManager->put(
            sprintf(
                '%s.%s',
                self::CONFIG_NAME,
                $config->get('instanceId'),
            ),
            $config->getPureAll(),
        );

        return $config;
    }

    public function remove(ConfigEntity $config)
    {
        $this->configManager->remove($config);
    }
}
