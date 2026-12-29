<?php

/**
 * Class MenuType
 *
 * @category    UIObjects
 * @package     App\UIObjects\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\UIObjects\Menu;

use Illuminate\Support\Arr;
use InvalidArgumentException;
use Throwable;
use Xpressengine\Menu\AbstractModule;
use Xpressengine\UIObject\AbstractUIObject;

/**
 * Class MenuType
 *
 * 메뉴 타입 객체의 뷰 액션을 실행해 결과를 렌더링한다.
 *
 * - menuType/action/param 인자를 이용해 모듈 타입별 render payload를 생성한다.
 * - 생성된 content를 템플릿 경로를 거쳐 반환한다.
 *
 * @category    UIObjects
 * @package     App\UIObjects\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MenuType extends AbstractUIObject
{
    /**
     * UIObject 식별자.
     */
    protected static string $id = 'uiobject/xpressengine@menuType';

    /**
     * 메뉴 타입 객체.
     */
    private AbstractModule $menuType;

    /**
     * 실행할 action 명.
     */
    private string $action = '';

    /**
     * action의 인자.
     */
    private mixed $actionArgument = null;

    /**
     * 원본 args를 저장하고 렌더링에 필요한 상태를 미리 준비한다.
     *
     * @param array<string, mixed> $args
     */
    public function __construct(array $args = [])
    {
        parent::__construct($args);

        $this->initializeProperties($args);
    }

    /**
     * 메뉴 타입 렌더링 결과를 반환한다.
     */
    public function render(): string
    {
        $content = $this->resolveContent();
        $this->template = (string) $content;

        return parent::render();
    }

    /**
     * 렌더링에 필요한 인자를 정규화한다.
     *
     * @param array<string, mixed> $args
     */
    private function initializeProperties(array $args): void
    {
        $menuType = Arr::get($args, key: 'menuType');
        $action = Arr::get($args, key: 'action');
        $actionArgument = Arr::get($args, key: 'param');

        // menuType은 런타임에 동적으로 주입될 수 있으므로 반드시 메뉴 모듈 기본 타입인지 확인한다.
        // 잘못된 타입은 이후 action 호출/메서드 존재 확인 단계에서 예측 불가한 오류를 만들 수 있다.
        if (! $menuType instanceof AbstractModule) {
            throw new InvalidArgumentException(
                message: 'menuType must be an instance of '.AbstractModule::class,
            );
        }

        $this->menuType = $menuType;
        $this->action = is_string($action) ? $action : '';
        $this->actionArgument = $actionArgument;
    }

    /**
     * 메뉴 타입 액션을 실행해 content를 만든다.
     */
    private function resolveContent(): mixed
    {
        if ($this->action === '') {
            return '';
        }

        if (! method_exists($this->menuType, $this->action)) {
            throw new InvalidArgumentException(
                message: 'menuType action must exist: '.$this->action,
            );
        }

        try {
            return $this->menuType->{$this->action}($this->actionArgument);
        } catch (Throwable $e) {
            throw new InvalidArgumentException(
                message: 'menuType action execution failed: '.$this->action,
                previous: $e,
            );
        }
    }
}
