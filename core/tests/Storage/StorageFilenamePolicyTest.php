<?php

/**
 * Class StorageFilenamePolicyTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Storage
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Storage;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Xpressengine\Storage\Consts\StorageFilenamePolicy;
use Xpressengine\Storage\Support\StorageFilename;

/**
 * Class StorageFilenamePolicyTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Storage
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class StorageFilenamePolicyTest extends TestCase
{
    public static function controlCharacterNames(): iterable
    {
        foreach (array_merge(range(0, 31), [127]) as $byte) {
            yield 'control-'.$byte => ['image'.chr($byte).'.png'];
        }
    }

    #[DataProvider('controlCharacterNames')]
    public function test_control_characters_cannot_cross_either_filename_boundary(string $filename): void
    {
        self::assertTrue(StorageFilenamePolicy::hasUnsafeUploadName($filename));
        $this->expectException(InvalidArgumentException::class);

        StorageFilename::ensureSafe($filename);
    }

    public static function pathNames(): iterable
    {
        foreach ([
            '',
            ' ',
            '.',
            '..',
            '../image.png',
            'folder/image.png',
            'folder\\image.png',
        ] as $filename) {
            yield [$filename];
        }
    }

    #[DataProvider('pathNames')]
    public function test_stored_names_cannot_become_paths(string $filename): void
    {
        $this->expectException(InvalidArgumentException::class);

        StorageFilename::ensureSafe($filename);
    }

    public function test_ordinary_unicode_names_remain_unchanged(): void
    {
        $filename = '사진 A&B (1).png';

        self::assertFalse(StorageFilenamePolicy::hasUnsafeUploadName($filename));
        self::assertSame($filename, StorageFilename::ensureSafe($filename));
    }
}
