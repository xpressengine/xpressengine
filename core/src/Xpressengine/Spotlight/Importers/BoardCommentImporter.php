<?php

/**
 * Class BoardCommentImporter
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
use Xpressengine\Config\ConfigManager;
use Xpressengine\Menu\Models\MenuItem;
use Xpressengine\Plugins\Board\Components\Modules\BoardModule;
use Xpressengine\Spotlight\Exceptions\SpotlightImporterException;
use Xpressengine\Spotlight\SpotlightEntity;
use Xpressengine\Translation\Translator;

/**
 * Class BoardCommentImporter
 *
 * 댓글이 활성화된 게시판 인스턴스용 댓글 관리 Spotlight 바로가기를 생성한다.
 *
 * @category    Spotlight
 * @package     Xpressengine\Spotlight\Importers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class BoardCommentImporter extends AbstractImporter
{
    /**
     * Importer 식별자.
     */
    public const string KEY = 'board@comment';

    public function __construct(
        private readonly ConfigManager $configManager,
        private readonly Translator $translator,
        private readonly UrlGenerator $urlGenerator,
    ) {
    }

    /**
     * 댓글이 활성화된 게시판 메뉴 항목으로부터 댓글 관리 바로가기를 구성한다.
     *
     * @return array<int, SpotlightEntity>
     *
     * @throws SpotlightImporterException 댓글 비활성 게시판이거나 MenuItem 입력이 아닐 때
     */
    protected function importItems(mixed $value): array
    {
        if (! $value instanceof MenuItem) {
            throw SpotlightImporterException::invalidInput(expected: MenuItem::class);
        }

        $menuItemKey = $this->normalizeMenuItemKey($value);

        // 게시판 인스턴스 설정에서 댓글 기능 활성화 여부를 확인한다.
        $hasComment = (bool) $this->configManager->getVal(
            sprintf('%s.%s.comment', BoardModule::getId(), $menuItemKey),
            false,
        );

        if (! $hasComment) {
            throw SpotlightImporterException::invalidInput(
                'comment-enabled board menu item',
            );
        }

        return [
            $this->createCommentSettingsItem($value),
            $this->createPermissionSettingsItem($value),
            $this->createSkinSettingsItem($value),
            $this->createEditorSettingsItem($value),
            $this->createToggleMenuSettingsItem($value),
        ];
    }

    /**
     * 설정상 댓글이 활성화된 게시판 메뉴 항목만 처리 대상으로 허용한다.
     */
    protected function supportsValue(mixed $value): bool
    {
        if ($value instanceof MenuItem) {
            return (bool) $this->configManager->getVal(
                sprintf('%s.%s.comment', BoardModule::getId(), $this->normalizeMenuItemKey($value)),
                false,
            );
        }

        return false;
    }

    /**
     * 댓글 상세 설정 화면으로 이동하는 Spotlight 엔티티를 생성한다.
     */
    private function createCommentSettingsItem(MenuItem $menuItem): SpotlightEntity
    {
        $menuItemKey = $this->normalizeMenuItemKey($menuItem);
        $title = $this->translate($menuItem->title);

        return SpotlightEntity::make([
            'id' => sprintf('board_comment.%s.edit', $menuItemKey),
            'title' => sprintf('%s 게시판 댓글 상세 설정 수정', $title),
            'description' => sprintf('%s 게시판 댓글 상세 설정 수정하기', $title),
            'link' => $this->urlGenerator->route('comment::setting.config', [
                'targetInstanceId' => $menuItemKey,
            ]),
        ]);
    }

    /**
     * 댓글 권한 설정 화면으로 이동하는 Spotlight 엔티티를 생성한다.
     */
    private function createPermissionSettingsItem(MenuItem $menuItem): SpotlightEntity
    {
        $menuItemKey = $this->normalizeMenuItemKey($menuItem);
        $title = $this->translate($menuItem->title);

        return SpotlightEntity::make([
            'id' => sprintf('board_comment.%s.permission', $menuItemKey),
            'title' => sprintf('%s 게시판 댓글 권한 수정', $title),
            'description' => sprintf('%s 게시판 댓글 권한 수정하기', $title),
            'link' => $this->urlGenerator->route('comment::setting.perm', [
                'targetInstanceId' => $menuItemKey,
            ]),
        ]);
    }

    /**
     * 댓글 스킨 설정 화면으로 이동하는 Spotlight 엔티티를 생성한다.
     */
    private function createSkinSettingsItem(MenuItem $menuItem): SpotlightEntity
    {
        $menuItemKey = $this->normalizeMenuItemKey($menuItem);
        $title = $this->translate($menuItem->title);

        return SpotlightEntity::make([
            'id' => sprintf('board_comment.%s.skin', $menuItemKey),
            'title' => sprintf('%s 게시판 댓글 스킨 수정', $title),
            'description' => sprintf('%s 게시판 댓글 스킨 수정하기', $title),
            'link' => $this->urlGenerator->route('comment::setting.skin', [
                'targetInstanceId' => $menuItemKey,
            ]),
        ]);
    }

    /**
     * 댓글 에디터 설정 화면으로 이동하는 Spotlight 엔티티를 생성한다.
     */
    private function createEditorSettingsItem(MenuItem $menuItem): SpotlightEntity
    {
        $menuItemKey = $this->normalizeMenuItemKey($menuItem);
        $title = $this->translate($menuItem->title);

        return SpotlightEntity::make([
            'id' => sprintf('board_comment.%s.editor', $menuItemKey),
            'title' => sprintf('%s 게시판 댓글 에디터 설정', $title),
            'description' => sprintf('%s 게시판 댓글 에디터 수정하기', $title),
            'link' => $this->urlGenerator->route('comment::setting.editor', [
                'targetInstanceId' => $menuItemKey,
            ]),
        ]);
    }

    /**
     * 댓글 토글 메뉴 설정 화면으로 이동하는 Spotlight 엔티티를 생성한다.
     */
    private function createToggleMenuSettingsItem(MenuItem $menuItem): SpotlightEntity
    {
        $menuItemKey = $this->normalizeMenuItemKey($menuItem);
        $title = $this->translate($menuItem->title);

        return SpotlightEntity::make([
            'id' => sprintf('board_comment.%s.toggleMenu', $menuItemKey),
            'title' => sprintf('%s 게시판 댓글 토글 메뉴 수정', $title),
            'description' => sprintf('%s 게시판 댓글 토글 메뉴 수정하기', $title),
            'link' => $this->urlGenerator->route('comment::setting.tm', [
                'targetInstanceId' => $menuItemKey,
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
     * 댓글 설정 대상 메뉴 아이템 기본키를 인스턴스 식별 문자열로 정규화한다.
     *
     * @throws SpotlightImporterException 메뉴 아이템 기본키를 문자열로 정규화할 수 없을 때
     */
    private function normalizeMenuItemKey(MenuItem $menuItem): string
    {
        $menuItemKey = $menuItem->getKey();

        if (! is_scalar($menuItemKey) && ! $menuItemKey instanceof Stringable) {
            throw SpotlightImporterException::invalidInput('comment-enabled board menu item');
        }

        return (string) $menuItemKey;
    }
}
