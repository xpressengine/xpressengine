<?php

/**
 * Class PluginSeederMakeCommand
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
use Illuminate\Database\Console\Seeds\SeederMakeCommand;
use Illuminate\Filesystem\Filesystem;
use RuntimeException;
use Xpressengine\Plugin\PluginEntity;
use Xpressengine\Plugin\PluginHandler;

/**
 * 지정한 플러그인의 기본 DatabaseSeeder 클래스를 생성한다.
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin\Seeds
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[Signature('plugin:make:seeder {plugin : The name of the plugin} {name : The name of the seeder}')]
#[Description('Create plugin\'s new seeder class')]
final class PluginSeederMakeCommand extends SeederMakeCommand
{
    private const int SEED_DIRECTORY_MODE = 0755;



    /**
     * 명령 인자로 받은 플러그인 식별자를 실제 플러그인 메타데이터로 해석한다.
     *
     * @var PluginHandler
     */
    private PluginHandler $pluginHandler;

    /**
     * 생성할 seeder가 속한 플러그인 엔티티이다.
     *
     * @var PluginEntity|null
     */
    private ?PluginEntity $pluginEntity = null;

    /**
     * 플러그인 seeder 생성 명령에 필요한 의존성을 초기화한다.
     *
     * @param Filesystem $filesystem
     * @param PluginHandler $pluginPluginHandler
     */
    public function __construct(Filesystem $filesystem, PluginHandler $pluginPluginHandler)
    {
        parent::__construct($filesystem);

        $this->pluginHandler = $pluginPluginHandler;
    }

    /**
     * 선택한 플러그인의 database/seeds 경로에 기본 DatabaseSeeder 클래스를 생성한다.
     *
     * @throws RuntimeException 플러그인을 찾을 수 없을 때 발생한다.
     */
    public function handle(): int
    {
        $this->pluginEntity = $this->resolvePlugin();

        // Laravel의 SeederMakeCommand는 중복 생성 실패를 반환하지 않는다.
        if ($this->alreadyExists($this->getNameInput())) {
            $this->error('Seeder already exists.');

            return self::FAILURE;
        }

        parent::handle();

        return self::SUCCESS;
    }

    /**
     * 생성할 seeder 클래스 이름을 검증한다.
     *
     * @return string
     */
    protected function getNameInput(): string
    {
        $name = (string) $this->argument('name');

        if (! preg_match('/\A(?:[A-Za-z_][A-Za-z0-9_]*\\\\)*[A-Za-z_][A-Za-z0-9_]*\z/D', $name)) {
            throw new RuntimeException('Invalid plugin seeder class name.');
        }

        return $name;
    }

    /**
     * 플러그인 클래스 네임스페이스를 기준으로 seeder 네임스페이스를 반환한다.
     *
     * @return string
     */
    protected function rootNamespace(): string
    {
        $namespace = $this->getNamespace($this->pluginEntity->getClass());

        return ltrim($namespace.'\\Database\\Seeds\\', '\\');
    }

    /**
     * 플러그인 seed 디렉터리를 준비한 뒤 생성할 파일 경로를 반환한다.
     *
     * @param string $name
     * @return string
     *
     * @throws RuntimeException seed 디렉터리를 생성할 수 없을 때 발생한다.
     */
    protected function getPath($name): string
    {
        $seedPath = $this->buildPluginSeedPath($this->pluginEntity);

        $this->ensureSeedDirectoryExists($seedPath);

        $relativeName = str_starts_with(
            $name,
            $this->rootNamespace(),
        ) ? substr(
            $name,
            strlen($this->rootNamespace()),
        ) : $name;

        return $seedPath.DIRECTORY_SEPARATOR.str_replace('\\', DIRECTORY_SEPARATOR, $relativeName).'.php';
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
        $pluginEntity = $this->pluginHandler->getPlugin($this->getPluginId());

        if (! $pluginEntity instanceof PluginEntity) {
            throw new RuntimeException('Plugin not found');
        }

        return $pluginEntity;
    }

    /**
     * 플러그인 루트 경로에서 seed 디렉터리 경로를 조립한다.
     *
     * @param PluginEntity $plugin
     * @return string
     */
    private function buildPluginSeedPath(PluginEntity $plugin): string
    {
        return $plugin->getPath().DIRECTORY_SEPARATOR.'database'.DIRECTORY_SEPARATOR.'seeds';
    }

    /**
     * 플러그인 seed 디렉터리가 없으면 생성하고 최종 존재 여부를 검증한다.
     *
     * @param string $seedPath
     * @return void
     *
     * @throws RuntimeException seed 디렉터리를 생성할 수 없을 때 발생한다.
     */
    private function ensureSeedDirectoryExists(string $seedPath): void
    {
        if (
            ! $this->files->isDirectory($seedPath)
            && ! $this->files->makeDirectory($seedPath, self::SEED_DIRECTORY_MODE, true)
        ) {
            throw new RuntimeException('Cannot make directory ['.$seedPath.']');
        }

        if (! $this->files->isDirectory($seedPath)) {
            throw new RuntimeException(
                'Cannot make directory ['.$seedPath.']',
            );
        }
    }
}
