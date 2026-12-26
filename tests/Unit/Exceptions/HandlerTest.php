<?php

/**
 * Class HandlerTest
 *
 * @category    Unit
 * @package     Tests\Unit\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Tests\Unit\Exceptions;

use App\Exceptions\Handler;
use Illuminate\Container\Container;
use Illuminate\Http\Request;
use PHPUnit\Framework\TestCase;
use ReflectionException;
use ReflectionMethod;

/**
 * Class HandlerTest
 *
 * @category    Unit
 * @package     Tests\Unit\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class HandlerTest extends TestCase
{
    public function test_back_navigation_uses_home_for_matching_paths(): void
    {
        $request = Request::create(
            uri: 'https://example.com/errors/404',
            method: 'GET',
            server: [
                'HTTP_REFERER' => 'https://example.com/errors/404?from=loop',
            ],
        );

        self::assertSame(
            [
                'url' => 'https://example.com',
                'useHomeLabel' => true,
            ],
            $this->resolveErrorBackNavigation($request),
        );
    }

    public function test_different_paths_use_previous_url(): void
    {
        $request = Request::create(
            uri: 'https://example.com/errors/500',
            method: 'GET',
            server: [
                'HTTP_REFERER' => 'https://example.com/settings/users',
            ],
        );

        self::assertSame(
            [
                'url' => 'https://example.com/settings/users',
                'useHomeLabel' => false,
            ],
            $this->resolveErrorBackNavigation($request),
        );
    }

    public function test_missing_previous_url_falls_back_to_home(): void
    {
        $request = Request::create('https://example.com/errors/403', 'GET');

        self::assertSame(
            [
                'url' => 'https://example.com',
                'useHomeLabel' => true,
            ],
            $this->resolveErrorBackNavigation($request),
        );
    }

    /**
     * @return array{
     *     url: string,
     *     useHomeLabel: bool
     * }
     *
     * @throws ReflectionException
     */
    private function resolveErrorBackNavigation(Request $request): array
    {
        $handler = new Handler(new Container());
        $method = new ReflectionMethod($handler, 'resolveErrorBackNavigation');

        /** @var array{url: string, useHomeLabel: bool} $result */
        $result = $method->invoke($handler, $request);

        return $result;
    }
}
