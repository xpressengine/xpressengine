<?php

/**
 * Class BoardModuleImporter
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

use Stringable;
use Xpressengine\Menu\Models\MenuItem;
use Xpressengine\Plugins\Board\UrlHandler;
use Xpressengine\Spotlight\Exceptions\SpotlightImporterException;
use Xpressengine\Spotlight\SpotlightEntity;
use Xpressengine\Translation\Translator;

/**
 * Class BoardModuleImporter
 *
 * 게시판 메뉴 항목에서 게시판 관리용 Spotlight 바로가기를 생성한다.
 *
 * @category    Spotlight
 * @package     Xpressengine\Spotlight\Importers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class BoardModuleImporter extends AbstractImporter
{
    /**
     * Importer 식별자.
     */
    public const string KEY = 'module/board@board';

    public function __construct(
        private readonly UrlHandler $boardUrlHandler,
        private readonly Translator $translator,
    ) {
    }

    /**
     * 게시판 메뉴 항목으로부터 게시판 관리용 바로가기를 구성한다.
     *
     * @return array<int, SpotlightEntity>
     *
     * @throws SpotlightImporterException board 모듈 메뉴 항목 입력이 아닐 때
     */
    protected function importItems(mixed $value): array
    {
        if (! $value instanceof MenuItem || $value->type !== self::KEY) {
            throw SpotlightImporterException::invalidInput(
                expected: 'board module menu item',
            );
        }

        return [
            $this->createBoardSettingsItem($value),
            $this->createPermissionSettingsItem($value),
            $this->createToggleMenuSettingsItem($value),
            $this->createSkinSettingsItem($value),
            $this->createEditorSettingsItem($value),
            $this->createColumnSettingsItem($value),
            $this->createDynamicFieldSettingsItem($value),
        ];
    }

    /**
     * 게시판 모듈을 나타내는 메뉴 항목만 처리 대상으로 허용한다.
     */
    protected function supportsValue(mixed $value): bool
    {
        return $value instanceof MenuItem && $value->type === self::KEY;
    }

    /**
     * 게시판 상세 설정 화면으로 이동하는 Spotlight 항목을 생성한다.
     */
    private function createBoardSettingsItem(MenuItem $menuItem): SpotlightEntity
    {
        $menuItemKey = $this->normalizeMenuItemKey($menuItem);
        $title = $this->translate($menuItem->title);

        return SpotlightEntity::make([
            'id' => sprintf('board_menu.%s.edit', $menuItemKey),
            'title' => sprintf('%s 게시판 상세 설정 수정', $title),
            'description' => sprintf('%s 게시판 상세 설정 수정하기', $title),
            'link' => $this->managerUrl('config', $menuItemKey),
        ]);
    }

    /**
     * 게시판 권한 설정 화면으로 이동하는 Spotlight 항목을 생성한다.
     */
    private function createPermissionSettingsItem(MenuItem $menuItem): SpotlightEntity
    {
        $menuItemKey = $this->normalizeMenuItemKey($menuItem);
        $title = $this->translate($menuItem->title);

        return SpotlightEntity::make([
            'id' => sprintf('board_menu.%s.permission', $menuItemKey),
            'title' => sprintf('%s 게시판 권한 수정', $title),
            'description' => sprintf('%s 게시판 권한 수정하기', $title),
            'link' => $this->managerUrl('permission', $menuItemKey),
        ]);
    }

    /**
     * 게시판 토글 메뉴 설정 화면으로 이동하는 Spotlight 항목을 생성한다.
     */
    private function createToggleMenuSettingsItem(MenuItem $menuItem): SpotlightEntity
    {
        $menuItemKey = $this->normalizeMenuItemKey($menuItem);
        $title = $this->translate($menuItem->title);

        return SpotlightEntity::make([
            'id' => sprintf('board_menu.%s.toggleMenu', $menuItemKey),
            'title' => sprintf('%s 게시판 토글 메뉴 수정', $title),
            'description' => sprintf('%s 게시판 토글 메뉴 수정하기', $title),
            'link' => $this->managerUrl('toggleMenu', $menuItemKey),
        ]);
    }

    /**
     * 게시판 스킨 설정 화면으로 이동하는 Spotlight 항목을 생성한다.
     */
    private function createSkinSettingsItem(MenuItem $menuItem): SpotlightEntity
    {
        $menuItemKey = $this->normalizeMenuItemKey($menuItem);
        $title = $this->translate($menuItem->title);

        return SpotlightEntity::make([
            'id' => sprintf('board_menu.%s.skin', $menuItemKey),
            'title' => sprintf('%s 게시판 스킨 수정', $title),
            'description' => sprintf('%s 게시판 스킨 수정하기', $title),
            'link' => $this->managerUrl('skin', $menuItemKey),
        ]);
    }

    /**
     * 게시판 에디터 설정 화면으로 이동하는 Spotlight 항목을 생성한다.
     */
    private function createEditorSettingsItem(MenuItem $menuItem): SpotlightEntity
    {
        $menuItemKey = $this->normalizeMenuItemKey($menuItem);
        $title = $this->translate($menuItem->title);

        return SpotlightEntity::make([
            'id' => sprintf('board_menu.%s.editor', $menuItemKey),
            'title' => sprintf('%s 게시판 에디터 수정', $title),
            'description' => sprintf('%s 게시판 에디터 수정하기', $title),
            'link' => $this->managerUrl('editor', $menuItemKey),
        ]);
    }

    /**
     * 게시판 출력 순서 설정 화면으로 이동하는 Spotlight 항목을 생성한다.
     */
    private function createColumnSettingsItem(MenuItem $menuItem): SpotlightEntity
    {
        $menuItemKey = $this->normalizeMenuItemKey($menuItem);
        $title = $this->translate($menuItem->title);

        return SpotlightEntity::make([
            'id' => sprintf('board_menu.%s.columns', $menuItemKey),
            'title' => sprintf('%s 게시판 출력 순서 수정', $title),
            'description' => sprintf('%s 게시판 출력 순서 수정하기', $title),
            'link' => $this->managerUrl('columns', $menuItemKey),
        ]);
    }

    /**
     * 게시판 확장 필드 설정 화면으로 이동하는 Spotlight 항목을 생성한다.
     */
    private function createDynamicFieldSettingsItem(MenuItem $menuItem): SpotlightEntity
    {
        $menuItemKey = $this->normalizeMenuItemKey($menuItem);
        $title = $this->translate($menuItem->title);

        return SpotlightEntity::make([
            'id' => sprintf('board_menu.%s.dynamicField', $menuItemKey),
            'title' => sprintf('%s 게시판 확장 필드 수정', $title),
            'description' => sprintf('%s 게시판 확장 필드 수정하기', $title),
            'link' => $this->managerUrl('dynamicField', $menuItemKey),
        ]);
    }

    /**
     * 보드 플러그인이 제공하는 관리자 설정 URL 생성 규약을 그대로 따른다.
     */
    private function managerUrl(string $name, string $boardId): string
    {
        return $this->boardUrlHandler->managerUrl($name, [
            'boardId' => $boardId,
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
     * 게시판 메뉴 아이템 기본키를 Spotlight 식별자/라우팅 파라미터용 문자열로 정규화한다.
     *
     * @throws SpotlightImporterException 게시판 메뉴 아이템 기본키를 문자열로 정규화할 수 없을 때
     */
    private function normalizeMenuItemKey(MenuItem $menuItem): string
    {
        $menuItemKey = $menuItem->getKey();

        if (! is_scalar($menuItemKey) && ! $menuItemKey instanceof Stringable) {
            throw SpotlightImporterException::invalidInput('board module menu item');
        }

        return (string) $menuItemKey;
    }
}
