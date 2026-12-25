<?php

/**
 * Class SkinConfigStore
 *
 * @category    Skin
 * @package     Xpressengine\Skin\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Skin\Stores;

use Illuminate\Contracts\Config\Repository as ConfigRepository;

/**
 * Class SkinConfigStore
 *
 * `skin` 설정 블록을 읽는 저장소다.
 *
 * @category    Skin
 * @package     Xpressengine\Skin\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class SkinConfigStore
{
    /**
     * config/xe.php에서 읽어야 하는 Skin 관련 최상위 설정 키.
     */
    private const string CONFIG_KEY = 'skin';

    public function __construct(
        private ConfigRepository $configRepository,
    ) {
    }

    /**
     * `skin` 설정 블록 전체를 반환한다.
     *
     * @return array<string, mixed>
     */
    public function all(): array
    {
        $skinConfig = $this->configRepository->get(
            key: self::CONFIG_KEY,
            default: [],
        );

        return is_array($skinConfig) ? $skinConfig : [];
    }

    /**
     * target별 기본 Skin id 매핑을 반환한다.
     *
     * @return array<string, string>
     */
    public function defaultSkins(): array
    {
        return $this->stringMap(key: 'defaultSkins');
    }

    /**
     * target별 기본 settings Skin id 매핑을 반환한다.
     *
     * @return array<string, string>
     */
    public function defaultSettingsSkins(): array
    {
        return $this->stringMap(key: 'defaultSettingsSkins');
    }

    /**
     * Skin 설정 파일 저장에 사용하는 disk를 반환한다.
     */
    public function storageDisk(): ?string
    {
        $storageDisk = array_get($this->all(), key: 'storage.disk');

        if (is_string($storageDisk)) {
            return $storageDisk;
        }

        return null;
    }

    /**
     * Skin 설정 파일 저장에 사용하는 base path를 반환한다.
     */
    public function storagePath(): string
    {
        return (string) array_get(
            $this->all(),
            key: 'storage.path',
            default: '',
        );
    }

    /**
     * `skin` 설정 블록의 지정 key를 문자열 맵으로 반환한다.
     *
     * @return array<string, string>
     */
    private function stringMap(string $key): array
    {
        $values = array_get($this->all(), $key, []);

        if (! is_array($values)) {
            return [];
        }

        return array_filter(
            $values,
            static fn (mixed $value): bool => is_string($value),
        );
    }
}
