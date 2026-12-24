<?php

/**
 * Class DynamicFieldMake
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
 * 플러그인 하위에 DynamicField 타입 컴포넌트 scaffold를 생성한다.
 *
 * - 명령 입력에서 생성 경로, 클래스명, 컴포넌트 ID, 표시 정보를 해석한다.
 * - DynamicField stub을 플러그인 경로에 복사하고 실제 PHP/Blade 파일로 변환한다.
 * - composer.json 컴포넌트 메타데이터 등록과 autoload 갱신은 상위 scaffold 흐름에 위임한다.
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin\Scaffolds
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class DynamicFieldMake extends ComponentScaffoldCommand
{
    /**
     * 콘솔 명령의 이름과 시그니처.
     *
     * @var string
     */
    protected $signature = 'plugin:make:field
                        {plugin : The plugin where the dynamic field will be located}
                        {name : The name of dynamic field to create}

                        {--id= : The identifier of dynamic field. default "<plugin>@<name>"}
                        {--path= : The path of dynamic field. Enter the path to under the plugin. ex) SomeDir/FieldDir}
                        {--class= : The class name of dynamic field. default "<name>Field"}';

    protected $aliases = ['make:field'];

    /**
     * 콘솔 명령 설명.
     *
     * @var string
     */
    protected $description = 'Create a new DynamicField of XpressEngine';

    /**
     * title/description 기본값과 composer component type에 사용하는 타입 이름.
     */
    protected string $componentType = 'fieldType';

    /**
     * DynamicField scaffold 생성 흐름을 실행한다.
     *
     * @throws Exception
     * @throws Throwable
     */
    public function handle(): int
    {
        $dynamicFieldScaffoldAttributes = $this->resolveDynamicFieldScaffoldAttributes();

        if ($this->confirmDynamicFieldScaffold($dynamicFieldScaffoldAttributes) === false) {
            return self::SUCCESS;
        }

        $this->components->task(
            'Copy dynamic field stubs',
            fn () => $this->copyStubDirectory(
                $dynamicFieldScaffoldAttributes['plugin']->getPath(
                    $dynamicFieldScaffoldAttributes['path'],
                ),
            ),
        );

        try {
            $this->components->task(
                'Generate dynamic field files',
                fn () => $this->buildDynamicFieldScaffold($dynamicFieldScaffoldAttributes),
            );

            $this->components->task(
                'Register dynamic field component',
                fn () => $this->registerDynamicFieldComponent($dynamicFieldScaffoldAttributes),
            );

            $this->components->task(
                'Refresh plugin autoload',
                fn () => $this->refreshPluginAutoload($dynamicFieldScaffoldAttributes['plugin']),
            );
        } catch (Throwable $e) {
            $this->cleanupFailedComponentScaffold(
                $dynamicFieldScaffoldAttributes['path'],
            );

            throw $e;
        }

        $this->components->info(
            'Dynamic field is created successfully.',
        );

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
     * 생성할 DynamicField 컴포넌트 이름을 명령 인자에서 읽는다.
     */
    protected function resolveComponentNameInput(): string
    {
        return (string) $this->argument('name');
    }

    /**
     * 명령 path 옵션이 없을 때 사용할 DynamicField 기본 생성 경로를 만든다.
     */
    protected function resolveDefaultComponentPath(): string
    {
        return 'DynamicFields/'.Str::studly(
            $this->resolveComponentNameInput(),
        );
    }

    /**
     * DynamicField scaffold stub 디렉터리 경로를 반환한다.
     */
    protected function getStubPath()
    {
        return __DIR__.'/stubs/dynamicField';
    }

    /**
     * DynamicField 생성에 필요한 경로, 클래스, 메타데이터 입력을 한 번에 해석한다.
     *
     * @throws Exception
     */
    private function resolveDynamicFieldScaffoldAttributes(): Fluent
    {
        $plugin = $this->resolveTargetPlugin();
        $dynamicFieldPathOption = $this->resolveDynamicFieldPathInput();
        $dynamicFieldScaffoldPath = $this->resolveComponentPath($dynamicFieldPathOption);
        $dynamicFieldNamespace = $this->resolveComponentNamespace($dynamicFieldScaffoldPath);
        $className = $this->resolveDynamicFieldClassName();
        $dynamicFieldClassFile = $this->resolveComponentClassFile(
            $dynamicFieldScaffoldPath,
            $className
        );
        $dynamicFieldComponentId = $this->resolveDynamicFieldId();
        $title = $this->resolveComponentTitleInput();
        $description = $this->resolveComponentDescriptionInput();

        return new Fluent([
            'plugin' => $plugin,
            'path' => $dynamicFieldScaffoldPath,
            'namespace' => $dynamicFieldNamespace,
            'className' => $className,
            'file' => $dynamicFieldClassFile,
            'id' => $dynamicFieldComponentId,
            'title' => $title,
            'description' => $description,
        ]);
    }

    /**
     * 생성될 DynamicField 정보를 출력하고 사용자 확인을 받는다.
     */
    private function confirmDynamicFieldScaffold(Fluent $attributes): ?bool
    {
        $this->displayDynamicFieldScaffoldPreview($attributes);

        return $this->confirm('Do you want to add dynamic field?');
    }

    /**
     * DynamicField stub 파일을 실제 생성 파일로 변환한다.
     *
     * @throws Exception
     */
    private function buildDynamicFieldScaffold(Fluent $dynamicFieldScaffoldAttributes): void
    {
        $plugin = $dynamicFieldScaffoldAttributes['plugin'];

        $dynamicFieldScaffoldPath = $plugin->getPath(
            $dynamicFieldScaffoldAttributes['path'],
        );

        $this->buildDynamicFieldClass($dynamicFieldScaffoldAttributes);

        // stub 확장자를 제거해 XE가 읽는 실제 DynamicField 정보 파일로 확정한다.
        $this->moveStub(
            $dynamicFieldScaffoldPath.'/info.stub',
            $dynamicFieldScaffoldPath.'/info.php',
        );

        // 설정 화면 Blade stub을 실제 view 파일로 전환한다.
        $this->moveStub(
            $dynamicFieldScaffoldPath.'/views/setting.blade.stub',
            $dynamicFieldScaffoldPath.'/views/setting.blade.php',
        );

    }

    /**
     * composer.json에 DynamicField component 정보를 등록한다.
     *
     * @throws Exception
     * @noinspection DuplicatedCode
     */
    private function registerDynamicFieldComponent(Fluent $attributes): void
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
     * 사용자 확인 전에 생성될 DynamicField 정보를 정렬된 목록으로 출력한다.
     *
     * @noinspection DuplicatedCode
     */
    private function displayDynamicFieldScaffoldPreview(Fluent $attributes): void
    {
        $previewRows = [
            'Plugin' => $attributes['plugin']->getId(),
            'Path' => $attributes['path'],
            'Class file' => $attributes['file'],
            'Class name' => $attributes['namespace'].'\\'.$attributes['className'],
            'ID' => $attributes['id'],
            'Title' => $attributes['title'],
            'Description' => $attributes['description'],
        ];

        $this->displayComponentScaffoldPreview($previewRows);
    }

    /**
     * field.stub의 placeholder를 실제 DynamicField 클래스 정보로 치환한다.
     *
     * @throws Exception
     */
    private function buildDynamicFieldClass(Fluent $dynamicFieldScaffoldAttributes): void
    {
        $plugin = $dynamicFieldScaffoldAttributes['plugin'];

        $dynamicFieldScaffoldPath = $plugin->getPath(
            $dynamicFieldScaffoldAttributes['path'],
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
            $dynamicFieldScaffoldAttributes['namespace'],
            $dynamicFieldScaffoldAttributes['className'],
            $dynamicFieldScaffoldAttributes['plugin']->getId(),
            $dynamicFieldScaffoldAttributes['path'],
            addcslashes($dynamicFieldScaffoldAttributes['title'], "'\\"),
            addcslashes($dynamicFieldScaffoldAttributes['description'], "'\\"),
        ];

        $this->buildFile(
            $dynamicFieldScaffoldPath.'/field.stub',
            $search,
            $replace,
            $plugin->getPath($dynamicFieldScaffoldAttributes['file']),
        );
    }

    /**
     * class 옵션이 없으면 컴포넌트 이름 기반의 기본 DynamicField 클래스명을 만든다.
     */
    private function resolveDynamicFieldClassName(): string
    {
        $className = $this->option('class');

        if ($className) {
            return $className;
        }

        $componentName = $this->resolveComponentNameInput();

        return Str::studly($componentName).'Field';
    }

    /**
     * 생성할 DynamicField 경로 옵션을 읽는다.
     */
    private function resolveDynamicFieldPathInput(): ?string
    {
        return $this->option('path');
    }

    /**
     * 생성할 DynamicField ID 옵션을 읽는다.
     */
    private function resolveDynamicFieldIdInput(): ?string
    {
        return $this->option('id');
    }

    /**
     * DynamicField 최종 component ID를 만들고 중복 등록을 막는다.
     *
     * @throws Exception
     */
    private function resolveDynamicFieldId(): string
    {
        $componentId = $this->buildDynamicFieldComponentId(
            $this->resolveDynamicFieldScopedId(),
        );

        if (app(DynamicFieldHandler::class)->hasDynamicField($componentId)) {
            throw new Exception(
                "DynamicField[{$componentId}] already exists.",
            );
        }

        return $componentId;
    }

    /**
     * 명령 id 옵션을 plugin@id 형태의 DynamicField ID로 정규화한다.
     *
     * @throws Exception
     */
    private function resolveDynamicFieldScopedId(): string
    {
        return $this->resolveScopedComponentId($this->resolveDynamicFieldIdInput());
    }

    /**
     * DynamicField registry에서 사용하는 fieldType/ 접두어를 부여한다.
     */
    private function buildDynamicFieldComponentId(string $dynamicFieldId): string
    {
        return 'fieldType/'.$dynamicFieldId;
    }
}
