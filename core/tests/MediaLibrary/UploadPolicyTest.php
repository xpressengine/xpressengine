<?php

namespace Xpressengine\Tests\MediaLibrary;

use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Mockery as m;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Xpressengine\MediaLibrary\Actions\ValidateUploadAction;

class UploadPolicyTest extends TestCase
{
    public function testWildcardAtFirstPositionBlocksUploads(): void
    {
        $this->withConfig(['max_size' => null, 'disallow_extensions' => '*, PHP'], function () {
            $file = m::mock(UploadedFile::class);
            $file->shouldReceive('getClientOriginalName')->andReturn('<unsafe>.png');
            $failure = (new ValidateUploadAction)->validate($file);
            self::assertSame(406, $failure['statusCode']);
            self::assertSame('&lt;unsafe&gt;.png', $failure['parameters']['uploadFileName']);
        });
    }

    public function testSizeAndCaseInsensitiveExtensions(): void
    {
        $this->withConfig(['max_size' => 1, 'disallow_extensions' => '  PHP , SVG '], function () {
            $file = m::mock(UploadedFile::class);
            $file->shouldReceive('getClientOriginalName')->andReturn('image.svg');
            $file->shouldReceive('getClientOriginalExtension')->andReturn('svg');
            $file->shouldReceive('getSize')->andReturn(1024 * 1024);
            self::assertSame(406, (new ValidateUploadAction)->validate($file)['statusCode']);
        });
        $this->withConfig(['max_size' => 1, 'disallow_extensions' => ''], function () {
            $file = m::mock(UploadedFile::class);
            $file->shouldReceive('getClientOriginalName')->andReturn('large.png');
            $file->shouldReceive('getSize')->andReturn(1024 * 1024 + 1);
            self::assertSame(413, (new ValidateUploadAction)->validate($file)['statusCode']);
        });
    }

    private function withConfig(array $config, callable $run): void
    {
        $previous = Container::getInstance();
        $app = new Container;
        $app->instance('config', new Repository(['xe' => ['media' => ['mediaLibrary' => $config]]]));
        Container::setInstance($app);
        try {
            $run();
        } finally {
            Container::setInstance($previous);
            m::close();
        }
    }
}
