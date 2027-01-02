<?php

/**
 * Class LangPreprocessor
 *
 * @category    Middleware
 * @package     App\Http\Middleware
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Response;
use Xpressengine\Http\Request;
use Xpressengine\Translation\Translator;
use Xpressengine\User\Rating;

/**
 * Class LangPreprocessor
 *
 * @category    Middleware
 * @package     App\Http\Middleware
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class LangPreprocessor
{
    /**
     * Application instance
     *
     * @var Application
     */
    private $app;

    /**
     * LangPreprocessor constructor.
     *
     * @param Application $app Application instance
     */
    public function __construct(Application $app)
    {
        $this->app = $app;
    }

    /**
     * Handle an incoming request.
     *
     * @param Closure $next to be called next
     *
     * @return Response
     *
     * @throws BindingResolutionException
     */
    public function handle(Request $request, Closure $next)
    {
        if (! $this->available($request)) {
            return $next($request);
        }

        // LangRequired and getPreprocessorValues still need the editor fields during dispatch.
        $editors = $this->prepare($request);
        $response = $next($request);

        if ($response->isSuccessful() || ($response->isRedirect()
            && ! in_array('errors', $request->session()->get('_flash.new', []), true))) {
            $this->conduct($request, $editors);
        }

        return $response;
    }

    /**
     * Indicate it is available.
     *
     * @return bool
     *
     * @throws BindingResolutionException
     */
    private function available(Request $request)
    {
        if (! in_array($request->method(), ['POST', 'PUT', 'PATCH'], true)
            || ! $request->post(Translator::PREPROCESSOR_FLAG)
            || ! $request->routeIs(
                'settings.lang.save',
                'manage.category.edit.item.store',
                'manage.category.edit.item.update',
                'manage.dynamicField.store',
                'manage.dynamicField.update',
                'settings.register.postSetting',
                'settings.setting.update',
                'settings.menu.store.item',
                'settings.menu.update.item',
                'settings.user.setting.terms.store',
                'settings.user.setting.terms.update',
                'settings.*.config.update',
            )) {
            return false;
        }

        return in_array($this->app->make('auth')->user()?->getRating(), [
            Rating::SUPER,
            Rating::MANAGER,
        ], true);
    }

    /**
     * Pair the editor fields by sequence before merging their persistent keys.
     *
     * @return array
     *
     * @throws BindingResolutionException
     */
    private function prepare(Request $request)
    {
        $translator = $this->app->make(Translator::class);
        $editors = [];

        $fields = $request->post();
        $locales = $translator->getLocales();

        foreach ($fields as $fieldName => $value) {
            $segments = $translator->parsePreprocessor($fieldName);

            if (! isset($segments[2])) {
                continue;
            }

            [, $sequence, $command] = $segments;

            if ($command === 'locale' && isset($segments[3])
                && in_array($segments[3], $locales, true)
                && ($value === null || is_string($value))) {
                $editors[$sequence]['locales'][$segments[3]] = $fieldName;
            } elseif (in_array($command, [
                'name',
                'key',
                'multiline',
            ], true)) {
                $editors[$sequence][$command] = $value;
            }
        }

        $translationKeys = [];

        foreach ($editors as $sequence => $editor) {
            if (! isset($editor['name'], $editor['locales'])) {
                unset($editors[$sequence]);

                continue;
            }

            $name = $editor['name'];

            if (! is_string($name) || $name === '') {
                unset($editors[$sequence]);

                continue;
            }

            // Only the translation-management route authorizes editing a global key.
            if ($request->routeIs('settings.lang.save')) {
                abort_unless(($editor['key'] ?? null) === $name && str_contains($name, '::'), 422);

                continue;
            }

            // Resource forms own their field, not the translation named by the browser.
            // Copy on write so even a previously stored foreign key cannot confer access.
            if (! array_key_exists($name, $fields) || ! $this->acceptsField($request, $name)) {
                unset($editors[$sequence]);

                continue;
            }

            $translationKeys[$name] = $editors[$sequence]['key'] = $translator->genUserKey();
        }
        $request->merge($translationKeys);

        return $editors;
    }

    private function acceptsField(Request $request, string $name): bool
    {
        if (in_array($name, ['_configHeaderHtml', '_configFooterHtml'], true)) {
            return $request->routeIs('settings.theme.config.update');
        }

        return match ($request->route()->getName()) {
            'manage.category.edit.item.store', 'manage.category.edit.item.update' => in_array($name, [
                'word', 'description',
            ], true),
            'manage.dynamicField.store', 'manage.dynamicField.update' => in_array($name, [
                'label', 'placeholder',
            ], true),
            'settings.register.postSetting' => $name === 'display_name_caption',
            'settings.setting.update' => in_array($name, [
                'site_title', 'mainTitle', 'subTitle', 'description', 'keywords',
            ], true),
            'settings.menu.store.item', 'settings.menu.update.item' => in_array($name, [
                'itemTitle', 'itemDescription',
            ], true),
            'settings.user.setting.terms.store', 'settings.user.setting.terms.update' => in_array($name, [
                'title', 'description', 'content',
            ], true),
            // Theme and plugin configuration fields are defined by the component.
            default => $request->routeIs('settings.*.config.update')
                && preg_match('/^[a-zA-Z][a-zA-Z0-9_-]*$/D', $name) === 1,
        };
    }

    /**
     * Read the translated text after downstream validation.
     *
     * @throws BindingResolutionException
     */
    private function conduct(Request $request, array $editors)
    {
        // Dispatch can consume the flag or change the authenticated user.
        if (! $this->available($request)) {
            return;
        }

        $requestFields = $request->post();

        foreach ($editors as $editor) {
            foreach ($editor['locales'] as $locale => $fieldName) {
                if (array_key_exists($fieldName, $requestFields)) {
                    $this->app->make(Translator::class)->save(
                        $editor['key'],
                        $locale,
                        $requestFields[$fieldName],
                        isset($editor['multiline']),
                    );
                }
            }
        }
    }
}
