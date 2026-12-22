<?php

/**
 * Class RequestTest
 *
 * @category    Unit
 * @package     Tests\Unit\Http
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Tests\Unit\Http;

use Illuminate\Config\Repository as ConfigRepository;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request as SymfonyRequest;
use Xpressengine\Http\Request;

/**
 * Class RequestTest
 *
 * @category    Unit
 * @package     Tests\Unit\Http
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
final class RequestTest extends TestCase
{
    public function testOriginInputKeepsInitialSnapshotAfterRequestMutation(): void
    {
        $request = Request::createFromBase(
            SymfonyRequest::create('/ko/example', 'POST', ['title' => 'initial']),
        );

        $request->merge(['title' => 'changed']);

        self::assertSame('changed', $request->input('title'));
        self::assertSame('initial', $request->originInput('title'));
    }

    public function testManageRequestIsFalseWithoutConfig(): void
    {
        $request = Request::createFromBase(SymfonyRequest::create('/settings', 'GET'));

        self::assertFalse($request->isManageRequest());
    }

    public function testIsManageRequestUsesConfiguredSettingsPrefix(): void
    {
        $request = Request::createFromBase(SymfonyRequest::create('/settings/users', 'GET'));
        $request->setConfig(new ConfigRepository([
            'xe.routing.settingsPrefix' => 'settings',
        ]));

        self::assertTrue($request->isManageRequest());
    }

    public function testPathOmitsLocaleSegmentWhenEnabled(): void
    {
        $request = Request::createFromBase(SymfonyRequest::create('/ko/users/profile', 'GET'));
        $request->enableLocaleSegment();

        self::assertSame('ko/users/profile', $request->rawPath());
        self::assertSame('users/profile', $request->path());
        self::assertSame('ko', $request->getLocale());
    }

    public function testDefaultMobileResolverReturnsFalse(): void
    {
        $request = Request::createFromBase(SymfonyRequest::create('/sample', 'GET'));

        self::assertFalse($request->isMobile());
        self::assertFalse($request->isMobileByAgent());
    }
}
