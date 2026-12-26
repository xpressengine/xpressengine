<?php

/**
 * Class GenericSkin
 *
 * @category    Skin
 * @package     Xpressengine\Skin\Constructs
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Skin\Constructs;

use App\Facades\XeFrontend;
use App\UIObjects\Form\Form;
use BadMethodCallException;
use Closure;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Support\Facades\View;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;
use Xpressengine\AppConfig\Facades\DebugConfig;
use Xpressengine\Plugin\SupportInfoTrait;
use Xpressengine\Skin\Values\SkinFilePath;

/**
 * Class GenericSkin
 *
 * 파일 기반 Skin 구현체가 공통으로 사용하는 render와 설정 form 처리를 제공한다.
 *
 * @category    Skin
 * @package     Xpressengine\Skin\Constructs
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
abstract class GenericSkin extends AbstractSkin
{
    use SupportInfoTrait;

    /**
     * Skin view와 asset을 찾기 위한 component path다.
     *
     * @var string
     */
    protected static $path = '';

    /**
     * Skin path 내부의 Blade template 디렉터리 이름이다.
     *
     * @var string
     */
    protected static $viewDir = 'views';

    /**
     * view 이름 대신 직접 렌더링할 Blade file path다.
     * null이면 `$view`를 기준으로 렌더링 대상을 결정한다.
     *
     * @var string|null
     */
    protected $file;

    /**
     * 현재 Skin이 처리하지 못한 view를 넘겨받는 fallback Skin이다.
     */
    protected static ?AbstractSkin $defaultSkin = null;

    /**
     * 기본 Skin fallback이 같은 render data를 사용할 수 있도록 데이터를 함께 전달한다.
     *
     * @return AbstractSkin
     *
     * @noinspection PhpMissingReturnTypeInspection
     */
    public function setData($data)
    {
        if ($this->shouldUseDefaultSkin()) {
            static::$defaultSkin->setData($data);
        }

        return parent::setData($data);
    }

    /**
     * view 이름 대신 직접 렌더링할 Blade file path를 지정한다.
     *
     * @return $this
     */
    public function setFile(string $file): static
    {
        $this->file = $this->requireSkinFilePath($file);
        $this->view = null; // An explicit safe file switches rendering out of named-view mode.

        return $this;
    }

    /**
     * 현재 Skin에 없는 view를 처리할 fallback Skin을 연결한다.
     */
    public function setDefaultSkin(AbstractSkin $skin): void
    {
        static::$defaultSkin = $skin;
    }

    /**
     * Skin의 setting 정의를 Blade view 또는 UIObject form으로 변환한다.
     *
     * @throws Throwable
     *
     * @noinspection PhpMissingReturnTypeInspection
     */
    public function renderSetting(array $config = [])
    {
        // 문자열 선언은 레거시 Blade 설정 화면 경로로 해석한다.
        if (filled($settingViewDeclaration = self::settingViewDeclaration())) {
            $settingViewName = $this->view($settingViewDeclaration);

            $viewData = [
                'config' => $config,
                '_skin' => static::class,
            ];

            return view($settingViewName, $viewData);
        }

        // 배열 선언은 신규 form schema로 보고 UIObject form 생성에 위임한다.
        if (filled(self::settingFormSchema())) {
            return $this->renderSettingForm($config);
        }

        return '';
    }

    /**
     * Skin asset 디렉터리 기준의 public URL을 생성한다.
     */
    public static function asset(string $path, $secure = null): string
    {
        $path = static::getPath().'/assets/'.$path;

        return asset($path, $secure);
    }

    /**
     * Skin path와 view 디렉터리를 Laravel view name으로 변환한다.
     *
     * @noinspection PhpMissingReturnTypeInspection
     */
    public static function view(string $view)
    {
        $viewNamespace = Str::replace(
            search: '/',
            replace: '.',
            subject: static::$path,
        );

        $viewDir = static::$viewDir
            ? '.'.static::$viewDir
            : '';

        return $viewNamespace.$viewDir.'.'.$view;
    }

    /**
     * Skin 초기화 시 config를 설정 form이 이해할 수 있는 값으로 정규화한다.
     *
     * [설계 의도]
     * - GenericSkin은 설정 form 렌더링과 실제 runtime config를 같은 schema 기준으로 맞춘다.
     * - legacy config나 예외적인 payload 때문에 Skin 전체가 죽지 않도록 fallback을 둔다.
     */
    protected function init(): void
    {
        // AbstractSkin의 기본 초기화 확장 지점을 먼저 보존한다.
        parent::init();

        $config = $this->config;

        if ($config === null) {
            return;
        }

        // GenericSkin은 설정 form이 이해할 수 있는 config만 생성 직후 정규화한다.
        // 변환 실패가 Skin 생성 실패로 이어지지 않도록 원본 config를 유지한다.
        try {
            $settingsForm = $this->makeSettingForm($config);
            $this->config = $settingsForm->toNormalizeValues();

            return;
        } catch (Throwable) {
            // 설정 변환 실패는 생성 실패로 번지지 않게 하고, 기존 config를 그대로 유지한다.
        }
    }

    /**
     * info.php setting schema를 UIObject form HTML로 변환한다.
     *
     * @param array<string, mixed> $data
     *
     * @throws BindingResolutionException
     * @throws Throwable
     */
    final protected function renderSettingForm(array $data): HtmlString
    {
        try {
            return new HtmlString(
                $this->makeSettingForm($data)->toHtml(),
            );
        } catch (Throwable $e) {
            if (DebugConfig::isDebugEnabled()) {
                throw $e;
            }

            return new HtmlString(html: '');
        }
    }

    /**
     * @param array<string, mixed> $data
     *
     * @throws BindingResolutionException
     */
    protected function makeSettingForm(array $data): Form
    {
        $settingFormSchema = self::settingFormSchema();

        if ($settingFormSchema === null) {
            throw new RuntimeException(
                message: 'Skin setting form schema must not be null.',
            );
        }

        return Form::make([
            'type' => 'fieldset',
            'class' => $this->getId(),
            'inputs' => $settingFormSchema,
            'value' => $data,
        ]);
    }

    /**
     * render 출력 결정 전에 Skin 공통 asset을 로드한다.
     */
    protected function beforeRender(): void
    {
        parent::beforeRender();

        $this->loadCommonAssets();
    }

    /**
     * Blade view에 Skin class와 설정값을 공통 merge data로 전달한다.
     *
     * @return ViewContract
     *
     * @noinspection PhpMissingReturnTypeInspection
     */
    protected function renderBlade($view = null)
    {
        $mergeData = [
            '_skin' => static::class,
            '_config' => $this->config,
        ];

        if (! $view && $this->file) {
            $skinFilePath = $this->requireSkinFilePath(
                (string) $this->file,
            );

            return view()->file(
                $skinFilePath,
                $this->data,
                $mergeData,
            );
        }

        if ($view === null) {
            $view = $this->view;
        }

        return view(
            static::view($view),
            $this->data,
            $mergeData,
        );
    }

    /**
     * view id를 legacy Skin method 이름으로 변환한다.
     */
    protected function methodNameForView(string $view): string
    {
        $method = parent::methodNameForView($view);

        return $method === 'list' ? 'listView' : $method;
    }

    /**
     * view 식별자를 동적 render method로 해석하고 호출 가능한지 검증한다.
     *
     * @param string|null $view
     *
     * @return (Closure(): (Renderable|string))|null
     */
    protected function resolveViewRenderMethod(?string $view): ?Closure
    {
        return $this->renderMethodResolver->resolve(
            skin: $this,
            view: $view,
            except: [AbstractSkin::class, self::class],
            withView: true,
            name: $this->methodNameForView(...),
        );
    }

    /**
     * 현재 상태에서 실제로 렌더링할 출력을 결정한다.
     *
     * @throws BadMethodCallException view 식별자가 비어 있거나 허용되지 않은 문자를 포함할 때
     */
    protected function resolveRenderedOutput(): Renderable|string
    {
        if ($this->canUseFilePath()) {
            return $this->renderBlade();
        }

        $renderer = $this->resolveViewRenderMethod($this->view);
        $view = trim((string) $this->view);

        // view 전용 render 메서드가 있으면 Blade보다 우선해 legacy 확장 포인트를 유지한다.
        if ($renderer instanceof Closure) {
            return $renderer();
        }

        // 현재 skin에 view가 없을 때만 default skin으로 위임해 fallback 체인을 탄다.
        if ($this->canFallbackToDefaultSkin($view)) {
            return $this->renderDefaultSkin($view);
        }

        // 동적 메서드와 fallback이 모두 없으면 현재 skin의 Blade view를 기본 렌더 경로로 사용한다.
        return $this->renderBlade($view);
    }

    /**
     * Skin 공통 CSS/JavaScript asset을 frontend handler에 등록한다.
     */
    protected function loadCommonAssets(): void
    {
        $styles = static::commonStyles();

        if ($styles !== []) {
            XeFrontend::css($styles)->load();
        }

        $scripts = static::commonScripts();

        if ($scripts !== []) {
            XeFrontend::js($scripts)->load();
        }
    }

    /**
     * render 전에 로드할 공통 CSS 경로 목록을 반환한다.
     *
     * @return array<int, string>
     */
    protected static function commonStyles(): array
    {
        return [];
    }

    /**
     * render 전에 로드할 공통 JavaScript 경로 목록을 반환한다.
     *
     * @return array<int, string>
     */
    protected static function commonScripts(): array
    {
        return [];
    }

    /**
     * 같은 class가 자기 자신에게 fallback하는 순환 render를 막는다.
     */
    private function shouldUseDefaultSkin(): bool
    {
        $defaultSkin = static::$defaultSkin;

        if (! $defaultSkin instanceof AbstractSkin) {
            return false;
        }

        return static::class !== $defaultSkin::class;
    }

    /**
     * file 기반 렌더링 경로를 우선 사용해야 하는지 판단한다.
     */
    private function canUseFilePath(): bool
    {
        if ($this->view !== null) {
            return false;
        }

        if (! is_string($this->file)) {
            return false;
        }

        $validatedFilePath = $this->requireSkinFilePath(
            $this->file,
        );

        return $validatedFilePath !== '';
    }

    /**
     * 현재 skin에서 view를 찾지 못했을 때 default skin으로 위임 가능한지 확인한다.
     */
    private function canFallbackToDefaultSkin(string $view): bool
    {
        return ! $this->hasBladeView($view) && $this->shouldUseDefaultSkin();
    }

    /**
     * 현재 skin의 view 네임스페이스에서 요청한 Blade view가 존재하는지 확인한다.
     */
    private function hasBladeView(string $view): bool
    {
        return View::exists(
            self::view($view),
        );
    }

    /**
     * 기본 skin으로 view 렌더링을 위임해 fallback 출력을 반환한다.
     */
    private function renderDefaultSkin(string $view): Renderable|string
    {
        return static::$defaultSkin
            ->setView($view)
            ->render();
    }

    /**
     * render 대상 파일 경로가 파일 렌더링에 허용되는 형식인지 검증한다.
     */
    private function requireSkinFilePath(string $file): string
    {
        return SkinFilePath::fromString($file)->value();
    }
}
