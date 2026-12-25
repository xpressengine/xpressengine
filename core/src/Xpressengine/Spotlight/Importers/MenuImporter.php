<?php

/**
 * Class MenuImporter
 *
 * @category    Spotlight
 * @package     Xpressengine\Spotlight\Importers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Spotlight\Importers;

use Illuminate\Routing\UrlGenerator;
use Stringable;
use Xpressengine\Menu\Models\Menu;
use Xpressengine\Spotlight\Exceptions\SpotlightImporterException;
use Xpressengine\Spotlight\SpotlightEntity;

/**
 * Class MenuImporter
 *
 * 최상위 메뉴 관리용 Spotlight 바로가기를 생성한다.
 *
 * @category    Spotlight
 * @package     Xpressengine\Spotlight\Importers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MenuImporter extends AbstractImporter
{
    /**
     * Importer 식별자.
     */
    public const string KEY = 'menu';

    public function __construct(
        private readonly UrlGenerator $urlGenerator,
    ) {
    }

    /**
     * 최상위 메뉴 인스턴스로부터 관리 바로가기를 구성한다.
     *
     * @return array<int, SpotlightEntity>
     *
     * @throws SpotlightImporterException Menu 입력이 아닐 때
     */
    protected function importItems(mixed $value): array
    {
        if (! $value instanceof Menu) {
            throw SpotlightImporterException::invalidInput(
                expected: Menu::class,
            );
        }

        return [
            $this->createMenuEditItem($value),
            $this->createMenuPermissionItem($value),
            $this->createMenuItemCreationItem($value),
        ];
    }

    /**
     * 최상위 메뉴 모델을 importer 입력으로 허용한다.
     */
    protected function supportsValue(mixed $value): bool
    {
        return $value instanceof Menu;
    }

    /**
     * 메뉴 편집 화면으로 이동하는 Spotlight 항목을 생성한다.
     */
    private function createMenuEditItem(Menu $menu): SpotlightEntity
    {
        $menuKey = $this->normalizeMenuKey($menu);
        $menuTitle = (string) $menu->title;

        return SpotlightEntity::make([
            'id' => sprintf('site_menu.%s.edit', $menuKey),
            'title' => sprintf('%s 메뉴 편집', $menuTitle),
            'description' => sprintf('%s 메뉴 편집하기', $menuTitle),
            'link' => $this->urlGenerator->route('settings.menu.edit.menu', [
                'menuId' => $menuKey,
            ]),
        ]);
    }

    /**
     * 메뉴 권한 설정 화면으로 이동하는 Spotlight 항목을 생성한다.
     */
    private function createMenuPermissionItem(Menu $menu): SpotlightEntity
    {
        $menuKey = $this->normalizeMenuKey($menu);
        $menuTitle = (string) $menu->title;

        return SpotlightEntity::make([
            'id' => sprintf('site_menu.%s.permission', $menuKey),
            'title' => sprintf('%s 메뉴 권한 수정', $menuTitle),
            'description' => sprintf('%s 메뉴 권한 수정하기', $menuTitle),
            'link' => $this->urlGenerator->route('settings.menu.edit.permission.menu', [
                'menuId' => $menuKey,
            ]),
        ]);
    }

    /**
     * 새 메뉴 아이템 추가 화면으로 이동하는 Spotlight 항목을 생성한다.
     */
    private function createMenuItemCreationItem(Menu $menu): SpotlightEntity
    {
        $menuKey = $this->normalizeMenuKey($menu);
        $menuTitle = (string) $menu->title;

        return SpotlightEntity::make([
            'id' => sprintf('site_menu.%s.add_menu_item', $menuKey),
            'title' => sprintf('%s 메뉴 - 메뉴 아이템 추가', $menuTitle),
            'description' => sprintf('%s 메뉴에 새로운 메뉴 아이템 추가', $menuTitle),
            'link' => $this->urlGenerator->route('settings.menu.select.types', [
                'menuId' => $menuKey,
            ]),
        ]);
    }

    /**
     * 메뉴 모델의 기본키를 Spotlight 식별자 조합에 사용할 문자열로 정규화한다.
     *
     * @throws SpotlightImporterException 메뉴 기본키를 문자열로 정규화할 수 없을 때
     */
    private function normalizeMenuKey(Menu $menu): string
    {
        $menuKey = $menu->getKey();

        if (! is_scalar($menuKey) && ! $menuKey instanceof Stringable) {
            throw SpotlightImporterException::invalidInput(Menu::class);
        }

        return (string) $menuKey;
    }
}
