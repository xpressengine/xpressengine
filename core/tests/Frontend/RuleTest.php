<?php

/**
 * Class RuleTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Frontend
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\Frontend;

use Closure;
use Illuminate\Container\Container;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use Illuminate\Validation\Rule as LaravelRule;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use Xpressengine\Presenter\Html\Tags\Rule;
use Xpressengine\Presenter\Html\Tags\Translation;

/**
 * Class RuleTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Frontend
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class RuleTest extends TestCase
{
    public function test_output_uses_hex_encoded_json(): void
    {
        $rule = $this->makeRule([
            '</script>' => 'required',
        ]);

        $this->registerRule('dangerous.rule', $rule);

        $output = Rule::output();

        $this->assertStringNotContainsString('</script>', $output);
        $this->assertStringContainsString('\u003C', $output);
    }

    public function test_exports_string_rules_only(): void
    {
        $previous = Container::getInstance();
        $container = new Container;
        $factory = new Factory(new Translator(new ArrayLoader, 'en'));
        $container->instance(ValidationFactory::class, $factory);
        Container::setInstance($container);

        $checksum = new class implements ValidationRule
        {
            public function validate(string $attribute, mixed $value, Closure $fail): void
            {
                if ($value !== 'valid') {
                    $fail('Invalid checksum.');
                }
            }
        };

        $rules = [
            'business_number' => [
                'required',
                $checksum,
                'string',
            ],
            'phone' => [
                'nullable',
                static function (string $attribute, mixed $value, Closure $fail): void {
                    if ($value !== '01012345678') {
                        $fail('Invalid phone.');
                    }
                },
            ],
            'account_type' => [
                'required',
                LaravelRule::in(['business', 'personal']),
            ],
            'server_only' => [
                $checksum,
            ],
        ];

        try {
            new Rule('join', $rules);

            self::assertSame(
                [
                    'business_number' => 'required|string',
                    'phone' => 'nullable',
                    'account_type' => 'required|in:business,personal',
                ],
                Rule::getRuleList()['join'],
            );

            $errors = validator(
                [
                    'business_number' => 'invalid',
                    'phone' => 'invalid',
                    'account_type' => 'business',
                    'server_only' => 'invalid',
                ],
                $rules,
            )->errors();

            self::assertSame(
                [
                    'business_number',
                    'phone',
                    'server_only',
                ],
                $errors->keys(),
            );
        } finally {
            Container::setInstance($previous);
        }
    }

    protected function setUp(): void
    {
        parent::setUp();

        Rule::init();
        Translation::init();
    }

    /**
     * @param array<string, string> $rules
     */
    private function makeRule(array $rules): Rule
    {
        $reflection = new ReflectionClass(Rule::class);
        /** @var Rule $rule */
        $rule = $reflection->newInstanceWithoutConstructor();

        $property = $reflection->getProperty('rules');

        $property->setValue($rule, $rules);

        return $rule;
    }

    private function registerRule(string $ruleName, Rule $rule): void
    {
        $reflection = new ReflectionClass(Rule::class);
        $property = $reflection->getProperty('ruleList');

        /** @var array<string, Rule> $ruleList */
        $ruleList = $property->getValue();
        $ruleList[$ruleName] = $rule;

        $property->setValue(null, $ruleList);
    }
}
