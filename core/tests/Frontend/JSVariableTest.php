<?php

namespace Xpressengine\Tests\Frontend;

use PHPUnit\Framework\TestCase;
use Xpressengine\Presenter\Html\FrontendHandler;
use Xpressengine\Presenter\Html\Tags\JSVariable;

class JSVariableTest extends TestCase
{
    public function testVariableKeysAndValuesCannotBreakOutOfScriptsAndLocationsRemainIndependent(): void
    {
        $property = new \ReflectionProperty(JSVariable::class, 'variables');
        $previous = $property->getValue();
        try {
            $frontend = new FrontendHandler;
            $frontend->variable('</script><script>alert(1)</script>', ['html' => '</script><img src=x>'])->load();
            $frontend->variable('name', 'first')->prependTo('head')->load();
            $frontend->variable('name', 'last')->prependTo('head')->load();
            $body = $frontend->output('variable');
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
}
