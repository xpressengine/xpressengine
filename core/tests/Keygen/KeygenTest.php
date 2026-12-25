<?php

/**
 * Class KeygenTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Keygen
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Keygen;

use PHPUnit\Framework\TestCase;
use Ramsey\Uuid\Rfc4122\FieldsInterface;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Uid\Ulid;
use Xpressengine\Keygen\Exceptions\UnsupportedGenerationModeException;
use Xpressengine\Keygen\Exceptions\UnsupportedVersionException;
use Xpressengine\Keygen\Keygen;

/**
 * Class KeygenTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Keygen
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class KeygenTest extends TestCase
{
    public function test_generate_returns_uuid_string(): void
    {
        $generator = new Keygen();

        $id = $generator->generate();

        $this->assertTrue(Uuid::isValid($id));

        /** @var FieldsInterface $fields */
        $fields = Uuid::fromString($id)->getFields();

        $this->assertSame(4, $fields->getVersion());
    }

    public function test_generate_rejects_unknown_mode(): void
    {
        $generator = Keygen::makeMode('not-a-generator');

        $this->expectException(UnsupportedGenerationModeException::class);

        $generator->generate();
    }

    public function test_generate_supports_new_uuid_and_sortable_modes(): void
    {
        foreach ([
            6,
            7,
        ] as $version) {
            $generator = Keygen::makeVersion($version);
            /** @var FieldsInterface $fields */
            $fields = Uuid::fromString($generator->generate())->getFields();

            $this->assertSame(
                $version,
                $fields->getVersion(),
            );
        }

        $this->assertTrue(Uuid::isValid(Keygen::makeMode('orderedUuid')->generate()));

        $this->assertTrue(Ulid::isValid(Keygen::makeMode('ulid')->generate()));
    }

    public function test_namespaced_ids_use_the_configured_name(): void
    {
        $expected = Uuid::uuid5(Uuid::NAMESPACE_DNS, 'site-A')->toString();

        $this->assertSame($expected, (new Keygen(
            version: 5,
            namespace: 'site-A',
        ))->generate());
    }

    public function test_numeric_strings_are_not_uuid_versions(): void
    {
        $this->expectException(UnsupportedGenerationModeException::class);

        Keygen::makeMode('5')->generate();
    }

    public function test_invalid_version_includes_the_requested_number(): void
    {
        $generator = Keygen::makeVersion(0);

        $this->expectException(UnsupportedVersionException::class);

        try {
            $generator->generate();
        } catch (UnsupportedVersionException $exception) {
            $this->assertSame(0, $exception->getArgs()['version']);

            throw $exception;
        }
    }
}
