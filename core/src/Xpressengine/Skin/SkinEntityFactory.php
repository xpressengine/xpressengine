<?php

/**
 * Class SkinEntityFactory
 *
 * @category    Skin
 * @package     Xpressengine\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Skin;

use Illuminate\Contracts\Container\BindingResolutionException;
use Xpressengine\Skin\Exceptions\InvalidSkinClassException;

/**
 * Class SkinEntityFactory
 *
 * Skin component 생성과 SkinEntity 조합을 담당한다.
 *
 * @category    Skin
 * @package     Xpressengine\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class SkinEntityFactory
{
    public function __construct(
        private SkinFactory $skinFactory,
    ) {
    }

    /**
     * 검증된 Skin class를 runtime component로 생성한 뒤 SkinEntity로 변환한다.
     *
     * @param array<string, mixed>|null $config
     *
     * @throws BindingResolutionException
     * @throws InvalidSkinClassException AbstractSkin 구현체가 아닌 class가 전달된 경우
     */
    public function make(string $skinClass, ?array $config = null): SkinEntity
    {
        $skinComponent = $this->skinFactory->make(
            $skinClass,
            $config,
        );

        return new SkinEntity($skinComponent);
    }

    /**
     * 다수의 Skin class 매핑을 SkinEntity 매핑으로 일괄 변환한다.
     *
     * @param array<string, string> $skinClassesById
     * @param array<string, array<string, mixed>|null> $skinConfigsById
     *
     * @return array<string, SkinEntity>
     *
     * @throws BindingResolutionException
     * @throws InvalidSkinClassException AbstractSkin 구현체가 아닌 class가 포함된 경우
     */
    public function makeMany(array $skinClassesById, array $skinConfigsById = []): array
    {
        $entities = [];

        foreach ($skinClassesById as $skinId => $skinClass) {
            $skinConfig = $skinConfigsById[$skinId] ?? null;

            $entities[$skinId] = $this->make(
                $skinClass,
                is_array($skinConfig) ? $skinConfig : null,
            );
        }

        return $entities;
    }
}
