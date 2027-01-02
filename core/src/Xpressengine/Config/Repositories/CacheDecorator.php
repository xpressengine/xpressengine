<?php

/**
 * Class CacheDecorator
 *
 * @category    Config
 * @package     Xpressengine\Config\Repositories
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Config\Repositories;

use Illuminate\Contracts\Cache\Repository as CacheContract;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Psr\SimpleCache\InvalidArgumentException;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Config\ConfigRepository;

/**
 * Class CacheDecorator
 *
 * 저장소를 wrapping 하여 cache 에 있는 정보는
 * 저장소에 요청되지 않고 cache 에서 반환 되도록 함
 *
 * @category    Config
 * @package     Xpressengine\Config
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class CacheDecorator implements ConfigRepository
{
    /**
     * repository instance
     *
     * @var ConfigRepository
     */
    protected $repo;

    /**
     * cache instance
     *
     * @var CacheContract
     */
    protected $cache;

    /**
     * expire time
     *
     * @var int
     */
    protected $seconds;

    /**
     * Prefix for cache key
     *
     * @var string
     */
    protected $prefix = 'config';

    /**
     * memory cache
     *
     * @var array
     */
    protected $bag = [];

    /**
     * create instance
     *
     * @param ConfigRepository $repo repository instance
     * @param CacheContract $cache cache instance
     * @param int $seconds expire time
     */
    public function __construct(ConfigRepository $repo, CacheContract $cache, int $seconds = 3_600)
    {
        $this->repo = $repo;
        $this->cache = $cache;
        $this->seconds = $seconds;
    }

    /**
     * search getter
     *
     * @param string $siteKey site key
     * @param string $name the name
     *
     * @return ConfigEntity|null
     *
     * @throws InvalidArgumentException
     */
    public function find($siteKey, $name)
    {
        if ($this->repo instanceof DatabaseRepository && $this->repo->inTransaction()) {
            return $this->repo->find($siteKey, $name);
        }

        $data = $this->getData($siteKey, $this->getHead($name));

        return Arr::first($data, static function ($item, $idx) use ($name) {
            return $item->name === $name;
        });
    }

    /**
     * search ancestors getter
     *
     * @param string $siteKey site key
     * @param string $name the name
     *
     * @return array
     *
     * @throws InvalidArgumentException
     */
    public function fetchAncestor($siteKey, $name)
    {
        if ($this->repo instanceof DatabaseRepository && $this->repo->inTransaction()) {
            return $this->repo->fetchAncestor($siteKey, $name);
        }

        $data = $this->getData($siteKey, $this->getHead($name));

        return Arr::where($data, static function ($item, $idx) use ($name) {
            return Str::startsWith($name, $item->name.'.') && $name !== $item->name;
        });
    }

    /**
     * search descendants getter
     *
     * @param string $siteKey site key
     * @param string $name the name
     *
     * @return array
     *
     * @throws InvalidArgumentException
     */
    public function fetchDescendant($siteKey, $name)
    {
        if ($this->repo instanceof DatabaseRepository && $this->repo->inTransaction()) {
            return $this->repo->fetchDescendant($siteKey, $name);
        }

        $data = $this->getData($siteKey, $this->getHead($name));

        return Arr::where($data, static function ($item, $idx) use ($name) {
            return Str::startsWith($item->name, $name.'.') && $name !== $item->name;
        });
    }

    /**
     * save
     *
     * @param ConfigEntity $config config object
     *
     * @return ConfigEntity
     */
    public function save(ConfigEntity $config)
    {
        $saved = $this->repo->save($config);
        $this->erase($config->site_key, $config->name);

        return $saved;
    }

    /**
     * clear all just descendants vars
     *
     * @param ConfigEntity $config config object
     * @param array $excepts target to the except
     *
     * @return void
     */
    public function clearLike(ConfigEntity $config, $excepts = [])
    {
        $this->repo->clearLike($config, $excepts);
        $this->erase($config->site_key, $config->name);
    }

    /**
     * remove
     *
     * @param string $siteKey site key
     * @param string $name the name
     *
     * @return void
     */
    public function remove($siteKey, $name)
    {
        $this->repo->remove($siteKey, $name);
        $this->erase($siteKey, $name);
    }

    /**
     * Parent Changing with descendant
     *
     * @param ConfigEntity $config config object
     * @param string $to to config prefix
     *
     * @return void
     */
    public function foster(ConfigEntity $config, $to)
    {
        $from = $config->name;
        $this->repo->foster($config, $to);
        $this->erase($config->site_key, $from);
        $this->erase($config->site_key, $to);
    }

    /**
     * affiliated to another config
     *
     * @param ConfigEntity $config config object
     * @param string $to parent name
     *
     * @return void
     */
    public function affiliate(ConfigEntity $config, $to)
    {
        $from = $config->name;
        $this->repo->affiliate($config, $to);
        $this->erase($config->site_key, $from);
        $this->erase($config->site_key, $to);
    }

    /**
     * get cached data
     *
     * @param string $siteKey site key
     * @param string $head root name
     *
     * @return array
     *
     * @throws InvalidArgumentException
     */
    protected function getData($siteKey, $head)
    {
        $key = $this->makeKey($siteKey, $head);

        // Publish the generation before reading the database. A concurrent
        // invalidation detaches any late fill, even if the key is evicted.
        $generationKey = $this->getCacheKey($key).':generation';
        $generation = $this->cache->get($generationKey);

        if ($generation === null) {
            $generation = bin2hex(random_bytes(16));
            $this->cache->put($generationKey, $generation, $this->seconds);
        }

        if (($this->bag[$key]['generation'] ?? null) !== $generation) {
            $cacheKey = $this->getCacheKey($key).':'.$generation;
            $data = $this->cache->get($cacheKey);

            if ($data === null) {
                $config = $this->repo->find($siteKey, $head);

                if ($config === null) {
                    return [];
                }

                $descendant = $this->repo->fetchDescendant($siteKey, $head);
                $data = array_merge([$config], $descendant);

                $this->cache->put($cacheKey, $data, $this->seconds);
            }

            $this->bag[$key] = ['generation' => $generation, 'data' => $data];
        }

        return $this->bag[$key]['data'];
    }

    /**
     * Remove cache data
     *
     * @param string $siteKey site key
     * @param string $name config name
     *
     * @return void
     */
    protected function erase($siteKey, $name)
    {
        $key = $this->makeKey($siteKey, $this->getHead($name));
        $invalidate = function () use ($key): void {
            unset($this->bag[$key]);
            $this->cache->forget($this->getCacheKey($key).':generation');
        };

        if ($this->repo instanceof DatabaseRepository && $this->repo->inTransaction()) {
            $this->repo->afterCommit($invalidate);
        } else {
            $invalidate();
        }
    }

    /**
     * Make key by combination of site key and config name
     *
     * @param string $siteKey site key
     * @param string $name config name
     *
     * @return string
     */
    protected function makeKey($siteKey, $name)
    {
        return $siteKey.':'.$name;
    }

    /**
     * String for cache key
     *
     * @param string $keyword keyword
     *
     * @return string
     */
    protected function getCacheKey($keyword)
    {
        return $this->prefix.'@'.$keyword;
    }

    /**
     * parse name to head and segments
     *
     * @param string $name the name
     *
     * @return string
     */
    private function getHead($name)
    {
        $segments = explode('.', $name);

        return reset($segments);
    }
}
