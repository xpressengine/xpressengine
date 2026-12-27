<?php

/**
 * Class ExceptionCompatibilityTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Support;

use Error;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Xpressengine\Support\Exceptions\HttpXpressengineException;
use Xpressengine\Support\Exceptions\XpressengineException;

/**
 * Class ExceptionCompatibilityTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ExceptionCompatibilityTest extends TestCase
{
    public function test_interpolates_http_message_and_keeps_cause(): void
    {
        $cause = new RuntimeException('offline');

        $error = new class([
            'plugin' => 'news',
        ], 503, $cause, ['Retry-After' => '30'], 42) extends HttpXpressengineException
        {
            protected $message = 'Unavailable: :plugin';
        };

        $this->assertSame('Unavailable: news', $error->getMessage());
        $this->assertSame(503, $error->getStatusCode());
        $this->assertSame(['Retry-After' => '30'], $error->getHeaders());
        $this->assertSame(42, $error->getCode());
        $this->assertSame($cause, $error->getPrevious());
    }

    public function test_inherited_message_factory_preserves_the_exception_type(): void
    {
        $prototype = new class extends XpressengineException
        {
        };
        $cause = new RuntimeException('original');
        $error = $prototype::withMessage('Missing :plugin', ['plugin' => 'news'], 17, $cause);

        self::assertSame($prototype::class, $error::class);
        self::assertSame('Missing news', $error->getMessage());
        self::assertSame(17, $error->getCode());
        self::assertSame($cause, $error->getPrevious());
    }

    public function test_custom_message_preserves_cause_and_headers(): void
    {
        $cause = new Error('offline');

        $error = HttpXpressengineException::withMessage(
            ':pluginName (:plugin)',
            [
                'plugin' => 'news',
                'pluginName' => 'News',
            ],
            17,
            $cause,
            ['Allow' => 'GET'],
            405,
        );

        $this->assertSame('News (news)', $error->getMessage());
        $this->assertSame(405, $error->getStatusCode());
        $this->assertSame(['Allow' => 'GET'], $error->getHeaders());
        $this->assertSame(17, $error->getCode());
        $this->assertSame($cause, $error->getPrevious());

        $base = XpressengineException::withMessage('Missing :plugin', ['plugin' => 'news']);

        $this->assertSame('Missing news', $base->getMessage());
        $this->assertSame(['plugin' => 'news'], $base->getArgs());
    }
}
