<?php

/**
 * Class FrontendHandlerTest
 *
 * @category    Presenter
 * @package     Xpressengine\Tests\Frontend
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Presenter\Html\Tags {
    function asset(string $file): string
    {
        return $file;
    }
}

namespace Xpressengine\Tests\Frontend {
    use BadMethodCallException;
    use PHPUnit\Framework\TestCase;
    use ReflectionClass;
    use ReflectionObject;
    use Xpressengine\Presenter\Exceptions\InvalidFrontendTagException;
    use Xpressengine\Presenter\Html\FrontendHandler;

    /**
     * Class FrontendHandlerTest
     *
     * @category    Presenter
     * @package     Xpressengine\Tests\Frontend
     * @author      XE Developers <developers@xpressengine.com>
     * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
     * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
     * @link        https://www.xpressengine.com/
     */
    final class FrontendHandlerTest extends TestCase
    {
        public function test_construct_initializes_registered_tags(): void
        {
            TagStub::$initCount = 0;

            $frontend = new FrontendHandler($this->tagList());

            self::assertSame(1, TagStub::$initCount);
            self::assertSame($this->tagList(), $this->readProperty($frontend, 'tags'));
        }

        public function test_add_tag_initializes_registered_class(): void
        {
            TagStub::$initCount = 0;

            $frontend = new FrontendHandler();
            $frontend->addTag('js', TagStub::class);

            self::assertSame(1, TagStub::$initCount);
            self::assertSame($this->tagList(), $this->readProperty($frontend, 'tags'));
        }

        public function test_add_tag_overwrites_existing_mapping(): void
        {
            TagStub::$initCount = 0;

            $frontend = new FrontendHandler($this->tagList());
            $frontend->addTag('css', TagStub::class);

            self::assertSame(2, TagStub::$initCount);

            self::assertSame(
                [
                    'js' => TagStub::class,
                    'css' => TagStub::class,
                ],
                $this->readProperty($frontend, 'tags'),
            );
        }

        public function test_magic_method_creates_tag_instance(): void
        {
            TagStub::$files = [];

            $frontend = new FrontendHandler($this->tagList());
            $tag = $frontend->js('path/to/file.js');

            self::assertInstanceOf(TagStub::class, $tag);
            self::assertSame(['path/to/file.js'], TagStub::$files);
        }

        public function test_magic_method_reuses_cached_reflection_class(): void
        {
            $frontend = new FrontendHandler($this->tagList());

            $frontend->js('path/to/file.js');
            $frontend->js('path/to/other.js');

            $reflectionCache = $this->readProperty($frontend, 'reflectionCache');

            self::assertCount(1, $reflectionCache);
            self::assertArrayHasKey(TagStub::class, $reflectionCache);
            self::assertInstanceOf(ReflectionClass::class, $reflectionCache[TagStub::class]);
        }

        public function test_output_delegates_to_registered_tag(): void
        {
            $frontend = new FrontendHandler($this->tagList());

            self::assertSame('hi', $frontend->output('js', 'body.prepend'));
        }

        public function test_missing_optional_slot_returns_null(): void
        {
            $frontend = new FrontendHandler($this->tagList());

            self::assertNull($frontend->output('missing'));
        }

        public function test_magic_call_reports_unknown_tag(): void
        {
            $frontend = new FrontendHandler($this->tagList());

            $this->expectException(BadMethodCallException::class);
            $this->expectExceptionMessage('Frontend tag method [missing] is not registered.');

            $frontend->__call('missing', []);
        }

        public function test_construct_rejects_tag_without_init(): void
        {
            $this->expectException(InvalidFrontendTagException::class);
            $this->expectExceptionMessage(
                sprintf(
                    'Frontend tag ["%s"] must define init().',
                    TagWithoutInitStub::class,
                ),
            );

            new FrontendHandler([
                'broken' => TagWithoutInitStub::class,
            ]);
        }

        /**
         * @return array<string, class-string>
         */
        private function tagList(): array
        {
            return [
                'js' => TagStub::class,
            ];
        }

        private function readProperty(object $object, string $propertyName): mixed
        {
            $reflection = new ReflectionObject($object);
            $property = $reflection->getProperty($propertyName);

            return $property->getValue($object);
        }
    }

    /**
     * Class TagStub
     *
     * @category    Tests
     * @package     Xpressengine\Tests\Frontend
     * @author      XE Developers <developers@xpressengine.com>
     * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
     * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
     * @link        https://www.xpressengine.com/
     */
    final class TagStub
    {
        public static int $initCount = 0;

        /**
         * @var list<string>
         */
        public static array $files = [];

        public function __construct(string $file)
        {
            self::$files[] = $file;
        }

        public static function output(): string
        {
            return 'hi';
        }

        public static function init(): void
        {
            self::$initCount++;
        }
    }

    /**
     * Class TagWithoutInitStub
     *
     * @category    Tests
     * @package     Xpressengine\Tests\Frontend
     * @author      XE Developers <developers@xpressengine.com>
     * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
     * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
     * @link        https://www.xpressengine.com/
     */
    final class TagWithoutInitStub
    {
    }
}
