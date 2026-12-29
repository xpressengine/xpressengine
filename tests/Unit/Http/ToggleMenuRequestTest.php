<?php

/**
 * Class ToggleMenuRequestTest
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

use App\Http\Requests\ToggleMenu\ToggleMenuIndexRequest;
use App\Http\Requests\ToggleMenu\ToggleMenuSettingRequest;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request as SymfonyRequest;

/**
 * Class ToggleMenuRequestTest
 *
 * @category    Unit
 * @package     Tests\Unit\Http
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ToggleMenuRequestTest extends TestCase
{
    public function test_normalizes_toggle_menu_context(): void
    {
        $request = ToggleMenuIndexRequest::createFromBase(
            SymfonyRequest::create(
                '/toggleMenu',
                'GET',
                [
                    'type' => 'user',
                    'instanceId' => 'profile',
                    'id' => 'member-1',
                ],
            ),
        );

        self::assertSame('user', $request->targetType());
        self::assertSame('profile', $request->instanceId());
        self::assertSame('member-1', $request->identifier());
    }

    public function test_normalizes_toggle_menu_settings(): void
    {
        $request = ToggleMenuSettingRequest::createFromBase(
            SymfonyRequest::create(
                '/settings/toggleMenu/setting',
                'POST',
                [
                    'type' => 'user',
                    'instanceId' => 'profile',
                    'items' => [
                        'profile',
                        12,
                        [
                            'invalid',
                        ],
                    ],
                    'inherit' => '1',
                    'redirect' => '/settings/menu',
                ],
            ),
        );

        self::assertSame('user', $request->targetType());
        self::assertSame('profile', $request->instanceId());

        self::assertSame(
            [
                'profile',
                '12',
            ],
            $request->activatedItemKeys(),
        );

        self::assertTrue($request->shouldInheritActivation());
        self::assertSame('/settings/menu', $request->redirectTo());
    }
}
