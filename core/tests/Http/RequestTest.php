<?php

/**
 * Class RequestTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Http
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Http;

use Illuminate\Container\Container;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request as SymfonyRequest;
use Xpressengine\Http\Request;
use Xpressengine\Translation\Translator as TranslationTranslator;

/**
 * Class RequestTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Http
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class RequestTest extends TestCase
{
    public function test_locale_requires_a_full_segment(): void
    {
        $request = new class extends Request
        {
            public function getLocale(): string
            {
                return 'en';
            }
        };

        $request->enableLocaleSegment();

        foreach ([
            '/english' => 'english',
            '/en/page' => 'page',
            '/en' => '/',
            '/en/' => '/',
        ] as $uri => $path) {
            $request->initialize(server: [
                'REQUEST_URI' => $uri,
                'SCRIPT_NAME' => '',
            ]);

            $this->assertSame($path, $request->path());
        }
    }

    public function test_validation_keeps_input_and_named_error_bag(): void
    {
        $original = Container::getInstance();
        $container = new Container;
        $container->instance(
            ValidationFactory::class,
            new Factory(
                new Translator(
                    new ArrayLoader,
                    'en',
                ),
                $container,
            ),
        );

        $translator = $this->createMock(TranslationTranslator::class);
        $translator->expects($this->exactly(2))
            ->method('get')
            ->with('xe::quantity')
            ->willReturn('Quantity');

        $container->instance(TranslationTranslator::class, $translator);
        Container::setInstance($container);

        try {
            $request = Request::createFromBase(SymfonyRequest::create(
                '/',
                'POST',
                ['quantity' => '12'],
            ));

            $request->merge(['quantity' => 'changed']);

            $this->assertSame(
                ['quantity' => '12'],
                $request->validate(['quantity' => 'integer']),
            );

            try {
                $request->validateWithBag('checkout', ['quantity' => 'integer|min:20']);

                $this->fail('Invalid original input must fail validation.');
            } catch (ValidationException $exception) {
                $this->assertSame('checkout', $exception->errorBag);
                $this->assertArrayHasKey('quantity', $exception->errors());
            }
        } finally {
            Container::setInstance($original);
        }
    }
}
