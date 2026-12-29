<?php

/**
 * Class SettingsMenuImporter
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

use Exception;
use Xpressengine\Settings\SettingsMenu;
use Xpressengine\Spotlight\Exceptions\SpotlightImporterException;
use Xpressengine\Spotlight\SpotlightEntity;
use Xpressengine\Translation\Translator;

/**
 * Class SettingsMenuImporter
 *
 * 설정 메뉴 정의로부터 Spotlight 항목을 생성한다.
 *
 * @category    Spotlight
 * @package     Xpressengine\Spotlight\Importers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SettingsMenuImporter extends AbstractImporter
{
    /**
     * Importer 식별자.
     */
    public const string KEY = 'settingsMenu';

    /**
     * 설정 메뉴 라벨을 사용자 노출 문자열로 해석할 Translator를 주입한다.
     */
    public function __construct(
        private readonly Translator $translator,
    ) {
    }

    /**
     * SettingsMenu 정의를 SpotlightEntity로 변환한다.
     *
     * [Conversion Rules]
     * - id/link는 Spotlight 검색 인덱스 키로 사용되므로 비어 있지 않은 문자열이어야 한다.
     * - title/description은 번역 키로 간주하고 Translator를 통해 표시 문자열로 변환한다.
     *
     * @throws SpotlightImporterException SettingsMenu 입력이 아니거나 id/link 형식이 올바르지 않을 때
     * @throws Exception
     */
    protected function importItems(mixed $value): SpotlightEntity
    {
        if (! $value instanceof SettingsMenu) {
            throw SpotlightImporterException::invalidInput(
                expected: SettingsMenu::class,
            );
        }

        return SpotlightEntity::make([
            'id' => $this->normalizeSettingsMenuId($value),
            'title' => $this->translate($value->get('title')),
            'description' => $this->translate($value->get('description')),
            'link' => $this->normalizeSettingsMenuLink($value),
        ]);
    }

    /**
     * 현재 importer가 처리 가능한 입력 타입인지 판별한다.
     */
    protected function supportsValue(mixed $value): bool
    {
        return $value instanceof SettingsMenu;
    }

    /**
     * 번역 키를 사용자 노출 문자열로 해석한다.
     *
     * [Fallback]
     * - 비문자열/빈 값은 빈 문자열로 정규화한다.
     * - 번역 결과가 문자열이 아니면 원본 키를 그대로 사용한다.
     */
    private function translate(mixed $translationKey): string
    {
        if (! is_string($translationKey) || $translationKey === '') {
            return '';
        }

        $translated = $this->translator->get($translationKey);

        return is_string($translated) ? $translated : $translationKey;
    }

    /**
     * SettingsMenu id를 SpotlightEntity 식별자로 사용할 수 있는 문자열로 정규화한다.
     *
     * @throws SpotlightImporterException id가 비어 있거나 문자열이 아닐 때
     */
    private function normalizeSettingsMenuId(SettingsMenu $settingsMenu): string
    {
        $id = $settingsMenu->get('id');

        if (! is_string($id) || $id === '') {
            throw SpotlightImporterException::invalidSettingsMenuId();
        }

        return $id;
    }

    /**
     * SettingsMenu link를 SpotlightEntity 링크로 사용할 수 있는 문자열로 정규화한다.
     *
     * @throws SpotlightImporterException link가 비어 있거나 문자열이 아닐 때
     * @throws Exception
     */
    private function normalizeSettingsMenuLink(SettingsMenu $settingsMenu): string
    {
        $link = $settingsMenu->link();

        if (! is_string($link) || $link === '') {
            throw SpotlightImporterException::invalidSettingsMenuLink();
        }

        return $link;
    }
}
