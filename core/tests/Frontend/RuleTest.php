<?php

namespace Xpressengine\Tests\Frontend;

use Illuminate\Container\Container;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use PHPUnit\Framework\TestCase;
use Xpressengine\Presenter\Html\Tags\Rule;

class RuleTest extends TestCase
{
    public function testExecutableRulesRemainServerOnlyWhileStringRulesReachTheBrowser(): void
    {
        $previous = Container::getInstance();
        $state = [];
        foreach (['loaded', 'ruleList'] as $name) {
            $property = new \ReflectionProperty(Rule::class, $name);
            $state[$name] = $property->getValue();
        }
        try {
            $container = new Container;
            $factory = new Factory(new Translator(new ArrayLoader, 'en'), $container);
            $container->instance('validator', $factory);
            $container->instance(\Illuminate\Contracts\Validation\Factory::class, $factory);
            Container::setInstance($container);
            (new \ReflectionProperty(Rule::class, 'loaded'))->setValue(null, true);
            $calls = 0;
            $serverRule = function ($attribute, $value, $fail) use (&$calls) {
                ++$calls;
                $fail('Server-only rejection');
            };
            $rules = ['name' => ['required', $serverRule, 'max:50'], 'serverOnly' => [$serverRule]];
            $browserRule = new Rule('executable-boundary', $rules);
            $this->assertSame(['name' => 'required|max:50'], $browserRule->getRules());
            $this->assertSame(0, $calls);
            $this->assertTrue($factory->make(['name' => 'value', 'serverOnly' => 'value'], $rules)->fails());
            $this->assertSame(2, $calls);
        } finally {
            foreach ($state as $name => $value) {
                (new \ReflectionProperty(Rule::class, $name))->setValue(null, $value);
            }
            Container::setInstance($previous);
        }
    }
}
