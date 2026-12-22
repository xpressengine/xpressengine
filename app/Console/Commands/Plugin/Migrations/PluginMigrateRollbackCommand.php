<?php

/**
 * PluginMigrateRollbackCommand.php
 *
 * PHP version 7
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin\Migrations
 * @author      XE Contributor - darron1217 <darron1217@gmail.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        http://www.xpressengine.com
 */

namespace App\Console\Commands\Plugin\Migrations;

use Illuminate\Database\Console\Migrations\RollbackCommand;
use Illuminate\Filesystem\Filesystem;
use RuntimeException;
use SplFileInfo;
use Xpressengine\Plugin\Migrations\PluginMigrator;
use Xpressengine\Plugin\PluginEntity;
use Xpressengine\Plugin\PluginHandler;

/**
 * 지정한 플러그인에 속한 최근 마이그레이션만 롤백한다.
 *
 * [책임과 범위]
 * - Laravel rollback 명령의 실행 흐름을 유지하되 대상 파일을 플러그인 마이그레이션으로 제한한다.
 * - Trait 공유 로직에 의존하지 않고 플러그인 조회, 경로 검증, 파일 목록 생성을 이 명령 안에서 처리한다.
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin\Migrations
 * @author      XE Contributor - darron1217 <darron1217@gmail.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        http://www.xpressengine.com
 */
final class PluginMigrateRollbackCommand extends RollbackCommand
{
    /**
     * 플러그인 rollback 실행에 필요한 인자와 옵션을 한곳에서 선언한다.
     *
     * @var string
     */
    protected $signature = 'plugin:migrate:rollback {plugin : The name of the plugin}
                        {--database= : The database connection to use}
                        {--force : Force the operation to run when in production}
                        {--path=* : The path(s) to the migrations files to be executed}
                        {--realpath : Indicate any provided migration file paths are pre-resolved absolute paths}
                        {--pretend : Dump the SQL queries that would be run}
                        {--step= : The number of migrations to be reverted}';

    /**
     * Artisan 명령어 목록에 표시할 설명이다.
     *
     * @var string
     */
    protected $description = 'Rollback the plugin\'s last database migration';

    /** @var PluginMigrator */
    protected $migrator;

    /**
     * 명령 인자로 받은 플러그인 식별자를 실제 플러그인 메타데이터로 해석한다.
     *
     * @var PluginHandler
     */
    private $pluginHandler;

    /**
     * 플러그인 마이그레이션 디렉터리 존재 여부와 파일 목록 조회를 담당한다.
     *
     * @var Filesystem
     */
    private $filesystem;

    /**
     * 플러그인 rollback 명령에 필요한 의존성을 초기화한다.
     *
     * @param PluginMigrator $migrator
     * @param PluginHandler $pluginHandler
     * @param Filesystem $filesystem
     */
    public function __construct(PluginMigrator $migrator, PluginHandler $pluginHandler, Filesystem $filesystem)
    {
        parent::__construct($migrator);

        $this->pluginHandler = $pluginHandler;
        $this->filesystem = $filesystem;
    }

    /**
     * 선택한 플러그인의 실행된 마이그레이션 기록 중 지정 범위만 롤백한다.
     *
     * @throws RuntimeException 플러그인을 찾을 수 없거나 마이그레이션 디렉터리가 없을 때 발생한다.
     */
    public function handle()
    {
        if ($this->confirmToProceed() === false) {
            return 1;
        }

        $this->migrator->usingConnection($this->getDatabaseConnection(), function () {
            if (! $this->migrator->repositoryExists()) {
                $this->comment('Migration table not found.');

                return;
            }

            $this->migrator->setOutput($this->output)->rollbackForPlugin(
                $this->getMigrationPaths(),
                $this->getRollbackOptions(),
                $this->getPluginMigrationNames(),
            );
        });

        return 0;
    }

    /**
     * 플러그인 마이그레이션 디렉터리의 절대 경로를 반환한다.
     *
     * @return string
     *
     * @throws RuntimeException 플러그인을 찾을 수 없거나 마이그레이션 디렉터리가 없을 때 발생한다.
     */
    protected function getMigrationPath()
    {
        $plugin = $this->resolvePlugin();
        $migrationPath = $this->buildPluginMigrationPath($plugin);

        $this->ensureMigrationPathExists($migrationPath);

        return $migrationPath;
    }

    /**
     * 플러그인 롤백에 전달할 옵션을 Laravel migrator 형식으로 구성한다.
     *
     * @return array{
     *     pretend: mixed,
     *     step: int,
     * }
     */
    private function getRollbackOptions(): array
    {
        return [
            'pretend' => $this->getPretendOption(),
            'step' => $this->getStepOption(),
        ];
    }

    /**
     * 명령 입력에서 플러그인 식별자만 분리해 조회한다.
     *
     * @return string
     */
    private function getPluginId(): string
    {
        return (string) $this->argument('plugin');
    }

    /**
     * 명령 입력에서 사용할 데이터베이스 연결 이름을 조회한다.
     *
     * @return string|null
     */
    private function getDatabaseConnection(): ?string
    {
        return $this->option('database');
    }

    /**
     * 명령 입력에서 pretend 옵션 값을 조회한다.
     *
     * @return bool
     */
    private function getPretendOption(): bool
    {
        return (bool) $this->option('pretend');
    }

    /**
     * 명령 입력에서 step 옵션 값을 정수로 조회한다.
     *
     * @return int
     */
    private function getStepOption(): int
    {
        return (int) $this->option('step');
    }

    /**
     * rollback 대상 필터링에 사용할 플러그인 마이그레이션 파일명을 확장자 없이 반환한다.
     *
     * @return string[]
     *
     * @throws RuntimeException 플러그인 마이그레이션 경로를 해석할 수 없을 때 발생한다.
     */
    private function getPluginMigrationNames(): array
    {
        $fileList = $this->filesystem->allFiles($this->getMigrationPath());

        $fileList = collect($fileList)->map(
            function (SplFileInfo $file) {
                return $file->getBasename('.'.$file->getExtension());
            },
        );

        return $fileList->all();
    }

    /**
     * 명령 입력의 플러그인 식별자에 해당하는 플러그인 엔티티를 조회한다.
     *
     * @return PluginEntity
     *
     * @throws RuntimeException 플러그인을 찾을 수 없을 때 발생한다.
     */
    private function resolvePlugin(): PluginEntity
    {
        $plugin = $this->pluginHandler->getPlugin($this->getPluginId());

        if (($plugin instanceof PluginEntity) === false) {
            throw new RuntimeException('Plugin not found');
        }

        return $plugin;
    }

    /**
     * 플러그인 루트 경로에서 마이그레이션 디렉터리 경로를 조립한다.
     *
     * @param PluginEntity $plugin
     * @return string
     */
    private function buildPluginMigrationPath(PluginEntity $plugin): string
    {
        return $plugin->getPath().DIRECTORY_SEPARATOR.'database'.DIRECTORY_SEPARATOR.'migrations';
    }

    /**
     * 플러그인 마이그레이션 디렉터리가 실제로 존재하는지 검증한다.
     *
     * @param string $migrationPath
     * @return void
     *
     * @throws RuntimeException 마이그레이션 디렉터리가 없을 때 발생한다.
     */
    private function ensureMigrationPathExists(string $migrationPath): void
    {
        if ($this->filesystem->exists($migrationPath) === false) {
            throw new RuntimeException(
                'Directory ['.$migrationPath.'] does not exist',
            );
        }
    }
}
