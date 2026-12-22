<?php

namespace Xpressengine\Tests\Tag;

use PHPUnit\Framework\TestCase;
use Xpressengine\Tag\Support\TagWordNormalizer;

class TagWordNormalizerTest extends TestCase
{
    public function testMixedLegacyInputIsStableAndPreservesZeroWord(): void
    {
        self::assertSame(['one', 'two', 'three', '0'], (new TagWordNormalizer)->normalize([
            ' one, two ', '#three##one', '0', '', null, 12,
        ]));
    }
}
