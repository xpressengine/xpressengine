<?php

/**
 * Class Route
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

use Illuminate\Contracts\Support\Arrayable;
use InvalidArgumentException;
use JsonSerializable;
use Xpressengine\Presenter\Html\Tags\Concerns\EmptyStringTrait;

/**
 * Class Route
 *
 * 프론트엔드에 노출할 서버 라우트 메타데이터를 수집하고 직렬화한다.
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Html\Tags
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class Route implements Arrayable, JsonSerializable
{
    use EmptyStringTrait;

    /**
     * JSON 문자열이 `<script>` 컨텍스트를 탈출하지 않도록 문자를 hex escape 한다.
     */
    private const int JSON_FLAGS = JSON_THROW_ON_ERROR
        | JSON_HEX_TAG
        | JSON_HEX_AMP
        | JSON_HEX_APOS
        | JSON_HEX_QUOT;

    /**
     * 현재 요청에서 프론트엔드로 노출하기 위해 수집된 라우트 목록.
     *
     * route name을 key로 사용해 같은 이름의 라우트가 중복 등록되면 마지막 등록값으로 교체된다.
     *
     * @var array<string, Route>
     */
    private static array $routes = [];

    /**
     * route parameter placeholder가 포함될 수 있는 URI template.
     */
    private string $uri;

    /**
     * 라우트가 허용하는 HTTP method 목록.
     *
     * @var array<int, string>
     */
    private array $methods = [];

    /**
     * 프론트엔드가 URL 조립 시 채워야 하는 라우트 parameter 메타데이터.
     *
     * @var array<string, mixed>
     */
    private array $params = [];

    /**
     * 라우트 payload를 정규화하고 static 저장소에 등록한다.
     *
     * @param string $routeName Laravel route name.
     * @param array{
     *     uri?: mixed,
     *     methods?: mixed,
     *     params?: mixed
     * } $route 라우터에서 추출한 노출용 라우트 정보.
     *
     * @throws InvalidArgumentException 필수 라우트 필드가 누락된 경우.
     */
    public function __construct(private readonly string $routeName, array $route)
    {
        if (! isset($route['uri'], $route['methods'], $route['params'])) {
            throw new InvalidArgumentException(
                message: 'Invalid route data.',
            );
        }

        $this->uri = $route['uri'];
        $this->methods = (array) $route['methods'];
        $this->params = (array) $route['params'];

        self::$routes[$this->routeName] = $this;
    }

    /**
     * 요청 단위 static 라우트 저장소를 초기화한다.
     *
     * long-running 런타임이나 테스트 반복 실행에서 이전 요청의 노출 라우트가 다음 출력에 섞이지 않도록 한다.
     */
    public static function init(): void
    {
        self::$routes = [];
    }

    /**
     * 수집된 라우트 목록을 프론트엔드 payload 배열로 변환한다.
     *
     * @return array<string, array{
     *     name: string,
     *     uri: string,
     *     methods: array<int, string>,
     *     params: array<string, mixed>
     * }>
     */
    public static function getRoutes(): array
    {
        return array_map(
            static fn (self $route): array => $route->toArray(),
            self::$routes,
        );
    }

    /**
     * 수집된 라우트 목록을 JSON 문자열로 직렬화한다.
     */
    public static function output(): string
    {
        return json_encode(self::getRoutes(), flags: self::JSON_FLAGS);
    }

    /**
     * 프론트엔드 route setup에 사용하는 배열 payload로 변환한다.
     *
     * @return array{
     *     name: string,
     *     uri: string,
     *     methods: array<int, string>,
     *     params: array<string, mixed>
     * }
     */
    public function toArray(): array
    {
        return [
            'name' => $this->routeName,
            'uri' => $this->uri,
            'methods' => $this->methods,
            'params' => $this->params,
        ];
    }

    /**
     * JsonSerializable 계약을 배열 payload 변환에 위임한다.
     *
     * @return array{
     *     name: string,
     *     uri: string,
     *     methods: array<int, string>,
     *     params: array<string, mixed>
     * }
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
