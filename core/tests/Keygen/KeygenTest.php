<?php
/**
 * @author    XE Developers <developers@xpressengine.com>
 * @copyright 2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license   http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link      https://xpressengine.io
 */

namespace Xpressengine\Tests\Keygen;

use Xpressengine\Keygen\Keygen;

class KeygenTest extends \PHPUnit\Framework\TestCase
{
    public function testGenerateReturnString()
    {
        $generator = $this->getGenerator();

        $id = $generator->generate();

        $this->assertTrue(is_string($id));
        $this->assertEquals(36, strlen($id));
    }

    public function testGenerateExceptWhenRequestUnknownVersion()
    {
        $generator = $this->getGenerator();
        $generator->setMode('not-a-generator');
        $this->expectException(\Xpressengine\Keygen\Exceptions\UnknownGeneratorVersionException::class);
        $generator->generate();
    }

    public function testNewUuidVersionsAndSortableModesPreserveLegacyConstruction(): void
    {
        foreach ([6, 7] as $version) {
            $generator = new Keygen(['version' => $version]);
            $this->assertSame($version, \Ramsey\Uuid\Uuid::fromString($generator->generate())->getFields()->getVersion());
        }

        $generator = new Keygen;
        $generator->setMode('orderedUuid');
        $this->assertTrue(\Ramsey\Uuid\Uuid::isValid($generator->generate()));
        $generator->setMode('ulid');
        $this->assertTrue(\Symfony\Component\Uid\Ulid::isValid($generator->generate()));
    }

    private function getGenerator()
    {
        return new Keygen($this->getConfig());
    }

    private function getConfig()
    {
        return [
            //'version' => 4,
            //'namespace' => 'XE.dev'
        ];
    }
}
