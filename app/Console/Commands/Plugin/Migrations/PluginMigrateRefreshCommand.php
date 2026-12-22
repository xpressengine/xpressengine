<?php

/**
 * Class PluginMigrateRefreshCommand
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
 * @author darron1217 (developers) <darron1217@gmail.com>
 */

namespace App\Console\Commands\Plugin\Migrations;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Database\Console\Migrations\RefreshCommand;
use Illuminate\Filesystem\Filesystem;
use RuntimeException;
use Xpressengine\Plugin\PluginEntity;
use Xpressengine\Plugin\PluginHandler;

/**
 * 지정한 플러그인의 마이그레이션만 reset 후 다시 실행한다.
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin\Migrations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[Signature('plugin:migrate:refresh {plugin : The name of the plugin}
    {--database= : The database connection to use}
    {--force : Force the operation to run when in production}
    {--seed : Indicates if the seed task should be re-run}
    {--seeder= : The class name of the root seeder}
    {--step= : The number of migrations to be reverted & re-run}')]
#[Description('Reset and re-run plugin\'s all migrations')]
final class PluginMigrateRefreshCommand extends RefreshCommand
{


    /**
     * 명령 인자로 받은 플러그인 식별자를 실제 플러그인 메타데이터로 해석한다.
     *
     * @var PluginHandler
     */
    private PluginHandler $pluginHandler;

    /**
     * 플러그인 마이그레이션 디렉터리 존재 여부를 검증한다.
     *
     * @var Filesystem
     */
    private Filesystem $filesystem;

    /**
     * 플러그인 refresh 명령에 필요한 의존성을 초기화한다.
     *
     * @param PluginHandler $pluginHandler
     * @param Filesystem $filesystem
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
    public function handle(): int
    {
        if ($this->confirmToProceed() === false) {
            return self::FAILURE;
        }

        $database = $this->getDatabaseConnection();

        PluginMigrationPaths::resolve($this->resolvePlugin(), $this->filesystem);
        $step = $this->getStepOption();

        $options = [
            'plugin' => $this->getPluginId(),
            '--database' => $database,
            '--force' => $this->getForceOption(),
        ];

        $status = $step > 0
            ? $this->rollbackPluginMigrations($database, $step)
            : $this->resetPluginMigrations($database);

        if ($status !== self::SUCCESS) {
            return $status;
        }

        $status = $this->call('plugin:migrate', $options);

        if ($status !== self::SUCCESS || ! $this->needsSeeding()) {
            return $status;
        }

        return $this->seedPluginDatabase($database);
    }

    /**
     * 명령 입력에서 플러그인 식별자만 분리해 조회한다.
     *
     * @return string
     */
    private function rollbackPluginMigrations(?string $database, int $step): int
    {
        return $this->call('plugin:migrate:rollback', [
            'plugin' => $this->getPluginId(),
            '--database' => $database,
            '--step' => $step,
            '--force' => $this->getForceOption(),
        ]);
    }

    private function resetPluginMigrations(?string $database): int
    {
        return $this->call('plugin:migrate:reset', [
            'plugin' => $this->getPluginId(),
            '--database' => $database,
            '--force' => $this->getForceOption(),
        ]);
    }

    private function seedPluginDatabase(?string $database): int
    {
        return $this->call('plugin:seed', [
            'plugin' => $this->getPluginId(),
            '--database' => $database,
            '--class' => $this->getSeederClassName(),
            '--force' => $this->getForceOption(),
        ]);
    }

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
