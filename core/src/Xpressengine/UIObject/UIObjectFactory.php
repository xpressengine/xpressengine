<?php

/**
 * Class UIObjectFactory
 *
 * @category    UIObject
 * @package     Xpressengine\UIObject
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\UIObject;

use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\Container\Container;
use Xpressengine\UIObject\Constructs\AbstractUIObject;
use Xpressengine\UIObject\Exceptions\InvalidUIObjectClassException;
use Xpressengine\UIObject\Exceptions\UIObjectNotFoundException;
use Xpressengine\UIObject\Stores\UIObjectAliasStore;
use Xpressengine\UIObject\Stores\UIObjectComponentStore;

/**
 * Class UIObjectFactory
 *
 * 등록된 UIObject 클래스를 검증한 뒤 런타임 인스턴스로 생성한다.
 *
 * @category    UIObject
 * @package     Xpressengine\UIObject
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class UIObjectFactory
{
    public function __construct(
        private UIObjectAliasStore $uiObjectAliasStore,
        private UIObjectComponentStore $uiObjectComponentStore,
        private ?Container $container = null,
    ) {
    }

    /**
     * 주어진 id 또는 alias로 UIObject 인스턴스를 생성한다.
     *
     * @param array<string|int, mixed> $arguments
     *
     * @throws UIObjectNotFoundException
     * @throws BindingResolutionException
     */
    public function make(string $id, array $arguments = []): AbstractUIObject
    {
        $resolvedId = $this->uiObjectAliasStore->resolveId($id);
        $componentClass = $this->uiObjectComponentStore->get($resolvedId);

        if ($componentClass === null) {
            throw new UIObjectNotFoundException();
        }

        return $this->makeFromComponentClass(
            $componentClass,
            $arguments,
        );
    }

    /**
     * 검증된 UIObject component class로 UIObject 인스턴스를 생성한다.
     *
     * @param array<string|int, mixed> $arguments
     *
     * @throws BindingResolutionException
     */
    public function makeFromComponentClass(string $componentClass, array $arguments = []): AbstractUIObject
    {
        $this->assertUIObjectClass(
            $componentClass,
        );

        $container = $this->container ?? app();

        return $container->make($componentClass, [
            'args' => $arguments,
        ]);
    }

    /**
     * 팩토리 경계를 통과하는 클래스가 UIObject 기반 구현인지 강제한다.
     *
     * @throws InvalidUIObjectClassException
     *
     * @noinspection PhpRedundantOptionalArgumentInspection
     */
    private function assertUIObjectClass(string $componentClass): void
    {
        // Registry에 등록된 class-string이 UIObject 계약을 만족하는 구현체인지 먼저 고정한다.
        if (is_subclass_of($componentClass, class: AbstractUIObject::class, allow_string: true)) {
            return;
        }

        throw new InvalidUIObjectClassException([
            'expected' => AbstractUIObject::class,
            'actual' => $componentClass,
        ]);
    }
}
