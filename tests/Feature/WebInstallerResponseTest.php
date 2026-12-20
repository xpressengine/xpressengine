<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\InstallController;
use Illuminate\Contracts\Cookie\QueueingFactory;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

final class WebInstallerResponseTest extends TestCase
{
    private string $originalStorage;

    private string $ownedStorage;

    public function test_completed_installation_redirects_to_the_site(): void
    {
        Artisan::shouldReceive('call')
            ->once()
            ->andReturnUsing(function (): int {
                file_put_contents($this->app->getInstalledPath(), 'test-installation');

                return 0;
            });

        $response = $this->install();

        self::assertSame(Response::HTTP_SEE_OTHER, $response->getStatusCode());
        self::assertSame('http://installer.example.test', $response->headers->get('Location'));
        self::assertFileExists($this->app->getInstalledPath());
    }

    /**
     * @return array<string, array{
     *     0: int,
     *     1: bool,
     * }>
     */
    public static function incompleteInstallations(): array
    {
        return [
            'successful exit without completion marker' => [0, false],
            'failed exit without completion marker' => [1, false],
            'failed exit despite completion marker' => [1, true],
        ];
    }

    #[DataProvider('incompleteInstallations')]
    public function test_incomplete_installation_does_not_redirect(
        int $exitCode,
        bool $hasMarker
    ): void {
        Artisan::shouldReceive('call')
            ->once()
            ->andReturnUsing(function () use ($exitCode, $hasMarker): int {
                if ($hasMarker) {
                    file_put_contents($this->app->getInstalledPath(), 'test-installation');
                }

                return $exitCode;
            });

        $response = $this->install();

        self::assertSame(Response::HTTP_INTERNAL_SERVER_ERROR, $response->getStatusCode());
        self::assertFalse($response->headers->has('Location'));
        self::assertStringContainsString('Installation failed.', $response->getContent());
    }

    public function test_installer_exception_does_not_expose_credentials(): void
    {
        $secret = 'private-database-credential';

        Artisan::shouldReceive('call')
            ->once()
            ->andThrow(new RuntimeException($secret));

        $response = $this->install();

        self::assertSame(Response::HTTP_INTERNAL_SERVER_ERROR, $response->getStatusCode());
        self::assertStringContainsString('Installation failed.', $response->getContent());
        self::assertStringNotContainsString($secret, $response->getContent());
        self::assertFileDoesNotExist($this->app->getInstalledPath());
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalStorage = $this->app->storagePath();
        $this->ownedStorage = sys_get_temp_dir().'/xe-web-install-response-'.bin2hex(random_bytes(8));
        (new Filesystem)->makeDirectory($this->ownedStorage.'/app', 0700, true);

        $this->app->useStoragePath($this->ownedStorage);
    }

    protected function tearDown(): void
    {
        try {
            $this->app->useStoragePath($this->originalStorage);

            (new Filesystem)->deleteDirectory($this->ownedStorage);
        } finally {
            parent::tearDown();
        }
    }

    private function install(): Response
    {
        $request = Request::create('http://installer.example.test/install/post', 'POST', [
            'admin_email' => 'owner@example.test',
            'admin_password' => 'local-test-password',
            'admin_password_confirmation' => 'local-test-password',
            'database_name' => 'owned_test_database',
            'database_password' => 'unused-local-password',
            'web_url' => 'http://installer.example.test',
        ]);

        return (new InstallController)->install(
            $request,
            Mockery::mock(QueueingFactory::class)
        );
    }
}
