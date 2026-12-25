<?php

/**
 * Class IconFile
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Html\Tags
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Presenter\Html\Tags;

use Illuminate\Support\Arr;
use Spatie\Html\Elements\Element;
use Throwable;
use Xpressengine\Presenter\Html\Tags\Concerns\AttributeTrait;
use Xpressengine\Presenter\Html\Tags\Concerns\EmptyStringTrait;

/**
 * Class IconFile
 *
 * favicon 및 apple-touch-icon 관련 <link> 태그를
 * 전역(static) 상태로 관리하고 HTML 문자열로 렌더링하는 Presenter 클래스.
 *
 * 지원 유형:
 * - favicon (rel="shortcut icon")
 * - apple-touch-icon
 * - apple-touch-icon (sizes 지정)
 *
 * NOTE:
 * - 요청 생명주기 동안 static 상태를 사용한다.
 * - 개별 인스턴스는 "하나의 icon 정의"를 의미한다.
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Html\Tags
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class IconFile
{
    use AttributeTrait;
    use EmptyStringTrait;

    /**
     * 등록된 icon 목록.
     *
     * 구조:
     * [
     *   'icon' => IconFile,
     *   'apple-touch-icon' => IconFile,
     *   'apple-touch-icon-sized' => [
     *       '180x180' => IconFile
     *   ]
     * ]
     *
     * @var array<string, mixed>
     */
    private static array $fileList = [];

    /**
     * icon 파일 경로 (asset URL).
     */
    private string $file;

    /**
     * apple-touch-icon 여부.
     */
    private bool $isAppleTouchIcon = false;

    /**
     * 이미 load 되었는지 여부.
     */
    private bool $loaded = false;

    /**
     * icon 파일 경로를 asset URL로 정규화하고 기본 favicon attribute를 설정한다.
     */
    public function __construct(string $file)
    {
        $this->file = $this->asset($file);

        // 기본 favicon 설정
        $this->attr('rel', 'shortcut icon');
        $this->attr('type', 'image/x-icon');
    }

    /**
     * 로드된 icon 파일들을 <link> 태그 문자열로 출력한다.
     *
     * 출력 순서는 favicon → apple-touch-icon → sizes 버전 순으로 고정된다.
     * 동일 타입이 여러 번 등록되면 마지막 load 가 overwrite 된다.
     */
    public static function output(): string
    {
        $output = '';

        // favicon
        if (isset(self::$fileList['icon'])) {
            $output .= self::$fileList['icon']->render();
        }

        // 기본 apple-touch-icon
        if (isset(self::$fileList['apple-touch-icon'])) {
            $output .= self::$fileList['apple-touch-icon']->render();
        }

        // sizes 지정 apple-touch-icon
        if (isset(self::$fileList['apple-touch-icon-sized'])) {
            foreach (self::$fileList['apple-touch-icon-sized'] as $icon) {
                $output .= $icon->render();
            }
        }

        return $output;
    }

    /**
     * static icon registry를 초기화한다.
     *
     * 요청 시작 또는 테스트 격리 시 이전 icon 정의가 다음 출력에 섞이지 않게 한다.
     *
     * @param array<string, mixed> $fileList
     */
    public static function init(array $fileList = []): void
    {
        self::$fileList = $fileList;
    }

    /**
     * icon link의 MIME type attribute를 설정한다.
     */
    public function type(string $type): self
    {
        $this->attr('type', $type);

        return $this;
    }

    /**
     * 현재 icon을 apple-touch-icon 출력 대상으로 전환한다.
     *
     * apple-touch-icon은 favicon과 다른 registry key에 저장되며,
     * sizes attribute 유무에 따라 기본/사이즈별 icon으로 나뉜다.
     */
    public function appleTouchIcon(): self
    {
        $this->isAppleTouchIcon = true;
        $this->attr('rel', 'apple-touch-icon');

        return $this;
    }

    /**
     * apple-touch-icon의 sizes attribute를 설정한다.
     *
     * 같은 size가 다시 등록되면 마지막 icon 정의가 사용된다.
     */
    public function sizes(string $size): self
    {
        $this->attr('sizes', $size);

        return $this;
    }

    /**
     * 현재 icon 정의를 static registry에 등록한다.
     *
     * 같은 인스턴스의 중복 load는 무시해 출력 중복을 방지한다.
     */
    public function load(): self
    {
        if ($this->loaded) {
            return $this;
        }

        $this->assignToRegistry();

        $this->loaded = true;

        return $this;
    }

    /**
     * 현재 icon 정의를 HTML <link> 태그로 렌더링한다.
     *
     * apple-touch-icon은 브라우저 관례에 맞춰 type attribute를 출력하지 않는다.
     */
    public function render(): string
    {
        // apple-touch-icon 에서는 type 제거
        if ($this->isAppleTouchIcon) {
            unset($this->attributes['type']);
        }

        return Element::withTag('link')
            ->attributes(
                attributes: $this->attributes + ['href' => $this->file],
            )
            ->render()
            ->toHtml().PHP_EOL;
    }

    /**
     * icon 종류와 size attribute에 따라 registry 저장 위치를 결정한다.
     */
    private function assignToRegistry(): void
    {
        // favicon
        if (! $this->isAppleTouchIcon) {
            self::$fileList['icon'] = $this;

            return;
        }

        // apple-touch-icon (sizes 지정)
        if (isset($this->attributes['sizes'])) {
            Arr::set(
                array: self::$fileList,
                key: 'apple-touch-icon-sized.'.$this->attributes['sizes'],
                value: $this,
            );

            return;
        }

        // 기본 apple-touch-icon
        self::$fileList['apple-touch-icon'] = $this;
    }

    /**
     * Laravel asset helper를 사용할 수 있으면 URL을 변환하고, 실패하면 원본 경로를 유지한다.
     *
     * Presenter tag는 부트스트랩 전후 테스트에서도 생성될 수 있어 helper 실패를 렌더링 실패로 보지 않는다.
     */
    private function asset(string $file): string
    {
        try {
            return asset($file);
        } catch (Throwable) {
            return $file;
        }
    }
}
