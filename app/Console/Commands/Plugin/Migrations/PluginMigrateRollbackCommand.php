<?php

/**
 * Class PluginMigrateRollbackCommand
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin\Migrations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

/*
 * Original attribution and license notices:
 * @author XE Contributor - darron1217 <darron1217@gmail.com>
 */

namespace App\Console\Commands\Plugin\Migrations;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Database\Console\Migrations\RollbackCommand;
use Illuminate\Filesystem\Filesystem;
use RuntimeException;
use Xpressengine\Plugin\Migrations\PluginMigrator;
use Xpressengine\Plugin\PluginEntity;
use Xpressengine\Plugin\PluginHandler;

/**
 * 지정한 플러그인에 속한 최근 마이그레이션만 롤백한다.
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin\Migrations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[Signature('plugin:migrate:rollback {plugin : The name of the plugin}
    {--database= : The database connection to use}
    {--force : Force the operation to run when in production}
    {--path=* : The path(s) to the migrations files to be executed}
    {--realpath : Indicate any provided migration file paths are pre-resolved absolute paths}
    {--pretend : Dump the SQL queries that would be run}
    {--step= : The number of migrations to be reverted}')]
#[Description('Rollback the plugin\'s last database migration')]
final class PluginMigrateRollbackCommand extends RollbackCommand
{


    /** @var PluginMigrator */
    protected $migrator;

    /**
     * 명령 인자로 받은 플러그인 식별자를 실제 플러그인 메타데이터로 해석한다.
     *
     * @var PluginHandler
     */
    private PluginHandler $pluginHandler;

    /**
     * 플러그인 마이그레이션 디렉터리 존재 여부와 파일 목록 조회를 담당한다.
     *
     * @var Filesystem
     */
    private Filesystem $filesystem;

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
    public function handle(): int
    {
        if ($this->confirmToProceed() === false) {
            return self::FAILURE;
        }

        $this->migrator->usingConnection($this->getDatabaseConnection(), function () {
            if (! $this->migrator->repositoryExists()) {
                $this->components->info('Migration table not found.');

                return;
            }

            $paths = $this->getMigrationPaths();
            $this->migrator->setOutput($this->output)->rollbackForPlugin(
                $paths,
                $this->getRollbackOptions(),
                array_keys($this->migrator->getMigrationFiles($paths)),
            );
        });

        return self::SUCCESS;
    }

    protected function getMigrationPaths(): array
    {
        return PluginMigrationPaths::resolve(
            $this->resolvePlugin(),
            $this->filesystem,
            $this->option('path') ? parent::getMigrationPaths() : [],
        );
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
}
