<?php

namespace Xpressengine\Tests\Plugin;

use PHPUnit\Framework\TestCase;
use Xpressengine\Plugin\SupportInfoTrait;

class SupportInfoTraitTest extends TestCase
{
    public function testDeclaredMetadataDoesNotRequireAnInfoFileOrPoisonAnotherComponent(): void
    {
        $this->assertSame('First', FirstDeclaredInfo::info('name'));
        $this->assertSame('Second', SecondDeclaredInfo::info('name'));
        $this->assertSame('First', FirstDeclaredInfo::info('name'));
        $this->assertSame('fallback', FirstDeclaredInfo::info('missing', 'fallback'));
        $this->assertTrue(FirstDeclaredInfo::supportDesktop());
        $this->assertFalse(FirstDeclaredInfo::supportMobile());
    }
}

class DeclaredInfoBase
{
    use SupportInfoTrait;
}

class FirstDeclaredInfo extends DeclaredInfoBase
{
    protected static $info = ['name' => 'First', 'support' => ['desktop' => true]];
}

class SecondDeclaredInfo extends DeclaredInfoBase
{
    protected static $info = ['name' => 'Second'];
}
