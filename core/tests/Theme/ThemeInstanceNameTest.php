<?php

/**
 * Class ThemeInstanceNameTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Theme
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\Theme;

use PHPUnit\Framework\TestCase;
use Xpressengine\Theme\Values\ThemeInstanceName;

final class ThemeInstanceNameTest extends TestCase
{
    public function test_paths_preserve_the_stored_name_without_duplicating_the_prefix(): void
    {
        $name = 'theme.settings.theme/pluginA@blue.0';
        $id = ThemeInstanceName::instanceId('theme/pluginA@blue', 0);

        self::assertSame('theme/pluginA@blue.0', $id);
        self::assertSame($name, ThemeInstanceName::fromPath($id));
        self::assertSame($name, ThemeInstanceName::fromPath(['theme/pluginA@blue', '0']));
        self::assertSame($name, ThemeInstanceName::normalize($name));
    }

    public function test_nested_setting_keys_match_for_public_ids_and_storage_names(): void
    {
        $id = ThemeInstanceName::instanceId('theme/pluginA@blue', '12');
        $name = ThemeInstanceName::resolve($id);
        $key = 'theme.settings.theme/pluginA@blue.12.menu.primary';

        self::assertSame($key, ThemeInstanceName::valueKey($id, 'menu.primary'));
        self::assertSame($key, ThemeInstanceName::valueKey($name, ['menu', 'primary']));
    }

    public function test_only_the_zero_instance_is_the_default(): void
    {
        self::assertTrue(ThemeInstanceName::isDefault('theme/pluginA@blue.0'));
        self::assertFalse(ThemeInstanceName::isDefault('theme/pluginA@blue.1'));
        self::assertFalse(ThemeInstanceName::isDefault('theme/pluginA@blue.10'));
        self::assertFalse(ThemeInstanceName::isDefault('theme/pluginA@blue'));
    }

    public function test_sequence_uses_only_a_trailing_numeric_instance_suffix(): void
    {
        $name = 'theme.settings.theme/pluginA@blue';

        self::assertSame(0, ThemeInstanceName::nextSequence($name));
        self::assertSame(1, ThemeInstanceName::nextSequence($name.'.0'));
        self::assertSame(4, ThemeInstanceName::nextSequence($name.'.3'));
        self::assertSame(11, ThemeInstanceName::nextSequence($name.'.10'));
        self::assertSame(0, ThemeInstanceName::nextSequence($name.'.3.menu'));
    }
}
