<?php
/**
 * @author    XE Developers <developers@xpressengine.com>
 * @license   http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link      https://xpressengine.io
 */

namespace Xpressengine\Tests\Interception;

use Illuminate\Container\Container;
use PHPUnit\Framework\TestCase;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Config\ConfigVO;
use Xpressengine\Http\Request;
use Xpressengine\Interception\AdvisorCollection;
use Xpressengine\Interception\InterceptionHandler;
use Xpressengine\Interception\Proxy\Loader\EvalLoader;
use Xpressengine\Interception\Proxy\Pass\ClassPass;
use Xpressengine\Interception\Proxy\Pass\MethodDefinitionPass;
use Xpressengine\Interception\Proxy\ProxyGenerator;
use Xpressengine\Permission\Permission;
use Xpressengine\Settings\SettingsMenu;

class TypedProxyTest extends TestCase
{
    private $previousContainer;
    private $handler;

    protected function setUp(): void
    {
        parent::setUp();

        $this->previousContainer = Container::getInstance();
        $generator = new ProxyGenerator(new EvalLoader(), [new ClassPass(), new MethodDefinitionPass()]);
        $this->handler = new InterceptionHandler(new AdvisorCollection(), $generator);
        $container = new Container();
        $container->instance('xe.interception', $this->handler);
        Container::setInstance($container);
    }

    protected function tearDown(): void
    {
        Container::setInstance($this->previousContainer);
        parent::tearDown();
    }

    public function testConfigOffsetsCastValuesAndRevealInheritedValuesAfterRemoval()
    {
        $class = $this->handler->proxy(ConfigEntity::class);
        $config = new $class(['name' => 'site.board']);
        $config->setParent(new ConfigEntity(['name' => 'site', 'vars' => '{"enabled":true}']));

        $config['enabled'] = 'false';
        $this->assertTrue(isset($config['enabled']));
        $this->assertFalse($config['enabled']);
        unset($config['enabled']);
        $this->assertTrue($config['enabled']);

        $config['title'] = 'Board';
        unset($config['title']);
        $this->assertFalse(isset($config['title']));
        $this->assertNull($config['title']);
    }

    public function testPermissionOffsetsAreReadOnlyAndLookUpInheritedGrants()
    {
        $class = $this->handler->proxy(Permission::class);
        $permission = new $class(['name' => 'site.board', 'grants' => '{"edit":{"rating":"manager"}}']);
        $permission->addParent(new Permission(['name' => 'site', 'grants' => '{"read":{"rating":"guest"}}']));

        $permission['edit'] = ['rating' => 'guest'];
        unset($permission['edit']);

        $this->assertTrue(isset($permission['edit']));
        $this->assertSame(['rating' => 'manager'], $permission['edit']);
        $this->assertFalse(isset($permission['read']));
        $this->assertSame(['rating' => 'guest'], $permission['read']);
        $this->assertNull($permission['delete']);
    }

    public function testConfigJsonOmitsClosures()
    {
        $class = $this->handler->proxy(ConfigVO::class);
        $config = new $class(['enabled' => false, 'computed' => fn () => 'dynamic']);

        $this->assertSame(['enabled' => false], json_decode(json_encode($config), true));
    }

    public function testSettingsJsonPreservesChildKeysAndParentIds()
    {
        $class = $this->handler->proxy(SettingsMenu::class);
        $menu = new $class(['id' => 'site']);
        $menu->addChild(new $class(['id' => 'site.board']));

        $this->assertSame([
            'id' => 'site',
            'items' => [
                'site.board' => ['id' => 'site.board', 'parentId' => 'site', 'items' => []],
            ],
        ], json_decode(json_encode($menu), true));
    }

    public function testRequestLocaleUsesTheSegmentOnlyWhenPresentAndEnabled()
    {
        $class = $this->handler->proxy(Request::class);
        $request = $class::create('/ko/news/42');
        $this->assertSame($request->getDefaultLocale(), $request->getLocale());

        $request->enableLocaleSegment();
        $this->assertSame('ko', $request->getLocale());
        $this->assertTrue($request->is('admin/*', 'news/*'));

        $root = $class::create('/');
        $root->enableLocaleSegment();
        $this->assertSame($root->getDefaultLocale(), $root->getLocale());
    }
}
