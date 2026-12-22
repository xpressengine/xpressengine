<?php

/**
 * Class ServiceIntegrationTest
 *
 * @category    Local
 * @package     Tests\Local
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Local;

use Aws\S3\S3Client;
use GuzzleHttp\Client;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Uri;
use Illuminate\Contracts\Console\Kernel;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use ReCaptcha\ReCaptcha;
use ReCaptcha\RequestMethod;
use ReCaptcha\RequestParameters;
use RuntimeException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mime\Email;
use Xpressengine\Captcha\Drivers\GoogleRecaptcha;
use Xpressengine\Captcha\Drivers\LocalCaptcha;
use Xpressengine\Captcha\Drivers\NaverCaptcha;
use Xpressengine\Http\Request;
use Xpressengine\Presenter\Html\FrontendHandler;
use Xpressengine\Storage\Exceptions\FileDoesNotExistException;
use Xpressengine\Storage\FilesystemHandler;
use Xpressengine\Storage\Storage;
use Xpressengine\User\Models\User;

/**
 *  Explicit local-only suite; intentionally outside normal Feature/Unit discovery.
 *
 * @category    Local
 * @package     Tests\Local
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class ServiceIntegrationTest extends TestCase
{
    private static array $settings;

    private static $app;

    private static S3Client $s3;

    private static string $bucket;

    private static bool $bucketCreated = false;

    public static function setUpBeforeClass(): void
    {
        $path = getenv('XE_LOCAL_INTEGRATION_CONFIG');

        if (! $path || ! is_file($path)) {
            throw new RuntimeException('Set XE_LOCAL_INTEGRATION_CONFIG to an owned disposable installation manifest.');
        }
        self::$settings = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        $site = realpath(self::$settings['site']);
        $work = realpath(dirname($path));

        if (
            ! $site
            || ! str_starts_with($site, $work.DIRECTORY_SEPARATOR)
            || ! is_file($site.'/.xe-local-validation')
        ) {
            throw new RuntimeException('Refusing to test a non-disposable installation.');
        }

        foreach ([
            's3_endpoint',
            'mailpit_url',
            'captcha_url',
        ] as $key) {
            if (parse_url(self::$settings[$key], PHP_URL_HOST) !== '127.0.0.1') {
                throw new RuntimeException('Local integration endpoints must use literal loopback addresses.');
            }
        }
        self::$app = require $site.'/bootstrap/app.php';
        self::$app->make(Kernel::class)->bootstrap();
        self::$bucket = 'xe-local-'.bin2hex(random_bytes(6));
        $disk = [
            'driver' => 's3', 'key' => 'S3RVER', 'secret' => 'S3RVER', 'region' => 'us-east-1',
            'bucket' => self::$bucket, 'endpoint' => self::$settings['s3_endpoint'],
            'url' => self::$settings['s3_endpoint'].'/'.self::$bucket,
            'use_path_style_endpoint' => true, 'throw' => true,
        ];
        self::$app['config']->set('filesystems.disks.local_s3', $disk);
        self::$s3 = new S3Client([
            'version' => 'latest', 'region' => $disk['region'], 'endpoint' => $disk['endpoint'],
            'credentials' => [
                'key' => $disk['key'],
                'secret' => $disk['secret'],
            ],
            'use_path_style_endpoint' => true,
        ]);
        self::$s3->createBucket(['Bucket' => $disk['bucket']]);
        self::$bucketCreated = true;
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$bucketCreated) {
            foreach (self::$s3->getPaginator('ListObjectsV2', ['Bucket' => self::$bucket]) as $page) {
                foreach ($page['Contents'] ?? [] as $object) {
                    self::$s3->deleteObject([
                        'Bucket' => self::$bucket,
                        'Key' => $object['Key'],
                    ]);
                }
            }
            self::$s3->deleteBucket(['Bucket' => self::$bucket]);
            self::$bucketCreated = false;
        }
    }

    public function testLegacySmtpDeliversUnicodeBodyAndAttachmentOverTheSocket(): void
    {
        $api = new Client([
            'base_uri' => self::$settings['mailpit_url'],
            'timeout' => 5,
        ]);
        $api->delete('/api/v1/messages');
        $subject = '로컬 SMTP 전송 확인';
        $body = 'XE3 Unicode 본문 🧪';
        $attachment = "Attachment bytes\x00\x01";
        // Fail before network I/O if an inherited environment redirects SMTP elsewhere.
        $stream = self::$app['mailer']->getSymfonyTransport()->getStream();

        self::assertSame('127.0.0.1', $stream->getHost());
        self::assertSame(self::$settings['smtp_port'], $stream->getPort());
        self::$app['mailer']->raw($body, static function ($mail) use ($subject, $attachment) {
            $mail->to('local-recipient@example.test')->subject($subject)
                ->attachData($attachment, 'payload.bin', ['mime' => 'application/octet-stream']);
        });
        $messages = json_decode(
            $api->get('/api/v1/messages')->getBody()->getContents(),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertSame(1, $messages['total']);
        $id = $messages['messages'][0]['ID'];
        $message = json_decode(
            $api->get('/api/v1/message/'.$id)->getBody()->getContents(),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertSame($subject, $message['Subject']);
        self::assertStringContainsString($body, $message['Text']);
        $raw = $api->get('/api/v1/message/'.$id.'/raw')->getBody()->getContents();

        self::assertStringContainsString('payload.bin', $raw);
        self::assertStringContainsString(base64_encode($attachment), $raw);
    }

    public function testIncorrectSmtpCredentialsDoNotDeliverOrFallBackToAnotherTransport(): void
    {
        $config = self::$app['config']->get('mail.mailers.smtp');
        $config['password'] = 'incorrect-local-password';
        $transport = self::$app['mail.manager']->createSymfonyTransport($config);

        self::assertSame('127.0.0.1', $transport->getStream()->getHost());
        self::assertSame(self::$settings['smtp_port'], $transport->getStream()->getPort());
        $message = (new Email)
            ->from('local-sender@example.test')->to('local-recipient@example.test')
            ->subject('Must not be delivered')->text('Invalid credential probe');
        $api = new Client([
            'base_uri' => self::$settings['mailpit_url'],
            'timeout' => 5,
        ]);
        $before = json_decode(
            $api->get('/api/v1/messages')->getBody()->getContents(),
            true,
            512,
            JSON_THROW_ON_ERROR,
        )['total'];
        $this->expectException(TransportExceptionInterface::class);

        try {
            (new Mailer($transport))->send($message);
        } finally {
            $transport->stop();
            $after = json_decode(
                $api->get('/api/v1/messages')->getBody()->getContents(),
                true,
                512,
                JSON_THROW_ON_ERROR,
            )['total'];

            self::assertSame($before, $after);
        }
    }

    public function testXeS3UploadReadStreamDownloadAndDeletePreserveBytesAndMetadata(): void
    {
        $storage = self::$app[Storage::class];
        $filesystem = self::$app[FilesystemHandler::class];
        $user = User::firstOrFail();
        $bytes = "S3 binary\x00\x01\xff\n한글";
        $file = $storage->create($bytes, 'qa', 'binary.bin', 'local_s3', null, $user);

        try {
            self::assertSame($bytes, $file->getContent());
            self::assertSame('local_s3', $file->disk);
            self::assertSame(strlen($bytes), (int) $file->size);
            $response = $storage->streamDownload($file, '다운로드.bin');
            ob_start();

            try {
                $response->sendContent();
                $downloaded = ob_get_contents();
            } finally {
                ob_end_clean();
            }
            self::assertSame($bytes, $downloaded);

            self::assertSame(1, (int) $file->fresh()->download_count);
            self::assertTrue($filesystem->exists($file));
        } finally {
            $storage->delete($file);
        }
        self::assertFalse($filesystem->exists($file));
        $this->expectException(FileDoesNotExistException::class);
        $filesystem->read($file);
    }

    public function testExtensionlessImageGetsItsMimeDerivedSuffixOnS3(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'xe-local-png-');
        $image = imagecreatetruecolor(2, 2);
        imagepng($image, $path);
        unset($image);
        $file = null;

        try {
            $bytes = file_get_contents($path);
            $upload = new UploadedFile($path, 'capture', 'image/png', UPLOAD_ERR_OK, true);
            $file = self::$app[Storage::class]->upload($upload, 'qa', null, 'local_s3', User::firstOrFail());

            self::assertSame('capture.png', $file->clientname);
            self::assertStringEndsWith('.png', $file->filename);
            self::assertSame('image/png', $file->mime);
            self::assertSame($bytes, $file->getContent());
        } finally {
            if ($file !== null) {
                self::$app[Storage::class]->delete($file);
            }
            unlink($path);
        }
    }

    public function testLocalImageCaptchaAcceptsOnceAndRejectsWrongAnswers(): void
    {
        $config = self::$app['config']->get('captcha.default');
        self::$app['config']->set('captcha.default', array_replace($config, [
            'characters' => ['A'],
            'length' => 3,
            'width' => 120,
            'height' => 36,
        ]));

        try {
            $challenge = self::$app['captcha']->create('default', true);
            $image = base64_decode(substr($challenge['img'], strpos($challenge['img'], ',') + 1), true);

            self::assertStringStartsWith('data:image/jpeg;base64,', $challenge['img']);
            self::assertNotFalse($image);
            $size = getimagesizefromstring($image);
            self::assertSame('image/jpeg', $size['mime']);
            self::assertSame([120, 36], [$size[0], $size[1]]);
            $request = Request::create('http://captcha.example.test/', 'POST', [
                'captcha' => 'aaa',
                'key' => $challenge['key'],
            ]);
            $driver = new LocalCaptcha($request, self::$app['view']);

            self::assertTrue($driver->available());
            self::assertTrue($driver->verify());
            self::assertFalse($driver->verify());

            $challenge = self::$app['captcha']->create('default', true);
            $request->merge(['captcha' => 'wrong', 'key' => $challenge['key']]);

            self::assertFalse($driver->verify());
            $request->merge(['captcha' => 'aaa']);
            self::assertFalse($driver->verify());
        } finally {
            self::$app['config']->set('captcha.default', $config);
        }
    }

    public static function googleResponses(): array
    {
        return ['accepted' => [
            'valid',
            true,
        ], 'rejected' => [
            'invalid',
            false,
        ],
            'hostname mismatch' => [
                'wrong-host',
                false,
            ], 'invalid JSON' => [
                'malformed',
                false,
            ]];
    }

    #[DataProvider('googleResponses')]
    public function testGoogleProtocolResponseAndHostnameValidation(string $token, bool $expected): void
    {
        $request = Request::create('http://captcha.example.test/', 'POST', ['g-recaptcha-response' => $token]);
        $transport = new class(self::$settings['captcha_url'].'/google') implements RequestMethod
        {
            public function __construct(private readonly string $endpoint)
            {
            }

            public function submit(RequestParameters $params)
            {
                return (new Client(['timeout' => 3]))->post(
                    $this->endpoint,
                    ['form_params' => $params->toArray()],
                )->getBody()->getContents();
            }
        };
        $driver = new GoogleRecaptcha(
            'local-site',
            'local-secret',
            $request,
            self::$app[FrontendHandler::class],
            new ReCaptcha('local-secret', $transport),
        );

        self::assertSame($expected, $driver->verify());
    }

    public static function naverResponses(): array
    {
        return ['accepted' => [
            'valid',
            true,
        ], 'rejected' => [
            'invalid',
            false,
        ],
            'truthy string rejected' => [
                'truthy',
                false,
            ], 'invalid JSON' => [
                'malformed',
                false,
            ],
            'service error' => [
                'unavailable',
                false,
            ], 'redirect not followed' => [
                'redirect',
                false,
            ]];
    }

    #[DataProvider('naverResponses')]
    public function testNaverIssuanceAndVerificationOverLocalHttp(string $value, bool $expected): void
    {
        $request = Request::create('http://captcha.example.test/', 'POST', [
            'naver_recaptcha_response' => $value, 'key' => 'local-issued-key',
        ]);
        $stack = HandlerStack::create();
        $endpoint = new Uri(self::$settings['captcha_url'].'/naver/nkey');
        $stack->push(Middleware::mapRequest(static fn (RequestInterface $request) => $request->withUri(
            $endpoint->withQuery($request->getUri()->getQuery()),
        )));
        $driver = new NaverCaptcha(
            'local-id',
            'local-secret',
            $request,
            self::$app['view'],
            new Client(['timeout' => 3, 'allow_redirects' => false, 'handler' => $stack]),
        );

        self::assertSame('local-issued-key', $driver->issueKey());
        self::assertSame($expected, $driver->verify());
    }
}
