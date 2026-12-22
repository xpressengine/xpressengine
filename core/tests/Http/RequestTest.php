<?php

namespace Xpressengine\Tests\Http;

use Illuminate\Container\Container;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request as SymfonyRequest;
use Xpressengine\Http\Request;

class RequestTest extends TestCase
{
    public function testLocalePrefixMustBeACompleteSegment(): void
    {
        $request = new class extends Request {
            public function getLocale(): string
            {
                return 'en';
            }
        };
        $request->enableLocaleSegment();
        foreach (['/english' => 'english', '/en/page' => 'page', '/en' => ''] as $uri => $path) {
            $request->initialize(server: ['REQUEST_URI' => $uri, 'SCRIPT_NAME' => '']);
            $this->assertSame($path, $request->path());
        }
    }

    public function testValidationUsesOriginalInputAndPreservesTheNamedErrorBag(): void
    {
        $original = Container::getInstance();
        $container = new Container;
        $container->instance(\Illuminate\Contracts\Validation\Factory::class, new Factory(new Translator(new ArrayLoader, 'en'), $container));
        Container::setInstance($container);
        try {
            $request = Request::createFromBase(SymfonyRequest::create('/', 'POST', ['quantity' => '12']));
            $request->merge(['quantity' => 'changed']);
            $this->assertSame(['quantity' => '12'], $request->validate(['quantity' => 'integer']));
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
