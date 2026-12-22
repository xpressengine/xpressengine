<?php

/**
 * PluginMigrateCommand.php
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

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Console\Migrations\MigrateCommand;
use Illuminate\Filesystem\Filesystem;
use RuntimeException;
use Xpressengine\Plugin\Migrations\PluginMigrator;
use Xpressengine\Plugin\PluginEntity;
use Xpressengine\Plugin\PluginHandler;

/**
 * 지정한 플러그인의 마이그레이션만 실행한다.
 *
 * [책임과 범위]
 * - Laravel migrate 명령의 실행 흐름을 유지하되 대상 경로를 플러그인 마이그레이션으로 제한한다.
 * - Trait 공유 로직에 의존하지 않고 플러그인 조회와 마이그레이션 경로 검증을 이 명령 안에서 처리한다.
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin\Migrations
 * @author      XE Contributor - darron1217 <darron1217@gmail.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        http://www.xpressengine.com
 */
final class PluginMigrateCommand extends MigrateCommand
{
    /**
     * 플러그인 migrate 실행에 필요한 인자와 옵션을 한곳에서 선언한다.
     *
     * @var string
     */
    protected $signature = 'plugin:migrate {plugin : The name of the plugin}
                        {--database= : The database connection to use}
                        {--force : Force the operation to run when in production}
                        {--path=* : The path(s) to the migrations files to be executed}
                        {--schema-path= : The path to a schema dump file}
                        {--realpath : Indicate any provided migration file paths are pre-resolved absolute paths}
                        {--pretend : Dump the SQL queries that would be run}
                        {--seed : Indicates if the seed task should be re-run}
                        {--step : Force the migrations to be run so they can be rolled back individually}';

    /**
     * Artisan 명령어 목록에 표시할 설명이다.
     *
     * @var string
     */
    protected $description = 'Run plugin\'s database migrations';

    /**
     * 명령 인자로 받은 플러그인 식별자를 실제 플러그인 메타데이터로 해석한다.
     *
     * @var PluginHandler
     */
    private $pluginHandler;

    /**
     * 플러그인 마이그레이션 디렉터리 존재 여부를 검증한다.
     *
     * @var Filesystem
     */
    private $filesystem;

    /**
     * 플러그인 migrate 명령에 필요한 의존성을 초기화한다.
     *
     * @param  PluginMigrator  $migrator
     * @param  Dispatcher  $dispatcher
     * @param  PluginHandler  $pluginHandler
     * @param  Filesystem  $filesystem
     */
    public function __construct(
        PluginMigrator $migrator,
        Dispatcher $dispatcher,
        PluginHandler $pluginHandler,
        Filesystem $filesystem
    ) {
        parent::__construct($migrator, $dispatcher);

        $this->pluginHandler = $pluginHandler;
        $this->filesystem = $filesystem;
    }

    /**
     * 선택한 플러그인의 마이그레이션 파일만 실행한다.
     *
     * @throws RuntimeException 플러그인을 찾을 수 없거나 마이그레이션 디렉터리가 없을 때 발생한다.
     */
    public function handle()
    {
        if ($this->confirmToProceed() === false) {
            return 1;
        }

        $database = $this->option('database');

        return $this->migrator->usingConnection($database, function () use ($database) {
            $paths = $this->getMigrationPaths();
            $this->migrator->setOutput($this->output);

            if (! $this->getPretendOption()) {
                $this->prepareDatabase();
            } elseif (! $this->migrator->repositoryExists()) {
                $this->migrator->pretendWithoutRepository($paths);

                return 0;
            }

            $this->migrator->run($paths, $this->getMigrationOptions());

            if ($this->shouldSeedPluginDatabase() === true) {
                return $this->seedPluginDatabase($database);
            }

            return 0;
        });
    }

    protected function loadSchemaState()
    {
        // 플러그인 이력이 비어 있어도 XE 테이블에는 운영 데이터가 있을 수 있다.
        if ($this->option('schema-path')) {
            parent::loadSchemaState();
        }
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
     * 마이그레이션 실행에 전달할 옵션을 Laravel migrator 형식으로 구성한다.
     *
     * @return array{pretend: mixed, step: mixed}
     */
    private function getMigrationOptions(): array
    {
        return [
            'pretend' => $this->getPretendOption(),
            'step' => $this->getStepOption(),
        ];
    }

    /**
     * 마이그레이션 이후 플러그인 시더를 실행해야 하는지 판단한다.
     *
     * @return bool
     */
    private function shouldSeedPluginDatabase(): bool
    {
        return $this->getSeedOption() === true
            && $this->getPretendOption() === false;
    }

    /**
     * plugin:seed 명령으로 플러그인 시더를 실행한다.
     *
     * @param string|null $database
     * @return int
     */
    private function seedPluginDatabase(?string $database): int
    {
        return $this->call('plugin:seed', [
            'plugin' => $this->getPluginId(),
            '--database' => $database,
            '--force' => true,
        ]);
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
        $pluginEntity = $this->pluginHandler->getPlugin(
            $this->getPluginId()
        );

        if (!($pluginEntity instanceof PluginEntity)) {
            throw new RuntimeException(
                'Plugin not found'
            );
        }

        return $pluginEntity;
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
     * 명령 입력에서 pretend 옵션 값을 조회한다.
     *
     * @return bool
     */
    private function getPretendOption(): bool
    {
        return (bool) $this->option('pretend');
    }

    /**
     * 명령 입력에서 step 옵션 값을 조회한다.
     *
     * @return bool
     */
    private function getStepOption(): bool
    {
        return (bool) $this->option('step');
    }

    /**
     * 명령 입력에서 seed 옵션 값을 조회한다.
     *
     * @return bool
     */
    private function getSeedOption(): bool
    {
        return (bool) $this->option('seed');
    }

    /**
     * 플러그인 루트 경로에서 마이그레이션 디렉터리 경로를 조립한다.
     *
     * @param  PluginEntity  $plugin
     * @return string
     */
    private function buildPluginMigrationPath(PluginEntity $plugin): string
    {
        return $plugin->getPath().DIRECTORY_SEPARATOR.'database'.DIRECTORY_SEPARATOR.'migrations';
    }

    /**
     * 플러그인 마이그레이션 디렉터리가 실제로 존재하는지 검증한다.
     *
     * @param  string  $migrationPath
     * @return void
     *
     * @throws RuntimeException 마이그레이션 디렉터리가 없을 때 발생한다.
     */
    private function ensureMigrationPathExists(string $migrationPath): void
    {
        if ($this->filesystem->exists($migrationPath) === false) {
            throw new RuntimeException(
                'Directory ['.$migrationPath.'] does not exist'
            );
        }
    }
}
