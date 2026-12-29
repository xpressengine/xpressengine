<?php

/**
 * Class JSVariableTest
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

use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Xpressengine\Presenter\Html\Constants\OutputLocation;
use Xpressengine\Presenter\Html\FrontendHandler;
use Xpressengine\Presenter\Html\Tags\JSVariable;

/**
 * Class JSVariableTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Frontend
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class JSVariableTest extends TestCase
{
    public function test_script_variables_are_escaped_per_location(): void
    {
        $property = new ReflectionProperty(JSVariable::class, 'variables');
        $previous = $property->getValue();

        try {
            $frontend = new FrontendHandler([
                'variable' => JSVariable::class,
                'jsVariable' => JSVariable::class,
            ]);

            $frontend->jsVariable(
                '</script><script>alert(1)</script>',
                ['html' => '</script><img src=x>'],
            )
                ->load();

            $frontend
                ->variable('name', 'first')
                ->prependTo('head')
                ->load();

            $frontend
                ->jsVariable('name', 'last')
                ->prependTo('head')
                ->load();

            $body = $frontend->output('jsVariable');

            $this->assertSame($body, $frontend->output('variable'));
            $this->assertSame(1, substr_count($body, '</script>'));
            $this->assertStringNotContainsString('<img', $body);

            $head = $frontend->output('variable', 'head.prepend');

            $this->assertStringContainsString('last', $head);
            $this->assertStringNotContainsString('first', $head);
            $this->assertStringNotContainsString('last', $body);
        } finally {
            $property->setValue(null, $previous);
        }
    }

    public function test_defaults_to_body_append(): void
    {
        (new JSVariable('foo', 'bar'))->load();

        $this->assertSame(
            '<script>window["foo"] = \'bar\';</script>',
            trim(JSVariable::output(OutputLocation::BODY_APPEND)),
        );
    }

    public function test_outputs_variable_to_specified_location(): void
    {
        (new JSVariable('foo', 'bar'))->location(OutputLocation::HEAD_APPEND)
            ->load();

        $this->assertSame('', JSVariable::output(OutputLocation::BODY_APPEND));
        $this->assertSame(
            '<script>window["foo"] = \'bar\';</script>',
            trim(JSVariable::output(OutputLocation::HEAD_APPEND)),
        );
    }

    public function test_overwrites_same_key_in_same_location(): void
    {
        (new JSVariable('foo', 'first'))->load();
        (new JSVariable('foo', 'second'))->load();

        $output = JSVariable::output(OutputLocation::BODY_APPEND);

        $this->assertStringNotContainsString('first', $output);
        $this->assertSame(
            '<script>window["foo"] = \'second\';</script>',
            trim($output),
        );
    }

    public function test_serializes_array_values(): void
    {
        (new JSVariable(
            'foo',
            [
                'name' => 'XE',
                'enabled' => true,
            ],
        ))->load();

        $this->assertSame(
            '<script>window["foo"] = JSON.parse('
            .'\'{\u0022name\u0022:\u0022XE\u0022,\u0022enabled\u0022:true}\');</script>',
            trim(JSVariable::output(OutputLocation::BODY_APPEND)),
        );
    }

    protected function setUp(): void
    {
        parent::setUp();

        JSVariable::init();
    }
}
