<?php

/**
 * Class SkinFilePathTest
 *
 * @category    Skin
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\Skin;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Xpressengine\Skin\Values\SkinFilePath;

final class SkinFilePathTest extends TestCase
{
    public function testFromStringReturnsTrimmedPhpViewFilePath(): void
    {
        $value = SkinFilePath::fromString('  skins/board/list.php  ');

        $this->assertSame('skins/board/list.php', $value->value());
        $this->assertSame('skins/board/list.php', (string) $value);
    }

    public function testFromStringThrowsWhenFilePathIsEmpty(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Skin file path is not defined.');

        SkinFilePath::fromString(' ');
    }

    public function testFromStringThrowsWhenFilePathContainsNullBytes(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Skin file path contains null bytes.');

        SkinFilePath::fromString("skins/\0board/list.php");
    }

    public function testFromStringThrowsWhenFilePathUsesStreamWrappers(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Skin file path cannot use stream wrappers.');

        SkinFilePath::fromString('php://filter/resource=skins/board/list.php');
    }

    public function testRejectsParentTraversalInFilePaths(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Skin file path cannot contain parent traversal segments.');

        SkinFilePath::fromString('skins/../secrets/list.php');
    }

    public function testFromStringThrowsWhenFilePathIsUnixAbsolute(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Skin file path must be relative.');

        SkinFilePath::fromString('/tmp/skin/list.php');
    }

    public function testFromStringThrowsWhenFilePathIsWindowsAbsolute(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Skin file path must be relative.');

        SkinFilePath::fromString('C:\\tmp\\skin\\list.php');
    }

    public function testRejectNonPhpSkinPath(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Skin file path must point to a PHP view file.');

        SkinFilePath::fromString('skins/board/list.blade.php.txt');
    }
}
