<?php

/**
 * Class JsonHelperTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Support;

use JsonException;
use PHPUnit\Framework\TestCase;

/**
 * Class JsonHelperTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class JsonHelperTest extends TestCase
{
    public function testEncodeReturnsString(): void
    {
        $array = [
            'foo' => 'bar',
            'baz' => 1,
        ];

        $encodeString = json_enc($array);

        $this->assertEquals('{"foo":"bar","baz":1}', $encodeString);
    }

    public function testEncodeRejectsInvalidUtf8(): void
    {
        $this->expectException(JsonException::class);

        json_enc("\xB1\x31");
    }

    public function testDecodeReturnsObject(): void
    {
        $string = '{"foo":"bar","baz":1}';
        $decodeObject = json_dec($string);

        $this->assertEquals((object) [
            'foo' => 'bar',
            'baz' => 1,
        ], $decodeObject);
    }

    public function testDecodeRejectsInvalidJson(): void
    {
        $this->expectException(JsonException::class);

        json_dec("{'foo':'bar','baz':1}");
    }

    public function testFormatPreservesObjectShapeAndEscapingOptions(): void
    {
        $json = '{"0":"\uac00\/b"}';

        $this->assertSame("{\n    \"0\": \"가/b\"\n}", json_format($json));
        $this->assertSame("{\n    \"0\": \"\\uac00\\/b\"\n}", json_format($json, false, false));
    }

    public function testFormatRejectsMalformedInput(): void
    {
        $this->expectException(JsonException::class);

        json_format('{"missing":}');
    }
}
