<?php

/**
 * Class WebInstallerResponseTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/**
 * Class WebInstallerResponseTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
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
        self::assertSame(
            'http://installer.example.test',
            $response->headers->get('Location'),
        );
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
            'successful exit without completion marker' => [
                0,
                false,
            ],
            'failed exit without completion marker' => [
                1,
                false,
            ],
            'failed exit despite completion marker' => [
                1,
                true,
            ],
        ];
    }

    #[DataProvider('incompleteInstallations')]
    public function test_incomplete_installation_does_not_redirect(
        int $exitCode,
        bool $hasMarker,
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

    public function test_installer_errors_hide_credentials(): void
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

    public function test_installed_site_rejects_before_validation(): void
    {
        file_put_contents($this->app->getInstalledPath(), 'test-installation');
        Artisan::shouldReceive('call')->never();

        $this->post('/install/post')
            ->assertConflict()
            ->assertContent('Already installed.');

        $this->postJson('/install/test-db')
            ->assertConflict()
            ->assertExactJson([
                'result' => false,
                'message' => 'Already installed.',
            ]);
    }

    public function test_both_endpoints_require_a_server_configured_token_before_validation(): void
    {
        Artisan::shouldReceive('call')->never();

        foreach (['/install/post', '/install/test-db'] as $path) {
            $this->postJson($path)->assertForbidden();
            $this->postJson($path, ['install_token' => str_repeat('b', 64)])->assertForbidden();
        }

        config(['app.install_token' => null]);
        $this->postJson('/install/test-db', ['install_token' => str_repeat('a', 64)])->assertForbidden();
    }

    public function test_installation_disables_http_debug_output(): void
    {
        config(['app.debug' => true]);
        (new \App\Providers\InstallServiceProvider($this->app))->register();
        $this->assertFalse(config('app.debug'));
    }

    public function test_directory_diagnostics_hide_server_paths(): void
    {
        config(['app.env' => 'missing-'.bin2hex(random_bytes(8))]);
        $this->getJson('/install/check?key=directoryPermission')
            ->assertOk()
            ->assertJsonPath('result', false)
            ->assertJsonPath('message', 'Write permission required for installation directories.');
    }

    public function test_invalid_input_returns_json_or_form_errors(): void
    {
        Artisan::shouldReceive('call')->never();

        $this->postJson('/install/test-db', ['install_token' => str_repeat('a', 64)])
            ->assertUnprocessable()
            ->assertExactJson([
                'result' => false,
                'message' => 'Database name is required.',
            ]);

        $this->post('/install/post', ['install_token' => str_repeat('a', 64), 'database_password' => 'private-test-value'])
            ->assertUnprocessable()
            ->assertSee('history.back()', false)
            ->assertDontSee('private-test-value')
            ->assertHeaderMissing('Location');
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalStorage = $this->app->storagePath();

        $this->ownedStorage = sys_get_temp_dir().'/xe-web-install-response-'.bin2hex(random_bytes(8));

        (new Filesystem)->makeDirectory($this->ownedStorage.'/app', 0700, true);

        $this->app->useStoragePath($this->ownedStorage);
        config(['app.install_token' => str_repeat('a', 64)]);
        Route::prefix('install')->group(base_path('routes/install.php'));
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
        return $this->post(
            'http://installer.example.test/install/post',
            [
                'install_token' => str_repeat('a', 64),
                'admin_email' => 'owner@example.test',
                'admin_password' => 'local-test-password',
                'admin_password_confirmation' => 'local-test-password',
                'database_name' => 'owned_test_database',
                'database_password' => 'unused-local-password',
                'web_url' => 'http://installer.example.test',
            ],
        )->baseResponse;
    }
}
