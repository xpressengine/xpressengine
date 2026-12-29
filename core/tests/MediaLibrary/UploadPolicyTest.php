<?php

/**
 * Class UploadPolicyTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\MediaLibrary
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\MediaLibrary;

use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Xpressengine\MediaLibrary\Actions\ValidateUploadAction;

/**
 * Class UploadPolicyTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\MediaLibrary
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UploadPolicyTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_leading_wildcard_blocks_uploads(): void
    {
        $this->withConfig(
            [
                'max_size' => null,
                'disallow_extensions' => '*, PHP',
            ],
            function () {
                /** @var UploadedFile&MockInterface $file */
                $file = m::mock(UploadedFile::class);
                $file->shouldReceive('getClientOriginalName')
                    ->andReturn('<unsafe>.png');

                $failure = app(ValidateUploadAction::class)->validate($file);

                self::assertSame(406, $failure['statusCode']);
                self::assertSame('&lt;unsafe&gt;.png', $failure['parameters']['uploadFileName']);
            },
        );
    }

    public function test_upload_rejects_blocked_zero_and_missing_extensions(): void
    {
        $this->withConfig(['disallow_extensions' => ', 0, '], function () {
            $file = new UploadedFile(
                __FILE__,
                'file.0',
                test: true,
            );

            self::assertSame(
                406,
                app(ValidateUploadAction::class)->validate($file)['statusCode'],
            );

            $noExtension = new UploadedFile(
                __FILE__,
                'file',
                test: true,
            );

            self::assertSame(
                406,
                app(ValidateUploadAction::class)->validate($noExtension)['statusCode'],
            );
        });
    }

    public function test_size_and_case_insensitive_extensions(): void
    {
        $this->withConfig(
            [
                'max_size' => 1,
                'disallow_extensions' => '  PHP , SVG ',
            ],
            function () {
                /** @var UploadedFile&MockInterface $file */
                $file = m::mock(UploadedFile::class);
                $file->shouldReceive('getClientOriginalName')
                    ->andReturn('image.svg');
                $file->shouldReceive('getClientOriginalExtension')
                    ->andReturn('svg');
                $file->shouldReceive('getSize')->andReturn(1_024 * 1_024);

                self::assertSame(
                    406,
                    app(ValidateUploadAction::class)->validate($file)['statusCode'],
                );
            },
        );
        $this->withConfig(
            [
                'max_size' => 1,
                'disallow_extensions' => '',
            ],
            function () {
                /** @var UploadedFile&MockInterface $file */
                $file = m::mock(UploadedFile::class);
                $file->shouldReceive('getClientOriginalName')
                    ->andReturn('large.png');
                $file->shouldReceive('getSize')->andReturn(1_024 * 1_024 + 1);

                self::assertSame(
                    413,
                    app(ValidateUploadAction::class)->validate($file)['statusCode'],
                );
            },
        );
    }

    private function withConfig(array $config, callable $run): void
    {
        $previous = Container::getInstance();
        $app = new Container;
        $app->instance('config', new Repository([
            'xe' => [
                'media' => [
                    'mediaLibrary' => $config,
                ],
            ],
        ]));

        Container::setInstance($app);

        try {
            $run();
        } finally {
            Container::setInstance($previous);
        }
    }
}
