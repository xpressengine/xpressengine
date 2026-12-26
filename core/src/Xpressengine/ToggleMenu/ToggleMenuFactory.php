<?php

/**
 * Class ToggleMenuFactory
 *
 * @category    ToggleMenu
 * @package     Xpressengine\ToggleMenu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\ToggleMenu;

use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\Container\Container;
use Xpressengine\ToggleMenu\Constructs\AbstractToggleMenu;
use Xpressengine\ToggleMenu\Consts\ToggleMenuComponent;
use Xpressengine\ToggleMenu\Exceptions\WrongInstanceException;

/**
 * Class ToggleMenuFactory
 *
 * ToggleMenu 런타임 인스턴스 생성을 담당한다.
 *
 * @category    ToggleMenu
 * @package     Xpressengine\ToggleMenu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class ToggleMenuFactory
{
    public function __construct(
        private Container $container,
    ) {
    }

    /**
     * 등록된 ToggleMenu 클래스를 생성하고 현재 런타임 문맥을 주입한다.
     *
     * @throws WrongInstanceException
     * @throws BindingResolutionException
     */
    public function make(
        string $componentClass,
        ?string $instanceId = null,
        string|int|null $identifier = null,
    ): AbstractToggleMenu {
        $this->assertToggleMenuClass($componentClass);

        /** @var AbstractToggleMenu $toggleMenu */
        $toggleMenu = $this->container->make($componentClass);

        $targetType = ToggleMenuComponent::extractTargetType(
            $componentClass::getId(),
        );

        $toggleMenu->setArguments(
            $targetType,
            $instanceId,
            $identifier,
        );

        return $toggleMenu;
    }

    /**
     * 생성 대상 클래스가 ToggleMenu 계약을 구현하는지 확인한다.
     *
     * @throws WrongInstanceException
     *
     * @noinspection PhpRedundantOptionalArgumentInspection
     */
    private function assertToggleMenuClass(string $componentClass): void
    {
        if (is_subclass_of($componentClass, AbstractToggleMenu::class, allow_string: true)) {
            return;
        }

        throw new WrongInstanceException([
            'expected' => AbstractToggleMenu::class,
            'actual' => $componentClass,
        ]);
    }
}
