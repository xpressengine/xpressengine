<?php

/**
 * Class OperationRecoveryTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use App\Console\Commands\Operation\OperationLogCommand;
use App\Console\Commands\Operation\OperationResetCommand;
use App\Console\Commands\Operation\OperationStatusCommand;
use App\Facades\XePresenter;
use App\Http\Middleware\VerifyCsrfToken;
use Exception;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\TestCase;
use Xpressengine\Foundation\Operator;
use Xpressengine\Foundation\ReleaseProvider;
use Xpressengine\Presenter\Presenter;
use Xpressengine\User\Models\User;
use Xpressengine\User\Rating;

/**
 * Class OperationRecoveryTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class OperationRecoveryTest extends TestCase
{
    use DatabaseTransactions;

    private string $storage;

    private string $directory;

    private Operator $operator;

    public function test_expired_worker_polling_preserves_state_and_masks_output(): void
    {
        $this->admin();
        $lease = $this->operation();
        $original = file_get_contents($this->directory.'/app/operations.json');

        try {
            $response = $this->getJson(route('settings.operation.progress', [], false));

            $response->assertOk()->assertJsonPath('data.status', 'expired')
                ->assertJsonPath('data.process', 'running')
                ->assertJsonPath('data.recoverable', false)
                ->assertJsonPath('data.in_progress', true)
                ->assertJsonPath('data.succeed', false)
                ->assertJsonPath('data.retry_url', null);

            $this->assertStringContainsString(
                '<script>alert(1)</script>',
                $response->json('data.log'),
            );
            self::assertStringContainsString('Proxy-Authorization: [REDACTED]', $response->json('data.log'));
            $response
                ->assertDontSee('private-value', false)
                ->assertDontSee('operation-proxy-fixture', false);

            $this->postJson(
                route(
                    'settings.operation.recover',
                    [],
                    false,
                ),
                ['id' => $this->operator->getId()],
            )->assertStatus(409);

            $this->assertSame(
                $original,
                file_get_contents($this->directory.'/app/operations.json'),
            );
        } finally {
            fclose($lease);
        }
    }

    #[DataProvider('operationLocales')]
    public function test_operation_states_keep_distinct_follow_up_actions(
        string $locale,
        string $heading,
        string $refresh,
        string $recover,
        string $failed,
        string $ended,
        string $plugin,
        string $missingLog,
    ): void {
        $this->admin();
        $this->operator->setPluginMode(false)->save();

        $this->getJson(route('settings.operation.progress', [], false))->assertOk()
            ->assertJsonPath('data.status', 'ready')
            ->assertJsonPath('data.in_progress', true)
            ->assertJsonPath('data.recoverable', false)
            ->assertJsonPath('data.retry_url', null);

        $lease = $this->operation();

        $this->operator->succeed();
        $this->operator->unlock();

        fclose($lease);

        $this->getJson(route('settings.operation.progress', [], false))->assertOk()
            ->assertJsonPath('data.status', 'succeed')
            ->assertJsonPath('data.succeed', true)
            ->assertJsonPath('data.redirect', route('settings.plugins.installed'));

        $this->operator->setPluginMode()
            ->lastError('Failure: token=private-value');
        $lease = $this->operator->startProcess();

        $this->operator->failed();
        $this->operator->lock();

        fclose($lease);

        $this->getJson(route('settings.operation.progress', ['_l' => $locale], false))->assertOk()
            ->assertJsonPath('data.status', 'failed')
            ->assertJsonPath('data.process', 'ended')
            ->assertJsonPath('data.status_label', $failed)
            ->assertJsonPath('data.process_label', $ended)
            ->assertJsonPath('data.type_label', $plugin)
            ->assertJsonPath('data.log_error', $missingLog)
            ->assertJsonPath('data.recoverable', true)
            ->assertJsonPath('data.succeed', false)
            ->assertJsonPath('data.last_error', 'Failure: token=[REDACTED]')
            ->assertJsonFragment([
                'name' => 'XE installed marker',
                'status' => 'warning',
            ])
            ->assertJsonPath('data.retry_url', null)
            ->assertJsonMissingPath('operator')
            ->assertDontSee('private-value');
        $this->getJson(route('settings.operation.index', [], false))->assertOk()
            ->assertJsonPath('status.last_error', 'Failure: token=[REDACTED]')
            ->assertJsonMissingPath('operator')
            ->assertDontSee('private-value');

        // The singleton captures its request: recreate it before switching from
        // JSON to HTML within this test's application, just as a fresh request does.
        $this->app->forgetInstance(Presenter::class);

        XePresenter::clearResolvedInstance(Presenter::class);

        $this->get(route(
            'settings.operation.index',
            ['_l' => $locale],
            false,
        ), ['Accept' => 'text/html'])->assertOk()
            ->assertSee($heading)
            ->assertSee($refresh)
            ->assertSee($recover)
            ->assertSee('<code>php artisan xe:operation:status</code>', escape: false)
            ->assertSee('<code>php artisan xe:operation:log</code>', escape: false)
            ->assertDontSee('private-value');
    }

    public static function operationLocales(): array
    {
        return [
            'Korean' => [
                'ko',
                '작업 상태',
                '상태 새로고침',
                '종료된 작업 복구',
                '실패',
                '종료됨',
                '플러그인',
                '작업 로그가 없거나 로그 디렉터리 밖에 있습니다.',
            ],
            'English' => [
                'en',
                'Operation status',
                'Refresh status',
                'Recover ended operation',
                'Failed',
                'Ended',
                'Plugin',
                'The operation log is missing or outside the log directory.',
            ],
        ];
    }

    public function test_recovery_separates_retry_and_rejects_replacement_owners(): void
    {
        $this->admin();
        $lease = $this->operation();
        fclose($lease);

        $id = $this->operator->getId();
        $original = file_get_contents($this->directory.'/app/operations.json');

        $response = $this->postJson(route(
            'settings.operation.recover',
            ['_l' => 'ko'],
            false,
        ), ['id' => $id])->assertOk()
            ->assertJsonPath(
                'message',
                '작업을 복구했습니다. 작업을 다시 시작하지는 않았습니다. 재시도하기 전에 실패 원인을 확인하세요.',
            );

        $this->assertSame(
            $original,
            file_get_contents($this->directory.'/app/'.$response->json('backup')),
        );
        $this->assertFalse($this->operator->isLocked());
        $this->assertTrue($this->operator->isExpired());

        $this->postJson(route(
            'settings.operation.recover',
            [],
            false,
        ), ['id' => $id])->assertStatus(409);

        $this->operator->setPrivateMode(false)->save();

        $replacement = file_get_contents($this->directory.'/app/operations.json');

        $this->postJson(route(
            'settings.operation.recover',
            ['_l' => 'en'],
            false,
        ), ['id' => $id])->assertStatus(409)
            ->assertJsonPath('message', 'The operation was changed by another process. Refresh its status.');

        $this->assertSame(
            $replacement,
            file_get_contents($this->directory.'/app/operations.json'),
        );
    }

    public function test_non_administrators_cannot_read_or_recover_operations(): void
    {
        $lease = $this->operation();
        fclose($lease);

        $id = $this->operator->getId();
        $original = file_get_contents($this->directory.'/app/operations.json');

        foreach ([
            null,
            Rating::USER,
            Rating::MANAGER,
        ] as $rating) {
            if ($rating !== null) {
                $user = new User();
                $user->id = 'operation-member';
                $user->rating = $rating;
                $this->actingAs($user);
            }

            $this->getJson(route('settings.operation.index', [], false))
                ->assertStatus(401);
            $this->getJson(route('settings.operation.progress', [], false))
                ->assertStatus(401);

            $this->postJson(route(
                'settings.operation.recover',
                [],
                false,
            ), ['id' => $id])->assertStatus(401);
        }

        $this->assertSame(
            $original,
            file_get_contents($this->directory.'/app/operations.json'),
        );
    }

    public function test_recovery_requires_valid_csrf_without_bypass(): void
    {
        $this->admin();
        $lease = $this->operation();
        fclose($lease);

        $original = file_get_contents($this->directory.'/app/operations.json');

        $this->app
            ->instance(VerifyCsrfToken::class, new class($this->app, $this->app['encrypter']) extends VerifyCsrfToken
            {
                protected function runningUnitTests()
                {
                    return false;
                }
            });

        $url = route('settings.operation.recover', [], false);

        $this->withSession(['_token' => 'operation-csrf'])->postJson($url, [
            'id' => $this->operator->getId(),
            '_token' => 'invalid',
        ])->assertStatus(419);

        $this->assertSame(
            $original,
            file_get_contents($this->directory.'/app/operations.json'),
        );

        $this->withSession(['_token' => 'operation-csrf'])->postJson($url, [
            'id' => $this->operator->getId(),
            '_token' => 'operation-csrf',
        ])->assertOk();
    }

    public function test_force_skips_only_confirmation_and_log_command_keeps_html_literal(): void
    {
        $lease = $this->operation();
        $original = file_get_contents($this->directory.'/app/operations.json');
        $reset = $this->command(OperationResetCommand::class);

        try {
            $this->assertSame(1, $reset->execute(['--force' => true]));
            $this->assertStringContainsString('still running', $reset->getDisplay());
            $this->assertSame(
                $original,
                file_get_contents($this->directory.'/app/operations.json'),
            );
        } finally {
            fclose($lease);
        }

        $status = $this->command(OperationStatusCommand::class);

        $this->assertSame(0, $status->execute([]));
        $this->assertStringContainsString($this->operator->getId(), $status->getDisplay());

        $log = $this->command(OperationLogCommand::class);

        $this->assertSame(0, $log->execute([]));
        $this->assertStringContainsString('<script>alert(1)</script>', $log->getDisplay());
        $this->assertStringNotContainsString('private-value', $log->getDisplay());
        self::assertStringContainsString('Proxy-Authorization: [REDACTED]', $log->getDisplay());
        self::assertStringNotContainsString('operation-proxy-fixture', $log->getDisplay());
        $this->assertSame(1, $reset->execute([], ['interactive' => false]));
        $this->assertSame(
            $original,
            file_get_contents($this->directory.'/app/operations.json'),
        );
        $this->assertSame(0, $reset->execute(['--force' => true]));
        $this->assertSame(1, $reset->execute(['--force' => true]));
        $this->assertSame(
            [$original],
            array_map(
                'file_get_contents',
                glob($this->directory.'/app/operations.json.recovery-*.json'),
            ),
        );
    }

    public function test_corrupt_state_allows_ordinary_artisan_and_read_only_diagnostics(): void
    {
        file_put_contents($this->directory.'/app/operations.json', '{"lock":');

        $this->artisan('list')->assertExitCode(0);

        $status = $this->command(OperationStatusCommand::class);

        $this->assertSame(1, $status->execute([]));
        $this->assertStringContainsString('corrupt', $status->getDisplay());
        $this->assertSame(
            1,
            $this->command(OperationResetCommand::class)->execute(['--force' => true]),
        );
        $this->assertSame(
            '{"lock":',
            file_get_contents($this->directory.'/app/operations.json'),
        );

        $this->admin();

        $this->getJson(route('settings.operation.progress', [], false))->assertOk()
            ->assertJsonPath('data.diagnostic', true)
            ->assertJsonPath('data.recoverable', false);
    }

    public function test_core_update_history_links_without_rendering_log_html(): void
    {
        $lease = $this->operation();
        fclose($lease);

        $this->operator->failed();
        $this->operator->unlock();

        $html = view('update.case.updatable', [
            'operation' => $this->operator->getOperation(),
            'updatables' => [],
            'installedVersion' => '0.0.0',
            'localUpdateAvailable' => true,
            'useCoreWebUpdate' => true,
        ])->render();

        $this->assertStringContainsString(route('settings.operation.index'), $html);
        $this->assertStringNotContainsString('private-value', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
    }

    public static function coreUpdateTargets(): array
    {
        return [
            'local without remote index' => [['skip-composer' => 'Y'], [], 'local', null],
            'explicit local target runs Composer by default' => [
                ['version' => 'local', 'skip-download' => 'Y'], [], 'local', null,
            ],
            'remote always runs Composer' => [['version' => '99.0.0', 'skip-composer' => 'Y'], ['99.0.0.zip'], '99.0.0', null],
            'remote cannot skip download' => [['version' => '99.0.0', 'skip-download' => 'Y'], [], null, 'unknownVersion'],
            'unlisted remote version' => [['version' => '98.0.0'], ['99.0.0.zip'], null, 'unknownVersion'],
            'older release cannot be selected' => [['version' => '0.0.0'], [], null, 'unknownVersion'],
            'unavailable remote index' => [['version' => '99.0.0'], [null], null, 'coreReleaseCheckFailed'],
        ];
    }

    #[DataProvider('coreUpdateTargets')]
    public function test_web_update_only_queues_a_local_or_listed_target(
        array $input,
        array $indexResponses,
        ?string $target,
        ?string $error,
    ): void {
        $this->withoutMiddleware();

        if (($input['version'] ?? null) === 'local') {
            $input['version'] = __XE_VERSION__;
        }

        if ($target === 'local') {
            $target = __XE_VERSION__;
        }

        config([
            'xe.settings.use_core_web_update' => true,
            'xe.console_allow_url_fopen' => false,
        ]);

        $handler = new MockHandler(array_map(
            static fn (?string $index) => $index === null
                ? new ConnectException('Release server unavailable', new Request('GET', 'https://example.test'))
                : new Response(200, [], $index),
            $indexResponses,
        ));

        $this->app->instance(ReleaseProvider::class, new ReleaseProvider(new Filesystem(), new Client([
            'handler' => $handler,
        ])));

        $queued = null;

        if ($target === null) {
            Artisan::shouldReceive('call')->never();
        } else {
            Artisan::shouldReceive('call')->once()->andReturnUsing(
                static function (string $command, array $options) use (&$queued): int {
                    $queued = [$command, $options];

                    return 0;
                },
            );
        }

        $response = $this->from(route('settings.coreupdate.show'))
            ->put(route('settings.coreupdate.update', [], false), $input);

        if ($target === null) {
            $response->assertRedirect(route('settings.coreupdate.show'))->assertSessionHas('alert', [
                'type' => 'danger',
                'message' => xe_trans('xe::'.$error, [
                    'ver' => $input['version'],
                ]),
            ]);

            $this->assertNull($this->operator->getOperation());

            return;
        }

        $response->assertRedirect(route('settings.operation.index'));

        $this->assertSame(['xe:update', [
            'version' => $target,
            '--skip-download' => $target === __XE_VERSION__,
            '--skip-composer' => $target === __XE_VERSION__ && ($input['skip-composer'] ?? null) === 'Y',
            '--no-interaction' => true,
            '--operation-id' => $this->operator->getId(),
        ]], $queued);
    }

    public function test_release_index_problems_leave_the_local_update_form_available(): void
    {
        foreach (['stale', 'unavailable'] as $status) {
            $data = [
                'available' => true,
                'coreStatus' => $status,
                'installedVersion' => '0.0.0',
                'latest' => $status === 'stale' ? '0.0.0' : null,
                'localUpdateAvailable' => true,
                'operation' => $this->operator->getOperation(Operator::TYPE_CORE),
                'plugins' => null,
                'updatables' => [],
                'useCoreWebUpdate' => true,
            ];

            $html = view('update.show', $data)->render();

            $this->assertStringContainsString(route('settings.coreupdate.update'), $html);
            $this->assertStringContainsString('name="skip-composer"', $html);
            $this->assertStringNotContainsString('<select name="version">', $html);
            $this->assertStringNotContainsString('name="skip-download"', $html);

            $html = view('update.show', [
                'installedVersion' => __XE_VERSION__,
                'localUpdateAvailable' => false,
            ] + $data)->render();

            $this->assertStringNotContainsString('name="skip-composer"', $html);
        }
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->storage = $this->app->storagePath();
        $this->directory = sys_get_temp_dir().'/xe-operation-recovery-'.bin2hex(random_bytes(8));
        mkdir($this->directory.'/app', 0700, true);
        mkdir($this->directory.'/logs', 0700);

        $this->app->useStoragePath($this->directory);

        $this->operator = new Operator($this->directory.'/app/operations.json');
        $this->app->instance(Operator::class, $this->operator);
    }

    protected function tearDown(): void
    {
        $this->app->useStoragePath($this->storage);

        (new Filesystem())->deleteDirectory($this->directory);

        parent::tearDown();
    }

    private function admin(): void
    {
        $user = new User();
        $user->id = 'operation-admin';
        $user->rating = Rating::SUPER;
        $this->actingAs($user);
    }

    /**
     * @return resource
     * @throws RuntimeException If the process lease cannot be started.
     * @throws Exception If the operation cannot be locked.
     */
    private function operation()
    {
        $this->operator->setPluginMode()
            ->expiresAt('2000-01-01 00:00:00')
            ->log('logs/current.log');
        $lease = $this->operator->startProcess();

        $this->operator->lock();

        file_put_contents(
            $this->directory.'/logs/current.log',
            "token=private-value\nProxy-Authorization: Basic operation-proxy-fixture\n<script>alert(1)</script>\n",
        );

        return $lease;
    }

    private function command(string $class): CommandTester
    {
        $command = new $class();
        $command->setLaravel($this->app);

        return new CommandTester($command);
    }
}
