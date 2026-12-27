<?php

/**
 * Class TranslationTest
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

use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;
use Xpressengine\Presenter\Html\Tags\Translation;

/**
 * Class TranslationTest
 *
 * @category    Frontend
 * @package     Xpressengine\Tests\Frontend
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class TranslationTest extends TestCase
{
    public function test_output_uses_hex_encoded_json(): void
    {
        new Translation('frontend.dangerous');

        $output = Translation::output();

        $this->assertStringNotContainsString('</script>', $output);
        $this->assertStringContainsString('\u003C', $output);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Translation::init();

        $container = new Application(dirname(__DIR__, 3));
        $container->instance(
            \Xpressengine\Translation\Translator::class,
            new FakeTranslator,
        );

        Facade::setFacadeApplication($container);
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);

        parent::tearDown();
    }
}

/**
 * Class FakeTranslator
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Frontend
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class FakeTranslator
{
    /**
     * @return array<int, string>
     */
    public function getLocales(): array
    {
        return ['en'];
    }

    public function getFallbackLocale(): string
    {
        return 'en';
    }

    public function getLocaleText(string $code): string
    {
        return 'English';
    }

    public function getOriginalLine(string $key): string
    {
        return '</script><script>alert(1)</script>';
    }
}
