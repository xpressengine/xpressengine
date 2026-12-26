<?php

/**
 * Class ThemeConfigStore
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Theme\Stores;

use Illuminate\Contracts\Config\Repository;

/**
 * Class ThemeConfigStore
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class ThemeConfigStore
{
    private const string CONFIG_KEY = 'theme';

    public function __construct(
        private Repository $configRepository,
    ) {
    }

    public function all(): array
    {
        $value = $this->configRepository->get(self::CONFIG_KEY) ?? $this->configRepository->get(
            'xe.theme',
            [],
        );

        return is_array($value) ? $value : [];
    }

    public function storageDisk(): ?string
    {
        $storageDisk = array_get($this->all(), key: 'storage.disk');

        if (is_string($storageDisk)) {
            return $storageDisk;
        }

        return null;
    }

    public function storagePath(): string
    {
        return (string) array_get($this->all(), key: 'storage.path', default: '');
    }
}
