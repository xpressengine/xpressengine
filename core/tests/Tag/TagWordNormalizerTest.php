<?php

/**
 * Class TagWordNormalizerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Tag
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\Tag;

use PHPUnit\Framework\TestCase;
use Xpressengine\Tag\Support\TagWordNormalizer;

/**
 * Class TagWordNormalizerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Tag
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class TagWordNormalizerTest extends TestCase
{
    public function test_normalize_splits_trims_and_deduplicates_words(): void
    {
        $normalizer = new TagWordNormalizer();

        $result = $normalizer->normalize([
            ' laravel, php ',
            '#xe#cms',
            'php',
            '',
            '  ',
            'laravel',
        ]);

        self::assertSame(['laravel', 'php', 'xe', 'cms'], $result);
    }
}
