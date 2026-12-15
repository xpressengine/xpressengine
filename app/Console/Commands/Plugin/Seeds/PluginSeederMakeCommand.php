<?php
/**
 * PluginSeederMakeCommand.php
 *
 * PHP version 7
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin\Seeds
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 */

namespace App\Console\Commands\Plugin\Seeds;

use Illuminate\Database\Console\Seeds\SeederMakeCommand;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Composer;
use ReflectionClass;
use RuntimeException;
use Xpressengine\Plugin\PluginEntity;
use Xpressengine\Plugin\PluginHandler;

/**
 * 지정한 플러그인의 기본 DatabaseSeeder 클래스를 생성한다.
 *
 * [책임과 범위]
 * - Laravel seeder generator를 사용하되 생성 위치와 네임스페이스를 플러그인 구조로 제한한다.
 * - 플러그인 조회, seed 디렉터리 생성, 생성 경로 검증을 이 명령 안에서 처리한다.
 */
final class PluginSeederMakeCommand extends SeederMakeCommand
{
    /**
     * 플러그인 seeder 생성에 필요한 인자를 선언한다.
     *
     * @var string
     */
    protected $signature = 'plugin:make:seeder {plugin : The name of the plugin}';

    /**
     * Artisan 명령어 목록에 표시할 설명이다.
     *
     * @var string
     */
    protected $description = 'Create plugin\'s new seeder class';

    /**
     * 명령 인자로 받은 플러그인 식별자를 실제 플러그인 메타데이터로 해석한다.
     *
     * @var PluginHandler
     */
    private $pluginHandler;

    /**
     * 생성할 seeder가 속한 플러그인 엔티티이다.
     *
     * @var PluginEntity|null
     */
    private $pluginEntity;

    /**
     * 플러그인 seeder 생성 명령에 필요한 의존성을 초기화한다.
     *
     * @param  Filesystem  $files
     * @param  Composer  $composer
     * @param  PluginHandler  $pluginHandler
     */
    public function __construct(Filesystem $files, Composer $composer, PluginHandler $pluginHandler)
    {
        parent::__construct($files, $composer);

        $this->pluginHandler = $pluginHandler;
    }

    /**
     * 선택한 플러그인의 database/seeds 경로에 기본 DatabaseSeeder 클래스를 생성한다.
     *
     * @throws RuntimeException 플러그인을 찾을 수 없을 때 발생한다.
     */
    public function handle()
    {
        $this->pluginEntity = $this->resolvePlugin();

        parent::handle();
    }

    /**
     * 생성할 seeder 클래스 이름을 고정한다.
     *
     * @return string
     */
    protected function getNameInput()
    {
        return 'DatabaseSeeder';
    }

    /**
     * 플러그인 클래스 네임스페이스를 기준으로 seeder 네임스페이스를 반환한다.
     *
     * @param  string  $name
     * @return string
     */
    protected function getNamespace($name)
    {
        $pluginClass = new ReflectionClass($this->pluginEntity->getClass());

        return $pluginClass->getNamespaceName().'\\Database\\Seeds';
    }

    /**
     * 플러그인 seed 디렉터리를 준비한 뒤 생성할 파일 경로를 반환한다.
     *
     * @param  string  $name
     * @return string
     *
     * @throws RuntimeException seed 디렉터리를 생성할 수 없을 때 발생한다.
     */
    protected function getPath($name)
    {
        $seedPath = $this->buildPluginSeedPath($this->pluginEntity);

        $this->ensureSeedDirectoryExists($seedPath);

        return $seedPath.DIRECTORY_SEPARATOR.$name.'.php';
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
     * 플러그인 루트 경로에서 seed 디렉터리 상대 경로를 조립한다.
     *
     * @param  PluginEntity  $plugin
     * @return string
     */
    private function buildPluginSeedPath(PluginEntity $plugin): string
    {
        $relativePluginPath = str_replace(
            base_path().DIRECTORY_SEPARATOR,
            '',
            $plugin->getPath()
        );

        return $relativePluginPath.DIRECTORY_SEPARATOR.'database'.DIRECTORY_SEPARATOR.'seeds';
    }

    /**
     * 플러그인 seed 디렉터리가 없으면 생성하고 최종 존재 여부를 검증한다.
     *
     * @param  string  $seedPath
     * @return void
     *
     * @throws RuntimeException seed 디렉터리를 생성할 수 없을 때 발생한다.
     */
    private function ensureSeedDirectoryExists(string $seedPath): void
    {
        if ($this->files->isDirectory($seedPath) === false) {
            $this->files->makeDirectory($seedPath, 0777, true);
        }

        if ($this->files->exists($seedPath) === false) {
            throw new RuntimeException(
                'Cannot make directory ['.$seedPath.']'
            );
        }
    }
}
