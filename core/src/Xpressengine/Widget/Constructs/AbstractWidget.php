<?php

/**
 * Class AbstractWidget
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Constructs
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Widget\Constructs;

use App\UIObjects\Form\Form;
use Exception;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\HtmlString;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use RuntimeException;
use Throwable;
use Xpressengine\AppConfig\Facades\DebugConfig;
use Xpressengine\Plugin\ComponentInterface;
use Xpressengine\Plugin\ComponentTrait;
use Xpressengine\Plugin\SupportInfoTrait;
use Xpressengine\Skin\SkinEntity;
use Xpressengine\Skin\SkinHandler;
use Xpressengine\User\Rating;
use Xpressengine\Widget\Consts\WidgetAttribute;

/**
 * Class AbstractWidget
 *
 * XE에 등록되는 Widget 구현체가 따라야 하는 공통 실행 계약을 제공한다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Constructs
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
abstract class AbstractWidget implements ComponentInterface, Renderable
{
    use ComponentTrait;
    use SupportInfoTrait;

    /**
     * AbstractWidget 위젯 스킨이 기본으로 사용하는 `widget.blade.php` view 이름이다.
     */
    private const string DEFAULT_SKIN_VIEW = 'widget';

    /**
     * Widget 렌더링 권한을 판정할 때 허용 기준으로 사용하는 등급 목록이다.
     *
     * @var array<int, string>
     */
    public static array $ratingWhiteList = [
        Rating::SUPER,
        Rating::MANAGER,
        Rating::USER,
        Rating::GUEST,
    ];

    /**
     * 생성자와 setting() 경계에서 주입된 widget 설정 payload를 보관한다.
     *
     * @var array<string, mixed>|null
     */
    protected ?array $config;

    /**
     * 개별 widget 구현체가 렌더링 과정에서 임시 상태를 공유할 수 있는 확장 슬롯이다.
     */
    protected mixed $data = null;

    /**
     * 생성 시점에 설정 payload를 보관하고 공통 전처리를 끝낸다.
     *
     * @param array<string, mixed>|null $config
     *
     * 하위 widget은 render 시점마다 media payload 보정을 반복하지 않아도 된다.
     */
    public function __construct(?array $config = null)
    {
        $this->config = $config;

        $this->init();
    }

    /**
     * component metadata에서 widget 표시 이름을 읽는다.
     *
     * @return string
     *
     * @noinspection PhpMissingReturnTypeInspection
     */
    public static function getTitle()
    {
        return (string) static::getComponentInfo(
            key: 'name',
        );
    }

    /**
     * component metadata에서 widget 설명을 읽는다.
     *
     * @return string
     *
     * @noinspection PhpMissingReturnTypeInspection
     */
    public static function getDescription()
    {
        return (string) static::getComponentInfo(
            key: 'description',
        );
    }

    /**
     * 현재 Widget 설정에 지정된 skin으로 widget 본문 렌더링을 위임한다.
     *
     * @param array<string, mixed> $data
     *
     * skin이 없거나 미등록된 경우 widget 본문만 유지하는 레거시 계약을 위해
     * 예외 대신 빈 문자열을 반환해 skin layer만 생략한다.
     *
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function renderSkin(array $data): Renderable|string
    {
        $configuredSkinId = WidgetAttribute::getSkinId(
            widgetPayload: $this->config ?? [],
        );

        $skinId = $this->normalizeSkinId(
            $configuredSkinId,
        );

        // skin 미지정 widget은 skin layer 없이 본문만 유지한다.
        if ($skinId === null) {
            return '';
        }

        $skinEntity = $this->buildSkinEntity(
            $skinId,
        );

        // 저장된 skin id가 현재 registry에 없으면 렌더링 위임을 생략한다.
        if (! $skinEntity instanceof SkinEntity) {
            return '';
        }

        // AbstractWidget 위젯 스킨은 기본적으로 `widget.blade.php`를 사용한다.
        $content = $skinEntity
            ->setData($data)
            ->setView(view: self::DEFAULT_SKIN_VIEW)
            ->render();

        return (string) $content;
    }

    /**
     * Widget 구현체가 선언한 setting view 또는 setting schema를 설정 UI로 변환한다.
     *
     * @param array<string, mixed> $args
     *
     * @return View|HtmlString|string
     *
     * 문자열 view 경로와 배열 schema 두 표현을 모두 허용해
     * 레거시 widget과 신규 widget이 같은 추상 클래스를 공유하게 한다.
     *
     * @throws Exception
     * @throws Throwable
     *
     * @noinspection PhpMissingReturnTypeInspection
     */
    public function renderSetting(array $args = [])
    {
        // 문자열 선언은 레거시 Blade 설정 화면 경로로 해석한다.
        if (filled($settingViewDeclaration = self::settingViewDeclaration())) {
            $settingViewName = $this->view($settingViewDeclaration);

            return view($settingViewName, [
                'config' => $args,
                '_skin' => static::class,
            ]);
        }

        // 배열 선언은 신규 form schema로 보고 UIObject form 생성에 위임한다.
        if (filled(static::settingFormSchema())) {
            return $this->renderSettingForm($args);
        }

        // 지원하지 않는 선언 타입은 레거시 호환을 위해 빈 설정 화면으로 수렴시킨다.
        return '';
    }

    /**
     * 사용자가 입력한 설정값을 `<xe-widget>` XML로 저장하기 전에 보정한다.
     *
     * @param array<string, mixed> $inputs
     *
     * @return array<string, mixed>
     *
     * 기본 구현은 no-op이며, 개별 widget이 저장 전 정규화 규칙이 필요할 때만 override한다.
     */
    public function resolveSetting(array $inputs = []): array
    {
        return $inputs;
    }

    /**
     * 현재 Widget 설정값을 조회하거나 새 설정값으로 교체한다.
     *
     * @param array<string, mixed>|null $config
     *
     * @return array<string, mixed>|null
     *
     * getter/setter를 한 메서드로 유지하는 것은 기존 widget 구현체가 따르던 레거시 계약을 보존하기 위한 선택이다.
     */
    public function setting(?array $config = null): ?array
    {
        if ($config !== null) {
            $this->config = $config;
        }

        return $this->config;
    }

    /**
     * 설정 payload의 media library image 값을 렌더링 가능한 값으로 보정한다.
     *
     * widget 본문 설정과 skin 전용 설정이 서로 다른 변환 hook을 가질 수 있어
     * 기본 설정 변환 후 skin 변환을 순서대로 적용한다.
     *
     * @noinspection PhpMissingReturnTypeInspection
     */
    protected function init()
    {
        $config = $this->config;

        if ($config === null) {
            return;
        }

        try {
            // 설정 화면이 없거나 Blade 뷰만 선언한 위젯은 원본 설정을 유지한다.
            if (static::settingFormSchema() === null) {
                return;
            }

            $this->config = $this->makeSettingsForm($config)->toNormalizeValues();
        } catch (Throwable $error) {
            if (app()->bound(\Illuminate\Contracts\Debug\ExceptionHandler::class)) {
                report($error);
            }
        }
    }

    /**
     * Widget component path 기준의 Laravel view name을 계산한다.
     *
     * component 상대 경로를 조합하는 규칙을 한 곳에 고정해
     * plugin 내부 view 네이밍 차이를 호출부로 흘리지 않는다.
     *
     * @noinspection PhpCastIsUnnecessaryInspection
     */
    protected function view(string $view): string
    {
        // component 경로의 슬래시 구분자를 Laravel view namespace 규칙에 맞게 변환한다.
        $componentViewNamespace = str_replace(
            search: '/',
            replace: '.',
            subject: (string) static::getPath(),
        );

        return $componentViewNamespace.'.views.'.$view;
    }

    /**
     * `info.php` setting schema와 기존 설정값을 UIObject form payload로 변환한다.
     *
     * @param array<string, mixed> $data
     *
     * schema 안의 media field도 기존 값과 함께 렌더링할 수 있도록
     * media payload 변환을 끝낸 뒤 UIObject 경계로 넘긴다.
     *
     * @throws Throwable
     */
    final protected function renderSettingForm(array $data): HtmlString
    {
        try {
            return new HtmlString(
                $this->makeSettingsForm($data)->toHtml(),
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
     * @throws RuntimeException
     */
    protected function makeSettingsForm(array $data): Form
    {
        $settingFormSchema = static::settingFormSchema();

        if ($settingFormSchema === null) {
            throw new RuntimeException(
                message: 'Widget setting form schema must not be null.',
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
     * SkinHandler 경계에서 skin 존재 여부를 확인하고 실제 entity만 반환한다.
     *
     * skin 미지정/미등록 케이스는 null로 수렴시켜
     * 호출부가 렌더링 생략 정책을 일관되게 적용하게 한다.
     *
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function buildSkinEntity(string $skinId): ?SkinEntity
    {
        $skinHandler = app(SkinHandler::class);

        if (! $skinHandler->has($skinId)) {
            return null;
        }

        return $skinHandler->get($skinId, $this->config);
    }

    /**
     * 설정 payload에서 읽은 skin id 후보를 non-empty 문자열로 제한한다.
     */
    private function normalizeSkinId(mixed $skinId): ?string
    {
        if (! is_string($skinId) && ! is_int($skinId)) {
            return null;
        }

        $normalizedSkinId = trim(
            (string) $skinId,
        );

        return $normalizedSkinId !== '' ? $normalizedSkinId : null;
    }
}
