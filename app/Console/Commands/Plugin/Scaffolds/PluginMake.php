<?php

/**
 * Class PluginMake
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin\Scaffolds
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Console\Commands\Plugin\Scaffolds;

use Exception;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;
use Xpressengine\Foundation\Operator;

/**
 * Class PluginMake
 *
 * 비공개 플러그인 scaffold 생성 명령을 처리한다.
 *
 * - 명령 입력에서 플러그인 이름, vendor, namespace, title을 해석한다.
 * - private 플러그인 디렉터리에 stub을 복사하고 실제 플러그인 파일로 변환한다.
 * - 생성된 플러그인을 Composer require에 등록하고 활성화한다.
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin\Scaffolds
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class PluginMake extends PluginScaffoldCommand
{
    /**
     * 콘솔 명령의 이름과 시그니처.
     *
     * @var string
     */
    protected const string OPERATION_TYPE = Operator::TYPE_PRIVATE;

    protected $signature = 'plugin:make:plugin
        {name : The name of the plugin}
        {vendor : The vendor name. like your name}
        {--namespace= : The namespace of the plugin. use double backslash(\\\\) as delimiter. default "<Vendor>\\\\XePlugin\\\\\<Name>"}
        {--title= : The title of plugin}';

    protected $aliases = ['make:plugin'];

    /**
     * 콘솔 명령 설명.
     *
     * @var string
     */
    protected $description = 'Create a new plugin of XpressEngine';

    /**
     * 비공개 플러그인 scaffold를 생성하고 활성화한다.
     *
     * @throws Exception
     * @throws Throwable
     */
    public function handle(): int
    {
        $pluginScaffoldAttributes = $this->resolvePluginScaffoldAttributes();

        $this->guardPluginScaffoldPathIsAvailable(
            $pluginScaffoldAttributes['path'],
            $pluginScaffoldAttributes['name'],
        );

        $state = new class
        {
            public bool $created = false;
        };
        $this->startPrivate(
            callback: function () use ($pluginScaffoldAttributes, $state) {
                $this->components->task(
                    'Generate plugin files',
                    function () use ($pluginScaffoldAttributes, $state): void {
                        $this->whileOperationIsOwned(function () use ($pluginScaffoldAttributes, $state): void {
                            $this->copyStubDirectory($pluginScaffoldAttributes['path']);
                            $state->created = true;
                            $this->buildPluginScaffold($pluginScaffoldAttributes);
                        });
                    },
                );

                $this->installPrivatePluginPackage(
                    $pluginScaffoldAttributes['name'],
                );
            },
            onError: function () use ($pluginScaffoldAttributes, $state) {
                if ($state->created && ! $this->composerSucceeded) {
                    $this->filesystem->deleteDirectory(
                        $pluginScaffoldAttributes['path'],
                        $this->preserveStubDirectory,
                    );
                }
            },
        );

        $this->components->task(
            'Activate plugin',
            fn () => $this->activatePlugin(
                $pluginScaffoldAttributes['name'],
            ),
        );

        $this->displayPluginScaffoldResult(
            $pluginScaffoldAttributes['name'],
        );

        return self::SUCCESS;
    }

    /**
     * scaffold 원본 stub 디렉터리 경로를 반환한다.
     */
    protected function getStubPath()
    {
        return __DIR__.'/stubs/plugin';
    }

    /**
     * 플러그인 scaffold 생성에 필요한 입력값을 한 번에 해석한다.
     *
     * @throws Exception
     */
    private function resolvePluginScaffoldAttributes(): array
    {
        $name = $this->resolvePrivatePluginNameInput();
        $vendor = $this->resolvePluginVendorInput();
        $namespace = $this->resolvePluginNamespace($name, $vendor);
        $title = $this->resolvePluginTitleInput($name);
        $pluginScaffoldPath = $this->resolvePluginScaffoldPath($name);

        return [
            'name' => $name,
            'vendor' => $vendor,
            'namespace' => $namespace,
            'title' => $title,
            'path' => $pluginScaffoldPath,
        ];
    }

    /**
     * 플러그인 vendor 이름을 명령 인자에서 읽는다.
     */
    private function resolvePluginVendorInput(): string
    {
        return (string) $this->argument('vendor');
    }

    /**
     * namespace 옵션이 없으면 vendor/name 기반 기본 namespace를 만든다.
     *
     * @throws Exception
     */
    private function resolvePluginNamespace(string $name, string $vendor): string
    {
        $namespace = $this->resolvePluginNamespaceInput();

        if (! $namespace) {
            $namespace = Str::studly($vendor).'\\XePlugin\\'.Str::studly($name);
        }

        $namespace = str_replace('\\\\', '\\', $namespace);

        foreach (explode('\\', $namespace) as $segment) {
            $this->validateIdentifier($segment);
        }

        if (! str_contains($namespace, '\\')) {
            throw new Exception(
                'The namespace must have at least 1 delimiter(\\), use double backslash(\\\\) as delimiter',
            );
        }

        return $namespace;
    }

    /**
     * namespace 옵션 값을 명령 입력에서 읽는다.
     */
    private function resolvePluginNamespaceInput(): ?string
    {
        return $this->option('namespace');
    }

    /**
     * title 옵션이 없으면 플러그인 이름 기반 기본 title을 만든다.
     */
    private function resolvePluginTitleInput(string $name): string
    {
        $title = $this->option('title');

        if ($title) {
            return $title;
        }

        return Str::studly($name).' plugin';
    }

    /**
     * private 플러그인이 생성될 파일시스템 경로를 계산한다.
     */
    private function resolvePluginScaffoldPath(string $name): string
    {
        return app('path.privates').DIRECTORY_SEPARATOR.$name;
    }

    /**
     * 기존 플러그인 디렉터리를 덮어쓰지 못하게 한다.
     */
    private function guardPluginScaffoldPathIsAvailable(string $pluginScaffoldPath, string $name): void
    {
        if (! $this->filesystem->isDirectory($pluginScaffoldPath)) {
            return;
        }

        throw new RuntimeException(
            "Plugin [{$name}] already exists!",
        );
    }

    /**
     * 플러그인 stub을 복사하고 실제 PHP/composer/view 파일로 전환한다.
     *
     * @throws Exception
     * @throws FileNotFoundException
     */
    private function buildPluginScaffold(array $pluginScaffoldAttributes): void
    {
        $this->buildPluginClass($pluginScaffoldAttributes);
        $this->buildComposerJson($pluginScaffoldAttributes);
        $this->buildControllerClass($pluginScaffoldAttributes);
        $this->activatePluginIndexView($pluginScaffoldAttributes['path']);
    }

    /**
     * plugin.stub의 placeholder를 실제 플러그인 클래스 정보로 치환한다.
     *
     * @throws FileNotFoundException
     */
    private function buildPluginClass(array $pluginScaffoldAttributes): void
    {
        $search = [
            'DummyNamespace',
            'DummyPluginName',
        ];

        $replace = [
            $pluginScaffoldAttributes['namespace'],
            $pluginScaffoldAttributes['name'],
        ];

        $pluginScaffoldPath = $pluginScaffoldAttributes['path'];

        $this->buildFile(
            $pluginScaffoldPath.'/plugin.stub',
            $search,
            $replace,
            $pluginScaffoldPath.'/plugin.php',
        );
    }

    /**
     * composer.json.stub의 placeholder를 실제 플러그인 composer 메타데이터로 치환한다.
     *
     * @throws FileNotFoundException
     */
    private function buildComposerJson(array $pluginScaffoldAttributes): void
    {
        $path = $pluginScaffoldAttributes['path'];
        $name = $pluginScaffoldAttributes['name'];
        $namespace = $pluginScaffoldAttributes['namespace'];
        $title = $pluginScaffoldAttributes['title'];
        $escapedNamespace = substr(json_encode($namespace, JSON_THROW_ON_ERROR), 1, -1);

        $search = [
            'DummyNamespace',
            'DummyPluginName',
            'DummyPluginTitle',
            'DummyCoreVer',
        ];

        $replace = [
            $escapedNamespace,
            $name,
            substr(
                json_encode(
                    $title,
                    JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE,
                ),
                1,
                -1,
            ),
            '~'.__XE_VERSION__,
        ];

        $this->buildFile(
            $path.'/composer.json.stub',
            $search,
            $replace,
            $path.'/composer.json',
        );
    }

    /**
     * Controller.stub의 placeholder를 실제 플러그인 controller 정보로 치환한다.
     *
     * @throws FileNotFoundException
     */
    private function buildControllerClass(array $pluginScaffoldAttributes): void
    {
        $path = $pluginScaffoldAttributes['path'];
        $name = $pluginScaffoldAttributes['name'];
        $namespace = $pluginScaffoldAttributes['namespace'];
        $title = $pluginScaffoldAttributes['title'];
        $search = [
            'DummyNamespace',
            'DummyPluginName',
            'DummyPluginTitle',
        ];

        $replace = [
            $namespace,
            $name,
            addcslashes($title, "'\\"),
        ];

        $this->buildFile(
            $path.'/src/Controller.stub',
            $search,
            $replace,
            $path.'/src/Controller.php',
        );
    }

    /**
     * index Blade stub을 실제 view 파일로 전환한다.
     */
    private function activatePluginIndexView(string $pluginScaffoldPath): void
    {
        $this->moveStub(
            $pluginScaffoldPath.'/views/index.blade.stub',
            $pluginScaffoldPath.'/views/index.blade.php',
        );
    }

    /**
     * 생성된 플러그인 위치와 후속 수정 지점을 안내한다.
     */
    private function displayPluginScaffoldResult(string $name): void
    {
        $this->components->info("See ./plugins/{$name} directory.");
        $this->components->info("Input and modify your plugin information in ./plugins/{$name}/composer.json file.");

        $this->components->info('Plugin is created and activated successfully.');
    }
}
