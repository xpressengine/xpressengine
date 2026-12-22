<?php

namespace Xpressengine\Tests\Menu;

use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Events\Dispatcher;
use Mockery;
use PHPUnit\Framework\TestCase;
use Xpressengine\Menu\Models\MenuItem;
use Xpressengine\Menu\Repositories\IdentifierGenerator;
use Xpressengine\Menu\Repositories\MenuItemRepository;
use Xpressengine\Menu\Repositories\MenuRepository;

class MenuRepositoryCacheTest extends TestCase
{
    private $previousContainer;
    private $cache;

    protected function setUp(): void
    {
        parent::setUp();
        $this->previousContainer = Container::getInstance();
        $container = new Container;
        $this->cache = new class {
            public Repository $local;
            public array $persistentMap;
            public function __construct()
            {
                $this->local = new Repository(new ArrayStore);
                $this->persistentMap = ['xemenu_cache_key_map' => array_fill(0, 5000, 'historical-url')];
            }
            public function store($name)
            {
                if ($name !== 'array') {
                    throw new \LogicException('Menu cache must not consult persistent stores.');
                }
                return $this->local;
            }
        };
        $container->instance('cache', $this->cache);
        Container::setInstance($container);
    }

    protected function tearDown(): void
    {
        Container::setInstance($this->previousContainer);
        Mockery::close();
        parent::tearDown();
    }

    public function testReadsRemainLocalAndMenuMutationsInvalidateBothRepositories(): void
    {
        $generator = Mockery::mock(IdentifierGenerator::class);
        $menus = new MenuRepository($generator);
        $items = new MenuItemRepository($generator, new Dispatcher);
        $model = new class extends Model {
            protected $guarded = [];
            public function update(array $attributes = [], array $options = [])
            {
                $this->fill($attributes);
                return true;
            }
        };
        $model->title = 'before';
        $calls = 0;
        $read = function () use ($model, &$calls) {
            ++$calls;
            return $model->title;
        };
        $persistent = $this->cache->persistentMap;
        foreach ([$menus, $items] as $repository) {
            $this->assertSame('before', $repository->cacheCall('title', ['main'], $read));
            $this->assertSame('before', $repository->cacheCall('title', ['main'], $read));
        }
        $this->assertSame(2, $calls);
        $menus->update($model, ['title' => 'after-menu']);
        $this->assertSame('after-menu', $items->cacheCall('title', ['main'], $read));
        $this->assertSame('after-menu', $menus->cacheCall('title', ['main'], $read));
        $items->update($model, ['title' => 'after-item']);
        $this->assertSame('after-item', $menus->cacheCall('title', ['main'], $read));
        $this->assertSame(5, $calls);
        $this->assertSame($persistent, $this->cache->persistentMap);
        $graph = new class {
            public function __serialize(): array
            {
                throw new \LogicException('Request-local graphs must not be serialized.');
            }
        };
        $this->assertSame($graph, $menus->cacheCall('graph', [], fn() => $graph));
        $this->assertSame($graph, $menus->cacheCall('graph', [], fn() => null));
    }

    public function testExternalDomainLinksCannotMatchLocalMenuRoutes(): void
    {
        $items = new class(Mockery::mock(IdentifierGenerator::class), new Dispatcher) extends MenuItemRepository {
            protected function fetchByUrlPath(string $urlPath, array $with = [])
            {
                return collect([
                    (new MenuItem)->forceFill(['id' => 'external', 'url' => 'https://other.test/news']),
                    (new MenuItem)->forceFill(['id' => 'local', 'url' => '/news']),
                ]);
            }
        };
        $this->assertSame(['local'], array_values($items->fetchByUrl('https://example.test/news')->pluck('id')->all()));
    }
}
