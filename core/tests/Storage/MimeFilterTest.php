<?php

/**
 * Class MimeFilterTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Storage
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Storage;

use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Foundation\Application;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Xpressengine\Storage\Stores\FilesystemConfigStore;
use Xpressengine\Storage\Support\MimeFilter;

/**
 * Class MimeFilterTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Storage
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MimeFilterTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private static array $blocked;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();

        $previous = Container::getInstance();

        try {
            new Application(dirname(__DIR__, 3));

            self::$blocked = (require dirname(
                __DIR__,
                3,
            ).'/config/filesystems.php')['mimes']['blocked'];
        } finally {
            Container::setInstance($previous);
        }
    }

    public function test_legacy_map_allows_files_but_blocks_scripts(): void
    {
        $config = new Repository([
            'filesystems' => [
                'mimes' => [
                    'black' => [
                        'txt' => 'text/plain',
                    ],
                ],
            ],
        ]);

        $policy = new MimeFilter(new FilesystemConfigStore($config));
        /** @var UploadedFile&MockInterface $file */
        $file = m::mock(UploadedFile::class);
        $file->shouldReceive('getMimeType')->andReturn(
            'text/plain',
            'text/plain',
            'application/x-php',
            'text/plain',
        );

        self::assertTrue($policy->allows($file, 'txt', 'black'));
        self::assertFalse($policy->allows($file, 'php83', 'none'));
        self::assertFalse($policy->allows($file, 'txt', 'none'));

        $config->set('filesystems.mimes.blocked', []);

        self::assertFalse($policy->allows($file, 'txt', 'none'));
    }

    public function test_blocks_apply_without_mime_checks(): void
    {
        $config = new Repository;
        $policy = new MimeFilter(new FilesystemConfigStore($config));
        /** @var UploadedFile&MockInterface $file */
        $file = m::mock(UploadedFile::class);
        $file->shouldReceive('getMimeType')->andReturn('text/plain');

        self::assertFalse($policy->allows($file, 'txt', 'none'));

        $config->set(
            'filesystems.mimes.blocked',
            [
                'log' => 'application/pdf',
            ],
        );

        self::assertTrue($policy->allows($file, 'txt', 'none'));
        self::assertFalse($policy->allows($file, 'log', 'none'));
        self::assertTrue($policy->allows($file, 'log42', 'none'));

        $config->set('filesystems.mimes.blocked.log*', 'application/example*');

        self::assertFalse($policy->allows($file, 'log42', 'none'));
        self::assertFalse($policy->allows($file, 'log42a', 'none'));
        self::assertTrue($policy->allows($file, 'catalog', 'none'));

        $config->set(
            'filesystems.mimes.blocked.log',
            [
                'application/pdf',
                'text/plain',
            ],
        );

        self::assertFalse($policy->allows($file, 'txt', 'none'));
    }

    public function test_custom_blocks_extend_defaults_in_every_mode(): void
    {
        $config = new Repository;

        $config->set(
            'filesystems.mimes',
            [
                'blocked' => [
                    'PHP*' => 'application/custom',
                    'log' => 'application/log',
                ],
                'black' => [
                    'txt' => 'text/plain',
                ],
                'white' => [
                    'txt' => [
                        'text/plain',
                        'application/custom',
                        'application/x-php',
                    ],
                ],
            ],
        );

        $filter = new MimeFilter(new FilesystemConfigStore($config));

        foreach (['none', 'black', 'white'] as $mode) {
            /** @var UploadedFile&MockInterface $file */
            $file = m::mock(UploadedFile::class);
            $file->shouldReceive('getMimeType')->andReturn(
                'text/plain',
                'application/x-php',
                'application/custom',
                'text/plain',
                'text/plain',
            );

            self::assertFalse($filter->allows($file, 'php83', $mode));
            self::assertFalse($filter->allows($file, 'txt', $mode));
            self::assertFalse($filter->allows($file, 'txt', $mode));
            self::assertFalse($filter->allows($file, 'log', $mode));
            self::assertTrue($filter->allows($file, 'txt', $mode));
        }
    }

    public function test_invalid_blocks_deny_uploads_and_log_safely(): void
    {
        $config = new Repository;
        $config->set('filesystems.mimes.white', ['txt' => 'text/plain']);

        /** @var LoggerInterface&MockInterface $logger */
        $logger = m::mock(LoggerInterface::class);
        $filter = new MimeFilter(new FilesystemConfigStore($config, $logger));
        /** @var UploadedFile&MockInterface $file */
        $file = m::mock(UploadedFile::class);
        $file->shouldReceive('getMimeType')->andReturn('text/plain');

        self::assertTrue($filter->allows($file, 'txt', 'white'));
        self::assertFalse($filter->allows($file, 'phtml', 'none'));

        $invalid = [
            null,
            [],
            'invalid',
            [
                'log' => [],
            ],
            [
                'log' => [
                    'text/plain',
                    false,
                ],
            ],
            [
                'log' => 'invalid',
            ],
            [
                'lo*g' => 'text/plain',
            ],
            [
                'text/plain',
            ],
        ];

        $logger->shouldReceive('error')
            ->times(count($invalid))
            ->with('Invalid filesystems.mimes.blocked configuration; upload denied.');

        foreach ($invalid as $rules) {
            $config->set('filesystems.mimes.blocked', $rules);

            self::assertFalse($filter->allows($file, 'txt', 'none'));
        }
    }

    public function test_checks_all_extensions_and_reserved_names(): void
    {
        $config = new Repository;
        $config->set('filesystems.mimes.blocked', ['custom' => 'application/custom']);
        $filter = new MimeFilter(new FilesystemConfigStore($config));

        foreach ([
            '.HTACCESS',
            '.htpasswd',
            '.User.ini',
            'web.config',
            'image.png.',
            'image.png ',
            'image.png:stream',
            'image.PHP8.png',
            'page.shtml',
            'page.SHTML.png',
            'image.pht .png',
            'image.custom.jpg',
        ] as $name) {
            self::assertTrue($filter->blocksFilename($name), $name);
        }

        self::assertTrue($filter->blocksFilename('photo', 'application/custom'));

        self::assertFalse($filter->blocksFilename('보고서.2026.12.pdf'));
        self::assertFalse($filter->blocksFilename('backup.tar.gz'));
    }

    #[DataProvider('uploads')]
    public function test_upload_policy(
        string $filter,
        string $extension,
        string $mime,
        ?string $guess,
        bool $allowed,
    ): void {
        $settings = [
            'filter' => $filter,
            'mimes' => [
                'blocked' => self::$blocked,
                'white' => [
                    'png' => 'image/png',
                    'svg' => 'image/svg+xml',
                    'opaque' => 'application/x-safe-unknown',
                ],
                'black' => [
                    'png' => 'image/png',
                    'pdf' => 'application/pdf',
                    'phar' => 'application/x-httpd-php',
                ],
            ],
        ];

        $policy = new MimeFilter(
            new FilesystemConfigStore(new Repository(['filesystems' => $settings])),
        );
        /** @var UploadedFile&MockInterface $file */
        $file = m::mock(UploadedFile::class);
        $file->shouldReceive('getClientOriginalExtension')
            ->andReturn($extension);
        $file->shouldReceive('getMimeType')->andReturn($mime);
        $file->shouldReceive('guessExtension')->andReturn($guess);

        self::assertSame($allowed, $policy->isValid($file));
    }

    public static function uploads(): array
    {
        return [
            'SWF with unrelated MIME' => [
                'black',
                'SwF',
                'application/octet-stream',
                null,
                false,
            ],
            'SWF with unrelated extension' => [
                'none',
                'txt',
                'application/x-shockwave-flash',
                null,
                false,
            ],
            'SWF with Adobe MIME' => [
                'white',
                'png',
                'application/vnd.adobe.flash.movie',
                null,
                false,
            ],
            'inferred SWF extension' => [
                'black',
                '',
                'application/octet-stream',
                'swf',
                false,
            ],
            'Flash video' => [
                'black',
                'flv',
                'video/x-flv',
                null,
                false,
            ],
            'Flash MP4 container' => [
                'black',
                'f4v',
                'video/mp4',
                null,
                false,
            ],
            'ordinary MP4' => [
                'black',
                'mp4',
                'video/mp4',
                null,
                true,
            ],
            'versioned PHP extension' => [
                'none',
                'PHP83',
                'text/plain',
                null,
                false,
            ],
            'single-digit PHP extension' => [
                'none',
                'php8',
                'text/plain',
                null,
                false,
            ],
            'PHP extension with letters' => [
                'none',
                'phpabc',
                'text/plain',
                null,
                false,
            ],
            'PHP MIME without suffix' => [
                'black',
                'txt',
                'application/x-httpd-php',
                null,
                false,
            ],
            'PHP MIME with letters' => [
                'none',
                'txt',
                'application/x-httpd-php-source',
                null,
                false,
            ],
            'PHP not at start' => [
                'black',
                'xphp',
                'text/plain',
                null,
                true,
            ],
            'PHT without suffix' => [
                'none',
                'pht',
                'text/plain',
                null,
                false,
            ],
            'PHTM extension' => [
                'black',
                'phtm',
                'text/plain',
                null,
                false,
            ],
            'PHTML extension' => [
                'black',
                'phtml',
                'text/plain',
                null,
                false,
            ],
            'mixed-case PHT with numeric suffix' => [
                'none',
                'PhT5',
                'text/plain',
                null,
                false,
            ],
            'PHT not at start' => [
                'black',
                'xpht',
                'text/plain',
                null,
                true,
            ],
            'exact extension rule does not match a numeric suffix' => [
                'black',
                'swf2',
                'text/plain',
                null,
                true,
            ],
            'exact MIME rule does not match a numeric suffix' => [
                'none',
                'bin',
                'application/x-php2',
                null,
                true,
            ],
            'versioned PHP MIME with parameters' => [
                'black',
                'txt',
                'application/x-httpd-php8; charset=utf-8',
                null,
                false,
            ],
            'Flash MIME with parameters' => [
                'none',
                'txt',
                'application/x-shockwave-flash; version=10',
                null,
                false,
            ],
            'php matching' => [
                'black',
                'php',
                'application/x-httpd-php',
                null,
                false,
            ],
            'php disguised as text' => [
                'black',
                'PhP',
                'text/plain',
                null,
                false,
            ],
            'phar disguised as archive' => [
                'none',
                'PHAR',
                'application/octet-stream',
                null,
                false,
            ],
            'executable mime with image suffix' => [
                'white',
                'png',
                'application/x-httpd-php',
                null,
                false,
            ],
            'executable mime without suffix' => [
                'none',
                '',
                'application/x-php',
                'php',
                false,
            ],
            'fileinfo php mime with ordinary suffix' => [
                'black',
                'txt',
                'text/x-php',
                null,
                false,
            ],
            'inferred executable suffix' => [
                'black',
                '',
                'application/octet-stream',
                'phar',
                false,
            ],
            'ordinary listed png' => [
                'black',
                'PNG',
                'image/png',
                null,
                true,
            ],
            'listed png mime mismatch' => [
                'black',
                'png',
                'text/plain',
                null,
                false,
            ],
            'ordinary listed pdf' => [
                'black',
                'pdf',
                'application/pdf',
                null,
                true,
            ],
            'unlisted binary allowed by legacy black' => [
                'black',
                'bin',
                'application/octet-stream',
                null,
                true,
            ],
            'allowlisted MIME accepted' => [
                'white',
                'png',
                'image/png',
                null,
                true,
            ],
            'listed check does not grant allowlist access' => [
                'white',
                'pdf',
                'application/pdf',
                null,
                false,
            ],
            'allowlist rejects unknown extension' => [
                'white',
                'unknown',
                'image/png',
                null,
                false,
            ],
            'extensionless png inferred' => [
                'white',
                '',
                'image/png',
                'png',
                true,
            ],
            'extensionless mime fallback' => [
                'white',
                '',
                'application/x-safe-unknown',
                null,
                true,
            ],
            'extensionless unknown denied' => [
                'white',
                '',
                'application/x-unknown',
                null,
                false,
            ],
            'svg remains supported' => [
                'white',
                'svg',
                'image/svg+xml',
                null,
                true,
            ],
        ];
    }
}
