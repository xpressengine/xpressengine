<?php

/**
 * Class RouteTest
 *
 * @category    Frontend
 * @package     Xpressengine\Tests\Frontend
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\Frontend;

use PHPUnit\Framework\TestCase;
use Xpressengine\Presenter\Html\Tags\Route;

/**
 * Class RouteTest
 *
 * @category    Frontend
 * @package     Xpressengine\Tests\Frontend
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class RouteTest extends TestCase
{
    public function test_output_uses_hex_encoded_json(): void
    {
        new Route(
            'dangerous.route',
            [
                'uri' => '/post/{id}',
                'methods' => [
                    'GET',
                ],
                'params' => [
                    'id' => '</script><script>alert(1)</script>',
                ],
            ],
        );

        $output = Route::output();

        $this->assertStringNotContainsString('</script>', $output);
        $this->assertStringContainsString('\u003C', $output);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Route::init();
    }
}
