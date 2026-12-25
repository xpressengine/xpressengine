<?php

/**
 * Class SkinFilePathTest
 *
 * @category    Skin
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\Skin;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Xpressengine\Skin\Values\SkinFilePath;

/**
 * Class SkinFilePathTest
 *
 * @category    Skin
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SkinFilePathTest extends TestCase
{
    public function test_from_string_returns_trimmed_php_view_file_path(): void
    {
        $value = SkinFilePath::fromString('  skins/board/list.php  ');

        $this->assertSame('skins/board/list.php', $value->value());
        $this->assertSame('skins/board/list.php', (string) $value);
    }

    public function test_from_string_throws_when_file_path_is_empty(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Skin file path is not defined.');

        SkinFilePath::fromString(' ');
    }

    public function test_from_string_throws_when_file_path_contains_null_bytes(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Skin file path contains null bytes.');

        SkinFilePath::fromString("skins/\0board/list.php");
    }

    public function test_from_string_throws_when_file_path_uses_stream_wrappers(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Skin file path cannot use stream wrappers.');

        SkinFilePath::fromString('php://filter/resource=skins/board/list.php');
    }

    public function test_rejects_parent_traversal_in_file_paths(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Skin file path cannot contain parent traversal segments.');

        SkinFilePath::fromString('skins/../secrets/list.php');
    }

    public function test_from_string_throws_when_file_path_is_unix_absolute(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Skin file path must be relative.');

        SkinFilePath::fromString('/tmp/skin/list.php');
    }

    public function test_from_string_throws_when_file_path_is_windows_absolute(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Skin file path must be relative.');

        SkinFilePath::fromString('C:\\tmp\\skin\\list.php');
    }

    public function test_reject_non_php_skin_path(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Skin file path must point to a PHP view file.');

        SkinFilePath::fromString('skins/board/list.blade.php.txt');
    }
}
