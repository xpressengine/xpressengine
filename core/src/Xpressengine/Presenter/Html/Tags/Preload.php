<?php

/**
 * Class Preload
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

use Spatie\Html\Elements\Element;
use Xpressengine\Presenter\Html\Tags\Concerns\AttributeTrait;
use Xpressengine\Presenter\Html\Tags\Concerns\EmptyStringTrait;

/**
 * Class Preload
 *
 * HTML <link rel="preload"> 태그를 관리한다.
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Html\Tags
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class Preload
{
    use AttributeTrait;
    use EmptyStringTrait;

    /**
     * 등록된 preload 태그 목록.
     *
     * @var array<int, array<string, string>>
     */
    private static array $tags = [];

    /**
     * 현재 Preload 인스턴스가 static preload 목록에 load 되었는지 여부.
     */
    private bool $loaded = false;

    /**
     * 등록된 preload 태그들을 HTML 문자열로 렌더링한다.
     */
    public static function output(): string
    {
        $output = '';

        foreach (self::$tags as $tag) {
            $output .= Element::withTag('link')
                ->attributes($tag)
                ->render()
                ->toHtml().PHP_EOL;
        }

        return $output;
    }

    /**
     * static preload 상태를 초기화한다.
     *
     * @param array<int, array<string, string>> $tags
     */
    public static function init(array $tags = []): void
    {
        self::$tags = $tags;
    }

    /**
     * preload 대상의 리소스 유형을 지정한다.
     */
    public function as(string $value): self
    {
        $this->attr('as', $value);

        return $this;
    }

    /**
     * MIME type 을 지정한다.
     */
    public function type(string $value): self
    {
        $this->attr('type', $value);

        return $this;
    }

    /**
     * crossorigin 속성을 지정한다.
     */
    public function crossorigin(string $value = 'anonymous'): self
    {
        $this->attr('crossorigin', $value);

        return $this;
    }

    /**
     * media query 를 지정한다.
     */
    public function media(string $value): self
    {
        $this->attr('media', $value);

        return $this;
    }

    /**
     * preload 대상 URL 을 지정한다.
     */
    public function href(string $value): self
    {
        $this->attr('href', $value);

        return $this;
    }

    /**
     * Subresource Integrity hash 를 설정한다.
     */
    public function integrity(string $hash): self
    {
        $this->attr('integrity', $hash);

        return $this;
    }

    /**
     * <link rel="preload"> 태그에 CSP nonce 값을 설정한다.
     */
    public function nonce(string $nonce): self
    {
        $this->attr('nonce', $nonce);

        return $this;
    }

    /**
     * 현재 preload 선언을 static 저장소에 등록한다.
     */
    public function load(): self
    {
        if ($this->loaded || $this->attributes === []) {
            return $this;
        }

        $this->attr('rel', 'preload');

        self::$tags[] = $this->attributes;
        $this->loaded = true;

        return $this;
    }
}
