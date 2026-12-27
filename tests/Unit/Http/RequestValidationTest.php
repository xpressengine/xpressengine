<?php

/**
 * Class RequestValidationTest
 *
 * @category    Unit
 * @package     Tests\Unit\Http
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Tests\Unit\Http;

use Illuminate\Contracts\Validation\Factory as ValidationFactoryContract;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory as ValidationFactory;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request as SymfonyRequest;
use Xpressengine\Http\Request;

/**
 * Class RequestValidationTest
 *
 * @category    Unit
 * @package     Tests\Unit\Http
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class RequestValidationTest extends TestCase
{
    #[DataProvider('validOriginTitles')]
    public function test_validate_uses_origin_input_snapshot(string $title): void
    {
        $request = $this->newRequest(['title' => $title]);
        $request->merge(['title' => '']);

        self::assertSame(['title' => $title], $request->validate([
            'title' => [
                'required',
            ],
        ]));
    }

    public static function validOriginTitles(): array
    {
        return [
            'text' => [
                'initial',
            ],
            'zero is a valid required value' => [
                '0',
            ],
        ];
    }

    #[DataProvider('invalidOriginInputs')]
    public function test_validates_original_input_after_replacement(array $input): void
    {
        $request = $this->newRequest($input);
        $request->merge(['title' => 'replacement']);

        $this->expectException(ValidationException::class);

        $request->validate([
            'title' => [
                'required',
            ],
        ]);
    }

    public static function invalidOriginInputs(): array
    {
        return [
            'missing title' => [
                [],
            ],
            'null title' => [
                [
                    'title' => null,
                ],
            ],
            'empty title' => [
                [
                    'title' => '',
                ],
            ],
        ];
    }

    public function test_validation_exception_uses_named_error_bag(): void
    {
        $request = $this->newRequest(['title' => '']);

        try {
            $request->validateWithBag(
                'settings',
                [
                    'title' => [
                        'required',
                    ],
                ],
            );

            self::fail('ValidationException was not thrown.');
        } catch (ValidationException $exception) {
            self::assertSame('settings', $exception->errorBag);
            self::assertArrayHasKey('title', $exception->errors());
        }
    }

    /**
     * @param array<string, mixed> $input
     */
    private function newRequest(array $input): TestableRequest
    {
        $request = TestableRequest::createFromBase(
            SymfonyRequest::create('/settings', 'POST', $input),
        );

        $request->setValidationFactory(
            new ValidationFactory(
                new Translator(new ArrayLoader, 'en'),
            ),
        );

        return $request;
    }
}

/**
 * Class TestableRequest
 *
 * @category    Unit
 * @package     Tests\Unit\Http
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class TestableRequest extends Request
{
    private ValidationFactoryContract $validationFactory;

    public function setValidationFactory(ValidationFactoryContract $validationFactory): void
    {
        $this->validationFactory = $validationFactory;
    }

    protected function getValidationFactory(): ValidationFactoryContract
    {
        return $this->validationFactory;
    }

    /**
     * @param array<string, mixed> $rules
     * @param array<string, string> $customAttributes
     *
     * @return array<string, string>
     */
    protected function validationAttributes(array $rules, array $customAttributes = []): array
    {
        return $customAttributes;
    }
}
