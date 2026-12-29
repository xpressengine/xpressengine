<?php

/**
 * Class DynamicFieldServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Providers;

use App\FieldSkins\Address\DefaultSkin as AddressDefault;
use App\FieldSkins\Boolean\DefaultSkin as BooleanDefault;
use App\FieldSkins\Category\CategoryRadioSkin;
use App\FieldSkins\Category\DefaultSkin as CategoryDefault;
use App\FieldSkins\CellPhoneNumber\DefaultSkin as CellPhoneNumberDefault;
use App\FieldSkins\Email\DefaultSkin as EmailDefault;
use App\FieldSkins\Number\DefaultSkin as NumberDefault;
use App\FieldSkins\Text\DefaultSkin as TextDefault;
use App\FieldSkins\Text\EmailSkin as TextEmail;
use App\FieldSkins\Text\UrlSkin as TextUrl;
use App\FieldSkins\Textarea\DefaultSkin as TextareaDefault;
use App\FieldSkins\Url\DefaultSkin as UrlDefault;
use App\FieldTypes\Address;
use App\FieldTypes\Boolean;
use App\FieldTypes\Category;
use App\FieldTypes\CellPhoneNumber;
use App\FieldTypes\Email;
use App\FieldTypes\Number;
use App\FieldTypes\Text;
use App\FieldTypes\Textarea;
use App\FieldTypes\Url;
use Illuminate\Support\Facades\App;
use Illuminate\Support\ServiceProvider;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Database\DatabaseHandler;
use Xpressengine\Database\ProxyManager;
use Xpressengine\Database\VirtualConnectionInterface;
use Xpressengine\DynamicField\ConfigHandler;
use Xpressengine\DynamicField\DatabaseProxy;
use Xpressengine\DynamicField\DynamicFieldHandler;
use Xpressengine\DynamicField\RegisterHandler;
use Xpressengine\Interception\InterceptionHandler;
use Xpressengine\Plugin\PluginRegister;

/**
 * Class DynamicFieldServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class DynamicFieldServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap the application events.
     *
     * @return void
     */
    public function boot()
    {
        app(ProxyManager::class)->register(new DatabaseProxy(App::make('xe.dynamicField')));
        $this->registerFieldType();
        $this->registerFieldDefaultSkin();
        $this->addValidationRule();
    }

    /**
     * Register the service provider.
     *
     * @return void
     */
    public function register()
    {
        $this->app->singleton(
            'xe.dynamicField',
            function ($app) {

                /** @var VirtualConnectionInterface $connection */
                $connection = $app[DatabaseHandler::class]->connection();
                $proxyClass = $app[InterceptionHandler::class]->proxy(
                    DynamicFieldHandler::class,
                    'DynamicField',
                );

                return new $proxyClass(
                    $connection,
                    new ConfigHandler($connection, $app[ConfigManager::class]),
                    new RegisterHandler($app[PluginRegister::class], $app['events']),
                    $app['view'],
                    $app[PluginRegister::class],
                );
            },
        );
        $this->app->alias('xe.dynamicField', DynamicFieldHandler::class);
    }

    /**
     * Register the dynamic field type.
     *
     * @return void
     */
    private function registerFieldType()
    {
        $registerHandler = app(DynamicFieldHandler::class)->getRegisterHandler();

        $registerHandler->add(Category::class);
        $registerHandler->add(Number::class);
        $registerHandler->add(Text::class);
        $registerHandler->add(Boolean::class);
        $registerHandler->add(Address::class);
        $registerHandler->add(CellPhoneNumber::class);
        $registerHandler->add(Textarea::class);
        $registerHandler->add(Email::class);
        $registerHandler->add(Url::class);
    }

    /**
     * Register the dynamic field skin.
     *
     * @return void
     */
    private function registerFieldDefaultSkin()
    {
        $registerHandler = app(DynamicFieldHandler::class)->getRegisterHandler();

        $registerHandler->add(CategoryDefault::class);
        $registerHandler->add(CategoryRadioSkin::class);
        $registerHandler->add(NumberDefault::class);
        $registerHandler->add(TextDefault::class);
        $registerHandler->add(TextEmail::class);
        $registerHandler->add(TextUrl::class);
        $registerHandler->add(BooleanDefault::class);
        $registerHandler->add(AddressDefault::class);
        $registerHandler->add(CellPhoneNumberDefault::class);
        $registerHandler->add(TextareaDefault::class);
        $registerHandler->add(EmailDefault::class);
        $registerHandler->add(UrlDefault::class);
    }

    /**
     * Add validation rule.
     *
     * @return void
     */
    private function addValidationRule()
    {
        $this->app->make('validator')->extend('df_id', function ($attribute, $value) {
            if (! is_string($value) && ! is_numeric($value)) {
                return false;
            }

            return preg_match('/^[a-zA-Z]+([a-zA-Z0-9_]+)?[a-zA-Z0-9]+$/', $value) > 0;
        });
        $this->app->make('validator')->replacer('df_id', function ($message, $attribute, $rule, $parameters) {
            return xe_trans('xe::validation.df_id', ['attribute' => $attribute]);
        });
    }
}
