<?php

/**
 * Class MediaLibraryConfigStores
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\MediaLibrary\Stores;

use Xpressengine\Config\ConfigEntity;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Config\Exceptions\NotExistsException;

/**
 * Class MediaLibraryConfigStores
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class MediaLibraryConfigStores
{
    private const string CONFIG_NAME = 'media_library';

    public function __construct(
        private ConfigManager $configManager,
    ) {
    }

    public function get(): ConfigEntity
    {
        return $this->configManager->getOrNew(
            self::CONFIG_NAME,
        );
    }

    public function store(array $attributes): void
    {
        $config = $this->get();

        if (isset($attributes['file']) && is_array($attributes['file'])) {
            $config->set(
                'file',
                array_replace_recursive(
                    $config->get('file') ?? [],
                    $this->normalizeFileConfig($attributes['file']),
                ),
            );
        }

        if (isset($attributes['container']) && is_array($attributes['container'])) {
            $config->set(
                'container',
                array_merge(
                    $config->get('container'),
                    $attributes['container'],
                ),
            );
        }

        try {
            $this->configManager->modify($config);
        } catch (NotExistsException) {
            $this->configManager->add(
                self::CONFIG_NAME,
                $config->getPureAll(),
            );
        }
    }

    private function normalizeFileConfig(array $attributes): array
    {
        $normalizedConfig = [];

        foreach ($attributes as $key => $value) {
            $keys = explode('_', $key);

            if ($keys[0] === 'dimensions' && count($keys) === 3) {
                if (filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false) {
                    $normalizedConfig['dimensions'][strtoupper($keys[1])][$keys[2]] = (int) $value;
                }

                continue;
            }

            $normalizedConfig[$key] = $value;
        }

        return $normalizedConfig;
    }
}
