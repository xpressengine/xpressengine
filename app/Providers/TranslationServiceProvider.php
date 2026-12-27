<?php

/**
 * Class TranslationServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Providers;

use Illuminate\Foundation\Events\LocaleUpdated;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Validator;
use Xpressengine\Database\DatabaseHandler;
use Xpressengine\Keygen\Keygen;
use Xpressengine\Translation\Loaders\LangFileLoader;
use Xpressengine\Translation\Loaders\LangURLLoader;
use Xpressengine\Translation\RuntimeTranslator;
use Xpressengine\Translation\TransCache;
use Xpressengine\Translation\TransCachedDatabase;
use Xpressengine\Translation\Translator;

/**
 * Class TranslationServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class TranslationServiceProvider extends ServiceProvider
{
    private const string LANG_REQUIRED_DEFAULT_MESSAGE = 'The :attribute field is required.';

    /**
     * Indicates if loading of the provider is deferred.
     *
     * @var bool
     */
    protected $defer = true;

    /**
     * Bootstrap the application events.
     *
     * @return void
     */
    public function boot()
    {
        $this->extendBlade();

        $this->app->make('events')->listen(LocaleUpdated::class, function ($event) {
            $this->app->make(Translator::class)->setLocale($event->locale);
        });

        $this->app->make('validator')->extendImplicit('LangRequired', function ($attribute, $value) {
            $locale = $this->app->make(Translator::class)->getLocale();

            if (is_array($value)) {
                return is_string($value[$locale] ?? null) && filled($value[$locale]);
            }

            $requestFields = $this->app->make('request')->all();
            $protocol = 'xe_lang_preprocessor://';
            $preprocessorPrefix = null;

            foreach ($requestFields as $fieldName => $fieldValue) {
                if (starts_with($fieldName, $protocol)) {
                    if ($fieldValue == $attribute) {
                        $preprocessorPrefix = substr($fieldName, 0, strrpos($fieldName, '/'));

                        break;
                    }
                }
            }

            if ($preprocessorPrefix === null) {
                return is_string($value) && filled($value);
            }

            $localizedFieldName = $preprocessorPrefix.'/locale/'.$locale;
            $validator = null;

            foreach ($requestFields as $fieldName => $fieldValue) {
                if ($localizedFieldName == $fieldName) {
                    $validator = $this->app->make('validator')->make(
                        [$attribute => $fieldValue],
                        [$attribute => 'Required'],
                    );
                }
            }

            if ($validator === null) {
                return false;
            }

            return $validator->passes();
        }, self::LANG_REQUIRED_DEFAULT_MESSAGE);
        $this->app->make('validator')->replacer(
            'LangRequired',
            function ($message, $attribute, $rule, $parameters, $validator) {
                $displayableAttribute = $validator->getDisplayableAttribute($attribute);
                $defaultMessage = str_replace(
                    ':attribute',
                    $displayableAttribute,
                    self::LANG_REQUIRED_DEFAULT_MESSAGE,
                );

                if ($message !== $defaultMessage && $message !== self::LANG_REQUIRED_DEFAULT_MESSAGE) {
                    return $message;
                }

                return xe_trans('validation.required', [
                    'attribute' => $displayableAttribute,
                ]);
            },
        );
    }

    /**
     * Register the service provider.
     *
     * @return void
     */
    public function register()
    {
        $this->app->extend('translator', function ($files, $app) {
            $translator = new RuntimeTranslator($files->getLoader(), $files->getLocale());
            $translator->setFallback($app['config']->get('xe.lang.fallback', $files->getFallback()));
            $translator->loadPackUsing(static function (string $locale, string $group) use ($app): array {
                if (! in_array($locale, $app['config']->get('xe.lang.packs', []), true)
                    || ! in_array($group, ['auth', 'validation', 'pagination', 'passwords', 'operation'], true)) {
                    return [];
                }

                $lines = $app->make(DatabaseHandler::class)->connection()->table('translation')
                    ->where('namespace', 'laravel')->where('locale', $locale)
                    ->where('item', 'like', $group.'.%')->pluck('value', 'item')->all();

                return \Illuminate\Support\Arr::undot($lines)[$group] ?? [];
            });
            $translator->determineLocalesUsing(static function (array $locales) use ($app, $translator) {
                return [
                    $locales[0],
                    $translator->getLocale(),
                    $translator->getFallback(),
                    ...$app['config']->get('xe.lang.locales', []),
                ];
            });

            return $translator;
        });

        $this->app->scoped(
            Translator::class,
            function ($app) {
                $translationDatabase = new TransCachedDatabase($app[DatabaseHandler::class]->connection());
                $cache = new TransCache($app['cache']->driver(), $translationDatabase);
                $fileLoader = new LangFileLoader($app['files']);
                $urlLoader = new LangURLLoader;

                return new Translator(
                    $app['config']['xe.lang'],
                    $app[Keygen::class],
                    $cache,
                    $fileLoader,
                    $urlLoader,
                    $app['translator'],
                );
            },
        );
        $this->app->alias(Translator::class, 'xe.translator');

        $this->app->resolving('validator', function ($instance, $app) {
            $instance->resolver(function ($translator, $data, $rules, $messages, $customAttributes) use ($app) {
                return new Validator(
                    $app[Translator::class],
                    $data,
                    $rules,
                    $messages,
                    $customAttributes,
                );
            });
        });
    }

    public function provides()
    {
        return ['xe.translator'];
    }

    /**
     * extendBlade
     *
     * @return void
     */
    protected function extendBlade()
    {
        Blade::directive(
            'expose_trans',
            function ($expression) {
                return "<?php expose_trans({$expression}); ?>";
            },
        );
    }
}
