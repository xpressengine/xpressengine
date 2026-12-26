<?php

/**
 * Class XeUpdateCommand
 *
 * @category    Commands
 * @package     App\Console\Commands
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Console\Commands;

use App\Console\Commands\Operation\ShouldOperationCommand;
use Exception;
use FilesystemIterator;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Filesystem\Filesystem;
use Override;
use RuntimeException;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Process\PhpExecutableFinder;
use Symfony\Component\Process\Process;
use Throwable;
use Xpressengine\Foundation\Application;
use Xpressengine\Foundation\Operator;
use Xpressengine\Foundation\ReleaseProvider;
use Xpressengine\Plugin\Composer\ComposerFileWriter;
use Xpressengine\Support\Archive\ZipArchiveExtractor;
use Xpressengine\Support\Archive\ZipExtractionPolicy;
use Xpressengine\Support\Migration;

/**
 * Class XeUpdateCommand
 *
 * @category    Commands
 * @package     App\Console\Commands
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[Signature('xe:update
    {version? : The target Xpressengine version}
    {--skip-composer : Skip Composer when updating to the local release}
    {--skip-download : Update only to the local release}
    {--migrations-only : Run pending core migrations without updating files, dependencies or the installed version}')]
#[Description('Update the XpressEngine')]
final class XeUpdateCommand extends ShouldOperationCommand
{
    private const array PROJECT_PRESERVED_PATHS = [
        'vendor',
        'plugins',
        'privates',
        'storage',
    ];

    private const array PROJECT_CLONE_SOURCES = [
        'composer.json',
        'composer.lock',
        'storage/app/composer.plugins.json',
        'vendor',
        'plugins',
    ];

    private const array OPTIONAL_PROJECT_CLONE_SOURCES = [
        'composer.user.json',
        'privates',
    ];

    private const int DIRECTORY_PERMISSION = 0755;

    protected const string OPERATION_TYPE = Operator::TYPE_CORE;

    /**
     * 업데이트 실패 시 복원할 기존 composer.lock의 내용.
     */
    private ?string $originalComposerLock = null;

    /**
     * 기존 vendor 디렉터리를 vendor-old로 옮겼는지 여부.
     */
    private bool $vendorBackedUp = false;

    /**
     * @var Application
     */
    protected $laravel;

    /**
     * 업데이트 대상 조회와 프로젝트 파일 교체에 필요한 서비스를 주입받는다.
     */
    public function __construct(
        Operator $operator,
        private readonly ReleaseProvider $releaseProvider,
        private readonly Filesystem $filesystem,
        private readonly ComposerFileWriter $composerFileWriter,
    ) {
        parent::__construct($operator);
    }

    /**
     * 코어 업데이트 명령을 실행한다.
     *
     * @throws Throwable
     */
    public function handle(): int
    {
        if ($this->option('migrations-only')) {
            return $this->migrateOnly();
        }

        $this->components->info(
            'Updating Xpressengine.',
        );

        $updateVersion = $this->resolveTargetVersion();

        $isQueuedLocalUpdate = $this->option('skip-download')
            && $this->operator->isCore()
            && $this->operator->isReady();

        $queuedVersion = null;

        if ($isQueuedLocalUpdate) {
            $queuedVersion = $this->operator->getVersion();
        }

        throw_if(
            $queuedVersion !== null && $queuedVersion !== $updateVersion,
            RuntimeException::class,
            'The queued update version does not match the local code.',
        );

        $installedVersion = $this->laravel->getInstalledVersion();

        throw_if(
            $installedVersion === null,
            RuntimeException::class,
            'Cannot update without a recorded installed version.',
        );

        $this->components->twoColumnDetail(
            'Version information',
            "{$installedVersion} -> {$updateVersion}",
        );

        throw_if(
            version_compare($installedVersion, $updateVersion, '>='),
            RuntimeException::class,
            "Version [{$updateVersion}] is already installed.",
        );

        if (! $this->confirmUpdateExecution($updateVersion)) {
            $this->warn(
                'Update canceled.',
            );

            return self::FAILURE;
        }

        $this->executeUpdateOperation(
            updateVersion: $updateVersion,
            installedVersion: $installedVersion,
        );

        $this->components->info(
            "Update the Xpressengine to ver.{$updateVersion}.",
        );

        return self::SUCCESS;
    }

    #[Override]
    protected function prepareQueuedOperation(InputInterface $input): ?string
    {
        $queuedId = parent::prepareQueuedOperation($input);

        // A manual migration must neither consume nor fail an update queued by the dashboard.
        if ($input->hasParameterOption('--migrations-only', true)
            && $this->operator->getId() !== null && $this->operator->isReady()) {
            throw new RuntimeException('Cannot run migrations while another operation is queued.');
        }

        return $queuedId;
    }

    private function migrateOnly(): int
    {
        if ($this->argument('version') !== null || $this->option('skip-download') || $this->option('skip-composer')) {
            $this->error('--migrations-only cannot be combined with a version, --skip-download or --skip-composer.');

            return self::INVALID;
        }

        $installedVersion = $this->laravel->getInstalledVersion();

        if ($installedVersion === null || $installedVersion === '') {
            throw new RuntimeException('Cannot migrate without a recorded installed version.');
        }

        $this->runDoctorPreflight(
            checkDatabase: true,
            failureMessage: 'Migration preflight failed. Run xe:doctor for details.',
            checkDatabaseEngine: true,
        );

        $this->startCore(function () use ($installedVersion): void {
            $this->runCoreMigrations($installedVersion);
        });

        $this->components->info("Core migrations completed. Installed version remains {$installedVersion}.");

        return self::SUCCESS;
    }

    /**
     * 로컬 배포 여부와 릴리스 목록을 기준으로 업데이트할 버전을 결정한다.
     */
    private function resolveTargetVersion(): string
    {
        $version = $this->argument('version');
        $skipDownload = (bool) $this->option('skip-download');

        throw_if(
            $skipDownload && $version && $version !== __XE_VERSION__,
            RuntimeException::class,
            '--skip-download requires the requested version to match the local code.',
        );

        // 로컬 업데이트는 릴리스 서버에 접속하지 않는다.
        if ($skipDownload || $version === __XE_VERSION__) {
            return __XE_VERSION__;
        }

        if (! $version) {
            $version = $this->releaseProvider->getLatestCoreVersion();

            if (version_compare($version, __XE_VERSION__, '<')) {
                $this->warn(
                    'The release index is older than the local code. Using the local release.',
                );
            }
        } else {
            $isListedRelease = in_array(
                $version,
                $this->releaseProvider->coreVersions(),
                strict: true,
            );

            throw_unless(
                $isListedRelease,
                RuntimeException::class,
                "Release [{$version}] is not listed by the update server. "
                .'Deploy the verified target release locally before running xe:update --skip-download.',
            );
        }

        return version_compare($version, __XE_VERSION__, '>') ? $version : __XE_VERSION__;
    }

    /**
     * 실행 옵션과 사용자 응답에 따라 업데이트 진행 여부를 결정한다.
     */
    private function confirmUpdateExecution(string $updateVersion): bool
    {
        if (! $this->input->isInteractive()) {
            return true;
        }

        return $this->confirm(
            'The Xpressengine ver.'.$updateVersion." will be updated. It may take up to a few minutes. \r\nDo you want to update?",
        );
    }

    /**
     * 파일 교체와 마이그레이션을 수행하고 실패하면 기존 의존성을 복원한다.
     */
    private function executeUpdateOperation(string $updateVersion, string $installedVersion): void
    {
        $this->originalComposerLock = null;
        $this->vendorBackedUp = false;

        $this->startCore(
            function (Operator $operator) use ($updateVersion, $installedVersion): void {
                $operator->version($updateVersion);
                $operator->save();

                $this->updateFiles($updateVersion);

                $this->components->task(
                    'Clear application cache before migration',
                    fn () => $this->clearApplicationCacheBeforeMigration(),
                );

                $this->components->info(
                    'Running migration..',
                );

                $this->runCoreMigrations($installedVersion);

                $this->checkTimeLimit();

                $this->components->task(
                    'Write installed version',
                    fn () => $this->whileOperationIsOwned(
                        fn () => $this->writeInstalledVersion($updateVersion),
                    ),
                );
            },
            function (Throwable $error): void {
                $this->restoreDependencies($error);

                if ($this->originalComposerLock !== null) {
                    $this->removeUpdateWorkspace($this->resolveTemporaryUpdatePath());
                }
            },
        );

        if ($this->vendorBackedUp) {
            $backupRemoved = $this->filesystem->deleteDirectory(
                base_path('vendor-old'),
            );

            $this->removeUpdateWorkspace(
                $this->resolveTemporaryUpdatePath(),
            );

            if (! $backupRemoved) {
                $this->warn(
                    'Update completed, but vendor-old could not be removed.',
                );
            }
        }
    }

    /**
     * 사전 점검 후 작업별 복제본에서 의존성과 부팅을 검증하고 프로젝트에 반영한다.
     */
    private function updateFiles(string $version): void
    {
        $shouldDownloadRelease = $version !== __XE_VERSION__;

        // 다운로드한 릴리스는 의존성 갱신이 필수다.
        $shouldRunComposer = $shouldDownloadRelease || ! $this->option('skip-composer');

        $workspacePath = $this->resolveTemporaryUpdatePath();
        $stagedProjectPath = $workspacePath.'/project';

        $this->runDoctorPreflight(
            checkDatabase: true,
            failureMessage: 'Update preflight failed. Run xe:doctor --check-disk-space for details.',
            checkReleaseServer: $shouldDownloadRelease,
            checkDiskSpace: true,
            checkDatabaseEngine: true,
            additionalDiskPaths: [
                base_path(),
                $workspacePath,
                $stagedProjectPath,
                $workspacePath.'/archives',
            ],
        );

        throw_if(
            $shouldRunComposer && ! $this->filesystem->isWritable(base_path()),
            RuntimeException::class,
            'Could not write to project root.',
        );

        $this->whileOperationIsOwned(function (): void {
            $this->composerFileWriter->load(sync: true);
            $this->composerFileWriter->reset()->write(sync: true);
        });

        if (! $shouldRunComposer) {
            return;
        }

        $this->output->section('Checking environment for Composer.');
        $this->prepareComposer();

        $workspaceCreated = $this->filesystem->makeDirectory(
            $workspacePath,
            mode: 0700,
        );

        throw_unless(
            $workspaceCreated,
            RuntimeException::class,
            "Cannot create update workspace [{$workspacePath}].",
        );

        // 실행 중인 vendor를 보호하기 위해 복제본에서 의존성을 갱신한다.
        try {
            $this->output->section('Clone project.');
            $this->cloneProjectForUpdate($stagedProjectPath);

            if ($shouldDownloadRelease) {
                $this->output->section('Download.');

                // 중단된 다운로드도 정리할 수 있도록 작업별 임시 경로에 저장한다.
                $this->downloadReleaseFiles(
                    $version,
                    $stagedProjectPath,
                    $workspacePath.'/archives',
                );
            }

            $this->output->section(
                'Composer update command is running.. It may take up to a few minutes.',
            );

            $this->runComposerUpdateOrFail($stagedProjectPath);

            // Composer가 삭제된 패키지를 불러오지 않도록 vendor 교체 전에 자동 로더를 갱신한다.
            if (! $shouldDownloadRelease) {
                foreach (['app', 'core/src'] as $path) {
                    $this->copyProjectCloneSourceOrFail(base_path($path), $stagedProjectPath.'/'.$path);
                }
            }

            $this->dumpComposerAutoloadOrFail($stagedProjectPath);
            $this->verifyStagedBoot($stagedProjectPath, $shouldDownloadRelease);

            $this->output->section('Merging to project.');
            $this->whileOperationIsOwned(
                fn () => $this->mergeReleaseFilesToProject($stagedProjectPath, $shouldDownloadRelease),
            );
        } finally {
            if ($this->originalComposerLock === null) {
                $this->removeUpdateWorkspace($workspacePath);
            }
        }

        $this->output->section('Dump autoload.');
        $this->dumpComposerAutoloadOrFail();
    }

    /**
     * 다른 작업과 파일이 섞이지 않도록 현재 작업 ID로 임시 경로를 구한다.
     */
    private function resolveTemporaryUpdatePath(): string
    {
        return storage_path('app/update-'.$this->operator->getId());
    }

    /**
     * 임시 작업 공간을 삭제하고 디렉터리가 남으면 경고를 출력한다.
     */
    private function removeUpdateWorkspace(string $workspacePath): void
    {
        $removed = $this->filesystem->deleteDirectory($workspacePath);

        if (! $removed || $this->filesystem->isDirectory($workspacePath)) {
            $this->warn(
                "Failed to remove update workspace [{$workspacePath}].",
            );
        }
    }

    /**
     * 업데이트에 필요한 프로젝트 파일을 복제한다.
     *
     * @param string $destination 대상 디렉터리
     *
     * @throws Exception
     */
    private function cloneProjectForUpdate(string $destination): void
    {
        $sources = array_merge(
            self::PROJECT_CLONE_SOURCES,
            array_filter(
                self::OPTIONAL_PROJECT_CLONE_SOURCES,
                static fn ($cloneSource) => file_exists(base_path($cloneSource)),
            ),
        );

        foreach ($sources as $cloneSource) {
            $source = base_path($cloneSource);
            $target = $destination.'/'.$cloneSource;

            $this->components->task(
                "Clone {$cloneSource}",
                fn () => $this->copyProjectCloneSourceOrFail($source, $target),
            );
        }
    }

    /**
     * 업데이트에 필요한 원본을 복제하고 복사에 실패하면 작업을 중단한다.
     */
    private function copyProjectCloneSourceOrFail(string $source, string $target): void
    {
        if (is_dir($source)) {
            $copied = $this->filesystem->copyDirectory(
                $source,
                $target,
            );
        } else {
            $this->ensureDirectoryExists(
                dirname($target),
            );

            $copied = $this->filesystem->copy(
                $source,
                $target,
            );
        }

        throw_unless(
            $copied,
            RuntimeException::class,
            "Failed to clone [{$source}].",
        );
    }

    /**
     * 릴리스 파일을 다운로드한다.
     *
     * @param string $targetVersion 업데이트할 버전
     * @param string $destination 대상 디렉터리
     * @param string $updatesPath 현재 작업 전용 다운로드 디렉터리
     *
     * @throws Exception|GuzzleException
     */
    private function downloadReleaseFiles(string $targetVersion, string $destination, string $updatesPath): void
    {
        $updatableVersions = $this->releaseProvider->getUpdatableVersions();

        foreach ($updatableVersions as $updatableVersion) {
            if (version_compare(
                $targetVersion,
                $updatableVersion,
                '<',
            )) {
                break;
            }

            $this->checkTimeLimit();

            $this->components->task(
                "Download and extract release v{$updatableVersion}",
                function () use ($updatableVersion, $updatesPath, $destination): void {
                    $releaseFilePath = $this->releaseProvider->download(
                        $updatableVersion,
                        $updatesPath,
                    );

                    $this->extractReleaseArchiveOrFail(
                        $releaseFilePath,
                        $destination,
                    );
                },
            );
        }
    }

    /**
     * 릴리스 압축 파일을 지정한 경로에 풀고 실패하면 작업을 중단한다.
     */
    private function extractReleaseArchiveOrFail(string $archivePath, string $destination): void
    {
        try {
            ZipArchiveExtractor::extract(
                $archivePath,
                $destination,
                ZipExtractionPolicy::CoreRelease,
            );
        } finally {
            $deleted = $this->filesystem->delete($archivePath);
        }

        throw_unless(
            $deleted,
            RuntimeException::class,
            'Failed to remove release ZIP archive.',
        );
    }

    /**
     * 작업 디렉터리에서 자동 로더 생성을 미루고 의존성을 갱신한다.
     */
    private function runComposerUpdateOrFail(string $composerWorkingDirectory): void
    {
        $composerInputs = [
            'command' => 'update',
            '--working-dir' => $composerWorkingDirectory,
            '--no-autoloader' => true,
        ];

        $this->components->task(
            'Run composer update',
            fn () => $this->runComposerCommandOrFail(
                inputs: $composerInputs,
                skipPlugin: true,
                failureMessage: 'Composer update failed.',
            ),
        );
    }

    /**
     * 지정한 작업 디렉터리 또는 현재 프로젝트의 자동 로더를 다시 생성한다.
     */
    private function dumpComposerAutoloadOrFail(?string $stagingDirectory = null): void
    {
        $composerInputs = [
            'command' => 'dump-autoload',
            '--working-dir' => $stagingDirectory ?? base_path(),
        ];

        if ($stagingDirectory !== null) {
            // 복제본에는 Artisan 실행에 필요한 소스가 없을 수 있다.
            $composerInputs['--no-scripts'] = true;
        }

        $this->components->task(
            'Run composer dump-autoload',
            fn () => $this->runComposerCommandOrFail(
                inputs: $composerInputs,
                skipPlugin: $stagingDirectory !== null,
                failureMessage: 'Composer dump-autoload failed.',
            ),
        );
    }

    /**
     * Composer 실행 전후에 제한 시간을 확인하고 실패한 종료 코드를 예외로 전달한다.
     *
     * @param array<string, mixed> $inputs
     */
    private function runComposerCommandOrFail(array $inputs, bool $skipPlugin, string $failureMessage): void
    {
        $this->checkTimeLimit();

        $composerExitCode = $this->runComposer(
            inputs: $inputs,
            skipPlugin: $skipPlugin,
            output: $this->output,
        );

        throw_if(
            $composerExitCode !== self::SUCCESS,
            RuntimeException::class,
            $failureMessage,
            $composerExitCode,
        );

        $this->checkTimeLimit();
    }

    /**
     * 실제 vendor를 교체하기 전에 별도 PHP 프로세스에서 Artisan 부팅을 확인한다.
     */
    private function verifyStagedBoot(string $stagedProjectPath, bool $shouldDownloadRelease): void
    {
        $php = (new PhpExecutableFinder)->find(includeArgs: false);

        throw_unless(
            $php,
            RuntimeException::class,
            'PHP CLI is required to verify the update.',
        );

        // 현재 프로세스에 로드된 클래스가 새 의존성의 오류를 가리지 않도록 분리한다.
        $probe = <<<'PHP'
            require 'vendor/autoload.php';
            $app = require $argv[1];

            $kernel = $app->make(
                Illuminate\Contracts\Console\Kernel::class,
            );

            exit($kernel->handle(
                new Symfony\Component\Console\Input\ArrayInput(['--version' => true]),
                new Symfony\Component\Console\Output\ConsoleOutput(),
            ));
        PHP;

        $bootstrapPath = $shouldDownloadRelease
            ? $stagedProjectPath.'/bootstrap/app.php'
            : base_path('bootstrap/app.php');

        $process = new Process(
            [$php, '-r', $probe, $bootstrapPath],
            $stagedProjectPath,
        );

        $this->components->task(
            'Verify staged Artisan boot',
            fn () => $process->mustRun(),
        );

        $this->checkTimeLimit();
    }

    /**
     * 기존 잠금 파일을 백업하고 보존 대상 경로를 제외한 파일과 의존성을 반영한다.
     */
    private function mergeReleaseFilesToProject(string $source, bool $shouldDownloadRelease): void
    {
        $this->output->write(
            ' - Copying <info>vendor</info>: ',
        );

        $vendorPath = base_path('vendor');
        $stagedVendorPath = base_path('vendor-new');
        $backupVendorPath = base_path('vendor-old');

        $hasPreviousUpdate = $this->filesystem->exists($backupVendorPath)
            || $this->filesystem->exists($stagedVendorPath);

        throw_if(
            $hasPreviousUpdate,
            RuntimeException::class,
            'Resolve the previous vendor backup or staging directory before updating.',
        );

        $this->originalComposerLock = $this->filesystem->get(base_path('composer.lock'));

        // 강제 종료 시에도 복구할 수 있도록 교체 전에 잠금 파일을 보관한다.
        $this->filesystem->replace(
            dirname($source).'/previous.lock',
            $this->originalComposerLock,
        );

        $vendorStaged = $this->filesystem->moveDirectory(
            $source.'/vendor',
            $stagedVendorPath,
        );

        throw_unless(
            $vendorStaged,
            RuntimeException::class,
            "Failed to stage [{$stagedVendorPath}].",
        );

        $this->output->writeln(
            'done',
        );

        $this->output->write(
            ' - Copying <info>core</info>: ',
        );

        $preservedPaths = $shouldDownloadRelease
            ? self::PROJECT_PRESERVED_PATHS
            : [...self::PROJECT_PRESERVED_PATHS, 'app', 'core'];

        $coreCopied = $this->copyReleaseDirectory(
            $source,
            base_path(),
            $preservedPaths,
        );

        throw_unless(
            $coreCopied,
            RuntimeException::class,
            'Failed to copy the updated core files.',
        );

        $this->output->writeln(
            'done',
        );

        $this->output->write(
            ' - Changing <info>vendor</info>: ',
        );

        $this->vendorBackedUp = $this->filesystem->moveDirectory(
            $vendorPath,
            $backupVendorPath,
        );

        throw_unless(
            $this->vendorBackedUp,
            RuntimeException::class,
            "Failed to back up [{$vendorPath}].",
        );

        $vendorReplaced = $this->filesystem->moveDirectory($stagedVendorPath, $vendorPath);

        throw_unless(
            $vendorReplaced,
            RuntimeException::class,
            "Failed to replace [{$vendorPath}].",
        );

        $this->output->writeln(
            'done',
        );

        $this->ensureVendorBinaryPermissions();
    }

    /**
     * @param list<string> $preservedPaths 현재 디렉터리에서 덮어쓰지 않을 항목
     */
    private function copyReleaseDirectory(string $source, string $destination, array $preservedPaths = []): bool
    {
        if (! $this->filesystem->isDirectory($source)) {
            return false;
        }

        $this->ensureDirectoryExists($destination);

        foreach (new FilesystemIterator($source, FilesystemIterator::SKIP_DOTS) as $item) {
            $name = $item->getBasename();

            if (
                str_starts_with($name, '.')
                || in_array(
                    $name,
                    $preservedPaths,
                    strict: true,
                )
            ) {
                continue;
            }

            $sourcePath = $item->getPathname();
            $targetPath = $destination.'/'.$name;

            $copied = $item->isDir()
                ? $this->copyReleaseDirectory($sourcePath, $targetPath)
                : $this->filesystem->copy($sourcePath, $targetPath);

            if (! $copied) {
                return false;
            }
        }

        return true;
    }

    /**
     * 의존성 교체 후 vendor 실행 파일의 권한을 정리한다.
     */
    private function ensureVendorBinaryPermissions(): void
    {
        $vendorBinaryItems = new FilesystemIterator(
            directory: base_path('vendor/bin'),
            flags: FilesystemIterator::SKIP_DOTS,
        );

        foreach ($vendorBinaryItems as $vendorBinaryItem) {
            if (! $vendorBinaryItem->isFile()) {
                continue;
            }

            $this->chmodVendorBinaryOrFail(
                $vendorBinaryItem->getPathname(),
            );
        }
    }

    /**
     * 의존 패키지의 실행 파일에 실행 권한을 부여한다.
     */
    private function chmodVendorBinaryOrFail(string $vendorBinaryPath): void
    {
        $permissionsChanged = @chmod(
            $vendorBinaryPath,
            permissions: 0755,
        );

        throw_unless(
            $permissionsChanged,
            RuntimeException::class,
            "Failed to chmod vendor binary [{$vendorBinaryPath}].",
        );
    }

    /**
     * 교체 단계에 따라 기존 vendor와 composer.lock을 복원한다.
     */
    private function restoreDependencies(Throwable $error): void
    {
        $vendorPath = base_path('vendor');
        $backupVendorPath = base_path('vendor-old');
        $stagedVendorPath = base_path('vendor-new');

        if ($this->vendorBackedUp) {
            if (
                $this->filesystem->isDirectory($vendorPath)
                && ! $this->filesystem->moveDirectory($vendorPath, $stagedVendorPath)
            ) {
                throw new RuntimeException(
                    "Cannot move failed vendor. Backup: [{$backupVendorPath}].",
                    previous: $error,
                );
            }

            if (! $this->filesystem->moveDirectory($backupVendorPath, $vendorPath)) {
                throw new RuntimeException(
                    "Cannot restore vendor from [{$backupVendorPath}].",
                    previous: $error,
                );
            }
        }

        if ($this->originalComposerLock !== null) {
            $this->filesystem->replace(
                base_path('composer.lock'),
                $this->originalComposerLock,
            );

            $this->filesystem->deleteDirectory($stagedVendorPath);
        }
    }

    /**
     * 이전 버전의 캐시가 마이그레이션에 영향을 주지 않도록 비운다.
     */
    private function clearApplicationCacheBeforeMigration(): void
    {
        $cacheClearExitCode = $this->call('cache:clear');

        throw_if(
            $cacheClearExitCode !== self::SUCCESS,
            RuntimeException::class,
            'Failed to clear cache before migration.',
            $cacheClearExitCode,
        );
    }

    /**
     * 설치된 버전을 기준으로 코어 마이그레이션을 실행한다.
     */
    private function runCoreMigrations(string $installedVersion): void
    {
        foreach ($this->filesystem->files(base_path('migrations')) as $migrationFile) {
            $basename = $migrationFile->getBasename('.php');

            $migrationName = lcfirst(
                str_replace('Migration', '', $basename),
            );

            $class = 'Xpressengine\\Migrations\\'.$basename;

            /** @var Migration $migration */
            $migration = $this->laravel->make($class);

            $this->output->write(
                " updating {$migrationName}.. ",
            );

            if ($migration->checkUpdated($installedVersion) === false) {
                $this->checkTimeLimit();

                $migration->update(
                    $installedVersion,
                );

                $this->info(
                    '[success]',
                );

                continue;
            }

            $this->warn(
                '[skipped]',
            );
        }
    }

    /**
     * 설치된 버전을 기록한다.
     */
    private function writeInstalledVersion(string $version): void
    {
        $installedPath = $this->laravel->getInstalledPath();

        $bytesWritten = file_put_contents($installedPath, $version, LOCK_EX);

        throw_if(
            $bytesWritten !== strlen($version),
            RuntimeException::class,
            "Failed to write installed version [{$installedPath}].",
        );
    }

    /**
     * 복사 대상 디렉터리가 없으면 생성한다.
     */
    private function ensureDirectoryExists(string $directoryPath): void
    {
        if ($this->filesystem->isDirectory($directoryPath)) {
            return;
        }

        $directoryCreated = $this->filesystem->makeDirectory(
            $directoryPath,
            mode: self::DIRECTORY_PERMISSION,
            recursive: true,
        );

        throw_unless(
            $directoryCreated,
            RuntimeException::class,
            "Failed to create directory [{$directoryPath}].",
        );
    }
}
