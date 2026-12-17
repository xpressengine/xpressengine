<?php

namespace Xpressengine\Tests\Storage;

use Mockery as m;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Xpressengine\Storage\MimeFilter;

class MimeFilterTest extends TestCase
{
    protected function tearDown(): void
    {
        m::close();
    }

    #[DataProvider('uploads')]
    public function testUploadPolicy(string $filter, string $extension, string $mime, ?string $guess, bool $allowed): void
    {
        $policy = new MimeFilter([
            'filter' => $filter,
            'mimes' => [
                'white' => ['png' => 'image/png', 'svg' => 'image/svg+xml', 'opaque' => 'application/x-safe-unknown'],
                'black' => ['png' => 'image/png', 'pdf' => 'application/pdf', 'phar' => 'application/x-httpd-php'],
            ],
        ]);
        $file = m::mock(UploadedFile::class);
        $file->shouldReceive('getClientOriginalExtension')->andReturn($extension);
        $file->shouldReceive('getMimeType')->andReturn($mime);
        $file->shouldReceive('guessExtension')->andReturn($guess);

        self::assertSame($allowed, $policy->isValid($file));
    }

    public static function uploads(): array
    {
        return [
            'php matching' => ['black', 'php', 'application/x-httpd-php', null, false],
            'php disguised as text' => ['black', 'PhP', 'text/plain', null, false],
            'phar disguised as archive' => ['none', 'PHAR', 'application/octet-stream', null, false],
            'executable mime with image suffix' => ['white', 'png', 'application/x-httpd-php', null, false],
            'executable mime without suffix' => ['none', '', 'application/x-php', 'php', false],
            'fileinfo php mime with ordinary suffix' => ['black', 'txt', 'text/x-php', null, false],
            'inferred executable suffix' => ['black', '', 'application/octet-stream', 'phar', false],
            'ordinary listed png' => ['black', 'PNG', 'image/png', null, true],
            'listed png mime mismatch' => ['black', 'png', 'text/plain', null, false],
            'ordinary listed pdf' => ['black', 'pdf', 'application/pdf', null, true],
            'unlisted binary allowed by legacy black' => ['black', 'bin', 'application/octet-stream', null, true],
            'whitelist allowed' => ['white', 'png', 'image/png', null, true],
            'black map not a whitelist' => ['white', 'pdf', 'application/pdf', null, false],
            'whitelist unknown suffix rejected' => ['white', 'unknown', 'image/png', null, false],
            'extensionless png inferred' => ['white', '', 'image/png', 'png', true],
            'extensionless mime fallback' => ['white', '', 'application/x-safe-unknown', null, true],
            'extensionless unknown denied' => ['white', '', 'application/x-unknown', null, false],
            'svg remains supported' => ['white', 'svg', 'image/svg+xml', null, true],
        ];
    }
}
