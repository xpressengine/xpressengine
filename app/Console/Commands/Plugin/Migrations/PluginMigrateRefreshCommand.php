<?php
/**
 * PluginMigrateRefreshCommand.php
 *
 * PHP version 7
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin\Migrations
 * @author      darron1217 (developers) <darron1217@gmail.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        http://www.xpressengine.com
 */

namespace App\Console\Commands\Plugin\Migrations;

use Illuminate\Database\Console\Migrations\RefreshCommand;
use Illuminate\Filesystem\Filesystem;
use RuntimeException;
use Xpressengine\Plugin\PluginEntity;
use Xpressengine\Plugin\PluginHandler;

/**
 * 지정한 플러그인의 마이그레이션만 reset 후 다시 실행한다.
 *
 * [책임과 범위]
 * - 플러그인 전용 rollback/reset, migrate, seed 명령을 순서대로 오케스트레이션한다.
 * - Trait 공유 로직에 의존하지 않고 플러그인 조회와 마이그레이션 경로 검증을 이 명령 안에서 처리한다.
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin\Migrations
 * @author      darron1217 (developers) <darron1217@gmail.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        http://www.xpressengine.com
 */
final class PluginMigrateRefreshCommand extends RefreshCommand
{
    /**
     * 플러그인 refresh 실행에 필요한 인자와 옵션을 한곳에서 선언한다.
     *
     * @var string
     */
    protected $signature = 'plugin:migrate:refresh {plugin : The name of the plugin}
                        {--database= : The database connection to use}
                        {--force : Force the operation to run when in production}
                        {--seed : Indicates if the seed task should be re-run}
                        {--seeder= : The class name of the root seeder}
                        {--step= : The number of migrations to be reverted & re-run}';

    /**
     * Artisan 명령어 목록에 표시할 설명이다.
     *
     * @var string
     */
    protected $description = 'Reset and re-run plugin\'s all migrations';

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
     * 플러그인 refresh 명령에 필요한 의존성을 초기화한다.
     *
     * @param  PluginHandler  $pluginHandler
     * @param  Filesystem  $filesystem
     */
    public function __construct(PluginHandler $pluginHandler, Filesystem $filesystem)
    {
        parent::__construct();

        $this->pluginHandler = $pluginHandler;
        $this->filesystem = $filesystem;
    }

    /**
     * 선택한 플러그인의 마이그레이션을 되돌린 뒤 다시 실행한다.
     *
     * @throws RuntimeException 플러그인을 찾을 수 없거나 마이그레이션 디렉터리가 없을 때 발생한다.
     */
    public function handle()
    {
        if ($this->confirmToProceed() === false) {
            return;
        }

        $database = $this->getDatabaseConnection();

        $this->resolveMigrationPath();
        $step = $this->getStepOption();

        if ($step > 0) {
            $this->rollbackPluginMigrations($database, $step);
        } else {
            $this->resetPluginMigrations($database);
        }

        $this->call('plugin:migrate', [
            'plugin' => $this->getPluginId(),
            '--database' => $database,
            '--force' => $this->getForceOption(),
        ]);

        if ($this->needsSeeding() === true) {
            $this->seedPluginDatabase($database);
        }
    }

    /**
     * plugin:migrate:rollback 명령으로 지정 step만 되돌린다.
     *
     * @param  string|null  $database
     * @param  int  $step
     * @return void
     */
    private function rollbackPluginMigrations(?string $database, int $step): void
    {
        $this->call('plugin:migrate:rollback', [
            'plugin' => $this->getPluginId(),
            '--database' => $database,
            '--step' => $step,
            '--force' => $this->getForceOption(),
        ]);
    }

    /**
     * plugin:migrate:reset 명령으로 플러그인의 모든 마이그레이션을 되돌린다.
     *
     * @param  string|null  $database
     * @return void
     */
    private function resetPluginMigrations(?string $database): void
    {
        $this->call('plugin:migrate:reset', [
            'plugin' => $this->getPluginId(),
            '--database' => $database,
            '--force' => $this->getForceOption(),
        ]);
    }

    /**
     * plugin:seed 명령으로 플러그인 시더를 실행한다.
     *
     * @param  string|null  $database
     * @return void
     */
    private function seedPluginDatabase(?string $database): void
    {
        $this->call('plugin:seed', [
            'plugin' => $this->getPluginId(),
            '--database' => $database,
            '--class' => $this->getSeederClassName(),
            '--force' => $this->getForceOption(),
        ]);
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
     * rollback 범위로 사용할 step 옵션 값을 정수로 반환한다.
     *
     * @return int
     */
    private function getStepOption(): int
    {
        return (int) ($this->option('step') ?: 0);
    }

    /**
     * 명령 입력에서 force 옵션 값을 조회한다.
     *
     * @return bool
     */
    private function getForceOption(): bool
    {
        return (bool) $this->option('force');
    }

    /**
     * 실행할 플러그인 seeder 클래스 이름을 조회한다.
     *
     * @return string
     */
    private function getSeederClassName(): string
    {
        return $this->option('seeder') ?: 'DatabaseSeeder';
    }

    /**
     * 플러그인 마이그레이션 디렉터리의 상대 경로를 반환한다.
     *
     * @return string
     *
     * @throws RuntimeException 플러그인을 찾을 수 없거나 마이그레이션 디렉터리가 없을 때 발생한다.
     * @noinspection PhpReturnValueOfMethodIsNeverUsedInspection
     */
    private function resolveMigrationPath(): string
    {
        $plugin = $this->resolvePlugin();
        $migrationPath = $this->buildPluginMigrationPath($plugin);

        $this->ensureMigrationPathExists($migrationPath);

        return $migrationPath;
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
     * 플러그인 루트 경로에서 마이그레이션 디렉터리 상대 경로를 조립한다.
     *
     * @param  PluginEntity  $plugin
     * @return string
     */
    private function buildPluginMigrationPath(PluginEntity $plugin): string
    {
        $relativePluginPath = str_replace(
            base_path().DIRECTORY_SEPARATOR,
            '',
            $plugin->getPath()
        );

        return $relativePluginPath.DIRECTORY_SEPARATOR.'database'.DIRECTORY_SEPARATOR.'migrations';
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
