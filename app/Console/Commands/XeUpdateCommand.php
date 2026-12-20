<?php

/**
 * Class XeUpdateCommand
 *
 * @category    Commands
 * @package     App\Console\Commands
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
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
use Illuminate\Support\Str;
use RuntimeException;
use SplFileInfo;
use Throwable;
use Xpressengine\Foundation\Application;
use Xpressengine\Foundation\Operator;
use Xpressengine\Foundation\ReleaseProvider;
use Xpressengine\Plugin\Composer\ComposerFileWriter;
use Xpressengine\Support\Migration;
use ZipArchive;

/**
 * Class XeUpdateCommand
 *
 * @category    Commands
 * @package     App\Console\Commands
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
#[Signature('xe:update
    {version? : The version of xpressengine for install}
    {--skip-composer : skip running composer update.}
    {--skip-download : skip downloading update file.}')]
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
        'composer.json', 'composer.lock', 'storage/app/composer.plugins.json', 'vendor', 'plugins',
    ];

    private const array OPTIONAL_PROJECT_CLONE_SOURCES = [
        'composer.user.json',
        'privates',
    ];

    private const int DIRECTORY_PERMISSION = 0755;

    protected const string OPERATION_TYPE = Operator::TYPE_CORE;

    /** @var Application */
    protected $laravel;



    public function __construct(
        Operator $operator,
        protected ReleaseProvider $releaseProvider,
        protected Filesystem $filesystem,
        protected ComposerFileWriter $composerFileWriter,
    ) {
        parent::__construct($operator);
    }

    /**
     * Execute the console command.
     *
     * @return int
     * @throws Throwable
     */
    public function handle(): int
    {
        $this->components->info('Updating Xpressengine.');

        $updateVersion = $this->resolveTargetVersion();
        $installedVersion = $this->laravel->getInstalledVersion();
        $this->components->twoColumnDetail('Version information', "{$installedVersion} -> {$updateVersion}");

        if (version_compare($installedVersion, $updateVersion, operator: '>=')) {
            throw new RuntimeException("Version [{$updateVersion}] is already installed.");
        }

        if (! $this->confirmUpdateExecution($updateVersion)) {
            $this->warn('Update canceled.');

            return self::FAILURE;
        }

        $this->executeUpdateOperation(updateVersion: $updateVersion, installedVersion: $installedVersion);

        $this->components->info("Update the Xpressengine to ver.{$updateVersion}.");

        return self::SUCCESS;
    }

    /**
     * Copy a directory from one location to another.
     *
     * @param string $directory
     * @param string $destination
     * @param array $excepts
     * @param int|null $options
     * @return bool
     *
     * @see Filesystem::copyDirectory
     */
    protected function copyDirectory(
        $directory,
        $destination,
        $excepts = [],
        $options = null,
    ) {
        if (! $this->filesystem->isDirectory($directory)) {
            return false;
        }

        $options = $options ?: FilesystemIterator::SKIP_DOTS;

        if (! $this->filesystem->isDirectory($destination)) {
            $this->ensureDirectoryExists($destination);
        }

        $items = new FilesystemIterator($directory, $options);

        foreach ($items as $item) {
            $name = $item->getBasename();

            if ($this->shouldSkipReleaseItem($item, $excepts)) {
                continue;
            }

            $path = $item->getPathname();
            $target = $destination.'/'.$name;

            if ($item->isDir()) {
                $ignores = $this->resolveNestedExcludedPaths($item, $excepts);
                $copied = $this->copyDirectory($path, $target, $ignores, $options);
            } else {
                $copied = $this->filesystem->copy($path, $target);
            }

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
        $this->startCore(function (Operator $operator) use ($updateVersion, $installedVersion): void {
            $operator->version($updateVersion);
            $operator->save();
            $this->updateFiles($updateVersion);
            $this->components->task('Clear application cache before migration', fn () => $this->clearApplicationCacheBeforeMigration());
            $this->components->info('Running migration..');
            $this->runCoreMigrations($installedVersion);
            $this->checkTimeLimit();
            $this->components->task('Write installed version', fn () => $this->whileOperationIsOwned(
                fn () => $this->writeInstalledVersion($updateVersion),
            ));
        });
    }

    private function clearApplicationCacheBeforeMigration(): void
    {
        $cacheClearExitCode = $this->call('cache:clear');

        if ($cacheClearExitCode !== self::SUCCESS) {
            throw new RuntimeException(message: 'Failed to clear cache before migration.', code: $cacheClearExitCode);
        }
    }

    private function resolveNestedExcludedPaths(SplFileInfo $fileInfo, array $excludedPaths): array
    {
        $basename = $fileInfo->getBasename();
        $prefix = $basename.'/';
        $nestedExcludedPaths = [];

        foreach ($excludedPaths as $excludedPath) {
            if (Str::startsWith($excludedPath, $prefix)) {
                $nestedExcludedPaths[] = substr($excludedPath, strlen($prefix));
            }
        }

        return $nestedExcludedPaths;
    }

    private function shouldSkipReleaseItem(SplFileInfo $releaseItem, array $excludedPaths): bool
    {
        $basename = $releaseItem->getBasename();
        $isHiddenFilesystemEntry = Str::startsWith(haystack: $basename, needles: '.');
        $isPreservedProjectPath = in_array(needle: $basename, haystack: $excludedPaths, strict: true);

        return $isHiddenFilesystemEntry || $isPreservedProjectPath;
    }

    private function resolveTargetVersion(): string
    {
        $version = $this->argument('version');

        // Local files can be migrated without contacting the release server.
        if (
            $this->option('skip-download')
            && $version
            && $version !== __XE_VERSION__
        ) {
            throw new RuntimeException('--skip-download requires the requested version to match the local code.');
        }

        if ($this->option('skip-download') || $version === __XE_VERSION__) {
            return __XE_VERSION__;
        }

        if (! $version) {
            $version = $this->releaseProvider->getLatestCoreVersion();

            if (version_compare($version, __XE_VERSION__, '<')) {
                $this->warn('The release index is older than the local code. Using the local release.');
            }
        } elseif (! in_array($version, $this->releaseProvider->coreVersions(), true)) {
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
        // Downloaded releases always require updated dependencies.
        $composer = $this->shouldExecuteComposer((bool) $this->option('skip-composer'), ! $download);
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

        if ($composer && ! $this->filesystem->isWritable(base_path())) {
            throw new RuntimeException('Could not write to project root.');
        }

        $this->whileOperationIsOwned(function () {
            $this->composerFileWriter->load(true);
            $this->composerFileWriter->reset()->write(true);
        });

        if (! $composer) {
            return;
        }

        $this->output->section('Checking environment for Composer.');
        $this->prepareComposer();

        // 로컬 업데이트도 실행 중인 Composer와 Artisan이 읽는 vendor를 교체하지 않는다.
        try {
            $this->output->section('Clone project.');
            $this->cloneProjectForUpdate($project);

            if ($download) {
                $this->output->section('Download.');
                // Keep partial downloads inside this operation's cleanup boundary, outside the project.
                $this->downloadReleaseFiles($version, $project, $workDir.'/archives');
            }

            $this->output->section('Composer update command is running.. It may take up to a few minutes.');
            $this->runComposerUpdateOrFail($project);

            $this->output->section('Merging to project.');
            $this->mergeReleaseFilesToProject($project);
        } finally {
            $removed = $this->filesystem->deleteDirectory($workDir);
        }

        if (! $removed || $this->filesystem->isDirectory($workDir)) {
            throw new RuntimeException("Failed to remove update workspace [{$workDir}].");
        }

        $this->output->section('Dump autoload.');
        $this->dumpComposerAutoloadOrFail();
    }

    private function shouldExecuteComposer(bool $skipComposer, bool $skipReleaseDownload): bool
    {
        return ! $skipComposer || ! $skipReleaseDownload;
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

        $this->components->task('Run composer update', fn () => $this->runComposerCommandOrFail(
            inputs: $composerInputs,
            skipPlugin: true,
            failureMessage: 'Composer update failed.',
        ));
    }

    private function dumpComposerAutoloadOrFail(): void
    {
        $composerInputs = [
            'command' => 'dump-autoload',
            '--working-dir' => base_path(),
        ];

        $this->components->task('Run composer dump-autoload', fn () => $this->runComposerCommandOrFail(
            inputs: $composerInputs,
            skipPlugin: false,
            failureMessage: 'Composer dump-autoload failed.',
        ));
    }

    private function runComposerCommandOrFail(array $inputs, bool $skipPlugin, string $failureMessage): void
    {
        $this->checkTimeLimit();
        $composerExitCode = $this->runComposer(inputs: $inputs, skipPlugin: $skipPlugin, output: $this->output);

        if ($composerExitCode !== self::SUCCESS) {
            throw new RuntimeException($failureMessage, $composerExitCode);
        }
        $this->checkTimeLimit();
    }

    /**
     * Clone project for update
     *
     * @param string $destination destination dir
     * @return void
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

            $this->components->task("Clone {$cloneSource}", fn () => $this->copyProjectCloneSourceOrFail($source, $target));
        }
    }

    private function copyProjectCloneSourceOrFail(string $source, string $target): void
    {
        if (is_dir($source)) {
            $copied = $this->filesystem->copyDirectory($source, $target);
        } else {
            $this->ensureDirectoryExists(dirname($target));
            $copied = $this->filesystem->copy($source, $target);
        }

        if (! $copied) {
            throw new RuntimeException("Failed to clone [{$source}].");
        }
    }

    /**
     * Download release file
     *
     * @param string $targetVersion version
     * @param string $destination destination dir
     * @param string $updatesPath operation-specific download directory
     * @return void
     * @throws Exception|GuzzleException
     */
    private function downloadReleaseFiles(string $targetVersion, string $destination, string $updatesPath): void
    {
        $updatableVersions = $this->releaseProvider->getUpdatableVersions();

        foreach ($updatableVersions as $updatableVersion) {
            if (version_compare($targetVersion, $updatableVersion, '<')) {
                break;
            }

            $this->checkTimeLimit();
            $this->components->task("Download and extract release v{$updatableVersion}", function () use ($updatableVersion, $updatesPath, $destination): void {
                $releaseFilePath = $this->releaseProvider->download($updatableVersion, $updatesPath);
                $this->extractReleaseArchiveOrFail($releaseFilePath, $destination);
            });
        }
    }

    private function extractReleaseArchiveOrFail(string $filepath, string $destination): void
    {
        $zip = new ZipArchive;

        if ($zip->open($filepath) !== true) {
            throw new RuntimeException("Failed to open zip file [{$filepath}].");
        }

        try {
            $this->assertReleaseArchiveEntriesAreSafe($zip, $filepath);

            if (! $zip->extractTo($destination)) {
                throw new RuntimeException("Failed to extract zip file [{$filepath}].");
            }
        } finally {
            $closed = $zip->close();
            $deleted = $this->filesystem->delete($filepath);
        }

        if (! $closed) {
            throw new RuntimeException("Failed to close zip file [{$filepath}].");
        }

        if (! $deleted) {
            throw new RuntimeException("Failed to remove zip file [{$filepath}].");
        }
    }

    private function assertReleaseArchiveEntriesAreSafe(ZipArchive $zipArchive, string $releaseFilePath): void
    {
        for ($index = 0; $index < $zipArchive->numFiles; $index++) {
            $entryName = $zipArchive->getNameIndex($index);

            if ($entryName === false || $this->isUnsafeArchiveEntry($entryName)) {
                throw new RuntimeException("Unsafe zip entry in release file [{$releaseFilePath}].");
            }
        }
    }

    private function isUnsafeArchiveEntry(string $entryName): bool
    {
        $path = str_replace('\\', '/', $entryName);

        return $path === ''
            || str_contains($path, "\0")
            || str_starts_with($path, '/')
            || preg_match('/^[A-Za-z]:/', $path) === 1
            || preg_match('#(^|/)\.\.?(/|$)#', $path) === 1;
    }

    /**
     * Copy updated files to the project.
     *
     * @param string $source the path for updated
     * @return void
     */
    private function mergeReleaseFilesToProject($source)
    {
        $this->output->write(' - Copying <info>vendor</info>: ');
        $vendor = base_path('vendor');
        $newVendor = base_path('vendor-new');
        $oldVendor = base_path('vendor-old');

        if (! $this->filesystem->moveDirectory($source.'/vendor', $newVendor, true)) {
            throw new RuntimeException("Failed to stage [{$newVendor}].");
        }

        $this->output->writeln('done');
        $this->output->write(' - Copying <info>core</info>: ');

        if (! $this->copyDirectory($source, base_path(), self::PROJECT_PRESERVED_PATHS)) {
            throw new RuntimeException('Failed to copy the updated core files.');
        }

        $this->output->writeln('done');
        $this->output->write(' - Changing <info>vendor</info>: ');

        if (! $this->filesystem->moveDirectory($vendor, $oldVendor, true)) {
            throw new RuntimeException("Failed to back up [{$vendor}].");
        }

        if (! $this->filesystem->moveDirectory($newVendor, $vendor)) {
            if (! $this->filesystem->moveDirectory($oldVendor, $vendor)) {
                throw new RuntimeException("Failed to restore [{$vendor}] from [{$oldVendor}].");
            }

            throw new RuntimeException("Failed to replace [{$vendor}].");
        }

        $this->output->writeln('done');

        $this->output->write(' - Deleting Unnecessary files: ');

        if (! $this->filesystem->deleteDirectory($oldVendor) || $this->filesystem->isDirectory($oldVendor)) {
            throw new RuntimeException("Failed to remove old vendor directory [{$oldVendor}].");
        }
        $this->output->writeln('done');

        $this->ensureVendorBinaryPermissions();
    }

    /**
     * Execute migrations for XE core.
     *
     * @param string $installedVersion installed version
     * @return void
     */
    private function runCoreMigrations($installedVersion)
    {
        $migrationFiles = $this->filesystem->files(base_path('migrations'));

        foreach ($migrationFiles as $migrationFile) {
            $migrationName = lcfirst(str_replace('Migration', '', basename($migrationFile, '.php')));

            $class = '\\Xpressengine\\Migrations\\'.basename($migrationFile, '.php');
            $migration = new $class;
            /** @var Migration $migration */
            $this->output->write(" updating {$migrationName}.. ");

            if ($migration->checkUpdated($installedVersion) === false) {
                $this->checkTimeLimit();
                $migration->update($installedVersion);
                $this->info('[success]');

                continue;
            }

            $this->warn('[skipped]');
        }
    }

    /**
     * Mark installed.
     *
     * @param string $version version
     * @return void
     */
    private function writeInstalledVersion(string $version): void
    {
        $installedPath = $this->laravel->getInstalledPath();

        if (file_put_contents($installedPath, $version, LOCK_EX) !== strlen($version)) {
            throw new RuntimeException("Failed to write installed version [{$installedPath}].");
        }
    }

    private function ensureDirectoryExists(string $directoryPath): void
    {
        // 이후 복사/병합 단계가 조용히 실패하지 않도록 디렉터리 생성 실패를 즉시 중단한다.
        if (
            ! $this->filesystem->isDirectory($directoryPath)
            && ! $this->filesystem->makeDirectory($directoryPath, mode: self::DIRECTORY_PERMISSION, recursive: true)
        ) {
            throw new RuntimeException(
                "Failed to create directory [{$directoryPath}].",
            );
        }
    }

    private function chmodVendorBinaryOrFail(string $vendorBinaryPath): void
    {
        if (! @chmod($vendorBinaryPath, permissions: 0755)) {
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
