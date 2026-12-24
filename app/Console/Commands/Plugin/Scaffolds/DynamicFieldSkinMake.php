<?php

/**
 * Class DynamicFieldSkinMake
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin\Scaffolds
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Console\Commands\Plugin\Scaffolds;

use Exception;
use Illuminate\Support\Fluent;
use Illuminate\Support\Str;
use Throwable;
use Xpressengine\DynamicField\DynamicFieldHandler;

/**
 * 플러그인 하위에 DynamicFieldSkin 컴포넌트 scaffold를 생성한다.
 *
 * - 명령 입력에서 생성 경로, 클래스명, 대상 DynamicField, skin ID를 해석한다.
 * - DynamicFieldSkin stub을 플러그인 경로에 복사하고 실제 PHP 파일로 변환한다.
 * - composer.json 컴포넌트 메타데이터 등록과 autoload 갱신은 상위 scaffold 흐름에 위임한다.
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin\Scaffolds
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class DynamicFieldSkinMake extends ComponentScaffoldCommand
{
    /**
     * 콘솔 명령의 이름과 시그니처.
     *
     * @var string
     */
    protected $signature = 'plugin:make:field-skin
                        {plugin : The plugin where the skin will be located}
                        {name : The name of skin to create}
                        {dynamic_field_id : DynamicField id of this skin}

                        {--id= : The identifier of skin. default "<plugin>@<name>"}
                        {--path= : The path of skin. Enter the path to under the plugin. ex) SomeDir/SkinDir}
                        {--class= : The class name of skin. default "<name>FieldSkin"}';

    protected $aliases = ['make:fieldSkin'];

    /**
     * 콘솔 명령 설명.
     *
     * @var string
     */
    protected $description = 'Create a new DynamicFieldSkin of XpressEngine';

    /**
     * title/description 기본값과 composer component type에 사용하는 타입 이름.
     */
    protected string $componentType = 'fieldSkin';

    /**
     * DynamicFieldSkin scaffold 생성 흐름을 실행한다.
     *
     * @throws Exception
     * @throws Throwable
     */
    public function handle(): int
    {
        $dynamicFieldSkinScaffoldAttributes = $this->resolveDynamicFieldSkinScaffoldAttributes();

        if ($this->confirmDynamicFieldSkinScaffold($dynamicFieldSkinScaffoldAttributes) === false) {
            return self::SUCCESS;
        }

        $this->components->task(
            'Copy dynamic field skin stubs',
            fn () => $this->copyStubDirectory(
                $dynamicFieldSkinScaffoldAttributes['plugin']->getPath(
                    $dynamicFieldSkinScaffoldAttributes['path'],
                ),
            ),
        );

        try {
            $this->components->task(
                'Generate dynamic field skin files',
                fn () => $this->buildDynamicFieldSkinScaffold($dynamicFieldSkinScaffoldAttributes),
            );
            $this->components->task(
                'Register dynamic field skin component',
                fn () => $this->registerDynamicFieldSkinComponent($dynamicFieldSkinScaffoldAttributes),
            );
            $this->components->task(
                'Refresh plugin autoload',
                fn () => $this->refreshPluginAutoload($dynamicFieldSkinScaffoldAttributes['plugin']),
            );
        } catch (Throwable $e) {
            $this->cleanupFailedComponentScaffold(
                $dynamicFieldSkinScaffoldAttributes['path'],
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
     * 생성할 DynamicFieldSkin 컴포넌트 이름을 명령 인자에서 읽는다.
     */
    protected function resolveComponentNameInput(): string
    {
        return (string) $this->argument('name');
    }

    /**
     * 명령 path 옵션이 없을 때 사용할 DynamicFieldSkin 기본 생성 경로를 만든다.
     */
    protected function resolveDefaultComponentPath(): string
    {
        return 'DynamicFieldSkins/'.Str::studly(
            $this->resolveComponentNameInput(),
        );
    }

    /**
     * DynamicFieldSkin scaffold stub 디렉터리 경로를 반환한다.
     */
    protected function getStubPath()
    {
        return __DIR__.'/stubs/dynamicFieldSkin';
    }

    /**
     * DynamicFieldSkin 생성에 필요한 경로, 클래스, 메타데이터 입력을 한 번에 해석한다.
     *
     * @throws Exception
     */
    private function resolveDynamicFieldSkinScaffoldAttributes(): Fluent
    {
        $plugin = $this->resolveTargetPlugin();
        $dynamicFieldSkinPathOption = $this->resolveDynamicFieldSkinPathInput();
        $dynamicFieldSkinScaffoldPath = $this->resolveComponentPath($dynamicFieldSkinPathOption);
        $dynamicFieldSkinNamespace = $this->resolveComponentNamespace($dynamicFieldSkinScaffoldPath);
        $className = $this->resolveDynamicFieldSkinClassName();
        $dynamicFieldSkinClassFile = $this->resolveComponentClassFile(
            $dynamicFieldSkinScaffoldPath,
            $className
        );
        $dynamicFieldSkinComponentId = $this->resolveDynamicFieldSkinId();
        $title = $this->resolveComponentTitleInput();
        $description = $this->resolveComponentDescriptionInput();

        return new Fluent([
            'plugin' => $plugin,
            'path' => $dynamicFieldSkinScaffoldPath,
            'namespace' => $dynamicFieldSkinNamespace,
            'className' => $className,
            'file' => $dynamicFieldSkinClassFile,
            'id' => $dynamicFieldSkinComponentId,
            'title' => $title,
            'description' => $description,
        ]);
    }

    /**
     * 생성될 DynamicFieldSkin 정보를 출력하고 사용자 확인을 받는다.
     */
    private function confirmDynamicFieldSkinScaffold(Fluent $dynamicFieldSkinScaffoldAttributes): ?bool
    {
        $this->displayDynamicFieldSkinScaffoldPreview($dynamicFieldSkinScaffoldAttributes);

        return $this->confirm('Do you want to add skin?');
    }

    /**
     * DynamicFieldSkin stub 파일을 실제 생성 파일로 변환한다.
     *
     * @throws Exception
     */
    private function buildDynamicFieldSkinScaffold(Fluent $dynamicFieldSkinScaffoldAttributes): void
    {
        $this->buildDynamicFieldSkinClass($dynamicFieldSkinScaffoldAttributes);
    }

    /**
     * composer.json에 DynamicFieldSkin component 정보를 등록한다.
     *
     * @throws Exception
     * @noinspection DuplicatedCode
     */
    private function registerDynamicFieldSkinComponent(Fluent $dynamicFieldSkinScaffoldAttributes): void
    {
        $class = $dynamicFieldSkinScaffoldAttributes['namespace'].'\\'.$dynamicFieldSkinScaffoldAttributes['className'];

        $componentInfo = [
            'name' => $dynamicFieldSkinScaffoldAttributes['title'],
            'description' => $dynamicFieldSkinScaffoldAttributes['description'],
        ];

        $componentRegistered = $this->registerComponentMetadata(
            $dynamicFieldSkinScaffoldAttributes['plugin'],
            $dynamicFieldSkinScaffoldAttributes['id'],
            $class,
            $dynamicFieldSkinScaffoldAttributes['file'],
            $componentInfo,
        );

        if ($componentRegistered === false) {
            throw new Exception(
                'Writing to composer.json file was failed.',
            );
        }
    }

    /**
     * 사용자 확인 전에 생성될 DynamicFieldSkin 정보를 정렬된 목록으로 출력한다.
     *
     * @noinspection DuplicatedCode
     */
    private function displayDynamicFieldSkinScaffoldPreview(Fluent $dynamicFieldSkinScaffoldAttributes): void
    {
        $previewRows = [
            'Plugin' => $dynamicFieldSkinScaffoldAttributes['plugin']->getId(),
            'Path' => $dynamicFieldSkinScaffoldAttributes['path'],
            'Class file' => $dynamicFieldSkinScaffoldAttributes['file'],
            'Class name' => $dynamicFieldSkinScaffoldAttributes['namespace'].'\\'.$dynamicFieldSkinScaffoldAttributes['className'],
            'ID' => $dynamicFieldSkinScaffoldAttributes['id'],
            'Title' => $dynamicFieldSkinScaffoldAttributes['title'],
            'Description' => $dynamicFieldSkinScaffoldAttributes['description'],
        ];

        $this->displayComponentScaffoldPreview($previewRows);
    }

    /**
     * skin.stub의 placeholder를 실제 DynamicFieldSkin 클래스 정보로 치환한다.
     *
     * @throws Exception
     */
    private function buildDynamicFieldSkinClass(Fluent $dynamicFieldSkinScaffoldAttributes): void
    {
        $plugin = $dynamicFieldSkinScaffoldAttributes['plugin'];

        $dynamicFieldSkinScaffoldPath = $plugin->getPath(
            $dynamicFieldSkinScaffoldAttributes['path'],
        );

        $search = [
            'DummyNamespace',
            'DummyClass',
            'DummyPluginId',
            'DummyFieldDirname',
            'DummyName',
            'DummyDescription',
        ];

        $replace = [
            $dynamicFieldSkinScaffoldAttributes['namespace'],
            $dynamicFieldSkinScaffoldAttributes['className'],
            $dynamicFieldSkinScaffoldAttributes['plugin']->getId(),
            str_replace('/', '.', $dynamicFieldSkinScaffoldAttributes['path']),
            addcslashes($dynamicFieldSkinScaffoldAttributes['title'], "'\\"),
            addcslashes($dynamicFieldSkinScaffoldAttributes['description'], "'\\"),
        ];

        $this->buildFile(
            $dynamicFieldSkinScaffoldPath.'/skin.stub',
            $search,
            $replace,
            $plugin->getPath($dynamicFieldSkinScaffoldAttributes['file']),
        );
    }

    /**
     * class 옵션이 없으면 컴포넌트 이름 기반의 기본 DynamicFieldSkin 클래스명을 만든다.
     */
    private function resolveDynamicFieldSkinClassName(): string
    {
        $className = $this->option('class');

        if ($className) {
            return $className;
        }

        $componentName = $this->resolveComponentNameInput();

        return Str::studly($componentName).'FieldSkin';
    }

    /**
     * 생성할 DynamicFieldSkin 경로 옵션을 읽는다.
     */
    private function resolveDynamicFieldSkinPathInput(): ?string
    {
        return $this->option('path');
    }

    /**
     * 생성할 DynamicFieldSkin ID 옵션을 읽는다.
     */
    private function resolveDynamicFieldSkinIdInput(): ?string
    {
        return $this->option('id');
    }

    /**
     * Skin을 등록할 대상 DynamicField ID를 명령 인자에서 읽는다.
     */
    private function resolveTargetDynamicFieldIdInput(): string
    {
        return (string) $this->argument('dynamic_field_id');
    }

    /**
     * DynamicFieldSkin 최종 component ID를 만들고 대상/중복 등록을 검증한다.
     *
     * @throws Exception
     */
    private function resolveDynamicFieldSkinId(): string
    {
        $targetDynamicFieldId = $this->resolveTargetDynamicFieldIdInput();

        if (! app(DynamicFieldHandler::class)->hasDynamicField($targetDynamicFieldId)) {
            throw new Exception(
                "DynamicField[{$targetDynamicFieldId}] doesn't exists.",
            );
        }

        $componentId = $this->buildDynamicFieldSkinComponentId(
            $targetDynamicFieldId,
            $this->resolveDynamicFieldSkinScopedId(),
        );

        if (app(DynamicFieldHandler::class)->hasDynamicField($componentId)) {
            throw new Exception(
                "DynamicFieldSkin[{$componentId}] already exists.",
            );
        }

        return $componentId;
    }

    /**
     * 명령 id 옵션을 plugin@id 형태의 DynamicFieldSkin ID로 정규화한다.
     *
     * @throws Exception
     */
    private function resolveDynamicFieldSkinScopedId(): string
    {
        return $this->resolveScopedComponentId($this->resolveDynamicFieldSkinIdInput());
    }

    /**
     * 대상 DynamicField ID 아래에 fieldSkin/ 접두어를 포함한 최종 Skin ID를 만든다.
     */
    private function buildDynamicFieldSkinComponentId(
        string $targetDynamicFieldId,
        string $dynamicFieldSkinId,
    ): string {
        return $targetDynamicFieldId.'/fieldSkin/'.$dynamicFieldSkinId;
    }
}
