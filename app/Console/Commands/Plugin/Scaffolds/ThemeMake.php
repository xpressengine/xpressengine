<?php

/**
 * Class ThemeMake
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
use Illuminate\Support\Fluent;
use Illuminate\Support\Str;
use Throwable;
use Xpressengine\Theme\ThemeHandler;

/**
 * Class ThemeMake
 *
 * 플러그인 하위에 Theme 컴포넌트 scaffold를 생성한다.
 *
 * - 명령 입력에서 생성 경로, 클래스명, Theme ID를 해석한다.
 * - Theme stub을 플러그인 경로에 복사하고 실제 PHP/Blade 파일로 변환한다.
 * - composer.json 컴포넌트 메타데이터 등록과 autoload 갱신을 조율한다.
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin\Scaffolds
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class ThemeMake extends ComponentScaffoldCommand
{
    /**
     * 콘솔 명령의 이름과 시그니처.
     *
     * @var string
     */
    protected $signature = 'plugin:make:theme
                        {plugin : The plugin where the theme will be located}
                        {name : The name of theme to create}

                        {--id= : The identifier of theme. default "<plugin>@<name>"}
                        {--path= : The path of theme. Enter the path to under the plugin. ex) SomeDir/ThemeDir}
                        {--class= : The class name of theme. default "<name>Theme"}';

    protected $aliases = ['make:theme'];

    /**
     * 콘솔 명령 설명.
     *
     * @var string
     */
    protected $description = 'Create a new theme of XpressEngine';

    /**
     * title/description 기본값과 composer component type에 사용하는 타입 이름.
     */
    protected string $componentType = 'theme';

    /**
     * Theme scaffold 생성 흐름을 실행한다.
     *
     * @throws Exception
     * @throws Throwable
     */
    public function handle(): int
    {
        $themeScaffoldAttributes = $this->resolveThemeScaffoldAttributes();

        if ($this->confirmInfo($themeScaffoldAttributes) === false) {
            return self::SUCCESS;
        }

        $this->components->task(
            'Copy theme stubs',
            fn () => $this->copyStubDirectory(
                $themeScaffoldAttributes['plugin']->getPath(
                    $themeScaffoldAttributes['path'],
                ),
            ),
        );

        try {
            $this->components->task(
                'Generate theme files',
                fn () => $this->makeUsable($themeScaffoldAttributes),
            );

            $this->components->task(
                'Register theme component',
                fn () => $this->registerThemeComponent($themeScaffoldAttributes),
            );

            $this->components->task(
                'Refresh plugin autoload',
                fn () => $this->refreshPluginAutoload($themeScaffoldAttributes['plugin']),
            );
        } catch (Throwable $e) {
            $this->cleanupFailedComponentScaffold(
                $themeScaffoldAttributes['path'],
            );

            throw $e;
        }

        $this->components->info(
            'Theme is created successfully.',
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
     * 생성할 Theme 컴포넌트 이름을 명령 인자에서 읽는다.
     */
    protected function resolveComponentNameInput(): string
    {
        return (string) $this->argument('name');
    }

    /**
     * 명령 path 옵션이 없을 때 사용할 Theme 기본 생성 경로를 만든다.
     */
    protected function resolveDefaultComponentPath(): string
    {
        return 'Themes/'.Str::studly(
            $this->resolveComponentNameInput(),
        );
    }

    /**
     * Theme scaffold stub 디렉터리 경로를 반환한다.
     */
    protected function getStubPath()
    {
        return __DIR__.'/stubs/theme';
    }

    /**
     * 명령 class 옵션이 없으면 Theme 이름 기준의 기본 클래스명을 만든다.
     */
    protected function getClassName(): string
    {
        $className = $this->option('class');

        if ($className) {
            return $className;
        }

        return Str::studly($this->resolveComponentNameInput()).'Theme';
    }

    /**
     * Theme ID를 theme/plugin@id 형식으로 정규화하고 중복 생성을 막는다.
     *
     * @throws Exception
     */
    protected function getThemeId(): string
    {
        $themeComponentId = 'theme/'.$this->resolveScopedThemeId();

        if (app(ThemeHandler::class)->getTheme($themeComponentId) !== null) {
            throw new Exception("Theme[{$themeComponentId}] already exists.");
        }

        return $themeComponentId;
    }

    /**
     * 생성될 Theme 정보를 출력하고 사용자 확인을 받는다.
     */
    protected function confirmInfo($attr): ?bool
    {
        $this->displayThemeScaffoldPreview($attr);

        return $this->confirm('Do you want to add theme?');
    }

    /**
     * Theme stub 파일을 실제 생성 파일로 변환한다.
     *
     * @throws Exception
     */
    protected function makeUsable($attr): void
    {
        $plugin = $attr['plugin'];
        $themeScaffoldPath = $plugin->getPath($attr['path']);

        $this->makeThemeClass($attr);

        // stub 확장자를 제거해 XE가 읽는 실제 Theme 정보 파일로 확정한다.
        $this->moveStub(
            $themeScaffoldPath.'/info.stub',
            $themeScaffoldPath.'/info.php',
        );

        // GNB Blade stub을 실제 view 파일로 전환한다.
        $this->moveStub(
            $themeScaffoldPath.'/views/gnb.blade.stub',
            $themeScaffoldPath.'/views/gnb.blade.php',
        );

        // Theme 렌더링 Blade stub을 실제 view 파일로 전환한다.
        $this->moveStub(
            $themeScaffoldPath.'/views/theme.blade.stub',
            $themeScaffoldPath.'/views/theme.blade.php',
        );

    }

    /**
     * theme.stub의 placeholder를 실제 Theme 클래스 정보로 치환한다.
     *
     * @throws Exception
     */
    protected function makeThemeClass($attr): void
    {
        $plugin = $attr['plugin'];
        $themeScaffoldPath = $plugin->getPath($attr['path']);

        $search = [
            'DummyNamespace',
            'DummyClass',
            'DummyPluginId',
            'DummyThemeDirname',
        ];

        $replace = [
            $attr['namespace'],
            $attr['className'],
            $attr['plugin']->getId(),
            $attr['path'],
        ];

        $this->buildFile(
            $themeScaffoldPath.'/theme.stub',
            $search,
            $replace,
            $plugin->getPath($attr['file']),
        );
    }

    /**
     * Theme 생성에 필요한 경로, 클래스, 메타데이터 입력을 한 번에 해석한다.
     *
     * @throws Exception
     */
    private function resolveThemeScaffoldAttributes(): Fluent
    {
        $plugin = $this->resolveTargetPlugin();
        $themeScaffoldPath = $this->resolveComponentPath(
            $this->resolveThemePathInput(),
        );
        $themeNamespace = $this->resolveComponentNamespace($themeScaffoldPath);
        $className = $this->getClassName();
        $themeClassFile = $this->resolveComponentClassFile($themeScaffoldPath, $className);
        $themeComponentId = $this->getThemeId();
        $title = $this->resolveComponentTitleInput();
        $description = $this->resolveComponentDescriptionInput();

        return new Fluent([
            'plugin' => $plugin,
            'path' => $themeScaffoldPath,
            'namespace' => $themeNamespace,
            'className' => $className,
            'file' => $themeClassFile,
            'id' => $themeComponentId,
            'title' => $title,
            'description' => $description,
        ]);
    }

    /**
     * 명령 path 옵션 값을 반환한다.
     */
    private function resolveThemePathInput(): ?string
    {
        return $this->option('path');
    }

    /**
     * 명령 id 옵션을 plugin@id 형태의 Theme 범위 ID로 정규화한다.
     *
     * @throws Exception
     */
    private function resolveScopedThemeId(): string
    {
        return $this->resolveScopedComponentId($this->resolveThemeIdInput());
    }

    /**
     * 명령 id 옵션 값을 반환한다.
     */
    private function resolveThemeIdInput(): ?string
    {
        return $this->option('id');
    }

    /**
     * composer.json에 Theme component 정보를 등록한다.
     *
     * @throws Exception
     * @noinspection DuplicatedCode
     */
    private function registerThemeComponent(Fluent $attributes): void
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
     * 사용자 확인 전에 생성될 Theme 정보를 정렬된 목록으로 출력한다.
     *
     * @noinspection DuplicatedCode
     */
    private function displayThemeScaffoldPreview(Fluent $attributes): void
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
}
