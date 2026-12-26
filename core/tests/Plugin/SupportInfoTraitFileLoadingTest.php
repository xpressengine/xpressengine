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
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Xpressengine\Skin\Constructs\GenericSkin as BaseGenericSkin;
use Xpressengine\Theme\Constructs\GenericTheme;
use Xpressengine\Widget\Constructs\AbstractWidget;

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
    public function test_component_without_a_path_uses_the_plugin_directory(): void
    {
        $component = new class
        {
            use \Xpressengine\Plugin\SupportInfoTrait;
        };

        self::assertSame('core/tests/Plugin/fixtures', str_replace('\\', '/', $component::getPath()));
    }

    public function test_missing_file_returns_the_callers_default_without_caching_it(): void
    {
        $component = new class
        {
            use \Xpressengine\Plugin\SupportInfoTrait;

            protected static string $path = 'no-such-component';
        };

        self::assertFalse($component::info('support.mobile', false));
        self::assertSame([], $component::info('setting', []));
        self::assertSame('fallback', $component::info(null, 'fallback'));
        self::assertNull($component::info());
    }

    public function test_declared_settings_can_override_cached_file_and_revert_to_it(): void
    {
        LegacyDeclaredInfoFileSkin::seedInfo([]);

        try {
            self::assertTrue(LegacyDeclaredInfoFileSkin::info('support.mobile'));
            LegacyDeclaredInfoFileSkin::seedInfo(['support' => ['mobile' => false]]);
            self::assertFalse(LegacyDeclaredInfoFileSkin::info('support.mobile', true));
            LegacyDeclaredInfoFileSkin::seedNullableInfo(null);
            self::assertTrue(LegacyDeclaredInfoFileSkin::info('support.mobile'));
        } finally {
            LegacyDeclaredInfoFileSkin::seedInfo([]);
        }
    }

    /**
     * @return iterable<string, array{class-string<LegacyInfoFileSkin|LegacyInfoFileTheme|LegacyInfoFileWidget>}>
     */
    public static function legacyComponents(): iterable
    {
        yield 'skin' => [LegacyInfoFileSkin::class];
        yield 'theme' => [LegacyInfoFileTheme::class];
        yield 'widget' => [LegacyInfoFileWidget::class];
    }

    /**
     * @param class-string<LegacyInfoFileSkin|LegacyInfoFileTheme|LegacyInfoFileWidget> $component
     */
    #[DataProvider('legacyComponents')]
    public function test_inherited_slot_remains_writable_without_shadowing_file_metadata(string $component): void
    {
        $legacy = ['support' => ['mobile' => false]];
        $slot = &$component::infoSlot();
        $previous = $slot;

        try {
            $slot = $legacy;
            self::assertTrue($component::info('support.mobile'));
            self::assertSame('fallback', $component::info('setting', 'fallback'));
            self::assertSame($legacy, $component::infoSlot());
        } finally {
            $slot = $previous;
        }
    }

    public function test_sibling_skin_without_a_file_does_not_reuse_cached_metadata(): void
    {
        self::assertTrue(LegacyInfoFileSkin::info('support.desktop'));
        self::assertSame('missing', MissingInfoFileSkin::info(null, 'missing'));
        self::assertTrue(LegacyInfoFileSkin::info('support.mobile'));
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
    use ReadsLegacyInfoSlot;

    /**
     * @var string
     */
    protected static $path = 'legacy-skin';
}

trait ReadsLegacyInfoSlot
{
    /**
     * @return array<string, mixed>|null
     */
    public static function &infoSlot(): ?array
    {
        return self::$info;
    }
}

final class MissingInfoFileSkin extends BaseGenericSkin
{
    protected static $path = 'no-such-component';
}

final class LegacyInfoFileTheme extends GenericTheme
{
    use ReadsLegacyInfoSlot;

    /**
     * @var string
     */
    protected static $path = 'legacy-skin';
}

final class LegacyInfoFileWidget extends AbstractWidget
{
    use ReadsLegacyInfoSlot;

    /**
     * @var string
     */
    protected static $path = 'legacy-skin';

    public function render(): string
    {
        return '';
    }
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

    /**
     * @var array<string, mixed>|null
     */
    protected static $info = [];

    /**
     * @param array<string, mixed> $info
     */
    public static function seedInfo(array $info): void
    {
        self::$info = $info;
    }

    /**
     * @param array<string, mixed>|null $info
     */
    public static function seedNullableInfo(?array $info): void
    {
        self::$info = $info;
    }
}
