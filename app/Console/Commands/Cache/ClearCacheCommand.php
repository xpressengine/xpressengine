<?php

/**
 * Class ClearCacheCommand
 *
 * @category    Commands
 * @package     App\Console\Commands\Cache
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Console\Commands\Cache;

use App\Console\Commands\Concerns\UsesDoctorPreflight;
use Illuminate\Cache\CacheManager;
use Illuminate\Cache\Console\ClearCommand;
use Illuminate\Cache\Repository;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Filesystem\Filesystem;
use Xpressengine\Interception\InterceptionHandler;

/**
 * Laravel cache:clear 명령에 XE 캐시 정리 범위를 확장한다.
 *
 * - 기본 애플리케이션 캐시와 real-time facade cache를 정리한다.
 * - XE가 사용하는 file/schema cache store와 interception proxy cache를 함께 정리한다.
 * - cache clearing/cleared 이벤트와 PHP 런타임 파일 캐시 초기화를 조율한다.
 *
 * @category    Commands
 * @package     App\Console\Commands
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
#[Signature('cache:clear
    {store? : The name of the store you would like to clear}
    {--tags= : The cache tags you would like to clear}
    {--locks : Only clear cache locks}
    {--except-proxy : Skip clearing the interception proxy cache}')]
#[Description('Flush the application cache and XE cache')]
final class ClearCacheCommand extends ClearCommand
{
    use UsesDoctorPreflight;

    private const string EVENT_CACHE_CLEARING = 'cache:clearing';

    private const string EVENT_CACHE_CLEARED = 'cache:cleared';

    private const array XE_CACHE_STORES = [
        'file',
        'schema',
    ];



    /**
     * Interception proxy cache 정리를 담당하는 협력자.
     */
    private InterceptionHandler $interceptionHandler;

    /**
     * cache:clear 확장 명령에 필요한 협력자를 주입한다.
     */
    public function __construct(
        CacheManager $cacheManager,
        Filesystem $filesystem,
        InterceptionHandler $interceptionHandler,
    ) {
        parent::__construct($cacheManager, $filesystem);

        $this->interceptionHandler = $interceptionHandler;
    }

    /**
     * 애플리케이션 캐시와 XE 전용 캐시를 함께 정리한다.
     */
    public function handle(): int
    {
        if ($this->isProhibited()) {
            return self::FAILURE;
        }

        if (! $this->runDoctorPreflight(
            checkDatabase: true,
            failureMessage: 'Cache clear preflight failed. Resolve doctor errors and retry.',
            throwOnFailure: false,
        )) {
            return self::FAILURE;
        }

        if ($this->option('locks')) {
            return $this->clearLocks();
        }

        $targetStoreName = $this->resolveTargetStoreName();

        $this->dispatchCacheEvent(
            self::EVENT_CACHE_CLEARING,
            $targetStoreName,
        );

        $defaultStoreFlushed = false;

        $this->components->task(
            'Flush default cache store',
            function () use (&$defaultStoreFlushed): bool {
                return $defaultStoreFlushed = $this->flushDefaultCacheStore();
            },
        );

        $this->components->task(
            'Flush real-time facades',
            fn () => $this->flushFacades(),
        );

        if ($defaultStoreFlushed === false) {
            $this->displayCacheClearFailure();

            return self::FAILURE;
        }

        $xeCachesFlushed = false;
        $this->components->task(
            'Flush XE caches',
            function () use (&$xeCachesFlushed): bool {
                return $xeCachesFlushed = $this->flushXeCaches();
            },
        );

        if (! $xeCachesFlushed) {
            $this->displayCacheClearFailure();

            return self::FAILURE;
        }

        $this->dispatchCacheEvent(
            self::EVENT_CACHE_CLEARED,
            $targetStoreName,
        );

        $this->components->task(
            'Reset runtime file caches',
            fn () => $this->resetRuntimeFileCaches(),
        );

        $this->displayCacheClearResult();

        return self::SUCCESS;
    }

    /**
     * XE가 별도로 사용하는 캐시 store와 interception proxy cache를 정리한다.
     */
    private function flushXeCaches(): bool
    {
        foreach ($this->resolveXeCacheStores() as $storeName) {
            if (! $this->flushXeCacheStore($storeName)) {
                return false;
            }
        }

        if ($this->shouldSkipProxyCache()) {
            return true;
        }

        $this->interceptionHandler->clearProxies();

        return true;
    }

    /**
     * 명령 인자에서 대상 cache store 이름을 읽는다.
     */
    private function resolveTargetStoreName(): ?string
    {
        $storeName = $this->argument('store');

        if ($storeName === null) {
            return null;
        }

        return (string) $storeName;
    }

    /**
     * Laravel cache:clear 이벤트를 기존 명령과 같은 payload로 발생시킨다.
     */
    private function dispatchCacheEvent(string $eventName, ?string $storeName): void
    {
        $this->laravel->make('events')->dispatch($eventName, [
            $storeName,
            $this->tags(),
        ]);
    }

    /**
     * 상위 ClearCommand가 해석하는 기본 cache store를 비운다.
     */
    private function flushDefaultCacheStore(): bool
    {
        return $this->cache()->flush();
    }

    /**
     * store 인자가 지정되면 XE 기본 store 중 일치하는 항목만 정리한다.
     */
    private function resolveXeCacheStores(): array
    {
        $storeName = $this->resolveTargetStoreName();

        if ($storeName === null) {
            return self::XE_CACHE_STORES;
        }

        // 지정된 store 인자가 XE 기본 cache store 목록에 포함될 때만 추가 정리 대상으로 삼는다.
        $matchedXeCacheStores = array_intersect(
            self::XE_CACHE_STORES,
            explode(',', $storeName),
        );

        return array_values($matchedXeCacheStores);
    }

    /**
     * 지정한 XE cache store를 이벤트와 함께 정리한다.
     */
    private function flushXeCacheStore(string $storeName): bool
    {
        $this->dispatchCacheEvent(
            self::EVENT_CACHE_CLEARING,
            $storeName,
        );

        /** @var Repository $repository */
        $repository = $this->cache->store($storeName);

        if (! $repository->flush()) {
            return false;
        }

        $this->dispatchCacheEvent(
            self::EVENT_CACHE_CLEARED,
            $storeName,
        );

        return true;
    }

    /**
     * 명령 옵션에 따라 interception proxy cache 정리를 생략할지 판단한다.
     */
    private function shouldSkipProxyCache(): bool
    {
        return (bool) $this->option('except-proxy');
    }

    /**
     * PHP가 보관한 opcode/stat cache를 비워 이후 파일 변경을 즉시 반영한다.
     */
    private function resetRuntimeFileCaches(): void
    {
        if (function_exists('opcache_reset')) {
            opcache_reset();
        }

        clearstatcache();
    }

    /**
     * cache:clear 확장 명령의 완료 메시지를 출력한다.
     */
    private function displayCacheClearResult(): void
    {
        $this->components->info(
            'Cache cleared successfully. XE cache has also been cleared.',
        );
    }

    /**
     * Laravel 기본 cache store 정리에 실패했을 때 표준 실패 메시지를 출력한다.
     */
    private function displayCacheClearFailure(): void
    {
        $this->components->error(
            'Failed to clear cache. Make sure you have the appropriate permissions.',
        );
    }
}
