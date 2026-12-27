<?php

/**
 * Class SkinFactory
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
use Illuminate\Contracts\Container\Container;
use Xpressengine\Skin\Constructs\AbstractSkin;
use Xpressengine\Skin\Exceptions\InvalidSkinClassException;

/**
 * Class SkinFactory
 *
 * Skin component class-string을 검증하고 실제 Skin 구현체를 생성한다.
 *
 * @category    Skin
 * @package     Xpressengine\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class SkinFactory
{
    public function __construct(
        private Container $container,
    ) {
    }

    /**
     * Skin 계약을 만족하는 class-string으로 runtime Skin 구현체를 생성한다.
     *
     * @param array<string, mixed>|null $config
     *
     * @throws BindingResolutionException
     * @throws InvalidSkinClassException Skin 계약을 따르지 않는 class가 등록된 경우
     */
    public function make(string $skinClass, ?array $config = null): AbstractSkin
    {
        $this->assertSkinClass(
            $skinClass,
        );

        $skin = $this->container->make($skinClass, [
            'config' => $config,
        ]);

        if ($skin instanceof AbstractSkin) {
            return $skin;
        }

        throw new InvalidSkinClassException([
            'expected' => AbstractSkin::class,
            'actual' => get_debug_type($skin),
        ]);
    }

    /**
     * Registry에 등록된 class가 Skin 계약을 만족하는지 먼저 검증한다.
     *
     * @noinspection PhpRedundantOptionalArgumentInspection
     */
    private function assertSkinClass(string $skinClass): void
    {
        // 정상 등록된 Skin class는 이후 container 생성 경계로 그대로 넘긴다.
        if (is_subclass_of($skinClass, AbstractSkin::class, allow_string: true)) {
            return;
        }

        throw new InvalidSkinClassException([
            'expected' => AbstractSkin::class,
            'actual' => $skinClass,
        ]);
    }
}
