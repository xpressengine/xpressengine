<?php

/**
 * Class UIObjectComponentServiceProvider
 *
 * @category    UIObject
 * @package     Xpressengine\UIObject\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\UIObject\Providers;

use App\UIObjects\Form\Form;
use App\UIObjects\Form\FormCheckbox;
use App\UIObjects\Form\FormColorpicker;
use App\UIObjects\Form\FormFeedback;
use App\UIObjects\Form\FormFile;
use App\UIObjects\Form\FormImage;
use App\UIObjects\Form\FormLangText;
use App\UIObjects\Form\FormLangTextArea;
use App\UIObjects\Form\FormMediaLibraryImage;
use App\UIObjects\Form\FormPassword;
use App\UIObjects\Form\FormRadio;
use App\UIObjects\Form\FormScriptEditor;
use App\UIObjects\Form\FormSelect;
use App\UIObjects\Form\FormText;
use App\UIObjects\Form\FormTextArea;
use App\UIObjects\Lang\LangText;
use App\UIObjects\Lang\LangTextArea;
use App\UIObjects\User\ProfileBgImage;
use App\UIObjects\User\ProfileImage;
use Illuminate\Support\ServiceProvider;
use Throwable;
use Xpressengine\Plugin\PluginRegister;

/**
 * Class UIObjectComponentServiceProvider
 *
 * 기본 UIObject component를 PluginRegister에 등록한다.
 *
 * @category    UIObject
 * @package     Xpressengine\UIObject\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UIObjectComponentServiceProvider extends ServiceProvider
{
    /**
     * UIObject 도메인에서 기본 제공하는 component class 목록이다.
     *
     * @var array<int, class-string>
     */
    private const array BASE_UI_OBJECTS = [
        Form::class,
        FormText::class,
        FormPassword::class,
        FormFeedback::class,
        FormTextArea::class,
        FormSelect::class,
        FormCheckbox::class,
        FormRadio::class,
        FormImage::class,
        FormMediaLibraryImage::class,
        FormFile::class,
        FormColorpicker::class,
        ProfileImage::class,
        ProfileBgImage::class,
        LangText::class,
        LangTextArea::class,
        FormLangText::class,
        FormLangTextArea::class,
        FormScriptEditor::class,
    ];

    /**
     * 기본 UIObject component 등록이 완료됐는지 추적한다.
     */
    private bool $componentsRegistered = false;

    /**
     * PluginRegister 해석 시점에 기본 UIObject component를 등록한다.
     */
    public function register(): void
    {
        $registerComponents = function (PluginRegister $pluginRegister): void {
            $this->registerComponents($pluginRegister);
        };

        $this->app->resolving(
            abstract: 'xe.pluginRegister',
            callback: $registerComponents,
        );

        if ($this->app->resolved(abstract: 'xe.pluginRegister')) {
            try {
                $registerComponents(
                    $this->app->make(abstract: 'xe.pluginRegister'),
                );
            } catch (Throwable) {
                // plugin register가 아직 준비되지 않은 경우에는 resolving callback에서 다시 처리한다.
            }
        }
    }

    /**
     * 기본 component class를 registry에 한 번만 등록한다.
     */
    private function registerComponents(PluginRegister $pluginRegister): void
    {
        if ($this->componentsRegistered) {
            return;
        }

        $registeredComponents = [];

        foreach (self::BASE_UI_OBJECTS as $componentClass) {
            $normalizedComponentClass = $this->normalizeComponentClass($componentClass);

            if (! $this->shouldRegisterComponent(
                $pluginRegister,
                $registeredComponents,
                $normalizedComponentClass,
            )) {
                continue;
            }

            $registeredComponents[$normalizedComponentClass] = true;
            $pluginRegister->add($normalizedComponentClass);
        }

        $this->componentsRegistered = true;
    }

    /**
     * 등록 후보 class 명을 정규화한다.
     */
    private function normalizeComponentClass(string $componentClass): string
    {
        return ltrim(trim($componentClass), '\\');
    }

    /**
     * 기본 UIObject component 등록 대상인지 판별한다.
     *
     * @param array<string, bool> $registeredComponents
     */
    private function shouldRegisterComponent(
        PluginRegister $pluginRegister,
        array $registeredComponents,
        string $normalizedComponentClass,
    ): bool {
        // 비어 있거나 중복된 클래스, 실제로 존재하지 않는 클래스는 등록 대상에서 제외한다.
        if (
            $normalizedComponentClass === ''
            || isset($registeredComponents[$normalizedComponentClass])
            || ! class_exists($normalizedComponentClass)
        ) {
            return false;
        }

        // PluginRegister가 이미 같은 component를 알고 있으면 중복 등록하지 않는다.
        if ($this->pluginRegisterHasComponent(
            $pluginRegister,
            $normalizedComponentClass,
        ) === true) {
            return false;
        }

        // component id 기준으로 이미 등록된 구현체가 있으면 덮어쓰지 않는다.
        if ($this->componentIdExists($pluginRegister, $normalizedComponentClass) === true) {
            return false;
        }

        return true;
    }

    /**
     * PluginRegister가 component class를 직접 알고 있는지 확인한다.
     */
    private function pluginRegisterHasComponent(PluginRegister $pluginRegister, string $componentClass): bool
    {
        if (! method_exists($pluginRegister, 'exists')) {
            return false;
        }

        return $pluginRegister->exists($componentClass);
    }

    /**
     * component id가 이미 등록되어 있는지 확인한다.
     */
    private function componentIdExists(PluginRegister $pluginRegister, string $componentClass): bool
    {
        if (! method_exists($componentClass, 'getId')) {
            return false;
        }

        return $pluginRegister->get($componentClass::getId()) !== null;
    }
}
