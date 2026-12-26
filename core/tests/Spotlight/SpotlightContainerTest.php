<?php

/**
 * Class SpotlightContainerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Spotlight
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Spotlight;

use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;
use stdClass;
use Stringable;
use Throwable;
use Xpressengine\Spotlight\Exceptions\SpotlightEntityException;
use Xpressengine\Spotlight\Importers\AbstractImporter;
use Xpressengine\Spotlight\SpotlightContainer;
use Xpressengine\Spotlight\SpotlightEntity;

/**
 * Class SpotlightContainerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Spotlight
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SpotlightContainerTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_matches_zero_unicode_and_symbols_literally(): void
    {
        $items = new SpotlightContainer;
        $items->add(new SpotlightEntity('zero', 'Order 0', null, '/0'));
        $items->add(new SpotlightEntity('other', 'CAFÉ', 'literal * marker', '/other'));

        $this->assertSame(['zero'], $items->search('0')->toBase()->keys()->all());
        $this->assertSame(['other'], $items->search('café')->toBase()->keys()->all());
        $this->assertSame(['other'], $items->search('*')->toBase()->keys()->all());
        $this->assertSame([], $items->search('?')->all());
    }

    public function test_index_skips_failed_imports_and_bad_siblings(): void
    {
        /** @var LoggerInterface&MockInterface $logger */
        $logger = Mockery::mock(LoggerInterface::class);
        $logger->shouldReceive('warning')
            ->twice()
            ->withArgs(static fn ($message, $context) => $context['exception'] instanceof Throwable);

        $items = new SpotlightContainer($logger);
        $items->addImporter('broken', new class extends AbstractImporter
        {
            protected function importItems(mixed $value): mixed
            {
                throw new RuntimeException('broken plugin');
            }

            protected function supportsValue(mixed $value): bool
            {
                return false;
            }
        });

        $items->add([], 'broken');

        $items->add([
            new SpotlightEntity('kept', 'Kept', null, '/kept'),
            new stdClass,
        ]);

        $this->assertSame(['kept'], array_keys($items->all()->all()));
    }

    public function test_normalizes_scalars_and_rejects_objects(): void
    {
        $item = SpotlightEntity::make([
            'id' => 0,
            'title' => new class implements Stringable
            {
                public function __toString(): string
                {
                    return 'title';
                }
            },
            'link' => false,
        ]);

        $this->assertSame(
            [
                'id' => '0',
                'title' => 'title',
                'description' => null,
                'link' => '',
            ],
            $item->toArray(),
        );

        $this->expectException(SpotlightEntityException::class);

        SpotlightEntity::make([
            'id' => 'bad',
            'title' => [],
            'link' => '/bad',
        ]);
    }
}
