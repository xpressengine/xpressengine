<?php

/**
 * Class HtmlWidget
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

use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Xpressengine\Widget\Constructs\AbstractWidget;

/**
 * Class HtmlWidget
 *
 * 관리자가 입력한 HTML 조각을 저장하고 그대로 렌더링하는 기본 위젯이다.
 *
 * @category    Widgets
 * @package     Xpressengine\Widget\Components\Widgets
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class HtmlWidget extends AbstractWidget
{
    /**
     * 저장된 위젯 마크업과 플러그인 레지스트리가 이 공개 component id로 위젯을 식별한다.
     */
    private const string COMPONENT_ID = 'widget/xpressengine@html';

    /**
     * 위젯 선택 UI에 표시할 제목이다.
     */
    private const string TITLE = 'HTML 직접 입력';

    /**
     * 저장된 HTML 조각을 담는 설정 페이로드 key다.
     */
    private const string CONTENT_KEY = 'content';

    /**
     * HTML 저장/복원 시 사용할 문자셋이다.
     */
    private const string ENCODING = 'UTF-8';

    /**
     * ComponentTrait가 레지스트리 호환을 위해 읽는 static component id 값이다.
     *
     * @var string
     */
    protected static string $id = self::COMPONENT_ID;

    /**
     * SupportInfoTrait가 읽는 설정 폼 schema다.
     * 하위호환을 위해 타입은 명시하지 않는다.
     *
     * @var array{
     *     setting: array<string, array<string, string|int>>
     * }
     */
    protected static $info = [
        'setting' => [
            self::CONTENT_KEY => [
                '_type' => 'textarea',
                'label' => 'HTML',
                'rows' => 3,
            ],
        ],
    ];

    /**
     * 위젯 제목을 반환한다.
     */
    public static function getTitle(): string
    {
        return self::TITLE;
    }

    /**
     * 저장된 HTML 값을 복원해 기본 스킨으로 렌더링한다.
     *
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function render(): string
    {
        // 저장 시 escape한 HTML 조각을 화면 출력 전 원래 HTML로 복원한다.
        $content = htmlspecialchars_decode(
            $this->resolveContentValue($this->config),
            flags: ENT_QUOTES | ENT_HTML5,
        );

        return $this->renderSkin([
            'content' => app('purifier')->purify($content),
        ]);
    }

    /**
     * 저장 전 HTML 입력값을 escape 처리한다.
     * 렌더링 시 다시 decode하므로 HTML 직접 입력 위젯의 raw HTML 출력 계약은 유지된다.
     *
     * @param array<string, mixed> $inputs 저장 전 설정 입력값
     *
     * @return array<string, mixed>
     */
    public function resolveSetting(array $inputs = []): array
    {
        // 저장 payload에는 HTML을 escape한 값으로 보관하고, render 단계에서 다시 decode한다.
        $content = htmlspecialchars(
            $this->resolveContentValue($inputs),
            flags: ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5,
            encoding: self::ENCODING,
        );

        array_set($inputs, self::CONTENT_KEY, $content);

        return $inputs;
    }

    /**
     * 설정 payload에서 HTML content 값을 문자열로 안전하게 꺼낸다.
     *
     * @param array<string, mixed>|null $payload
     */
    private function resolveContentValue(?array $payload): string
    {
        return (string) array_get($payload, key: self::CONTENT_KEY);
    }
}
