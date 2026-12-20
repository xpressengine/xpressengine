<?php

/**
 * Class SupportInfoTraitFileLoadingTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\Plugin;

use Illuminate\Foundation\Application;
use PHPUnit\Framework\TestCase;
use Xpressengine\Skin\Constructs\GenericSkin as BaseGenericSkin;

final class SupportInfoTraitFileLoadingTest extends TestCase
{
    public function testInheritedInfoSlotLoadsLegacyInfoFile(): void
    {
        self::assertSame([
            'support' => [
                'mobile' => true,
                'desktop' => true,
            ],
        ], LegacyInfoFileSkin::info());
    }

    public function testInfoPhpIsLoadedWhenDeclaredInfoIsEmptyArray(): void
    {
        LegacyDeclaredInfoFileSkin::seedInfo([]);

        self::assertSame([
            'support' => [
                'mobile' => true,
                'desktop' => true,
            ],
        ], LegacyDeclaredInfoFileSkin::info());
    }

    public function testInfoPhpIsLoadedWhenDeclaredInfoIsNull(): void
    {
        LegacyDeclaredInfoFileSkin::seedNullableInfo(null);

        self::assertSame([
            'support' => [
                'mobile' => true,
                'desktop' => true,
            ],
        ], LegacyDeclaredInfoFileSkin::info());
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

final class LegacyInfoFileSkin extends BaseGenericSkin
{
    protected static $path = 'legacy-skin';
}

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
