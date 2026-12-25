<?php

/**
 * Class TempFileCreatorTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Storage
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Storage;

use getID3;
use Illuminate\Container\Container;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use RuntimeException;
use Xpressengine\Media\Handlers\AudioHandler;
use Xpressengine\Media\Models\Audio;
use Xpressengine\Media\Repositories\AudioRepository;
use Xpressengine\Storage\Actions\CreateTempFileAction;
use Xpressengine\Storage\Factories\TempFileFactory;
use Xpressengine\Storage\Providers\StorageServiceProvider;

/**
 * Class TempFileCreatorTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Storage
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class TempFileCreatorTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_creation_destruction_and_cleanup(): void
    {
        $temps = new TempFileFactory(new CreateTempFileAction(new Filesystem()));
        $file = $temps->create("custom\0bytes");

        $this->assertSame("custom\0bytes", file_get_contents($file->getPathname()));

        $file->destroy();

        $this->assertFileDoesNotExist($file->getPathname());

        $pending = $temps->create("pending\0bytes");

        $this->assertSame("pending\0bytes", file_get_contents($pending->getPathname()));

        $temps->destroyCreatedFiles();

        $this->assertFileDoesNotExist($pending->getPathname());
    }

    public function test_termination_cleans_temporary_media_after_decoder_failure(): void
    {
        $previous = Container::getInstance();
        $app = new Application(dirname(__DIR__, 3));
        $app->instance('files', new Filesystem());
        $app->register(StorageServiceProvider::class);
        $temps = $app[TempFileFactory::class];
        /** @var getID3&MockInterface $reader */
        $reader = m::mock(getID3::class);
        /** @var list<string> $pathnames */
        $pathnames = [];
        $failure = new RuntimeException('Decoder failed.');

        $reader->shouldReceive('analyze')
            ->once()
            ->andReturnUsing(function (string $path) use (&$pathnames, $failure) {
                $pathnames[] = $path;

                $this->assertSame("audio\0bytes", file_get_contents($path));

                throw $failure;
            });

        /** @var Audio&MockInterface $audio */
        $audio = m::mock(Audio::class);
        $audio->shouldReceive('getContent')
            ->once()
            ->andReturn("audio\0bytes");

        $handler = new AudioHandler(new AudioRepository(), $reader, $temps);

        try {
            try {
                (new ReflectionMethod(
                    $handler,
                    'extractInformation',
                ))->invoke($handler, $audio);

                $this->fail('Expected decoder failure.');
            } catch (RuntimeException $error) {
                $this->assertSame($failure, $error);
            }

            $app->terminate();

            $this->assertCount(1, $pathnames);
            $this->assertFileDoesNotExist($pathnames[0]);
        } finally {
            $temps->destroyCreatedFiles();

            Container::setInstance($previous);
        }
    }

    public function test_termination_removes_content_and_unfinished_outputs(): void
    {
        $previous = Container::getInstance();
        $app = new Application(dirname(__DIR__, 3));
        $app->instance('files', new Filesystem());
        $app->register(StorageServiceProvider::class);
        $temps = $app[TempFileFactory::class];
        $input = $temps->create("media\0bytes");

        $unfinishedOutput = $temps->getTempPathname();
        $alreadyRemoved = $temps->create('completed');
        $alreadyRemoved->destroy();

        try {
            $this->assertSame("media\0bytes", file_get_contents($input->getPathname()));
            $this->assertFileExists($unfinishedOutput);

            $app->terminate();

            $this->assertFileDoesNotExist($input->getPathname());
            $this->assertFileDoesNotExist($unfinishedOutput);
            $this->assertFileDoesNotExist($alreadyRemoved->getPathname());

            $later = $temps->create('next operation');

            $this->assertSame('next operation', file_get_contents($later->getPathname()));

            $temps->destroyCreatedFiles();

            $this->assertFileDoesNotExist($later->getPathname());
        } finally {
            $temps->destroyCreatedFiles();

            Container::setInstance($previous);
        }
    }
}
