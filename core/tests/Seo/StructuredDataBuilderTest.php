<?php

/**
 * Class StructuredDataBuilderTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Seo
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\Seo;

use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Contracts\Routing\UrlGenerator;
use PHPUnit\Framework\TestCase;
use Xpressengine\Seo\Builders\StructuredDataBuilder;
use Xpressengine\Seo\SeoMetadata;

/**
 * Class StructuredDataBuilderTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Seo
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class StructuredDataBuilderTest extends TestCase
{
    public function test_prevents_script_tag_breakout(): void
    {
        $previous = Container::getInstance();
        $urls = $this->createStub(UrlGenerator::class);
        $urls->method('current')->willReturn('https://example.test/post');
        $urls->method('to')->willReturn('https://example.test');

        $title = '</script><img src=x onerror=alert(1)>';
        $metadata = new SeoMetadata(
            type: 'Article',
            browserTitle: 'Tab title',
            pageTitle: $title,
        );

        Container::setInstance(
            new class extends Container
            {
                public function getLocale(): string
                {
                    return 'en';
                }
            },
        );

        try {
            $content = (new StructuredDataBuilder(
                $urls,
                new Repository,
            ))->buildContent($metadata);

            self::assertStringNotContainsString('</script><img', $content);

            $json = substr(
                $content,
                strlen('<script type="application/ld+json">'),
                -strlen('</script>'),
            );

            $data = json_decode(
                $json,
                true,
                flags: JSON_THROW_ON_ERROR,
            );

            self::assertSame($title, $data['name']);
            self::assertSame('Article', $data['@type']);
        } finally {
            Container::setInstance($previous);
        }
    }
}
