<?php
/**
 * PluginMigrateMakeCommand.php
 *
 * PHP version 7
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin\Migrations
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 */

namespace App\Console\Commands\Plugin\Migrations;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use RuntimeException;
use Xpressengine\Plugin\PluginEntity;
use Xpressengine\Plugin\PluginHandler;

/**
 * 지정한 플러그인의 마이그레이션 파일을 생성한다.
 *
 * [책임과 범위]
 * - Laravel make:migration 명령을 사용하되 생성 위치를 플러그인 마이그레이션 디렉터리로 제한한다.
 * - 플러그인 조회, 디렉터리 생성, 생성 가능 여부 검증을 이 명령 안에서 처리한다.
 */
final class PluginMigrateMakeCommand extends Command
{
    /**
     * 플러그인 migration 생성에 필요한 인자와 옵션을 한곳에서 선언한다.
     *
     * @var string
     */
    protected $signature = 'plugin:make:migration {plugin : The name of the plugin}
                        {name : The name of the migration}
                        {--create= : The table to be created}
                        {--table= : The table to migrate}';

    /**
     * Artisan 명령어 목록에 표시할 설명이다.
     *
     * @var string
     */
    protected $description = 'Create plugin\'s new migration file';

    /**
     * 명령 인자로 받은 플러그인 식별자를 실제 플러그인 메타데이터로 해석한다.
     *
     * @var PluginHandler
     */
    private $pluginHandler;

    /**
     * 플러그인 마이그레이션 디렉터리 생성과 존재 여부 확인을 담당한다.
     *
     * @var Filesystem
     */
    private $filesystem;

    /**
     * 플러그인 migration 생성 명령에 필요한 의존성을 초기화한다.
     */
    public function __construct(PluginHandler $pluginHandler, Filesystem $filesystem)
    {
        parent::__construct();

        $this->pluginHandler = $pluginHandler;
        $this->filesystem = $filesystem;
    }

    /**
     * 선택한 플러그인의 migrations 디렉터리에 새 migration 파일을 생성한다.
     *
     * @throws RuntimeException 플러그인을 찾을 수 없거나 디렉터리를 생성할 수 없을 때 발생한다.
     */
    public function handle()
    {
        $pluginEntity = $this->resolvePlugin();

        $pluginMigrationPath = $this->buildPluginMigrationPath(
            $pluginEntity
        );

        $this->ensureMigrationDirectoryExists(
            $pluginMigrationPath
        );

        $this->call('make:migration', [
            'name' => $this->buildMigrationName(),
            '--path' => $pluginMigrationPath,
            '--create' => $this->getCreateOption(),
            '--table' => $this->getTableOption(),
        ]);
    }

    /**
     * Laravel migration 생성 명령에 전달할 migration 이름을 조립한다.
     */
    private function buildMigrationName(): string
    {
        return $this->getPluginId().'_'.$this->getMigrationName();
    }

    /**
     * 명령 입력의 플러그인 식별자에 해당하는 플러그인 엔티티를 조회한다.
     *
     * @throws RuntimeException 플러그인을 찾을 수 없을 때 발생한다.
     */
    private function resolvePlugin(): PluginEntity
    {
        $plugin = $this->pluginHandler->getPlugin(
            $this->getPluginId()
        );

        if (($plugin instanceof PluginEntity) === false) {
            throw new RuntimeException(
                'Plugin not found'
            );
        }

        return $plugin;
    }

    /**
     * 명령 입력에서 플러그인 식별자만 분리해 조회한다.
     */
    private function getPluginId(): string
    {
        return (string) $this->argument('plugin');
    }

    /**
     * 명령 입력에서 생성할 migration 이름만 분리해 조회한다.
     */
    private function getMigrationName(): string
    {
        return (string) $this->argument('name');
    }

    /**
     * 명령 입력에서 create 옵션 값을 조회한다.
     *
     * @return string|null
     */
    private function getCreateOption(): ?string
    {
        return $this->option('create');
    }

    /**
     * 명령 입력에서 table 옵션 값을 조회한다.
     *
     * @return string|null
     */
    private function getTableOption(): ?string
    {
        return $this->option('table');
    }

    /**
     * 플러그인 루트 경로에서 마이그레이션 디렉터리 상대 경로를 조립한다.
     */
    private function buildPluginMigrationPath(PluginEntity $pluginEntity): string
    {
        $relativePluginPath = str_replace(
            base_path().DIRECTORY_SEPARATOR,
            '',
            $pluginEntity->getPath()
        );

        return $relativePluginPath.DIRECTORY_SEPARATOR.'database'.DIRECTORY_SEPARATOR.'migrations';
    }

    /**
     * 플러그인 마이그레이션 디렉터리가 없으면 생성하고 최종 존재 여부를 검증한다.
     *
     * @throws RuntimeException 마이그레이션 디렉터리를 생성할 수 없을 때 발생한다.
     */
    private function ensureMigrationDirectoryExists(string $migrationPath): void
    {
        if (!$this->filesystem->isDirectory($migrationPath)) {
            $this->filesystem->makeDirectory(
                $migrationPath,
                0777,
                true
            );
        }

        if (!$this->filesystem->exists($migrationPath)) {
            throw new RuntimeException(
                'Cannot make directory ['.$migrationPath.']'
            );
        }
    }
}
