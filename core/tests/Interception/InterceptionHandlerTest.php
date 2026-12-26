<?php

/**
 * Class InterceptionHandlerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Interception
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Interception;

use PHPUnit\Framework\TestCase;
use Xpressengine\Interception\Advisor\AdvisorRegistry;
use Xpressengine\Interception\AdvisorChainExecutor;
use Xpressengine\Interception\Exceptions\DuplicateAdvisorNameException;
use Xpressengine\Interception\InterceptionHandler;
use Xpressengine\Interception\Proxy\Loaders\EvalLoader;
use Xpressengine\Interception\Proxy\Pipes\ClassPipe;
use Xpressengine\Interception\Proxy\Pipes\MethodDefinitionPipe;
use Xpressengine\Interception\Proxy\ProxyGenerator;

/**
 * Class InterceptionHandlerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Interception
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class InterceptionHandlerTest extends TestCase
{
    private InterceptionHandler $handler;

    public function test_advisor_names_are_unique_across_pointcuts(): void
    {
        $advice = static fn ($next) => $next();
        $this->handler->addAdvisor('Document@insert', 'audit', $advice);

        $this->expectException(DuplicateAdvisorNameException::class);

        $this->handler->addAdvisor('Document@delete', 'audit', $advice);
    }

    public function test_pointcuts_scope_priority_and_forwarding(): void
    {
        $registry = $this->handler->getAdvisorCollection();
        $first = $this->handler->addAdvisor(
            'Document@insert',
            'first',
            static fn ($next, $id) => 'a'.$next($id),
        );

        $second = $this->handler->addAdvisor(
            ['Document@insert', 'Document@delete'],
            [
                'second' => [
                    'before' => [
                        'first',
                        'third',
                    ],
                ],
            ],
            static fn ($next, $id) => 'b'.$next($id + 1),
        );

        $third = $this->handler
            ->addAdvisor(
                'Document@delete',
                ['third' => 'first'],
                static fn ($next, $id) => 'c'.$next($id),
            );

        $insert = $registry->getAdvisorIterator('Document@insert');

        $this->assertSame(['first', 'second'], $insert->getAll());
        $this->assertSame($first, $insert->next());
        $this->assertSame($second, $insert->next());
        $this->assertNull($insert->next());

        $delete = $registry->getAdvisorIterator('Document@delete');

        $this->assertSame($third, $delete->next());
        $this->assertSame($second, $delete->next());
        $this->assertNull($delete->next());

        $origin = static fn ($method, $id) => $method.':'.$id;
        $chain = new AdvisorChainExecutor(
            'insert',
            $registry->getAdvisorIterator('Document@insert'),
        );

        $this->assertSame('abinsert:8', $chain->callProxy([7], $origin));

        $empty = new AdvisorChainExecutor(
            'read',
            $registry->getAdvisorIterator('Document@read'),
        );

        $this->assertSame('read:7', $empty->callProxy([7], $origin));
    }

    public function test_proxy_finds_advisors_added_before_alias(): void
    {
        $advisor = $this->handler->addAdvisor(
            'Document@insert',
            'audit',
            static fn ($next) => $next(),
        );

        $registry = $this->handler->getAdvisorCollection();

        $this->assertSame($advisor, $registry
            ->getAdvisorIterator('Document@insert')
            ->next());

        $proxy = $this->handler->proxy(HandlerTarget::class, 'Document');

        $this->assertTrue(is_subclass_of($proxy, HandlerTarget::class));
        $this->assertSame([HandlerTarget::class => $proxy], $this->handler->getProxyList());
        $this->assertSame(['Document' => HandlerTarget::class], $registry->getAliasList());

        foreach (['Document', HandlerTarget::class] as $name) {
            $iterator = $registry->getAdvisorIterator($name.'@insert');

            $this->assertSame($advisor, $iterator->next());
            $this->assertNull($iterator->next());
        }
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->handler = new InterceptionHandler(
            new AdvisorRegistry(),
            new ProxyGenerator(new EvalLoader(), [new ClassPipe(), new MethodDefinitionPipe()]),
        );
    }
}

/**
 * Class HandlerTarget
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Interception
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class HandlerTarget
{
    public function insert(int $id): int
    {
        return $id;
    }
}
