<?php

/**
 * Class RequestTest
 *
 * @category    Unit
 * @package     Tests\Unit\Http
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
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
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class RequestTest extends TestCase
{
    public function test_origin_input_keeps_initial_snapshot_after_request_mutation(): void
    {
        $request = Request::createFromBase(
            SymfonyRequest::create('/ko/example', 'POST', ['title' => 'initial']),
        );

        $request->merge(['title' => 'changed']);

        self::assertSame('changed', $request->input('title'));
        self::assertSame('initial', $request->originInput('title'));
    }

    public function test_manage_request_is_false_without_config(): void
    {
        $request = Request::createFromBase(SymfonyRequest::create('/settings', 'GET'));

        self::assertFalse($request->isManageRequest());
    }

    public function test_is_manage_request_uses_configured_settings_prefix(): void
    {
        $request = Request::createFromBase(SymfonyRequest::create('/settings/users', 'GET'));
        $request->setConfig(new ConfigRepository([
            'xe.routing.settingsPrefix' => 'settings',
        ]));

        self::assertTrue($request->isManageRequest());
    }

    public function test_path_omits_locale_segment_when_enabled(): void
    {
        $request = Request::createFromBase(SymfonyRequest::create('/ko/users/profile', 'GET'));
        $request->enableLocaleSegment();

        self::assertSame('ko/users/profile', $request->rawPath());
        self::assertSame('users/profile', $request->path());
        self::assertSame('ko', $request->getLocale());
    }

    public function test_default_mobile_resolver_returns_false(): void
    {
        $request = Request::createFromBase(SymfonyRequest::create('/sample', 'GET'));

        self::assertFalse($request->isMobile());
        self::assertFalse($request->isMobileByAgent());
    }
}
