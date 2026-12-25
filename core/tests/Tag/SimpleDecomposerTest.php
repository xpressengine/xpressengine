<?php

/**
 * Class SimpleDecomposerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Tag
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Tag;

use PHPUnit\Framework\TestCase;
use Xpressengine\Tag\Decomposers\SimpleDecomposer;

/**
 * Class SimpleDecomposerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Tag
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SimpleDecomposerTest extends TestCase
{
    public function test_execute(): void
    {
        $instance = new SimpleDecomposer();

        $this->assertEquals('ㄱㅏㄴㅏㄷㅏ', $instance->execute('가나다'));
        $this->assertEquals('ㄱㅏabㄴㅏcㄷㅏde', $instance->execute('가ab나c다de'));
        $this->assertEquals('aㄱㅏㄴㅏ bcㄷㅏ de', $instance->execute('a가나 bc다 de'));
    }
}
