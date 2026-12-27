<?php

/**
 * Class MenuItemImporter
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
use Xpressengine\Menu\Models\MenuItem;
use Xpressengine\Spotlight\Exceptions\SpotlightImporterException;
use Xpressengine\Spotlight\SpotlightEntity;
use Xpressengine\Translation\Translator;

/**
 * Class MenuItemImporter
 *
 * 메뉴 아이템 관리용 Spotlight 바로가기를 생성한다.
 *
 * @category    Spotlight
 * @package     Xpressengine\Spotlight\Importers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MenuItemImporter extends AbstractImporter
{
    /**
     * Importer 식별자.
     */
    public const string KEY = 'menuItem';

    public function __construct(
        private readonly Translator $translator,
        private readonly UrlGenerator $urlGenerator,
    ) {
    }

    /**
     * 메뉴 아이템 인스턴스로부터 관리 바로가기를 구성한다.
     *
     * @return array<int, SpotlightEntity>
     *
     * @throws SpotlightImporterException MenuItem 입력이 아닐 때
     */
    protected function importItems(mixed $value): array
    {
        if (! $value instanceof MenuItem) {
            throw SpotlightImporterException::invalidInput(
                expected: MenuItem::class,
            );
        }

        return [
            $this->createMenuItemEditItem($value),
            $this->createMenuItemPermissionItem($value),
        ];
    }

    /**
     * 메뉴 아이템 모델을 importer 입력으로 허용한다.
     */
    protected function supportsValue(mixed $value): bool
    {
        return $value instanceof MenuItem;
    }

    /**
     * 메뉴 아이템 편집 화면으로 이동하는 Spotlight 항목을 생성한다.
     */
    private function createMenuItemEditItem(MenuItem $menuItem): SpotlightEntity
    {
        $menuItemKey = $this->normalizeMenuItemKey($menuItem);
        $title = $this->translate($menuItem->title);

        return SpotlightEntity::make([
            'id' => sprintf('site_menu_item.%s.edit', $menuItemKey),
            'title' => sprintf('%s 메뉴 아이템 편집', $title),
            'description' => sprintf('%s 메뉴 아이템 편집하기', $title),
            'link' => $this->urlGenerator->route('settings.menu.edit.item', [
                'menuId' => $menuItem->menu_id,
                'itemId' => $menuItemKey,
            ]),
        ]);
    }

    /**
     * 메뉴 아이템 권한 설정 화면으로 이동하는 Spotlight 항목을 생성한다.
     */
    private function createMenuItemPermissionItem(MenuItem $menuItem): SpotlightEntity
    {
        $menuItemKey = $this->normalizeMenuItemKey($menuItem);
        $title = $this->translate($menuItem->title);

        return SpotlightEntity::make([
            'id' => sprintf('site_menu_item.%s.permission', $menuItemKey),
            'title' => sprintf('%s 메뉴 아이템 권한 수정', $title),
            'description' => sprintf('%s 메뉴 아이템 권한 수정하기', $title),
            'link' => $this->urlGenerator->route('settings.menu.edit.permission.item', [
                'menuId' => $menuItem->menu_id,
                'itemId' => $menuItemKey,
            ]),
        ]);
    }

    /**
     * 번역된 메뉴 제목을 해석하고 실패하면 원본 키를 그대로 사용한다.
     */
    private function translate(?string $translationKey): string
    {
        if ($translationKey === null || $translationKey === '') {
            return '';
        }

        $translated = $this->translator->get($translationKey);

        return is_string($translated) ? $translated : $translationKey;
    }

    /**
     * 메뉴 아이템 모델의 기본키를 Spotlight 식별자 조합에 사용할 문자열로 정규화한다.
     *
     * @throws SpotlightImporterException 메뉴 아이템 기본키를 문자열로 정규화할 수 없을 때
     */
    private function normalizeMenuItemKey(MenuItem $menuItem): string
    {
        $menuItemKey = $menuItem->getKey();

        if (! is_scalar($menuItemKey) && ! $menuItemKey instanceof Stringable) {
            throw SpotlightImporterException::invalidInput(MenuItem::class);
        }

        return (string) $menuItemKey;
    }
}
