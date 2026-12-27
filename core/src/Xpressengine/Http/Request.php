<?php

/**
 * Class Request
 *
 * @category    Http
 * @package     Xpressengine\Http
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Http;

use Closure;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Override;
use Symfony\Component\HttpFoundation\ParameterBag;
use Symfony\Component\HttpFoundation\Request as SymfonyRequest;
use Xpressengine\Http\Concerns\ValidatesRequests;

/**
 * Class Request
 *
 * XE 전용 request 확장 유틸리티를 제공한다.
 *
 * - 모바일 판별 로직을 외부 resolver에 위임한다.
 * - 최초 입력 스냅샷(origin input)을 별도로 보관한다.
 * - locale 세그먼트가 활성화된 경우 라우팅 기준 path 계산을 보정한다.
 *
 * @category    Http
 * @package     Xpressengine\Http
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class Request extends HttpRequest
{
    use ValidatesRequests;

    /**
     * 모바일 여부를 계산하는 콜백이다.
     *
     * @var Closure(self, bool): bool|null
     */
    protected ?Closure $mobileResolver = null;

    /**
     * request 생성 시점의 원본 입력 스냅샷이다.
     */
    protected ?ParameterBag $originInputSource = null;

    /**
     * XE 설정 접근을 위한 config 저장소이다.
     */
    protected ?Repository $config = null;

    /**
     * URL 첫 세그먼트가 locale임을 나타내는 플래그이다.
     */
    protected bool $localeSegment = false;

    /**
     * Symfony request 인스턴스에서 XE request를 생성한다.
     */
    #[Override]
    public static function createFromBase(SymfonyRequest $request): static
    {
        $xeRequest = parent::createFromBase(
            $request,
        );

        // request 입력은 이후 정제나 병합 과정에서 바뀔 수 있으므로
        // 생성 시점 값을 배열로 꺼내 별도 ParameterBag에 담아 원본 스냅샷으로 보존한다.
        $xeRequest->originInputSource = new ParameterBag(
            $xeRequest->all(),
        );

        return $xeRequest;
    }

    /**
     * XE 설정 저장소를 주입한다.
     */
    public function setConfig(Repository $configRepository): void
    {
        $this->config = $configRepository;
    }

    /**
     * 현재 요청이 관리자 설정 경로인지 확인한다.
     *
     * rebinding 이전 등으로 설정 저장소가 비어 있는 경우 false를 반환한다.
     */
    public function isManageRequest(): bool
    {
        $settingsPrefix = $this->config?->get('xe.routing.settingsPrefix');

        if (! is_string($settingsPrefix) || $settingsPrefix === '') {
            return false;
        }

        return $this->segment(1) === $settingsPrefix;
    }

    public function isSystemPath(string $path): bool
    {
        $first = explode('/', ltrim($path, '/'), 2)[0];

        return in_array($first, [
            $this->config?->get('xe.routing.settingsPrefix', 'settings') ?? 'settings',
            $this->config?->get('xe.routing.safeModePrefix', '__safe_mode') ?? '__safe_mode',
            'api', 'install', 'lang', 'storage', 'assets', 'robots.txt', 'sitemap.xml', 'favicon.ico',
        ], true);
    }

    /**
     * 현재 요청이 모바일 페이지 요청인지 반환한다.
     *
     * @param bool $fromUserAgent true면 user-agent 기준으로만 판단한다.
     *
     * @noinspection PhpCastIsUnnecessaryInspection
     */
    public function isMobile($fromUserAgent = false): bool
    {
        $resolver = $this->getMobileResolver();

        return (bool) $resolver($this, (bool) $fromUserAgent);
    }

    /**
     * user-agent 기준으로 현재 요청이 모바일 페이지 요청인지 반환한다.
     */
    public function isMobileByAgent(): bool
    {
        return $this->isMobile(
            fromUserAgent: true,
        );
    }

    /**
     * 모바일 판별 resolver를 등록한다.
     */
    public function setMobileResolver(Closure $callback): void
    {
        $this->mobileResolver = $callback;
    }

    /**
     * 모바일 판별 resolver를 반환한다.
     *
     * resolver가 비어 있으면 항상 false를 반환하는 기본 resolver를 사용한다.
     *
     * @return Closure(self, bool): bool
     */
    public function getMobileResolver(): Closure
    {
        return $this->mobileResolver
            ?? static fn (self $request, bool $fromUserAgent = false): bool => false;
    }

    /**
     * locale 세그먼트 보정을 활성화한다.
     */
    public function enableLocaleSegment(): void
    {
        $this->localeSegment = true;
    }

    /**
     * locale 세그먼트 보정 활성화 여부를 반환한다.
     */
    public function enabledLocaleSegment(): bool
    {
        return $this->localeSegment;
    }

    /**
     * locale 세그먼트 보정이 반영된 경로를 반환한다.
     */
    #[Override]
    public function path(): string
    {
        $path = $this->rawPath();

        if (! $this->enabledLocaleSegment()) {
            return $path;
        }

        return $this->stripLocalePrefix($path, $this->getLocale());
    }

    /**
     * locale 세그먼트가 활성화되면 첫 번째 raw 세그먼트를 locale로 사용한다.
     */
    #[Override]
    public function getLocale(): string
    {
        // locale 세그먼트 기능이 꺼져 있으면 Symfony/Laravel 기본 locale 해석 결과를 그대로 사용한다.
        if (! $this->enabledLocaleSegment()) {
            return parent::getLocale();
        }

        $localeFromSegment = explode('/', $this->rawPath(), 2)[0];

        if ($localeFromSegment !== '') {
            return $localeFromSegment;
        }

        return parent::getLocale();
    }

    /**
     * locale 보정 이전의 원본 경로를 반환한다.
     */
    public function rawPath(): string
    {
        $path = trim(parent::getPathInfo(), '/');

        return $path === '' ? '/' : $path;
    }

    // Laravel's route validators and parameter binder both use getPathInfo().
    #[Override]
    public function getPathInfo(): string
    {
        $path = parent::getPathInfo();

        if (! $this->enabledLocaleSegment()) {
            return $path;
        }

        $prefix = '/'.$this->getLocale();

        if ($path === $prefix) {
            return '/';
        }

        return str_starts_with($path, $prefix.'/') ? substr($path, strlen($prefix)) : $path;
    }

    // Public URLs must keep the locale even though the router sees a local path.
    #[Override]
    public function getUri(): string
    {
        if (! $this->enabledLocaleSegment()) {
            return parent::getUri();
        }

        $query = $this->getQueryString();

        return $this->root().parent::getPathInfo().($query === null ? '' : '?'.$query);
    }

    /**
     * locale 보정 이전 세그먼트 목록을 반환한다.
     *
     * @return array<int, string>
     */
    public function rawSegments(): array
    {
        $segments = explode('/', rawurldecode($this->rawPath()));

        return array_values(
            array_filter($segments, static fn (string $value): bool => $value !== ''),
        );
    }

    /**
     * locale 보정 이전 세그먼트 값을 반환한다.
     */
    public function rawSegment(int $index, mixed $default = null): mixed
    {
        return Arr::get($this->rawSegments(), $index - 1, $default);
    }

    /**
     * 생성 시점의 원본 입력 전체를 반환한다.
     *
     * @return array<string, mixed>
     */
    public function originAll(): array
    {
        return $this->resolveOriginInputSource()->all();
    }

    /**
     * 생성 시점 원본 입력에서 지정 키를 반환한다.
     */
    public function originInput(string|int|null $key = null, mixed $default = null): mixed
    {
        return Arr::get($this->originAll(), $key, $default);
    }

    /**
     * 생성 시점 원본 입력에서 지정 키만 반환한다.
     *
     * @param array<int, string|int>|string|int $keys
     *
     * @return array<string, mixed>
     */
    public function originOnly(array|string|int $keys): array
    {
        $keys = is_array($keys) ? $keys : func_get_args();

        $results = [];
        $originInput = $this->originAll();

        foreach ($keys as $key) {
            if (! is_string($key) && ! is_int($key)) {
                continue;
            }

            Arr::set($results, (string) $key, Arr::get($originInput, $key));
        }

        return $results;
    }

    /**
     * 생성 시점 원본 입력에서 지정 키를 제외하고 반환한다.
     *
     * @param array<int, string|int>|string|int $keys
     *
     * @return array<string, mixed>
     */
    public function originExcept(array|string|int $keys): array
    {
        $keys = is_array($keys) ? $keys : func_get_args();

        $results = $this->originAll();
        Arr::forget($results, $keys);

        return $results;
    }

    /**
     * 원본 입력 스냅샷이 초기화되지 않았으면 현재 입력으로 지연 초기화한다.
     */
    protected function resolveOriginInputSource(): ParameterBag
    {
        if (! $this->originInputSource instanceof ParameterBag) {
            $this->originInputSource = new ParameterBag($this->all());
        }

        return $this->originInputSource;
    }

    /**
     * locale 세그먼트 경계를 확인해 path 접두어만 제거한다.
     *
     * "en" locale일 때 "engine" 같은 비세그먼트 접두어를 잘못 제거하지 않도록
     * "en/" 또는 정확히 "en"인 경우에만 처리한다.
     */
    protected function stripLocalePrefix(string $path, string $locale): string
    {
        if (
            $locale === ''
            || $path === ''
            || $path === '/'
        ) {
            return $path;
        }

        if ($path === $locale) {
            return '/';
        }

        if (Str::startsWith($path, $locale.'/')) {
            return trim(substr($path, strlen($locale)), '/');
        }

        return $path;
    }
}
