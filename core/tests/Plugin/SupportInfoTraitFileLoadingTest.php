<?php

/**
 * Class SupportInfoTraitFileLoadingTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\Plugin;

use Illuminate\Foundation\Application;
use PHPUnit\Framework\TestCase;
use Xpressengine\Skin\Constructs\GenericSkin as BaseGenericSkin;

/**
 * Class SupportInfoTraitFileLoadingTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SupportInfoTraitFileLoadingTest extends TestCase
{
    public function test_inherited_info_loads_legacy_file(): void
    {
        self::assertSame(
            [
                'support' => [
                    'mobile' => true,
                    'desktop' => true,
                ],
            ],
            LegacyInfoFileSkin::info(),
        );
    }

    public function test_empty_info_array_loads_info_php(): void
    {
        LegacyDeclaredInfoFileSkin::seedInfo([]);

        self::assertSame(
            [
                'support' => [
                    'mobile' => true,
                    'desktop' => true,
                ],
            ],
            LegacyDeclaredInfoFileSkin::info(),
        );
    }

    public function test_null_info_loads_info_php(): void
    {
        LegacyDeclaredInfoFileSkin::seedNullableInfo(null);

        self::assertSame(
            [
                'support' => [
                    'mobile' => true,
                    'desktop' => true,
                ],
            ],
            LegacyDeclaredInfoFileSkin::info(),
        );
    }

    protected function setUp(): void
    {
        parent::setUp();

        $basePath = dirname(__DIR__, 3);
        $app = new Application($basePath);
        $app->instance('path.plugins', __DIR__.'/fixtures');
        Application::setInstance($app);
    }

    protected function tearDown(): void
    {
        Application::setInstance(null);

        parent::tearDown();
    }
}

/**
 * Class LegacyInfoFileSkin
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class LegacyInfoFileSkin extends BaseGenericSkin
{
    protected static $path = 'legacy-skin';
}

/**
 * Class LegacyDeclaredInfoFileSkin
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class LegacyDeclaredInfoFileSkin extends BaseGenericSkin
{
    protected static $path = 'legacy-skin';

    protected static $info = [];

    /**
     * @param array<string, mixed> $info
     */
    public static function seedInfo(array $info): void
    {
        self::$info = $info;
    }

    public static function seedNullableInfo(?array $info): void
    {
        self::$info = $info;
    }
}
