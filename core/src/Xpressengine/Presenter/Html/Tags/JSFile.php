<?php

/**
 * Class JSFile
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Html\Tags
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Presenter\Html\Tags;

use Illuminate\Support\Arr;
use Spatie\Html\Elements\Element;
use Throwable;
use Xpressengine\Presenter\Html\Constants\OutputLocation;
use Xpressengine\Presenter\Html\Tags\Concerns\AttributeTrait;
use Xpressengine\Presenter\Html\Tags\Concerns\EmptyStringTrait;
use Xpressengine\Presenter\Html\Tags\Concerns\LocatableTrait;
use Xpressengine\Presenter\Html\Tags\Concerns\MinifyTrait;
use Xpressengine\Presenter\Html\Tags\Concerns\ParameterTrait;
use Xpressengine\Presenter\Html\Tags\Concerns\SortTrait;
use Xpressengine\Presenter\Html\Tags\Concerns\TargetTrait;

/**
 * JS 자산(JavaScript 파일)을 location(body.append, head.prepend 등) 단위로 관리하고,
 * HTML <script> 태그 형태로 렌더링하는 Presenter 레이어 클래스.
 *
 * 주요 책임:
 * - JS 파일 등록(load)
 * - location 기준 정렬 및 필터링
 * - <script> 태그 렌더링(output)
 * - unload 처리
 * - minified 파일 처리
 *
 * NOTE:
 * 이 클래스는 전역(static) 상태를 사용하여 요청 생명주기 동안
 * JS 자산 목록을 누적·관리한다.
 */
final class JSFile
{
    use AttributeTrait;
    use EmptyStringTrait;
    use LocatableTrait;
    use MinifyTrait;
    use ParameterTrait;
    use SortTrait;
    use TargetTrait;

    /**
     * location 별 JSFile 객체 목록
     *
     * 구조:
     * [
     *   'body' => [
     *     'append' => [
     *       'app.js' => JSFile instance
     *     ]
     *   ]
     * ]
     *
     * @var array<string, array<string, array<string, JSFile>>>
     */
    private static array $fileList = [];

    /**
     * unload 처리된 파일 경로 목록.
     *
     * output / getFileList 호출 시 해당 파일들은 제외된다.
     *
     * @var string[]
     */
    private static array $unloaded = [];

    /**
     * 현재 JSFile 인스턴스가 관리하는 파일 경로 목록.
     *
     * @var string[]
     */
    protected array $files = [];


    /**
     * 생성자.
     *
     * 단일 파일 또는 다중 파일 경로를 받아
     * 내부 JSFile 인스턴스 상태로 초기화한다.
     *
     * @param string|string[] $files
     */


    /**
     * static 상태(fileList, unloaded, sorted)를 초기 상태로 되돌린다.
     *
     * NOTE:
     * 주로 애플리케이션 부트스트랩 단계에서 호출되며,
     * 기존 static 상태를 덮어쓴다.
     *
     * @param array<string, array<string, array<string, JSFile>>> $fileList
     *
     * @phpstan-param array<string, array<string, array<string, JSFile>>> $fileList
     */
    public static function init(array $fileList = []): void
    {
        self::$fileList = $fileList;
        self::$unloaded = [];
        self::$sorted = [];
    }

    /**
     * 주어진 location 에 해당하는 JS 파일들을
     * 디버깅용 주석과 <script> 태그 문자열로 렌더링하여 반환한다.
     *
     * @param string $location JS 출력 위치 (예: body.append)
     * @param bool $minified minified 파일 사용 여부
     *
     * @noinspection DuplicatedCode
     */
    public static function output(string $location = OutputLocation::BODY_APPEND, bool $minified = false): string
    {
        $output = '';
        /** @var array<string, JSFile>|null $list */
        $list = Arr::get(self::$fileList, $location);

        if (blank($list)) {
            return $output;
        }

        foreach (self::getSorted($location) as $name) {
            if (in_array($name, self::$unloaded, true)) {
                continue;
            }

            $item = $list[$name] ?? new self([]);
            $output .= $item->render($name, $minified);
        }

        return $output;
    }

    /**
     * 주어진 location 에 로드된 JS 파일 경로 목록을 반환한다.
     *
     * 렌더링 문자열이 아닌,
     * 실제 파일 경로 목록이 필요한 경우 사용된다.
     *
     * @return string[]
     *
     * @noinspection DuplicatedCode
     */
    public static function getFileList(string $location = OutputLocation::ASYNC_APPEND, bool $minified = false): array
    {
        $files = [];
        /** @var array<string, JSFile>|null $list */
        $list = Arr::get(self::$fileList, $location);

        if (blank($list)) {
            return $files;
        }

        foreach (self::getSorted($location) as $name) {
            if (in_array($name, self::$unloaded, true)) {
                continue;
            }

            $item = $list[$name] ?? new self([]);
            $files[] = $item->getFile($name, $minified);
        }

        return $files;
    }

    /**
     * 현재 로드된 JS 파일 목록 구조로부터
     * 2-depth 기준의 dot-notation location 목록을 반환한다.
     *
     * 예:
     * [
     *   'body' => ['append' => [...]],
     *   'head' => ['prepend' => [...]],
     * ]
     * →
     * ['body.append', 'head.prepend']
     *
     * @return string[]
     *
     * @noinspection PhpUnused
     */
    public static function getLocationList(): array
    {
        $locations = [];

        foreach (self::$fileList as $element => $positions) {
            foreach (array_keys($positions) as $position) {
                $locations[] = OutputLocation::compose($element, $position);
            }
        }

        return $locations;
    }

    /* -----------------------------------------------------------------
     |  Instance Lifecycle
     | -----------------------------------------------------------------
     */

    /**
     * 생성자.
     *
     * 단일 파일 또는 다중 파일 경로를 받아
     * 내부 JSFile 인스턴스 상태로 초기화한다.
     *
     * @param  string|string[]  $files
     */
    public function __construct(array|string $files)
    {
        foreach ((array) $files as $file) {
            $this->files[] = $this->asset($file);
        }
    }

    /**
     * 현재 파일들을 async.append location 으로 로드한다.
     *
     * @return $this
     */
    public function loadAsync(): self
    {
        $this->location(
            OutputLocation::ASYNC_APPEND,
        );

        return $this->load();
    }

    /**
     * 현재 파일들을 기본 location 목록에 로드한다.
     *
     * @return $this
     */
    public function load(): self
    {
        foreach ($this->getLocations() as $location) {
            $this->loadFile($location);
        }

        return $this;
    }

    /**
     * 지정한 파일 뒤(after)에 현재 파일들을 로드한다.
     *
     * @param string $targetFile 기준이 되는 파일 경로
     * @return $this
     *
     * @noinspection PhpUnused
     */
    public function loadAfter(string $targetFile): self
    {
        foreach ($this->getLocations() as $location) {
            $this->loadAfterFile($targetFile, $location);
        }

        return $this;
    }

    /**
     * 지정한 파일 앞(before)에 현재 파일들을 로드한다.
     *
     * @param string $targetFile 기준이 되는 파일 경로
     * @return $this
     *
     * @noinspection PhpUnused
     */
    public function loadBefore(string $targetFile): self
    {
        foreach ($this->getLocations() as $location) {
            $this->loadBeforeFile($targetFile, $location);
        }

        return $this;
    }

    /**
     * 현재 인스턴스에 포함된 파일들을 unload 목록에 등록한다.
     *
     * 이후 output / getFileList 호출 시
     * 해당 파일들은 출력 대상에서 제외된다.
     *
     * @noinspection PhpUnused
     */
    public function unload(): void
    {
        self::$unloaded = array_merge(self::$unloaded, $this->files);
    }

    /**
     * <script> 태그에 defer 속성을 설정한다.
     *
     * @return $this
     */
    public function defer(): self
    {
        $this->attr('defer', '');

        return $this;
    }

    /**
     * <script> 태그에 async 속성을 설정한다.
     *
     * @return $this
     */
    public function async(): self
    {
        $this->attr('async', '');

        return $this;
    }

    /**
     * <script> 태그의 type 속성을 설정한다.
     *
     * @return $this
     */
    public function type(string $type): self
    {
        $this->attr('type', $type);

        return $this;
    }

    /**
     * <script> 태그를 ES Module script 로 선언한다.
     *
     * @return $this
     */
    public function module(): self
    {
        return $this->type('module');
    }

    /**
     * <script> 태그에 nomodule 속성을 설정한다.
     *
     * @return $this
     *
     * @noinspection PhpUnused
     */
    public function nomodule(): self
    {
        $this->attr('nomodule', '');

        return $this;
    }

    /**
     * <script> 태그에 Subresource Integrity hash 를 설정한다.
     *
     * @return $this
     */
    public function integrity(string $hash): self
    {
        $this->attr('integrity', $hash);

        return $this;
    }

    /**
     * <script> 태그에 crossorigin 속성을 설정한다.
     *
     * @return $this
     *
     * @noinspection PhpUnused
     */
    public function crossorigin(string $value = 'anonymous'): self
    {
        $this->attr('crossorigin', $value);

        return $this;
    }

    /**
     * <script> 태그에 CSP nonce 값을 설정한다.
     *
     * @return $this
     */
    public function nonce(string $nonce): self
    {
        $this->attr('nonce', $nonce);

        return $this;
    }


    /**
     * <script> HTML 태그를 생성한다.
     *
     * tag 자체는 spatie/laravel-html의 Element builder에 맡기고,
     * IE conditional comment 호환 래핑만 별도 문자열로 처리한다.
     */
    public function render(string $file, bool $minified = false): string
    {
        $file = $this->getFile($file, $minified);

        $tag = Element::withTag('script')
            ->attributes(
                attributes: ['src' => $this->buildSource($file)] + $this->attributes,
            )
            ->render()
            ->toHtml().PHP_EOL;

        if (filled($this->target)) {
            $tag = $this->wrapWithTarget($tag);
        }

        return $tag;
    }

    /**
     * asset 경로를 기준으로 key 를 해석한다.
     *
     * SortTrait 의 before/after 정렬 로직이
     * 동일 파일 기준으로 동작할 수 있도록
     * 파일 key 를 정규화한다.
     */
    protected function resolveKey(string $key): string
    {
        return $this->asset($key);
    }

    /**
     * 기본 JS 출력 location 목록을 반환한다.
     *
     * 클래스 인스턴스를 별도 위치 지정 없이 load() 호출할 때
     * 기본적으로 적용되는 출력 위치다.
     *
     * @return string[]
     *
     * @noinspection PhpUnused
     */
    protected function defaultLocations(): array
    {
        return [OutputLocation::BODY_APPEND];
    }


    /**
     * 주어진 location 에 현재 파일들을 등록한다.
     */
    private function loadFile(string $location): void
    {
        self::$fileList = Arr::add(self::$fileList, $location, []);

        // location 은 'element.position' 형태이므로 이를 분리하여 사용한다.
        [$element, $position] = explode(
            separator: OutputLocation::SEPARATOR,
            string: $location,
        );

        foreach ($this->files as $file) {
            self::$fileList[$element][$position][$file] = $this;
        }

        $this->sort($this->files, $location);
    }

    /**
     * 주어진 location 내에서
     * 특정 파일($targetFile) 뒤에 현재 파일들을 로드하도록 선언한다.
     *
     * 이 메서드는 실제 정렬 로직을 직접 수행하지 않고,
     * SortTrait 에 정렬 의도를 전달하는 역할만 담당한다.
     *
     * @param string $targetFile 기준이 되는 대상 파일
     * @param string $location 자산이 로드될 위치 (예: body.append)
     */
    private function loadAfterFile(string $targetFile, string $location): void
    {
        self::$fileList = Arr::add(self::$fileList, $location, []);

        // location 은 'element.position' 형태이므로 이를 분리하여 사용한다.
        [$element, $position] = explode(
            separator: OutputLocation::SEPARATOR,
            string: $location,
        );

        foreach ($this->files as $file) {
            //  파일을 location 에 등록한다. (순서 제어는 하지 않는다)
            self::$fileList[$element][$position][$file] = $this;

            // 정렬 의도 선언 및 정렬 진행.
            $this->after($targetFile);
            $this->sort($file, $location);
        }
    }

    /**
     * 주어진 location 내에서
     * 특정 파일($targetFile) 앞에 현재 파일들을 로드하도록 선언한다.
     *
     * 이 메서드는 실제 정렬 로직을 직접 수행하지 않고,
     * SortTrait 에 정렬 의도를 전달하는 역할만 담당한다.
     *
     * @param string $targetFile 기준이 되는 대상 파일
     * @param string $location 자산이 로드될 위치 (예: body.append)
     */
    private function loadBeforeFile(string $targetFile, string $location): void
    {
        self::$fileList = Arr::add(
            self::$fileList,
            $location,
            [],
        );

        // location 은 'element.position' 형태이므로 이를 분리하여 사용한다.
        [$element, $position] = explode(
            separator: OutputLocation::SEPARATOR,
            string: $location,
        );

        foreach ($this->files as $file) {
            // 파일을 location 에 등록한다. (순서 제어는 하지 않는다)
            self::$fileList[$element][$position][$file] = $this;

            // 정렬 의도 선언 및 정렬 진행.
            $this->before($targetFile);
            $this->sort($file, $location);
        }
    }

    /**
     * 단일 파일 경로를 반환한다.
     *
     * minified 옵션이 활성화되어 있고,
     * minified 파일이 존재할 경우 해당 경로를 반환한다.
     *
     * @param string $file 기본 파일 경로
     * @param bool $minified minified 후보 사용 여부
     */
    private function getFile(string $file, bool $minified = false): string
    {
        if ($minified && filled($this->minified)) {
            return $this->minified;
        }

        return $file;
    }

    /**
     * 파일 경로를 asset URL 로 변환한다.
     *
     * 테스트 환경에서는 asset() 함수가 없는 경우가 있어
     * 실패 시 원본 경로를 그대로 반환한다.
     */
    private function asset(string $file): string
    {
        try {
            return asset($file);
        } catch (Throwable) {
            return $file;
        }
    }

    /**
     * IE conditional comment 대상 자산을 기존 출력 형식과 동일하게 감싼다.
     */
    private function wrapWithTarget(string $tag): string
    {
        if ($this->target === null) {
            return $tag;
        }

        if (stripos($this->target, 'gt') === 0) {
            return '<!--[if '.$this->target.']><!-->'.$tag.'<!--<![endif]-->';
        }

        return '<!--[if '.$this->target.']>'.$tag.'<![endif]-->';
    }
}
