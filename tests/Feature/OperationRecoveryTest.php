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
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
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

    private string $operationFile;

    /** @var resource|null */
    private $workerLease;

    /**
     * 실행 중에는 진행 상황만 표시하고 복구 명령은 안내하지 않는다.
     */
    public function test_running_update_shows_progress_not_recovery(): void
    {
        $this->admin();
        $this->startCoreUpdate('Updating dependencies');
        $original = $this->readOperationState();

        $this->operationProgress('ko')
            ->assertJsonPath('data.status', 'running')
            ->assertJsonPath('data.in_progress', expect: true)
            ->assertJsonPath('data.log', 'Updating dependencies')
            ->assertJsonPath('data.recoverable', expect: false);

        self::assertStringNotContainsString('xe:operation:reset', $this->statusOutput());
        self::assertSame($original, $this->readOperationState());
    }

    /**
     * 중단된 작업의 상태를 변경하지 않고 현재 소유자의 복구 명령을 안내한다.
     */
    public function test_interrupted_update_offers_owner_recovery(): void
    {
        if (PHP_OS_FAMILY === 'Windows') {
            self::markTestSkipped('Windows에서는 자식 프로세스의 종료를 확인할 수 없습니다.');
        }

        $this->admin();
        $this->startCoreUpdate();
        $this->stopWorker();
        $ownerId = $this->operator->getId();
        $original = $this->readOperationState();

        $this->operationProgress('ko')
            ->assertJsonPath('data.status', 'interrupted')
            ->assertJsonPath('data.status_label', '작업 중단')
            ->assertJsonPath('data.process', 'ended')
            ->assertJsonPath('data.locked', expect: true)
            ->assertJsonPath('data.in_progress', expect: false)
            ->assertJsonPath('data.failed', expect: false)
            ->assertJsonPath('data.error', expect: null)
            ->assertJsonPath('data.recoverable', expect: true)
            ->assertJsonPath('data.retry_url', expect: null)
            ->assertJsonPath('data.redirect', expect: null);

        $output = $this->statusOutput();

        self::assertStringContainsString('interrupted', $output);
        self::assertStringContainsString('xe:operation:reset '.$ownerId, $output);
        self::assertSame($original, $this->readOperationState());
    }

    /**
     * 작업자 잠금의 소유자가 다르면 종료 여부를 확정하거나 복구를 허용하지 않는다.
     */
    public function test_mismatched_worker_lease_prevents_recovery(): void
    {
        $this->admin();
        $this->startCoreUpdate();
        $this->stopWorker();
        $this->replaceLeaseOwner('another-owner');
        $original = $this->readOperationState();

        $this->operationProgress('ko')
            ->assertJsonPath('data.status', 'unknown')
            ->assertJsonPath('data.process', 'unknown')
            ->assertJsonPath('data.failed', expect: false)
            ->assertJsonPath('data.recoverable', expect: false)
            ->assertJsonPath('data.retry_url', expect: null);

        self::assertStringNotContainsString('xe:operation:reset', $this->statusOutput());
        self::assertSame($original, $this->readOperationState());
    }

    /**
     * 만료 후에도 실행 중이면 상태를 보존하고 로그의 인증 정보를 가린다.
     */
    public function test_expired_poll_keeps_state_and_masks_output(): void
    {
        $this->admin();
        $this->startExpiredPluginOperation();
        $original = $this->readOperationState();

        $response = $this->operationProgress()
            ->assertJsonPath('data.status', 'expired')
            ->assertJsonPath('data.process', 'running')
            ->assertJsonPath('data.recoverable', expect: false)
            ->assertJsonPath('data.in_progress', expect: true)
            ->assertJsonPath('data.succeed', expect: false)
            ->assertJsonPath('data.retry_url', expect: null);

        $log = $response->json('data.log');

        self::assertStringContainsString('<script>alert(1)</script>', $log);
        self::assertStringContainsString('Proxy-Authorization: [REDACTED]', $log);

        $response->assertDontSee('private-value', escape: false)
            ->assertDontSee('operation-proxy-fixture', escape: false);

        $this->recoverOperation($this->operator->getId())->assertConflict();

        self::assertSame($original, $this->readOperationState());
    }

    /**
     * 언어별로 대기, 성공, 실패 상태의 후속 조치와 안내 문구를 검증한다.
     */
    #[DataProvider('operationLocales')]
    public function test_operation_states_offer_distinct_actions(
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
        $this->operator->setPluginMode(runFlagOrLogFile: false)->save();

        $this->operationProgress()
            ->assertJsonPath('data.status', 'ready')
            ->assertJsonPath('data.in_progress', expect: true)
            ->assertJsonPath('data.recoverable', expect: false)
            ->assertJsonPath('data.retry_url', expect: null);

        $this->startExpiredPluginOperation();
        $this->operator->succeed();
        $this->operator->unlock();
        $this->stopWorker();

        $this->operationProgress()
            ->assertJsonPath('data.status', 'succeed')
            ->assertJsonPath('data.succeed', expect: true)
            ->assertJsonPath('data.redirect', route('settings.plugins.installed'));

        $this->failPluginOperation();

        $this->operationProgress($locale)
            ->assertJsonPath('data.status', 'failed')
            ->assertJsonPath('data.process', 'ended')
            ->assertJsonPath('data.status_label', $failed)
            ->assertJsonPath('data.process_label', $ended)
            ->assertJsonPath('data.type_label', $plugin)
            ->assertJsonPath('data.log_error', $missingLog)
            ->assertJsonPath('data.recoverable', expect: true)
            ->assertJsonPath('data.succeed', expect: false)
            ->assertJsonPath('data.last_error', 'Failure: token=[REDACTED]')
            ->assertJsonStructure(['data' => ['error' => [
                'top_line',
                'doctor_checks' => [['name', 'status', 'detail', 'recommendation']],
            ]]])
            ->assertJsonFragment([
                'name' => 'XE installed marker',
                'status' => 'warning',
            ])
            ->assertJsonPath('data.retry_url', expect: null)
            ->assertJsonMissingPath('operator')
            ->assertDontSee('private-value');

        $indexUrl = route(
            'settings.operation.index',
            absolute: false,
        );

        $this->getJson($indexUrl)
            ->assertOk()
            ->assertJsonPath('status.last_error', 'Failure: token=[REDACTED]')
            ->assertJsonMissingPath('operator')
            ->assertDontSee('private-value');

        $this->operationPage($locale)
            ->assertSee($heading)
            ->assertSee($refresh)
            ->assertSee($recover)
            ->assertSee($locale === 'ko' ? '첫 오류 줄' : 'First error line')
            ->assertSee($locale === 'ko' ? '진단 항목' : 'Diagnostic checks')
            ->assertSee('<code>php artisan xe:operation:status</code>', escape: false)
            ->assertSee('<code>php artisan xe:operation:log</code>', escape: false)
            ->assertDontSee('private-value');
    }

    /**
     * @return array<string, array{
     *     locale: string,
     *     heading: string,
     *     refresh: string,
     *     recover: string,
     *     failed: string,
     *     ended: string,
     *     plugin: string,
     *     missingLog: string,
     * }>
     */
    public static function operationLocales(): array
    {
        return [
            'Korean' => [
                'locale' => 'ko',
                'heading' => '작업 상태',
                'refresh' => '상태 새로고침',
                'recover' => '종료된 작업 복구',
                'failed' => '실패',
                'ended' => '종료됨',
                'plugin' => '플러그인',
                'missingLog' => '작업 로그가 없거나 로그 디렉터리 밖에 있습니다.',
            ],
            'English' => [
                'locale' => 'en',
                'heading' => 'Operation status',
                'refresh' => 'Refresh status',
                'recover' => 'Recover ended operation',
                'failed' => 'Failed',
                'ended' => 'Ended',
                'plugin' => 'Plugin',
                'missingLog' => 'The operation log is missing or outside the log directory.',
            ],
        ];
    }

    public function test_invalid_recovery_id_leaves_lock_intact(): void
    {
        $this->admin();
        $this->endExpiredPluginOperation();
        $original = $this->readOperationState();

        $this->recoverOperation(str_repeat('A', 32))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('id');

        self::assertSame($original, $this->readOperationState());
    }

    /**
     * 복구만으로 재시작하지 않으며 이전 소유자는 새 작업을 복구할 수 없다.
     */
    public function test_recovery_skips_retry_and_spares_new_owner(): void
    {
        $this->admin();
        $id = $this->endExpiredPluginOperation();
        $original = $this->readOperationState();

        $response = $this->recoverOperation($id, 'ko')
            ->assertOk()
            ->assertJsonPath(
                'message',
                '작업을 복구했습니다. 작업을 다시 시작하지는 않았습니다. 재시도하기 전에 실패 원인을 확인하세요.',
            );

        $backupPath = $this->directory.'/app/'.$response->json('backup');

        self::assertStringEqualsFile($backupPath, $original);
        self::assertFalse($this->operator->isLocked());
        self::assertTrue($this->operator->isExpired());

        $this->recoverOperation($id)->assertConflict();

        $this->operator->setPrivateMode(runFlagOrLogFile: false)->save();
        $replacement = $this->readOperationState();

        $this->recoverOperation($id, 'en')
            ->assertConflict()
            ->assertJsonPath(
                'message',
                'The operation was changed by another process. Refresh its status.',
            );

        self::assertSame($replacement, $this->readOperationState());
    }

    /**
     * 비회원과 일반 회원, 관리 등급 회원의 접근을 거부하고 작업 상태를 보존한다.
     */
    public function test_only_admins_can_read_or_recover_operations(): void
    {
        $id = $this->endExpiredPluginOperation();
        $original = $this->readOperationState();

        $indexUrl = route(
            'settings.operation.index',
            absolute: false,
        );

        $progressUrl = route(
            'settings.operation.progress',
            absolute: false,
        );

        foreach ([null, Rating::USER, Rating::MANAGER] as $rating) {
            if ($rating !== null) {
                $user = new User;
                $user->status = User::STATUS_ACTIVATED;
                $user->id = 'operation-member';
                $user->rating = $rating;
                $this->actingAs($user);
            }

            $this->getJson($indexUrl)->assertUnauthorized();
            $this->getJson($progressUrl)->assertUnauthorized();

            $this->recoverOperation($id)->assertUnauthorized();

            self::assertSame($original, $this->readOperationState());
        }
    }

    /**
     * 테스트 환경의 CSRF 예외를 끄고 요청 토큰을 검증한다.
     */
    public function test_recovery_requires_valid_csrf(): void
    {
        $this->admin();
        $id = $this->endExpiredPluginOperation();
        $original = $this->readOperationState();

        $this->app->instance(
            VerifyCsrfToken::class,
            new class($this->app, $this->app['encrypter']) extends VerifyCsrfToken
            {
                /**
                 * 실제 요청과 동일하게 CSRF 검사를 수행한다.
                 */
                protected function runningUnitTests()
                {
                    return false;
                }
            },
        );

        $url = route(
            'settings.operation.recover',
            absolute: false,
        );

        $session = ['_token' => 'operation-csrf'];

        $this->withSession($session)
            ->postJson($url, ['id' => $id, '_token' => 'invalid'])
            ->assertStatus(419);

        self::assertSame($original, $this->readOperationState());

        $this->withSession($session)
            ->postJson($url, ['id' => $id, '_token' => $session['_token']])
            ->assertOk();
    }

    /**
     * 강제 옵션은 확인 질문만 생략하며 로그 명령은 인증 정보만 가리고 HTML을 그대로 출력한다.
     */
    public function test_force_skips_only_prompt_logs_keep_raw_html(): void
    {
        $this->startExpiredPluginOperation();
        $original = $this->readOperationState();
        $reset = $this->command(OperationResetCommand::class);

        self::assertSame(1, $reset->execute(['--force' => true]));
        self::assertStringContainsString('still running', $reset->getDisplay());
        self::assertSame($original, $this->readOperationState());

        $this->stopWorker();

        self::assertStringContainsString($this->operator->getId(), $this->statusOutput());

        $log = $this->command(OperationLogCommand::class);

        self::assertSame(0, $log->execute([]));

        $output = $log->getDisplay();

        self::assertStringContainsString('<script>alert(1)</script>', $output);
        self::assertStringContainsString('Proxy-Authorization: [REDACTED]', $output);
        self::assertStringNotContainsString('private-value', $output);
        self::assertStringNotContainsString('operation-proxy-fixture', $output);

        self::assertSame(1, $reset->execute([], ['interactive' => false]));
        self::assertSame($original, $this->readOperationState());

        self::assertSame(0, $reset->execute(['--force' => true]));
        self::assertSame(1, $reset->execute(['--force' => true]));

        $backups = glob($this->operationFile.'.recovery-*.json');

        self::assertCount(1, $backups);
        self::assertStringEqualsFile($backups[0], $original);
    }

    /**
     * 손상된 상태 파일을 덮어쓰지 않고 일반 명령과 진단을 실행할 수 있어야 한다.
     */
    public function test_corrupt_state_allows_artisan_and_diagnostics(): void
    {
        $corruptState = '{"lock":';
        file_put_contents($this->operationFile, $corruptState);

        $this->artisan('list')->assertExitCode(0);

        $status = $this->command(OperationStatusCommand::class);

        self::assertSame(1, $status->execute([]));

        $output = $status->getDisplay();

        self::assertStringContainsString('corrupt', $output);
        self::assertStringContainsString('Status lookup failed', $output);
        self::assertStringNotContainsString('xe:operation:reset', $output);

        $reset = $this->command(OperationResetCommand::class);

        self::assertSame(1, $reset->execute(['--force' => true]));
        self::assertSame($corruptState, $this->readOperationState());

        $this->admin();
        $this->operationProgress('ko')
            ->assertJsonPath('data.diagnostic', expect: true)
            ->assertJsonPath('data.status_label', '상태 조회 실패')
            ->assertJsonPath('data.failed', expect: false)
            ->assertJsonPath('data.error', expect: null)
            ->assertJsonPath('data.retry_url', expect: null)
            ->assertJsonPath('data.recoverable', expect: false);

        self::assertSame($corruptState, $this->readOperationState());
    }

    /**
     * 업데이트 이력에는 로그 원문 대신 작업 상태 링크를 표시한다.
     */
    public function test_update_history_links_without_rendering_html(): void
    {
        $this->endExpiredPluginOperation();
        $this->operator->failed();
        $this->operator->unlock();

        $html = view(
            'update.case.updatable',
            [
                'operation' => $this->operator->getOperation(),
                'updatables' => [],
                'installedVersion' => '0.0.0',
                'localUpdateAvailable' => true,
                'useCoreWebUpdate' => true,
            ],
        )->render();

        self::assertStringContainsString(route('settings.operation.index'), $html);
        self::assertStringNotContainsString('private-value', $html);
        self::assertStringNotContainsString('<script>alert(1)</script>', $html);
    }

    /**
     * @return array<string, array{
     *     input: array<string, string>,
     *     indexResponses: list<string
     * null>,
     *     expectedUpdate?: array{
     *         version: string,
     *         '--skip-download': bool,
     *         '--skip-composer': bool,
     *     },
     *     error?: string,
     * }>
     */
    public static function coreUpdateTargets(): array
    {
        return [
            'local without remote index' => [
                'input' => [
                    'skip-composer' => 'Y',
                ],
                'indexResponses' => [],
                'expectedUpdate' => [
                    'version' => 'local',
                    '--skip-download' => true,
                    '--skip-composer' => true,
                ],
            ],
            'explicit local target runs Composer by default' => [
                'input' => [
                    'version' => 'local',
                    'skip-download' => 'Y',
                ],
                'indexResponses' => [],
                'expectedUpdate' => [
                    'version' => 'local',
                    '--skip-download' => true,
                    '--skip-composer' => false,
                ],
            ],
            'remote always runs Composer' => [
                'input' => [
                    'version' => '99.0.0',
                    'skip-composer' => 'Y',
                ],
                'indexResponses' => [
                    '99.0.0.zip',
                ],
                'expectedUpdate' => [
                    'version' => '99.0.0',
                    '--skip-download' => false,
                    '--skip-composer' => false,
                ],
            ],
            'remote cannot skip download' => [
                'input' => [
                    'version' => '99.0.0',
                    'skip-download' => 'Y',
                ],
                'indexResponses' => [],
                'error' => 'unknownVersion',
            ],
            'unlisted remote version' => [
                'input' => [
                    'version' => '98.0.0',
                ],
                'indexResponses' => [
                    '99.0.0.zip',
                ],
                'error' => 'unknownVersion',
            ],
            'older release cannot be selected' => [
                'input' => [
                    'version' => '0.0.0',
                ],
                'indexResponses' => [],
                'error' => 'unknownVersion',
            ],
            'unavailable remote index' => [
                'input' => [
                    'version' => '99.0.0',
                ],
                'indexResponses' => [
                    null,
                ],
                'error' => 'coreReleaseCheckFailed',
            ],
        ];
    }

    /**
     * @param array<string, string> $input
     * @param list<string|null> $indexResponses
     * @param  array{
     *     version: string,
     *     '--skip-download': bool,
     *     '--skip-composer': bool,
     * }|null  $expectedUpdate
     */
    #[DataProvider('coreUpdateTargets')]
    public function test_web_queues_only_local_or_listed_updates(
        array $input,
        array $indexResponses,
        ?array $expectedUpdate = null,
        ?string $error = null,
    ): void {
        $this->withoutMiddleware();

        if (($input['version'] ?? null) === 'local') {
            $input['version'] = __XE_VERSION__;
        }

        config([
            'xe.settings.use_core_web_update' => true,
            'xe.console_allow_url_fopen' => false,
        ]);

        $this->mockReleaseIndex($indexResponses);

        $queued = null;

        if ($expectedUpdate === null) {
            Artisan::shouldReceive('call')->never();
        } else {
            Artisan::shouldReceive('call')
                ->once()
                ->andReturnUsing(
                    static function (string $command, array $options) use (&$queued): int {
                        $queued = [$command, $options];

                        return 0;
                    },
                );
        }

        $updateUrl = route(
            'settings.coreupdate.update',
            absolute: false,
        );

        $response = $this->from(route('settings.coreupdate.show'))
            ->put($updateUrl, $input);

        if ($expectedUpdate === null) {
            $response->assertRedirect(route('settings.coreupdate.show'))
                ->assertSessionHas(
                    'alert',
                    [
                        'type' => 'danger',
                        'message' => xe_trans('xe::'.$error, ['ver' => $input['version']]),
                    ],
                );

            self::assertNull($this->operator->getOperation());

            return;
        }

        $response->assertRedirect(route('settings.operation.index'));

        if ($expectedUpdate['version'] === 'local') {
            $expectedUpdate['version'] = __XE_VERSION__;
        }

        $expectedUpdate['--no-interaction'] = true;
        $expectedUpdate['--operation-id'] = $this->operator->getId();

        self::assertSame(['xe:update', $expectedUpdate], $queued);
    }

    /**
     * 릴리스 목록이 오래되었거나 조회되지 않아도 로컬 업데이트가 가능해야 한다.
     */
    public function test_index_failure_keeps_local_update_form(): void
    {
        foreach (['stale', 'unavailable'] as $status) {
            $latestVersion = null;

            if ($status === 'stale') {
                $latestVersion = '0.0.0';
            }

            $data = [
                'available' => true,
                'coreStatus' => $status,
                'installedVersion' => '0.0.0',
                'latest' => $latestVersion,
                'localUpdateAvailable' => true,
                'operation' => $this->operator->getOperation(Operator::TYPE_CORE),
                'plugins' => null,
                'updatables' => [],
                'useCoreWebUpdate' => true,
            ];

            $html = view('update.show', $data)->render();

            self::assertStringContainsString(route('settings.coreupdate.update'), $html);
            self::assertStringContainsString('name="skip-composer"', $html);
            self::assertStringNotContainsString('<select name="version">', $html);
            self::assertStringNotContainsString('name="skip-download"', $html);

            $data['installedVersion'] = __XE_VERSION__;
            $data['localUpdateAvailable'] = false;
            $upToDateHtml = view('update.show', $data)->render();

            self::assertStringNotContainsString('name="skip-composer"', $upToDateHtml);
        }
    }

    /**
     * 작업 기록과 로그를 테스트 전용 저장 경로에 격리한다.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->storage = $this->app->storagePath();
        $this->directory = sys_get_temp_dir().'/xe-operation-recovery-'.bin2hex(random_bytes(8));
        mkdir(
            $this->directory.'/app',
            permissions: 0700,
            recursive: true,
        );

        mkdir(
            $this->directory.'/logs',
            permissions: 0700,
        );

        $this->app->useStoragePath($this->directory);

        $this->operationFile = $this->directory.'/app/operations.json';
        $this->operator = new Operator($this->operationFile);
        $this->app->instance(Operator::class, $this->operator);
    }

    /**
     * 남은 작업자 잠금을 해제하고 테스트 저장 경로를 정리한다.
     */
    protected function tearDown(): void
    {
        if (is_resource($this->workerLease)) {
            $this->stopWorker();
        }

        $this->app->useStoragePath($this->storage);

        (new Filesystem)->deleteDirectory($this->directory);

        parent::tearDown();
    }

    /**
     * @param list<string|null> $responses
     */
    private function mockReleaseIndex(array $responses): void
    {
        $handler = new MockHandler;

        foreach ($responses as $index) {
            $response = $index === null
                ? new ConnectException(
                    'Release server unavailable',
                    new Request('GET', 'https://example.test'),
                )
                : new Response(200, [], $index);

            $handler->append($response);
        }

        $client = new Client(['handler' => $handler]);
        $this->app->instance(
            ReleaseProvider::class,
            new ReleaseProvider(new Filesystem, $client),
        );
    }

    /**
     * 작업 조회와 복구 권한을 가진 최고 관리자로 인증한다.
     */
    private function admin(): void
    {
        $user = new User;
        $user->status = User::STATUS_ACTIVATED;
        $user->id = 'operation-admin';
        $user->rating = Rating::SUPER;
        $this->actingAs($user);
    }

    /**
     * 로그를 남기고 코어 업데이트 작업자의 잠금을 유지한다.
     */
    private function startCoreUpdate(string $log = ''): void
    {
        $this->operator->setCoreMode();
        $this->startWorker($log);
    }

    /**
     * 인증 정보와 HTML이 포함된 로그를 가진 만료 작업을 실행 상태로 만든다.
     */
    private function startExpiredPluginOperation(): void
    {
        $this->operator->setPluginMode()->expiresAt('2000-01-01 00:00:00');
        $this->startWorker(
            "token=private-value\nProxy-Authorization: Basic operation-proxy-fixture\n<script>alert(1)</script>\n",
        );
    }

    /**
     * 만료 작업의 작업자 잠금을 해제하고 복구 요청에 사용할 소유자 ID를 반환한다.
     */
    private function endExpiredPluginOperation(): string
    {
        $this->startExpiredPluginOperation();
        $this->stopWorker();

        return $this->operator->getId();
    }

    /**
     * 오류 메시지를 남기고 작업 잠금을 유지한 채 플러그인 작업을 실패로 종료한다.
     */
    private function failPluginOperation(): void
    {
        $this->operator->setPluginMode()->lastError('Failure: token=private-value');
        $this->workerLease = $this->operator->startProcess();
        $this->operator->failed();
        $this->operator->lock();
        $this->stopWorker();
    }

    /**
     * 작업과 프로세스를 잠그고 테스트 로그를 기록한다.
     */
    private function startWorker(string $log): void
    {
        $this->operator->log('logs/current.log');
        $this->workerLease = $this->operator->startProcess();

        $this->operator->lock();

        file_put_contents($this->directory.'/'.$this->operator->getLogFile(), $log);
    }

    /**
     * 상태 파일을 변경하지 않고 작업자의 파일 핸들을 닫는다.
     */
    private function stopWorker(): void
    {
        fclose($this->workerLease);
        $this->workerLease = null;
    }

    /**
     * 잠금 파일의 소유자만 바꿔 상태 기록과 불일치하는 상황을 만든다.
     */
    private function replaceLeaseOwner(string $ownerId): void
    {
        $leasePath = $this->directory.'/app/.operation-'.$this->operator->getId().'.lock';

        file_put_contents($leasePath, $ownerId);
    }

    /**
     * 원본 보존 여부를 비교할 수 있도록 JSON을 해석하지 않고 읽는다.
     */
    private function readOperationState(): string
    {
        return file_get_contents($this->operationFile);
    }

    /**
     * 선택한 언어로 작업 진행 상태를 조회하고 정상 응답을 확인한다.
     */
    private function operationProgress(?string $locale = null): TestResponse
    {
        $parameters = $locale === null ? [] : ['_l' => $locale];

        $url = route(
            'settings.operation.progress',
            $parameters,
            absolute: false,
        );

        return $this->getJson($url)->assertOk();
    }

    /**
     * 지정한 작업 ID로 복구를 요청하고 성공 또는 거부 응답을 반환한다.
     */
    private function recoverOperation(string $id, ?string $locale = null): TestResponse
    {
        $parameters = $locale === null ? [] : ['_l' => $locale];

        $url = route(
            'settings.operation.recover',
            $parameters,
            absolute: false,
        );

        return $this->postJson($url, ['id' => $id]);
    }

    /**
     * 이전 JSON 응답의 영향을 제거한 뒤 작업 상태 HTML을 요청한다.
     */
    private function operationPage(string $locale): TestResponse
    {
        // 이전 JSON 요청이 남지 않도록 HTML 요청 전에 프레젠터를 다시 생성한다.
        $this->app->forgetInstance(Presenter::class);
        XePresenter::clearResolvedInstance(Presenter::class);

        $url = route(
            'settings.operation.index',
            ['_l' => $locale],
            absolute: false,
        );

        return $this->get($url, ['Accept' => 'text/html'])->assertOk();
    }

    /**
     * 작업 상태 명령이 성공했는지 확인하고 콘솔 출력을 반환한다.
     */
    private function statusOutput(): string
    {
        $command = $this->command(OperationStatusCommand::class);

        self::assertSame(0, $command->execute([]));

        return $command->getDisplay();
    }

    /**
     * @param class-string<\Illuminate\Console\Command> $class
     */
    private function command(string $class): CommandTester
    {
        $command = new $class;
        $command->setLaravel($this->app);

        return new CommandTester($command);
    }
}
