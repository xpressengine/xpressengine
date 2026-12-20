<?php

/**
 * Class PluginSeedCommand
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin\Seeds
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Console\Commands\Plugin\Seeds;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use ReflectionClass;
use ReflectionException;
use RuntimeException;
use Xpressengine\Plugin\PluginEntity;
use Xpressengine\Plugin\PluginHandler;

/**
 * 지정한 플러그인의 database seeder를 실행한다.
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin\Seeds
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[Signature('plugin:seed {plugin : The name of the plugin}
    {--class= : The class name of the root seeder}
    {--database= : The database connection to use}
    {--force : Force the operation to run when in production}')]
#[Description('Seed the plugin\'s database with records')]
final class PluginSeedCommand extends Command
{


    /**
     * 명령 인자로 받은 플러그인 식별자를 실제 플러그인 메타데이터로 해석한다.
     *
     * @var PluginHandler
     */
    private PluginHandler $pluginHandler;

    /**
     * 플러그인 seed 명령에 필요한 의존성을 초기화한다.
     *
     * @param PluginHandler $pluginHandler
     */
    public function __construct(PluginHandler $pluginHandler)
    {
        parent::__construct();

        $this->pluginHandler = $pluginHandler;
    }

    /**
     * 선택한 플러그인의 seeder 클래스를 해석해 Laravel db:seed 명령으로 위임한다.
     *
     * @throws RuntimeException 플러그인을 찾을 수 없을 때 발생한다.
     * @throws ReflectionException 플러그인 진입 클래스의 네임스페이스를 해석할 수 없을 때 발생한다.
     */
    public function handle(): int
    {
        $plugin = $this->resolvePlugin();
        $name = $this->getSeederClassName();
        $class = $this->buildSeederClass($plugin, $name);

        // PSR-4 경로가 src/로 제한된 플러그인의 시더도 불러온다.
        if (! class_exists($class)) {
            $file = $plugin->getPath().'/database/seeds/'.str_replace('\\', '/', $name).'.php';

            if (is_file($file)) {
                require_once $file;
            }
        }

        $resolver = $this->laravel->make('db');
        $previous = $resolver->getDefaultConnection();

        try {
            return $this->call('db:seed', [
                '--class' => $class,
                '--database' => $this->getDatabaseConnection(),
                '--force' => $this->getForceOption(),
            ]);
        } finally {
            // db:seed는 예외가 발생하면 연결을 복구하지 않는다.
            $resolver->setDefaultConnection($previous);
        }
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
     * 실행할 플러그인 seeder 클래스 이름을 조회한다.
     *
     * @return string
     */
    private function getSeederClassName(): string
    {
        $name = $this->option('class') ?: 'DatabaseSeeder';

        if (! preg_match('/\A(?:[a-zA-Z_]\w*\\\\)*[a-zA-Z_]\w*\z/', $name)) {
            throw new RuntimeException('Invalid plugin seeder class name.');
        }

        return $name;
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
     * 명령 입력의 플러그인 식별자에 해당하는 플러그인 엔티티를 조회한다.
     *
     * @return PluginEntity
     *
     * @throws RuntimeException 플러그인을 찾을 수 없을 때 발생한다.
     */
    private function resolvePlugin(): PluginEntity
    {
        $pluginEntity = $this->pluginHandler->getPlugin(
            $this->getPluginId(),
        );

        if (($pluginEntity instanceof PluginEntity) === false) {
            throw new RuntimeException('Plugin not found');
        }

        return $pluginEntity;
    }

    /**
     * 플러그인 진입 클래스 네임스페이스를 기준으로 실행할 seeder FQCN을 조립한다.
     *
     * @param PluginEntity $plugin
     * @param string $name
     * @return string
     *
     * @throws ReflectionException 플러그인 진입 클래스가 reflection으로 해석되지 않을 때 발생한다.
     */
    private function buildSeederClass(PluginEntity $plugin, string $name): string
    {
        $pluginClass = new ReflectionClass($plugin->getClass());

        return $pluginClass->getNamespaceName().'\\Database\\Seeds\\'.$name;
    }
}
