<?php

/**
 * Class UIObjectHandler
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
use Illuminate\Contracts\Events\Dispatcher;
use Xpressengine\UIObject\Constructs\AbstractUIObject;
use Xpressengine\UIObject\Events\UIObjectAliasRegistered;
use Xpressengine\UIObject\Exceptions\UIObjectNotFoundException;
use Xpressengine\UIObject\Stores\UIObjectAliasStore;
use Xpressengine\UIObject\Stores\UIObjectComponentStore;

/**
 * Class UIObjectHandler
 *
 * UIObject 조회와 생성 공개 진입점을 조합한다.
 *
 * @category    UIObject
 * @package     Xpressengine\UIObject
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
readonly class UIObjectHandler
{
    public function __construct(
        private UIObjectAliasStore $uiObjectAliasStore,
        private UIObjectComponentStore $uiObjectComponentStore,
        private UIObjectFactory $uiObjectFactory,
        private ?Dispatcher $dispatcher = null,
    ) {
    }

    /**
     * alias 메서드 호출을 UIObject 생성으로 위임한다.
     *
     * @param array<int, mixed> $params
     *
     * @throws BindingResolutionException
     */
    public function __call(string $alias, array $params): AbstractUIObject
    {
        $arguments = $params[0] ?? [];

        return $this->create($alias, $arguments);
    }

    /**
     * alias를 등록한다.
     */
    public function setAlias(string $alias, string $id): void
    {
        $this->uiObjectAliasStore->setAlias($alias, $id);

        $this->dispatcher?->dispatch(
            new UIObjectAliasRegistered($alias, $id),
        );
    }

    /**
     * 주어진 id로 등록된 UIObject class를 반환한다.
     */
    public function get(string $id): ?string
    {
        return $this->uiObjectComponentStore->get($id);
    }

    /**
     * 등록된 모든 UIObject 목록을 반환한다.
     *
     * @return array<string, string>
     */
    public function getAll(): array
    {
        return $this->uiObjectComponentStore->all();
    }

    /**
     * 주어진 id 또는 alias로 UIObject 인스턴스를 생성한다.
     *
     * @throws UIObjectNotFoundException
     * @throws BindingResolutionException
     */
    public function create(string $id, array $args = []): AbstractUIObject
    {
        return $this->uiObjectFactory->make($id, $args);
    }
}
