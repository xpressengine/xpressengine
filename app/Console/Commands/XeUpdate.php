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

use FilesystemIterator;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Xpressengine\Foundation\Operator;
use Xpressengine\Foundation\ReleaseProvider;
use Xpressengine\Plugin\Composer\ComposerFileWriter;
use Xpressengine\Support\Migration;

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
     * @param Operator           $operator        Operator instance
     * @param ReleaseProvider    $releaseProvider ReleaseProvider instance
     * @param Filesystem         $filesystem      Filesystem instance
     * @param ComposerFileWriter $writer          ComposerFileWriter instance
     */
    public function __construct(
        Operator $operator,
        ReleaseProvider $releaseProvider,
        Filesystem $filesystem,
        ComposerFileWriter $writer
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
     * @throws \Throwable
     */
    public function handle()
    {
        $this->output->title('Updating Xpressengine.');

        $updateVersion = $this->resolveVersion();
        $installedVersion = $this->laravel->getInstalledVersion();
        $this->warn('Version information:');
        $this->line(" $installedVersion -> $updateVersion");

        if (version_compare($installedVersion, $updateVersion, '>=')) {
            throw new \RuntimeException("Version [$updateVersion] is already installed.");
        }

        $question = "The Xpressengine ver.$updateVersion will be updated. It may take up to a few minutes. "
            ."\r\nDo you want to update?";

        if ($this->input->isInteractive() && !$this->confirm($question)) {
            $this->warn('Update canceled.');

            return self::FAILURE;
        }

        $this->startCore(function (Operator $operator) use ($updateVersion, $installedVersion) {
            $operator->version($updateVersion);
            $operator->save();

            $this->updateFiles($updateVersion);
            $code = $this->call('cache:clear');

            if ($code !== self::SUCCESS) {
                throw new \RuntimeException('Failed to clear the cache.', $code);
            }

            $this->output->section('Running migration..');
            $this->migrateCore($installedVersion);
            $this->checkTimeLimit();
            $this->markInstalled($updateVersion);
        });

        $this->output->success("Update the Xpressengine to ver.{$updateVersion}.");

        return self::SUCCESS;
    }

    private function resolveVersion(): string
    {
        $version = $this->argument('version');

        // Local files can be migrated without contacting the release server.
        if ($this->option('skip-download') || $version === __XE_VERSION__) {
            return __XE_VERSION__;
        }

        if (!$version) {
            $version = $this->releaseProvider->getLatestCoreVersion();
        } elseif (!in_array($version, $this->releaseProvider->coreVersions(), true)) {
            throw new \RuntimeException("Unknown version [$version]");
        }

        return version_compare($version, __XE_VERSION__, '>') ? $version : __XE_VERSION__;
    }

    private function updateFiles(string $version): void
    {
        $download = $version !== __XE_VERSION__;
        // Downloaded releases always require updated dependencies.
        $composer = $download || !$this->option('skip-composer');
        $workDir = $download ? storage_path('app/temp') : base_path();

        if ($download && !$this->filesystem->isWritable(base_path())) {
            throw new \RuntimeException('Could not write to project root.');
        }

        $this->writer->load(true);
        $this->writer->reset()->write(true);

        if ($download) {
            $this->output->section('Clone project.');
            $this->cloneProject($workDir);

            $this->output->section('Download.');
            $this->download($version, $workDir);
        }

        if ($composer) {
            $this->output->section('Checking environment for Composer.');
            $this->prepareComposer();
            $this->output->section('Composer update command is running.. It may take up to a few minutes.');
            $this->executeComposer('update', $workDir, ['--no-autoloader' => true]);
        }

        if ($download) {
            $this->output->section('Merging to project.');
            $this->mergeToProject($workDir);
        }

        if ($composer) {
            $this->output->section('Dump autoload.');
            $this->executeComposer('dump-autoload', base_path());
        }
    }

    private function executeComposer(string $command, string $directory, array $options = []): void
    {
        $this->checkTimeLimit();
        $this->line("> composer $command");
        $inputs = ['command' => $command, '--working-dir' => $directory] + $options;
        $result = $this->runComposer($inputs, $command === 'update', $this->output);

        if ($result !== self::SUCCESS) {
            throw new \RuntimeException("Composer $command failed.", $result);
        }

        $this->checkTimeLimit();
    }

    /**
     * Clone project for update
     *
     * @param string $destination destination dir
     * @return void
     * @throws \Exception
     */
    private function cloneProject($destination)
    {
        if ($this->filesystem->isDirectory($destination)) {
            if (!$this->filesystem->deleteDirectory($destination)) {
                throw new \RuntimeException('Failed to empty directory.');
            }
        }

        $sources = ['composer.json', 'composer.lock', 'storage/app/composer.plugins.json', 'vendor', 'plugins'];

        foreach (['composer.user.json', 'privates'] as $item) {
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

            if (!$copied) {
                throw new \RuntimeException("Failed to clone [$source].");
            }

            $this->output->writeln('done');
        }
    }

    /**
     * Copy a directory from one location to another.
     *
     * @param string   $directory
     * @param string   $destination
     * @param array    $excepts
     * @param int|null $options
     * @return bool
     *
     * @see \Illuminate\Filesystem\Filesystem::copyDirectory
     */
    protected function copyDirectory($directory, $destination, $excepts = [], $options = null)
    {
        if (! $this->filesystem->isDirectory($directory)) {
            return false;
        }

        $options = $options ?: FilesystemIterator::SKIP_DOTS;

        if (! $this->filesystem->isDirectory($destination)) {
            $this->filesystem->makeDirectory($destination, 0777, true);
        }

        $items = new FilesystemIterator($directory, $options);

        foreach ($items as $item) {
            $target = $destination.'/'.$item->getBasename();

            if ($item->isDir()) {
                $path = $item->getPathname();

                if (in_array($item->getBasename(), $excepts) || Str::startsWith($item->getBasename(), '.')) {
                    continue;
                }

                $ignores = collect($excepts)->filter(function ($except) use ($item) {
                    return Str::startsWith($except, $item->getBasename().'/');
                })->map(function ($except) use ($item) {
                    return substr($except, strlen($item->getBasename().'/'));
                })->all();

                if (!$this->copyDirectory($path, $target, $ignores, $options)) {
                    return false;
                }
            } else {
                if (in_array($item->getBasename(), $excepts) || Str::startsWith($item->getBasename(), '.')) {
                    continue;
                }

                if (!$this->filesystem->copy($item->getPathname(), $target)) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Download release file
     *
     * @param string $ver         version
     * @param string $destination destination dir
     * @return void
     * @throws \Exception|\GuzzleHttp\Exception\GuzzleException
     */
    private function download($ver, $destination)
    {
        $updatesPath = storage_path('app/updates');
        $versions = $this->releaseProvider->getUpdatableVersions();

        foreach ($versions as $version) {
            if (version_compare($version, $ver, '>')) {
                break;
            }

            $this->checkTimeLimit();
            $this->output->write(" Downloading <info>v{$version}</info>: ");
            $filepath = $this->releaseProvider->download($version, $updatesPath);
            $zip = new \ZipArchive();

            if ($zip->open($filepath) !== true) {
                throw new \RuntimeException("Failed to open zip file [$filepath].");
            }

            try {
                if (!$zip->extractTo($destination)) {
                    throw new \RuntimeException("Failed to extract zip file [$filepath].");
                }
            } finally {
                $zip->close();
                $this->filesystem->delete($filepath);
            }

            $this->output->writeln('done');
        }

        $this->filesystem->deleteDirectory($updatesPath);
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

        if (!$this->filesystem->moveDirectory($source.'/vendor', $newVendor, true)) {
            throw new \RuntimeException("Failed to stage [$newVendor].");
        }

        $this->output->writeln('done');
        $this->output->write(' - Copying <info>core</info>: ');

        if (!$this->copyDirectory($source, base_path(), ['vendor', 'plugins', 'privates', 'storage'])) {
            throw new \RuntimeException('Failed to copy the updated core files.');
        }

        $this->output->writeln('done');
        $this->output->write(' - Changing <info>vendor</info>: ');

        if (!$this->filesystem->moveDirectory($vendor, $oldVendor, true)) {
            throw new \RuntimeException("Failed to back up [$vendor].");
        }

        if (!$this->filesystem->moveDirectory($newVendor, $vendor)) {
            if (!$this->filesystem->moveDirectory($oldVendor, $vendor)) {
                throw new \RuntimeException("Failed to restore [$vendor] from [$oldVendor].");
            }

            throw new \RuntimeException("Failed to replace [$vendor].");
        }

        $this->output->writeln('done');

        $this->output->write(' - Deleting Unnecessary files: ');
        $this->filesystem->deleteDirectory($source);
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

            $class = "\\Xpressengine\\Migrations\\".basename($file, '.php');
            $migration = new $class();
            /** @var Migration $migration */
            $this->output->write(" updating $name.. ");

            if ($migration->checkUpdated($installedVersion) === false) {
                $this->checkTimeLimit();
                $migration->update($installedVersion);
                $this->info("[success]");
            } else {
                $this->warn("[skipped]");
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
            throw new \RuntimeException('Failed to save the installed version.');
        }
    }
}
