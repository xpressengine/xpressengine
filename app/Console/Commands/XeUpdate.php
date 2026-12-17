<?php

/**
 * XeUpdate.php
 *
 * PHP version 7
 *
 * @category    Commands
 * @package     App\Console\Commands
 * @author      XE Team (developers) <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        http://www.xpressengine.com
 */
namespace App\Console\Commands;

use Exception;
use FilesystemIterator;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;
use Xpressengine\Foundation\Operator;
use Xpressengine\Foundation\ReleaseProvider;
use Xpressengine\Plugin\Composer\ComposerFileWriter;
use Xpressengine\Support\Migration;
use ZipArchive;

/**
 * Class XeUpdate
 *
 * @category    Commands
 * @package     App\Console\Commands
 * @author      XE Team (developers) <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        http://www.xpressengine.com
 */
class XeUpdate extends ShouldOperation
{
    protected const OPERATION_TYPE = Operator::TYPE_CORE;

    /**
     * The console command name.
     *
     * @var string
     */
    protected $signature = 'xe:update
                        {version? : The version of xpressengine for install}
                        {--skip-composer : skip running composer update.}
                        {--skip-download : skip downloading update file.}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update the XpressEngine';

    /**
     * Filesystem instance
     *
     * @var Filesystem
     */
    protected $filesystem;

    /**
     * ReleaseProvider instance
     *
     * @var ReleaseProvider
     */
    protected $releaseProvider;

    /**
     * ComposerFileWriter instance
     *
     * @var ComposerFileWriter
     */
    protected $writer;

    /**
     * Create a new controller creator command instance.
     *
     * @param Operator $operator Operator instance
     * @param ReleaseProvider $releaseProvider ReleaseProvider instance
     * @param Filesystem $filesystem Filesystem instance
     * @param ComposerFileWriter $writer ComposerFileWriter instance
     */
    public function __construct(
        Operator $operator,
        ReleaseProvider $releaseProvider,
        Filesystem $filesystem,
        ComposerFileWriter $writer,
    ) {
        parent::__construct($operator);

        $this->filesystem = $filesystem;
        $this->releaseProvider = $releaseProvider;
        $this->writer = $writer;
    }

    /**
     * Execute the console command.
     *
     * @return int
     * @throws Throwable
     */
    public function handle()
    {
        $this->output->title('Updating Xpressengine.');

        $updateVersion = $this->resolveVersion();
        $installedVersion = $this->laravel->getInstalledVersion();
        $this->warn('Version information:');
        $this->line(" {$installedVersion} -> {$updateVersion}");

        if (version_compare($installedVersion, $updateVersion, '>=')) {
            throw new RuntimeException("Version [{$updateVersion}] is already installed.");
        }

        $question = "The Xpressengine ver.{$updateVersion} will be updated. It may take up to a few minutes. "
            ."\r\nDo you want to update?";

        if ($this->input->isInteractive() && ! $this->confirm($question)) {
            $this->warn('Update canceled.');

            return self::FAILURE;
        }

        $this->startCore(function (Operator $operator) use ($updateVersion, $installedVersion) {
            $operator->version($updateVersion);
            $operator->save();

            $this->updateFiles($updateVersion);
            $code = $this->call('cache:clear');

            if ($code !== self::SUCCESS) {
                throw new RuntimeException('Failed to clear the cache.', $code);
            }

            $this->output->section('Running migration..');
            $this->migrateCore($installedVersion);
            $this->checkTimeLimit();

            $this->whileOwned(function () use ($updateVersion) {
                $this->markInstalled($updateVersion);
            });
        });

        $this->output->success("Update the Xpressengine to ver.{$updateVersion}.");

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
     * @see \Illuminate\Filesystem\Filesystem::copyDirectory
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
            $this->filesystem->makeDirectory($destination, 0777, true);
        }

        $items = new FilesystemIterator($directory, $options);

        foreach ($items as $item) {
            $name = $item->getBasename();

            if (in_array($name, $excepts) || Str::startsWith($name, '.')) {
                continue;
            }

            $path = $item->getPathname();
            $target = $destination.'/'.$name;

            if ($item->isDir()) {
                $ignores = $this->childExclusions($name, $excepts);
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

    private function childExclusions(string $directory, array $excepts): array
    {
        $prefix = $directory.'/';
        $length = strlen($prefix);
        $relative = [];

        foreach ($excepts as $key => $path) {
            if (Str::startsWith($path, $prefix)) {
                $relative[$key] = substr($path, $length);
            }
        }

        return $relative;
    }

    private function resolveVersion(): string
    {
        $version = $this->argument('version');

        // Local files can be migrated without contacting the release server.
        if ($this->option('skip-download') && $version && $version !== __XE_VERSION__) {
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
        $composer = $download || ! $this->option('skip-composer');

        if ($composer && ! $this->filesystem->isWritable(base_path())) {
            throw new RuntimeException('Could not write to project root.');
        }

        $this->whileOwned(function () {
            $this->writer->load(true);
            $this->writer->reset()->write(true);
        });

        if (! $composer) {
            return;
        }

        $this->output->section('Checking environment for Composer.');
        $this->prepareComposer();

        // 로컬 업데이트도 실행 중인 Composer와 Artisan이 읽는 vendor를 교체하지 않는다.
        $workDir = storage_path('app/update-'.bin2hex(random_bytes(12)));
        $project = $workDir.'/project';

        try {
            $this->output->section('Clone project.');
            $this->cloneProject($project);

            if ($download) {
                $this->output->section('Download.');
                // Keep partial downloads inside this operation's cleanup boundary, outside the project.
                $this->download($version, $project, $workDir.'/archives');
            }

            $this->output->section('Composer update command is running.. It may take up to a few minutes.');
            $this->executeComposer('update', $project, ['--no-autoloader' => true]);

            $this->output->section('Merging to project.');
            $this->mergeToProject($project);
        } finally {
            $this->filesystem->deleteDirectory($workDir);
        }

        $this->output->section('Dump autoload.');
        $this->executeComposer('dump-autoload', base_path());
    }

    private function executeComposer(string $command, string $directory, array $options = []): void
    {
        $this->checkTimeLimit();
        $this->line("> composer {$command}");

        $inputs = [
            'command' => $command,
            '--working-dir' => $directory,
        ] + $options;

        $result = $this->runComposer($inputs, $command === 'update', $this->output);

        if ($result !== self::SUCCESS) {
            throw new RuntimeException("Composer {$command} failed.", $result);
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
    private function cloneProject($destination)
    {
        $sources = [
            'composer.json',
            'composer.lock',
            'storage/app/composer.plugins.json',
            'vendor',
            'plugins',
        ];

        foreach ([
            'composer.user.json',
            'privates',
        ] as $item) {
            if (file_exists(base_path($item))) {
                $sources[] = $item;
            }
        }

        foreach ($sources as $item) {
            $this->output->write("  Cloning <info>{$item}</info>: ");
            $source = base_path($item);
            $target = $destination.'/'.$item;

            if (is_dir($source)) {
                $copied = $this->filesystem->copyDirectory($source, $target);
            } else {
                $this->filesystem->ensureDirectoryExists(dirname($target), 0777);
                $copied = $this->filesystem->copy($source, $target);
            }

            if (! $copied) {
                throw new RuntimeException("Failed to clone [{$source}].");
            }

            $this->output->writeln('done');
        }
    }

    /**
     * Download release file
     *
     * @param string $ver version
     * @param string $destination destination dir
     * @param string $updatesPath operation-specific download directory
     * @return void
     * @throws Exception|\GuzzleHttp\Exception\GuzzleException
     */
    private function download($ver, $destination, $updatesPath)
    {
        $versions = $this->releaseProvider->getUpdatableVersions();

        foreach ($versions as $version) {
            if (version_compare($version, $ver, '>')) {
                break;
            }

            $this->checkTimeLimit();
            $this->output->write(" Downloading <info>v{$version}</info>: ");
            $filepath = $this->releaseProvider->download($version, $updatesPath);
            $zip = new ZipArchive;

            if ($zip->open($filepath) !== true) {
                throw new RuntimeException("Failed to open zip file [{$filepath}].");
            }

            try {
                if (! $zip->extractTo($destination)) {
                    throw new RuntimeException("Failed to extract zip file [{$filepath}].");
                }
            } finally {
                $zip->close();
                $this->filesystem->delete($filepath);
            }

            $this->output->writeln('done');
        }
    }

    /**
     * Copy updated files to the project.
     *
     * @param string $source the path for updated
     * @return void
     */
    private function mergeToProject($source)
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

        if (! $this->copyDirectory($source, base_path(), [
            'vendor',
            'plugins',
            'privates',
            'storage',
        ])) {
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
        $this->filesystem->deleteDirectory($oldVendor);
        $this->output->writeln('done');

        $items = new FilesystemIterator(base_path('vendor/bin'), FilesystemIterator::SKIP_DOTS);

        foreach ($items as $item) {
            if ($item->isFile()) {
                @chmod($item->getPathname(), 0755);
            }
        }
    }

    /**
     * Execute migrations for XE core.
     *
     * @param string $installedVersion installed version
     * @return void
     */
    private function migrateCore($installedVersion)
    {
        $files = $this->filesystem->files(base_path('migrations'));

        foreach ($files as $file) {
            $name = lcfirst(str_replace('Migration', '', basename($file, '.php')));

            $class = '\\Xpressengine\\Migrations\\'.basename($file, '.php');
            $migration = new $class;
            /** @var Migration $migration */
            $this->output->write(" updating {$name}.. ");

            if ($migration->checkUpdated($installedVersion) === false) {
                $this->checkTimeLimit();
                $migration->update($installedVersion);
                $this->info('[success]');
            } else {
                $this->warn('[skipped]');
            }
        }
    }

    /**
     * Mark installed.
     *
     * @param string $ver version
     * @return void
     */
    private function markInstalled($ver)
    {
        if (file_put_contents($this->laravel->getInstalledPath(), $ver, LOCK_EX) !== strlen($ver)) {
            throw new RuntimeException('Failed to save the installed version.');
        }
    }
}
