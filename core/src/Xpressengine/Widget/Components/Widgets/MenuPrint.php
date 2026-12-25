<?php

/**
 * Class MenuPrint
 *
 * @category    Widgets
 * @package     Xpressengine\Widget\Components\Widgets
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Widget\Components\Widgets;

use Exception;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Xpressengine\Menu\MenuHandler;
use Xpressengine\Widget\Constructs\AbstractWidget;

/**
 * Class MenuPrint
 *
 * 선택된 메뉴 트리를 기본 메뉴 스킨으로 출력하는 XE 기본 위젯이다.
 *
 * @category    Widgets
 * @package     Xpressengine\Widget\Components\Widgets
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MenuPrint extends AbstractWidget
{
    /**
     * 저장된 위젯 마크업과 플러그인 레지스트리가 이 공개 component id로 위젯을 식별한다.
     */
    private const string COMPONENT_ID = 'widget/xpressengine@menuPrint';

    /**
     * 위젯 선택 UI에 표시할 제목이다.
     */
    private const string TITLE = 'Menu print';

    /**
     * 선택된 메뉴 id를 담는 설정 페이로드 key다.
     */
    private const string MENU_ID_KEY = 'menu_id';

    /**
     * 최대 메뉴 depth를 담는 설정 페이로드 key다.
     */
    private const string LIMIT_DEPTH_KEY = 'limit_depth';

    /**
     * 레거시 설정 폼에서 사용하는 기본 메뉴 depth다.
     */
    private const int DEFAULT_LIMIT_DEPTH = 2;

    /**
     * 메뉴 트리 재귀 렌더링이 과도해지지 않도록 제한하는 최대 depth다.
     */
    private const int MAX_LIMIT_DEPTH = 10;

    /**
     * ComponentTrait가 레지스트리 호환을 위해 읽는 static component id 값이다.
     *
     * @var string
     */
    protected static string $id = self::COMPONENT_ID;

    /**
     * 메뉴 목록 조회와 메뉴 설정 접근을 담당하는 코어 핸들러다.
     *
     * @param array<string, mixed>|null $config
     */
    public function __construct(
        private readonly MenuHandler $menuHandler,
        ?array $config = null,
    ) {
        parent::__construct($config);
    }

    /**
     * 위젯 제목을 반환한다.
     */
    public static function getTitle(): string
    {
        return self::TITLE;
    }

    /**
     * 선택된 메뉴 트리를 조회해 기본 스킨으로 렌더링한다.
     *
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function render(): string
    {
        $renderConfig = $this->resolveRenderConfig();

        $menuId = $renderConfig[self::MENU_ID_KEY];

        $menuTree = $menuId !== '' ? menu_list($menuId) : null;

        return $this->renderSkin([
            'menuTree' => $menuTree,
            'config' => $renderConfig,
        ]);
    }

    /**
     * 메뉴 선택과 depth 입력 설정 화면을 렌더링한다.
     *
     * @param array<string, mixed> $args 설정 폼에 채울 기존 값
     *
     * @throws Exception
     */
    public function renderSetting(array $args = []): string
    {
        $menuList = [];
        $menus = $this->menuHandler->menus()->query()->get();

        $baseMenuId = '';

        foreach ($menus as $menu) {
            $menuId = (string) $menu->getKey();
            $menuTitle = (string) $menu->getAttribute('title');

            $menuList[] = [
                'value' => $menuId,
                'text' => $menuTitle,
            ];

            if ($menuTitle == 'Main Menu') {
                $baseMenuId = $menuId;
            }
        }

        // 기본 메뉴와 depth가 없으면 레거시 저장 payload와 같은 기본값을 채운다.
        if (! isset($args[self::MENU_ID_KEY]) && $baseMenuId != '') {
            $args[self::MENU_ID_KEY] = $baseMenuId;
        }

        if (! isset($args[self::LIMIT_DEPTH_KEY])) {
            $args[self::LIMIT_DEPTH_KEY] = self::DEFAULT_LIMIT_DEPTH;
        }

        $form = uio('form', [
            'fields' => [
                self::MENU_ID_KEY => [
                    '_type' => 'select',
                    'label' => 'Menu',
                    'description' => 'Select a menu to print.',
                    'options' => $menuList,
                ],
                self::LIMIT_DEPTH_KEY => [
                    '_type' => 'text',
                    'label' => 'Menu depth',
                    'description' => 'If you input 0 then will print all menu without limits.',
                ],
            ],
            'value' => $args,
            'type' => 'fieldset',
        ]);

        return $form->toHtml();
    }

    /**
     * 렌더링에 사용할 메뉴 설정을 안전한 문자열 id와 제한된 depth 값으로 정규화한다.
     *
     * @return array{
     *     menu_id: string,
     *     limit_depth: int
     * }
     */
    private function resolveRenderConfig(): array
    {
        $menuId = trim(
            (string) array_get($this->config, key: self::MENU_ID_KEY, default: ''),
        );

        $limitDepth = (int) array_get(
            $this->config,
            key: self::LIMIT_DEPTH_KEY,
            default: self::DEFAULT_LIMIT_DEPTH,
        );

        if ($limitDepth < 1) {
            $limitDepth = self::DEFAULT_LIMIT_DEPTH;
        }

        return [
            self::MENU_ID_KEY => $menuId,
            self::LIMIT_DEPTH_KEY => min($limitDepth, self::MAX_LIMIT_DEPTH),
        ];
    }
}
