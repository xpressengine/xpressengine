<?php

/**
 * Class SkinMake
 *
 * @category    Command
 * @package     App\Console\Commands\Plugin\Scaffolds
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Console\Commands\Plugin\Scaffolds;

use Exception;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Support\Fluent;
use Illuminate\Support\Str;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use ReflectionException;
use Throwable;
use Xpressengine\Skin\SkinHandler;

/**
 * 플러그인 하위에 Skin 컴포넌트 scaffold를 생성한다.
 *
 * - 명령 입력에서 생성 경로, 클래스명, Skin ID, 대상 컴포넌트를 해석한다.
 * - Skin stub을 플러그인 경로에 복사하고 실제 PHP/Blade 파일로 변환한다.
 * - composer.json 컴포넌트 메타데이터 등록과 autoload 갱신을 조율한다.
 *
 * @category    Command
 * @package     App\Console\Commands\Plugin\Scaffolds
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class SkinMake extends ComponentScaffoldCommand
{
    /**
     * 콘솔 명령의 이름과 시그니처.
     *
     * @var string
     */
    protected $signature = 'plugin:make:skin
                        {plugin : The plugin where the skin will be located}
                        {name : The name of skin to create}
                        {target : The target id of this skin}

                        {--id= : The identifier of skin. default "<plugin>@<name>"}
                        {--path= : The path of skin. Enter the path to under the plugin. ex) SomeDir/SkinDir}
                        {--class= : The class name of skin. default "<name>Skin"}';

    protected $aliases = ['make:skin'];

    /**
     * 콘솔 명령 설명.
     *
     * @var string
     */
    protected $description = 'Create a new skin of XpressEngine';

    /**
     * title/description 기본값과 composer component type에 사용하는 타입 이름.
     */
    protected string $componentType = 'skin';

    /**
     * Skin scaffold 생성 흐름을 실행한다.
     *
     * @throws Exception
     * @throws Throwable
     */
    public function handle(): int
    {
        $skinScaffoldAttributes = $this->resolveSkinScaffoldAttributes();

        if ($this->confirmInfo($skinScaffoldAttributes) === false) {
            return self::SUCCESS;
        }

        $this->components->task(
            'Copy skin stubs',
            fn () => $this->copyStubDirectory(
                $skinScaffoldAttributes['plugin']->getPath(
                    $skinScaffoldAttributes['path'],
                ),
            ),
        );

        try {
            $this->components->task(
                'Generate skin files',
                fn () => $this->makeUsable($skinScaffoldAttributes),
            );
            $this->components->task(
                'Register skin component',
                fn () => $this->registerSkinComponent($skinScaffoldAttributes),
            );
            $this->components->task(
                'Refresh plugin autoload',
                fn () => $this->refreshPluginAutoload($skinScaffoldAttributes['plugin']),
            );

        } catch (Throwable $e) {
            $this->cleanupFailedComponentScaffold(
                $skinScaffoldAttributes['path'],
            );

            throw $e;
        }

        $this->components->info('Skin is created successfully.');

        return self::SUCCESS;
    }

    /**
     * 컴포넌트를 생성할 대상 플러그인 이름을 명령 인자에서 읽는다.
     */
    protected function resolveTargetPluginName(): string
    {
        return (string) $this->argument('plugin');
    }

    /**
     * 생성할 Skin 컴포넌트 이름을 명령 인자에서 읽는다.
     */
    protected function resolveComponentNameInput(): string
    {
        return (string) $this->argument('name');
    }

    /**
     * 명령 path 옵션이 없을 때 사용할 Skin 기본 생성 경로를 만든다.
     */
    protected function resolveDefaultComponentPath(): string
    {
        return 'Skins/'.Str::studly(
            $this->resolveComponentNameInput(),
        );
    }

    /**
     * Skin scaffold stub 디렉터리 경로를 반환한다.
     *
     * 기존 플러그인 skin 생성 명령의 override 호환을 위해 native return type을 강제하지 않는다.
     */
    protected function getStubPath()
    {
        return __DIR__.'/stubs/skin';
    }

    /**
     * 명령 class 옵션이 없으면 Skin 이름 기준의 기본 클래스명을 만든다.
     */
    protected function getClassName(): string
    {
        $className = $this->option('class');

        if ($className) {
            return $className;
        }

        return Str::studly($this->resolveComponentNameInput()).'Skin';
    }

    /**
     * Skin ID를 target/skin/plugin@id 형식으로 정규화하고 중복 생성을 막는다.
     *
     * @return string
     *
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws Exception
     */
    protected function getSkinId(): string
    {
        $scopedSkinId = $this->resolveScopedSkinId();
        $skinComponentId = $this->getSkinTarget().'/skin/'.$scopedSkinId;

        if (app(SkinHandler::class)->get($skinComponentId) !== null) {
            throw new Exception("Skin[{$skinComponentId}] already exists.");
        }

        return $skinComponentId;
    }

    /**
     * Skin을 연결할 대상 component ID를 명령 인자에서 읽는다.
     *
     * 기존 플러그인 skin 생성 명령의 override 호환을 위해 native return type을 강제하지 않는다.
     */
    protected function getSkinTarget()
    {
        return (string) $this->argument('target');
    }

    /**
     * 생성될 Skin 정보를 출력하고 사용자 확인을 받는다.
     */
    protected function confirmInfo(Fluent $skinScaffoldAttributes): ?bool
    {
        $this->displaySkinScaffoldPreview($skinScaffoldAttributes);

        return $this->confirm('Do you want to add skin?');
    }

    /**
     * Skin stub 파일을 실제 생성 파일로 변환한다.
     *
     * 기존 플러그인 skin 생성 명령의 override 호환을 위해 native return type을 강제하지 않는다.
     *
     * @throws Exception
     */
    protected function makeUsable(Fluent $skinScaffoldAttributes)
    {
        $plugin = $skinScaffoldAttributes['plugin'];

        $skinScaffoldPath = $plugin->getPath(
            $skinScaffoldAttributes['path'],
        );

        $this->makeSkinClass($skinScaffoldAttributes);

        // stub 확장자를 제거해 XE가 읽는 실제 Skin 정보 파일로 확정한다.
        $this->moveStub(
            $skinScaffoldPath.'/info.stub',
            $skinScaffoldPath.'/info.php',
        );

        // 기본 Skin 화면 Blade stub을 실제 view 파일로 전환한다.
        $this->moveStub(
            $skinScaffoldPath.'/views/index.blade.stub',
            $skinScaffoldPath.'/views/index.blade.php',
        );

        // 위젯 렌더링 Blade stub을 실제 view 파일로 전환한다.
        $this->moveStub(
            $skinScaffoldPath.'/views/widget.blade.stub',
            $skinScaffoldPath.'/views/widget.blade.php',
        );

    }

    /**
     * skin.stub의 placeholder를 실제 Skin 클래스 정보로 치환한다.
     *
     * @throws Exception
     */
    protected function makeSkinClass($attr): void
    {
        $plugin = $attr['plugin'];
        $skinScaffoldPath = $plugin->getPath($attr['path']);

        $search = [
            'DummyNamespace',
            'DummyClass',
            'DummyPluginId',
            'DummySkinDirname',
        ];

        $replace = [
            $attr['namespace'],
            $attr['className'],
            $attr['plugin']->getId(),
            $attr['path'],
        ];

        $this->buildFile(
            $skinScaffoldPath.'/skin.stub',
            $search,
            $replace,
            $plugin->getPath($attr['file']),
        );
    }

    /**
     * Skin 생성에 필요한 경로, 클래스, 메타데이터 입력을 한 번에 해석한다.
     *
     * @return Fluent
     *
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws FileNotFoundException
     * @throws ReflectionException
     * @throws Exception
     */
    private function resolveSkinScaffoldAttributes(): Fluent
    {
        $plugin = $this->resolveTargetPlugin();

        $skinScaffoldPath = $this->resolveComponentPath(
            $this->resolveSkinPathInput(),
        );

        $skinNamespace = $this->resolveComponentNamespace($skinScaffoldPath);
        $className = $this->getClassName();
        $skinClassFile = $this->resolveComponentClassFile($skinScaffoldPath, $className);

        $skinId = $this->getSkinId();
        $title = $this->resolveComponentTitleInput();
        $description = $this->resolveComponentDescriptionInput();

        return new Fluent([
            'plugin' => $plugin,
            'path' => $skinScaffoldPath,
            'namespace' => $skinNamespace,
            'className' => $className,
            'file' => $skinClassFile,
            'id' => $skinId,
            'title' => $title,
            'description' => $description,
        ]);
    }

    /**
     * 명령 path 옵션 값을 반환한다.
     */
    private function resolveSkinPathInput(): ?string
    {
        return $this->option('path');
    }

    /**
     * 명령 id 옵션을 plugin@id 형태의 Skin 범위 ID로 정규화한다.
     *
     * @throws Exception
     */
    private function resolveScopedSkinId(): string
    {
        return $this->resolveScopedComponentId($this->resolveSkinIdInput());
    }

    /**
     * 명령 id 옵션 값을 반환한다.
     */
    private function resolveSkinIdInput(): ?string
    {
        return $this->option('id');
    }

    /**
     * composer.json에 Skin component 정보를 등록한다.
     *
     * @throws Exception
     * @noinspection DuplicatedCode
     */
    private function registerSkinComponent(Fluent $attributes): void
    {
        $class = $attributes['namespace'].'\\'.$attributes['className'];

        $componentInfo = [
            'name' => $attributes['title'],
            'description' => $attributes['description'],
        ];

        $componentRegistered = $this->registerComponentMetadata(
            $attributes['plugin'],
            $attributes['id'],
            $class,
            $attributes['file'],
            $componentInfo,
        );

        if ($componentRegistered === false) {
            throw new Exception('Writing to composer.json file was failed.');
        }
    }

    /**
     * 사용자 확인 전에 생성될 Skin 정보를 정렬된 목록으로 출력한다.
     *
     * @noinspection DuplicatedCode
     */
    private function displaySkinScaffoldPreview(Fluent $skinScaffoldAttributes): void
    {
        $previewRows = [
            'Plugin' => $skinScaffoldAttributes['plugin']->getId(),
            'Path' => $skinScaffoldAttributes['path'],
            'Class file' => $skinScaffoldAttributes['file'],
            'Class name' => $skinScaffoldAttributes['namespace'].'\\'.$skinScaffoldAttributes['className'],
            'ID' => $skinScaffoldAttributes['id'],
            'Title' => $skinScaffoldAttributes['title'],
            'Description' => $skinScaffoldAttributes['description'],
        ];

        $this->displayComponentScaffoldPreview($previewRows);
    }
}
