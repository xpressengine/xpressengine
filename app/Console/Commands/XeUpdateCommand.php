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
use RuntimeException;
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
    {--skip-download : Update only to the local release}')]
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

    /** 업데이트 실패 시 복원할 기존 composer.lock의 내용. */
    private ?string $previousLock = null;

    /** 기존 vendor 디렉터리를 vendor-old로 옮겼는지 여부. */
    private bool $vendorBackedUp = false;

    protected const string OPERATION_TYPE = Operator::TYPE_CORE;

    /** @var Application */
    protected $laravel;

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
        $this->components->info('Updating Xpressengine.');

        $updateVersion = $this->resolveTargetVersion();
        $installedVersion = $this->laravel->getInstalledVersion();

        if ($installedVersion === null) {
            throw new RuntimeException(
                'Cannot update without a recorded installed version.',
            );
        }

        $this->components->twoColumnDetail(
            'Version information',
            "{$installedVersion} -> {$updateVersion}",
        );

        if (version_compare(
            $installedVersion,
            $updateVersion,
            operator: '>=',
        )) {
            throw new RuntimeException(
                "Version [{$updateVersion}] is already installed.",
            );
        }

        if (! $this->confirmUpdateExecution($updateVersion)) {
            $this->warn('Update canceled.');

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

    /**
     * @param  list<string>  $preservedPaths  현재 디렉터리에서 덮어쓰지 않을 항목
     */
    private function copyReleaseDirectory(string $source, string $destination, array $preservedPaths = []): bool
    {
        if (! $this->filesystem->isDirectory($source)) {
            return false;
        }

        $this->ensureDirectoryExists($destination);

        foreach (new FilesystemIterator($source, FilesystemIterator::SKIP_DOTS) as $item) {
            $name = $item->getBasename();

            if (str_starts_with($name, '.') || in_array(
                $name,
                $preservedPaths,
                true,
            )) {
                continue;
            }

            $path = $item->getPathname();
            $target = $destination.'/'.$name;

            $copied = $item->isDir()
                ? $this->copyReleaseDirectory($path, $target)
                : $this->filesystem->copy(
                    $path,
                    $target,
                );

            if (! $copied) {
                return false;
            }
        }

        return true;
    }

    private function confirmUpdateExecution(string $updateVersion): bool
    {
        if (! $this->input->isInteractive()) {
            return true;
        }

        return $this->confirm(
            'The Xpressengine ver.'.$updateVersion." will be updated. It may take up to a few minutes. \r\nDo you want to update?",
        );
    }

    private function executeUpdateOperation(string $updateVersion, string $installedVersion): void
    {
        $this->previousLock = null;
        $this->vendorBackedUp = false;

        $this->startCore(function (Operator $operator) use ($updateVersion, $installedVersion): void {
            $operator->version($updateVersion);
            $operator->save();

            $this->updateFiles($updateVersion);

            $this->components->task(
                'Clear application cache before migration',
                fn () => $this->clearApplicationCacheBeforeMigration(),
            );

            $this->components->info('Running migration..');
            $this->runCoreMigrations($installedVersion);

            $this->checkTimeLimit();

            $this->components->task(
                'Write installed version',
                fn () => $this->whileOperationIsOwned(
                    fn () => $this->writeInstalledVersion($updateVersion),
                ),
            );
        }, function (Throwable $error): void {
            $this->restoreDependencies($error);
        });

        if ($this->vendorBackedUp) {
            $backupRemoved = $this->filesystem->deleteDirectory(base_path('vendor-old'));

            if (! $backupRemoved) {
                $this->warn('Update completed, but vendor-old could not be removed.');
            }
        }
    }

    private function clearApplicationCacheBeforeMigration(): void
    {
        $cacheClearExitCode = $this->call('cache:clear');

        if ($cacheClearExitCode !== self::SUCCESS) {
            throw new RuntimeException(
                message: 'Failed to clear cache before migration.',
                code: $cacheClearExitCode,
            );
        }
    }

    private function resolveTargetVersion(): string
    {
        $version = $this->argument('version');
        $skipDownload = (bool)$this->option('skip-download');

        if ($skipDownload && $version && $version !== __XE_VERSION__) {
            throw new RuntimeException(
                '--skip-download requires the requested version to match the local code.',
            );
        }

        // 로컬 업데이트는 릴리스 서버에 접속하지 않는다.
        if ($skipDownload || $version === __XE_VERSION__) {
            return __XE_VERSION__;
        }

        if (! $version) {
            $version = $this->releaseProvider->getLatestCoreVersion();

            if (version_compare(
                $version,
                __XE_VERSION__,
                '<',
            )) {
                $this->warn(
                    'The release index is older than the local code. Using the local release.',
                );
            }
        } elseif (! in_array(
            $version,
            $this->releaseProvider->coreVersions(),
            true,
        )) {
            throw new RuntimeException(
                "Release [{$version}] is not listed by the update server. "
                .'Deploy the verified target release locally before running xe:update --skip-download.',
            );
        }

        return version_compare($version, __XE_VERSION__, '>') ? $version : __XE_VERSION__;
    }

    private function updateFiles(string $version): void
    {
        $download = $version !== __XE_VERSION__;

        // 다운로드한 릴리스는 의존성 갱신이 필수다.
        $runComposer = $download || ! $this->option('skip-composer');

        $workDir = $this->resolveTemporaryUpdatePath();
        $project = $workDir.'/project';

        $this->runDoctorPreflight(
            checkDatabase: true,
            failureMessage: 'Update preflight failed. Run xe:doctor --check-disk-space for details.',
            checkReleaseServer: $download,
            checkDiskSpace: true,
            checkDatabaseEngine: true,
            additionalDiskPaths: [
                base_path(),
                $workDir,
                $project,
                $workDir.'/archives',
            ],
        );

        if ($runComposer && ! $this->filesystem->isWritable(base_path())) {
            throw new RuntimeException(
                'Could not write to project root.',
            );
        }

        $this->whileOperationIsOwned(function (): void {
            $this->composerFileWriter->load(true);
            $this->composerFileWriter->reset()->write(true);
        });

        if (! $runComposer) {
            return;
        }

        $this->output->section('Checking environment for Composer.');
        $this->prepareComposer();

        // 실행 중인 vendor를 보호하기 위해 복제본에서 의존성을 갱신한다.
        try {
            $this->output->section('Clone project.');
            $this->cloneProjectForUpdate($project);

            if ($download) {
                $this->output->section('Download.');
                // 중단된 다운로드도 정리할 수 있도록 작업별 임시 경로에 저장한다.
                $this->downloadReleaseFiles(
                    $version,
                    $project,
                    $workDir.'/archives',
                );
            }

            $this->output->section(
                'Composer update command is running.. It may take up to a few minutes.',
            );

            $this->runComposerUpdateOrFail($project);

            // Composer가 삭제된 패키지를 불러오지 않도록 vendor 교체 전에 자동 로더를 갱신한다.
            if (! $download) {
                foreach (['app', 'core/src'] as $path) {
                    $this->copyProjectCloneSourceOrFail(base_path($path), $project.'/'.$path);
                }
            }

            $this->dumpComposerAutoloadOrFail($project);

            $this->verifyStagedBoot($project, $download);

            $this->output->section('Merging to project.');
            $this->mergeReleaseFilesToProject($project, $download);
        } finally {
            $removed = $this->filesystem->deleteDirectory($workDir);
        }

        if (! $removed || $this->filesystem->isDirectory($workDir)) {
            throw new RuntimeException(
                "Failed to remove update workspace [{$workDir}].",
            );
        }

        $this->output->section('Dump autoload.');
        $this->dumpComposerAutoloadOrFail();
    }

    private function resolveTemporaryUpdatePath(): string
    {
        return storage_path('app/update-'.bin2hex(random_bytes(12)));
    }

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

    private function runComposerCommandOrFail(array $inputs, bool $skipPlugin, string $failureMessage): void
    {
        $this->checkTimeLimit();

        $composerExitCode = $this->runComposer(
            inputs: $inputs,
            skipPlugin: $skipPlugin,
            output: $this->output,
        );

        if ($composerExitCode !== self::SUCCESS) {
            throw new RuntimeException(
                $failureMessage,
                $composerExitCode,
            );
        }

        $this->checkTimeLimit();
    }

    /**
     * 업데이트에 필요한 프로젝트 파일을 복제한다.
     *
     * @param  string  $destination  대상 디렉터리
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

            $this->components->task("Clone {$cloneSource}", fn () => $this->copyProjectCloneSourceOrFail(
                $source,
                $target,
            ));
        }
    }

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

        if (! $copied) {
            throw new RuntimeException(
                "Failed to clone [{$source}].",
            );
        }
    }

    /**
     * 릴리스 파일을 다운로드한다.
     *
     * @param  string  $targetVersion  업데이트할 버전
     * @param  string  $destination  대상 디렉터리
     * @param  string  $updatesPath  현재 작업 전용 다운로드 디렉터리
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

        if (! $deleted) {
            throw new RuntimeException(
                'Failed to remove release ZIP archive.',
            );
        }
    }

    private function verifyStagedBoot(string $project, bool $download): void
    {
        $php = (new PhpExecutableFinder())->find(false);
        if (! $php) {
            throw new RuntimeException('PHP CLI is required to verify the update.');
        }

        // 현재 프로세스에 로드된 클래스가 새 의존성의 오류를 가리지 않도록 분리한다.
        $probe = <<<'PHP'
            require 'vendor/autoload.php';
            $app = require $argv[1];
            $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
            exit($kernel->handle(
                new Symfony\Component\Console\Input\ArrayInput(['--version' => true]),
                new Symfony\Component\Console\Output\ConsoleOutput(),
            ));
            PHP;

        $process = new Process([
            $php,
            '-r',
            $probe,
            $download ? $project.'/bootstrap/app.php' : base_path('bootstrap/app.php'),
        ], $project);

        $this->components->task('Verify staged Artisan boot', fn () => $process->mustRun());
        $this->checkTimeLimit();
    }

    private function restoreDependencies(Throwable $error): void
    {
        $vendor = base_path('vendor');
        $old = base_path('vendor-old');
        $failed = base_path('vendor-new');

        if ($this->vendorBackedUp) {
            if ($this->filesystem->isDirectory($vendor)) {
                $failedVendorMoved = $this->filesystem->moveDirectory($vendor, $failed);

                if (! $failedVendorMoved) {
                    throw new RuntimeException(
                        "Cannot move failed vendor. Backup: [{$old}].",
                        previous: $error,
                    );
                }
            }

            $vendorRestored = $this->filesystem->moveDirectory($old, $vendor);

            if (! $vendorRestored) {
                throw new RuntimeException(
                    "Cannot restore vendor from [{$old}].",
                    previous: $error,
                );
            }
        }

        if ($this->previousLock !== null) {
            $this->filesystem->replace(base_path('composer.lock'), $this->previousLock);
            $this->filesystem->deleteDirectory($failed);
        }
    }

    private function mergeReleaseFilesToProject(string $source, bool $download): void
    {
        $this->output->write(
            ' - Copying <info>vendor</info>: ',
        );

        $vendor = base_path('vendor');
        $newVendor = base_path('vendor-new');
        $oldVendor = base_path('vendor-old');

        if ($this->filesystem->exists($oldVendor) || $this->filesystem->exists($newVendor)) {
            throw new RuntimeException('Resolve the previous vendor backup or staging directory before updating.');
        }

        $this->previousLock = $this->filesystem->get(base_path('composer.lock'));

        $vendorStaged = $this->filesystem->moveDirectory(
            $source.'/vendor',
            $newVendor,
        );

        if (! $vendorStaged) {
            throw new RuntimeException(
                "Failed to stage [{$newVendor}].",
            );
        }

        $this->output->writeln('done');
        $this->output->write(' - Copying <info>core</info>: ');

        $preservedPaths = $download
            ? self::PROJECT_PRESERVED_PATHS
            : [...self::PROJECT_PRESERVED_PATHS, 'app', 'core'];

        $coreCopied = $this->copyReleaseDirectory(
            $source,
            base_path(),
            $preservedPaths,
        );

        if (! $coreCopied) {
            throw new RuntimeException(
                'Failed to copy the updated core files.',
            );
        }

        $this->output->writeln('done');
        $this->output->write(' - Changing <info>vendor</info>: ');

        $this->vendorBackedUp = $this->filesystem->moveDirectory(
            $vendor,
            $oldVendor,
        );

        if (! $this->vendorBackedUp) {
            throw new RuntimeException(
                "Failed to back up [{$vendor}].",
            );
        }

        $vendorReplaced = $this->filesystem->moveDirectory($newVendor, $vendor);

        if (! $vendorReplaced) {
            throw new RuntimeException(
                "Failed to replace [{$vendor}].",
            );
        }

        $this->output->writeln('done');

        $this->ensureVendorBinaryPermissions();
    }

    private function runCoreMigrations(string $installedVersion): void
    {
        foreach ($this->filesystem->files(base_path('migrations')) as $migrationFile) {
            $basename = $migrationFile->getBasename('.php');
            $migrationName = lcfirst(str_replace('Migration', '', $basename));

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

                $this->info('[success]');

                continue;
            }

            $this->warn('[skipped]');
        }
    }

    /**
     * 설치된 버전을 기록한다.
     */
    private function writeInstalledVersion(string $version): void
    {
        $installedPath = $this->laravel->getInstalledPath();

        $bytesWritten = file_put_contents($installedPath, $version, LOCK_EX);

        if ($bytesWritten !== strlen($version)) {
            throw new RuntimeException(
                "Failed to write installed version [{$installedPath}].",
            );
        }
    }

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

        if (! $directoryCreated) {
            throw new RuntimeException(
                "Failed to create directory [{$directoryPath}].",
            );
        }
    }

    private function chmodVendorBinaryOrFail(string $vendorBinaryPath): void
    {
        $permissionsChanged = @chmod(
            $vendorBinaryPath,
            permissions: 0755,
        );

        if (! $permissionsChanged) {
            throw new RuntimeException(
                "Failed to chmod vendor binary [{$vendorBinaryPath}].",
            );
        }
    }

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
}
