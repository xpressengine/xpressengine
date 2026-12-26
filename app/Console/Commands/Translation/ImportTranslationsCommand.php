<?php

/**
 * Class ImportTranslationsCommand
 *
 * @category    Commands
 * @package     App\Console\Commands\Translation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Console\Commands\Translation;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Xpressengine\Translation\Translator;

/**
 * Class ImportTranslationsCommand
 *
 * XE core 또는 plugin 번역 PHP 파일을 database 번역 데이터로 반영한다.
 *
 * - 명령 입력에서 번역 대상 이름, 파일/디렉터리 경로, 강제 갱신 여부를 해석한다.
 * - 지정된 PHP 번역 파일을 Translator에 위임해 database로 import한다.
 * - XE core 번역 import 시 Laravel 기본 lang 리소스도 함께 반영한다.
 *
 * @category    Commands
 * @package     App\Console\Commands
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[Signature('translation:import
    {name=xe : The name of the plugin}
    {--path= : The directory or file path for translation}
    {--sync : Sync the full plugin catalog, preserving edited translations}
    {--f|force : Update all translation data}')]
#[Description('Translation data import to database')]
final class ImportTranslationsCommand extends Command
{
    /**
     * 번역 import 명령에 필요한 협력자를 주입한다.
     */
    public function __construct(
        /**
         * 번역 데이터 import를 담당하는 협력자.
         */
        private Translator $translator,
        /**
         * 번역 파일 존재 여부와 디렉터리 파일 조회를 담당하는 협력자.
         */
        private Filesystem $filesystem,
    ) {
        parent::__construct();
    }

    /**
     * 번역 파일을 database 번역 데이터로 import한다.
     */
    public function handle(): int
    {
        $targetName = $this->resolveTargetNameInput();
        $translationSourcePath = $this->resolveTranslationSourcePathInput();

        $force = $this->shouldForceImport();

        if ($this->option('sync')) {
            if ($force || $this->option('path') !== null || in_array(
                $targetName,
                ['xe', 'user'],
                true,
            )) {
                $this->components->error('Use --sync with a plugin name only, without --force or --path.');

                return self::FAILURE;
            }

            $directory = $this->resolveImportPath($targetName);

            if ($directory === false || $this->resolveTranslationFiles(
                $targetName,
                null,
            ) === null) {
                $this->components->error('Invalid plugin catalog path.');

                return self::FAILURE;
            }

            $this->translator->catalog($targetName, $directory)->sync();
            $this->components->info('Language synchronization complete!');

            return self::SUCCESS;
        }

        $translationFiles = $this->resolveTranslationFiles(
            $targetName,
            $translationSourcePath,
        );

        if ($translationFiles === null) {
            return self::FAILURE;
        }

        $this->components->task(
            description: 'Import translation files',
            task: fn () => $this->importTranslationFiles(
                targetName: $targetName,
                translationFiles: $translationFiles,
                force: $force,
            ),
        );

        // core 번역 import일 때만 Laravel 기본 번역 리소스까지 함께 동기화한다.
        if ($targetName === 'xe') {
            $this->components->task(
                description: 'Import Laravel translations',
                task: fn () => $this->importLaravelTranslationsIfCore(
                    $targetName,
                    $force,
                ),
            );
        }

        $this->components->info(
            'Language import complete!',
        );

        return self::SUCCESS;
    }

    protected function resolveImportPath($name, $path = null)
    {
        if (! preg_match(
            '/\A[a-z0-9][a-z0-9._-]*\z/i',
            $name,
        ) || str_contains(
            (string) $path,
            "\0",
        )) {
            return false;
        }

        $root = realpath($name === 'xe' ? base_path() : base_path('plugins'));

        if ($root === false) {
            return false;
        }

        $allowedDir = $this->resolveAllowedDirectory($root, $name);

        if (realpath($allowedDir) !== $allowedDir || ! is_dir($allowedDir)) {
            return false;
        }

        $realPath = $path ? realpath(base_path($path)) : $allowedDir;

        if ($realPath === false || ! $this->isSameOrChildPath($realPath, $allowedDir)) {
            return false;
        }

        if (! is_dir($realPath) && (! is_file($realPath) || strtolower(pathinfo(
            $realPath,
            PATHINFO_EXTENSION,
        )) !== 'php')) {
            return false;
        }

        return $realPath;
    }

    protected function isSameOrChildPath($path, $directory)
    {
        return $path === $directory || strpos($path, $directory.DIRECTORY_SEPARATOR) === 0;
    }

    private function resolveAllowedDirectory(string $root, string $name): string
    {
        if ($name === 'xe') {
            return $root.DIRECTORY_SEPARATOR.'resources'.DIRECTORY_SEPARATOR.'lang';
        }

        return $root.DIRECTORY_SEPARATOR.$name.DIRECTORY_SEPARATOR.'langs';
    }

    /**
     * 번역을 import할 대상 이름을 명령 인자에서 읽는다.
     */
    private function resolveTargetNameInput(): string
    {
        return (string) $this->argument('name');
    }

    /**
     * 번역 파일 또는 디렉터리 경로 옵션을 읽는다.
     */
    private function resolveTranslationSourcePathInput(): ?string
    {
        $sourcePath = $this->option('path');

        if (! $sourcePath) {
            return null;
        }

        return (string) $sourcePath;
    }

    /**
     * 기존 번역 데이터까지 갱신할지 여부를 명령 옵션에서 읽는다.
     */
    private function shouldForceImport(): bool
    {
        return (bool) $this->option('force');
    }

    /**
     * 입력 경로가 있으면 해당 경로에서, 없으면 대상의 기본 langs 디렉터리에서 PHP 번역 파일을 찾는다.
     */
    private function resolveTranslationFiles(string $targetName, ?string $sourcePath): ?array
    {
        $translationPath = $this->resolveImportPath(
            $targetName,
            $sourcePath,
        );

        if ($translationPath === false) {
            $this->components->error('Invalid path.');

            return null;
        }

        if ($this->filesystem->isFile($translationPath)) {
            return [$translationPath];
        }

        $files = $this->resolvePhpFilesInDirectory(
            $translationPath,
        );

        foreach ($files as $file) {
            if (realpath($file) !== $file) {
                $this->components->error('Invalid path.');

                return null;
            }
        }

        return $files;
    }

    /**
     * 지정한 디렉터리 바로 아래의 PHP 번역 파일만 import 대상으로 반환한다.
     */
    private function resolvePhpFilesInDirectory(string $directoryPath): array
    {
        $translationFiles = [];

        foreach ($this->filesystem->files($directoryPath) as $translationFileInfo) {
            if (strtolower($translationFileInfo->getExtension()) !== 'php') {
                continue;
            }

            $translationFiles[] = $translationFileInfo->getPathname();
        }

        return $translationFiles;
    }

    /**
     * 해석된 번역 파일 목록을 Translator에 위임해 database로 반영한다.
     */
    private function importTranslationFiles(string $targetName, array $translationFiles, bool $force): void
    {
        foreach ($translationFiles as $translationFile) {
            $this->translator->putFromLangDataSource(
                $targetName,
                $translationFile,
                $force,
            );
        }
    }

    /**
     * XE core 번역 import에서는 Laravel 기본 lang 리소스도 함께 반영한다.
     */
    private function importLaravelTranslationsIfCore(string $targetName, bool $force): void
    {
        // Laravel 기본 번역은 XE core 번역에만 포함되므로 플러그인/테마 대상에서는 건너뛴다.
        if ($targetName !== 'xe') {
            return;
        }

        $this->translator->importLaravel(
            $this->laravel->langPath(),
            $force,
        );
    }
}
