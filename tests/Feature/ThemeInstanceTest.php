<?php

/**
 * Class ThemeInstanceTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use App\Http\Controllers\Plugin\ThemeSettingsController;
use App\Http\Requests\Plugin\CreateThemeSettingRequest;
use App\Http\Requests\Plugin\ThemeRequest;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Mockery;
use Mockery\MockInterface;
use Symfony\Component\DomCrawler\Crawler;
use Tests\TestCase;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Http\Request;
use Xpressengine\Migrations\ThemeMigration;
use Xpressengine\Plugin\PluginRegister;
use Xpressengine\Site\Site;
use Xpressengine\Site\SiteHandler;
use Xpressengine\Storage\Storage as FileStorage;
use Xpressengine\Theme\Actions\ThemeSettingFileAction;
use Xpressengine\Theme\Components\UIObjects\ThemeSelectUIObject;
use Xpressengine\Theme\Constructs\AbstractTheme;
use Xpressengine\Theme\Constructs\GenericTheme;
use Xpressengine\Theme\ThemeEntity;
use Xpressengine\Theme\ThemeHandler;
use Xpressengine\User\Models\User;

/**
 * Class ThemeInstanceTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ThemeInstanceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_first_theme_setting_uses_index_zero(): void
    {
        $siteKey = 'first-theme-'.Str::uuid();

        app(SiteHandler::class)->setCurrentSite(
            new Site(['site_key' => $siteKey]),
        );

        (new ThemeMigration)->installed($siteKey);

        app(PluginRegister::class)->add(FirstThemeFixture::class);

        $handler = app(ThemeHandler::class);
        $controller = app(ThemeSettingsController::class);

        $this->assertFalse(
            $handler->hasThemeInstance('theme/test@first'),
        );

        $request = CreateThemeSettingRequest::createFrom(Request::create(
            '/settings/theme',
            'POST',
            [
                'theme' => 'theme/test@first',
                'title' => 'First instance',
            ],
        ));

        $request->setContainer(app())->validateResolved();

        $response = app()->call([$controller, 'createConfig'], ['request' => $request]);

        $this->assertSame(302, $response->getStatusCode());

        $configs = $handler->getThemeInstanceList('theme/test@first');

        $this->assertSame(['theme/test@first.0'], array_keys($configs));
        $this->assertSame(
            'First instance',
            $configs['theme/test@first.0']->get('_configTitle'),
        );
        $this->assertSame(
            'theme.settings.theme/test@first',
            $configs['theme/test@first.0']->getParent()->name,
        );

        $html = view(
            'uiobjects.theme.themeSelect',
            [
                'prefix' => '',
                'selectedThemeId' => [
                    'desktop' => 'theme/test@first.0',
                    'mobile' => '',
                ],
                'blankTheme' => null,
                'themes' => [
                    $handler->getTheme('theme/test@first.0'),
                ],
            ],
        )->render();

        $this->assertStringContainsString('data-config-id="theme/test@first.0"', $html);
        $this->assertStringContainsString('First instance', $html);

        $request = ThemeRequest::createFrom(Request::create(
            '/settings/theme',
            'PUT',
            [
                'theme' => 'theme/test@first.0',
                '_configId' => 'theme/test@other.1',
                '_configTitle' => 'Updated',
                'description' => null,
                '_token' => 'not-a-setting',
            ],
        ));

        $request->setContainer(app())->validateResolved();
        app()->call([$controller, 'updateConfig'], ['request' => $request]);

        $saved = $handler->getTheme('theme/test@first.0')->setting();

        $this->assertSame('theme/test@first.0', $saved->get('_configId'));
        $this->assertSame('Updated', $saved->get('_configTitle'));
        $this->assertSame('', $saved->get('description'));
        $this->assertArrayNotHasKey('_token', $saved->getPureAll());

        $request = ThemeRequest::createFrom(Request::create(
            '/settings/theme',
            'DELETE',
            [
                'theme' => 'theme/test@first.0',
            ],
        ));

        $request->setContainer(app())->validateResolved();
        app()->call([$controller, 'deleteConfig'], ['request' => $request]);

        $this->assertFalse($handler->hasThemeInstance('theme/test@first.0'));
    }

    public function test_upload_keeps_client_and_binds_generated_name(): void
    {
        $disk = Storage::fake('theme-uploads');

        config([
            'theme.storage' => [
                'disk' => 'theme-uploads',
                'path' => 'custom/',
            ],
        ]);

        $this->actingAs(User::firstOrFail());

        $instance = 'theme/test@files.0';
        $config = new ConfigEntity;
        $config->set('_configId', $instance);

        $payload = app(ThemeSettingFileAction::class)->resolveFileReferences(
            $config,
            [
                'banner' => UploadedFile::fake()->image('header.png', 8, 8),
            ],
        );

        $storage = app(FileStorage::class);
        $file = $storage->find($payload['banner']['id']);

        $this->assertSame('header.png', $payload['banner']['filename']);
        $this->assertStringEndsWith('.png', $file->filename);
        $this->assertSame('theme-uploads', $file->disk);
        $this->assertStringStartsWith('custom/'.$instance.'/', $file->getPathname());
        $this->assertTrue($storage->isAttached($instance, $file));

        $disk->assertExists($file->getPathname());
    }

    public function test_schema_can_override_stored_settings(): void
    {
        $theme = new class extends GenericTheme
        {
            protected static $id = 'theme/test@schema';

            protected static $info = [
                'setting' => [
                    'caption' => [
                        '_type' => 'text',
                    ],
                ],
            ];
        };

        $theme->setSetting(new ConfigEntity(['vars' => '{"caption":"Original"}']));
        $entity = new ThemeEntity($theme);

        $this->assertTrue($entity->hasSetting());
        $this->assertStringContainsString('value="Original"', $entity->renderSetting());

        $override = new ConfigEntity(['vars' => '{"caption":"Override"}']);

        $this->assertStringContainsString(
            'value="Override"',
            $entity->renderSetting(configEntity: $override),
        );
        $this->assertSame('Original', $entity->setting()->get('caption'));
    }

    public function test_new_sites_choose_themes_per_device(): void
    {
        $siteKey = 'theme-'.Str::uuid();
        app(SiteHandler::class)->setCurrentSite(new Site(['site_key' => $siteKey]));

        (new ThemeMigration)->installed($siteKey);

        $handler = app(ThemeHandler::class);

        $selector = new ThemeSelectUIObject(
            $handler,
            [
                'themes' => [],
            ],
        );

        $this->assertSame(
            '',
            (new Crawler($selector->render()))
                ->filter('input[name="theme_mobile"]')
                ->attr('value'),
        );

        $handler->setSiteTheme('theme/test@desktop.0');

        $this->assertNull($handler->getSiteThemeId('mobile'));

        $handler->setSiteTheme('theme/test@mobile.1', 'mobile');

        $this->assertSame('theme/test@desktop.0', $handler->getSiteThemeId('desktop'));
        $this->assertSame('theme/test@mobile.1', $handler->getSiteThemeId('mobile'));
    }

    public function test_selector_lists_creation_and_unset_themes(): void
    {
        $configurable = new ThemeEntity(
            new class extends FirstThemeFixture
            {
                protected static $id = 'theme/test@configurable';

                public static function hasSetting()
                {
                    return true;
                }
            },
        );

        $plain = new ThemeEntity(
            new class extends PlainThemeFixture
            {
                protected static $id = 'theme/test@plain';
            },
        );

        $blank = new ThemeEntity(
            new class extends PlainThemeFixture
            {
                protected static $id = 'theme/test@blank';
            },
        );

        /** @var ThemeHandler&MockInterface $handler */
        $handler = Mockery::mock(ThemeHandler::class);
        $handler->shouldReceive('getThemeInstanceList')->andReturn([]);
        $this->app->instance(ThemeHandler::class, $handler);

        $html = view(
            'uiobjects.theme.themeSelect',
            [
                'prefix' => '',
                'selectedThemeId' => [
                    'desktop' => '',
                    'mobile' => '',
                ],
                'blankTheme' => $blank,
                'themes' => [
                    $configurable,
                    $plain,
                ],
            ],
        )->render();

        $this->assertStringContainsString('data-theme-id="theme/test@configurable"', $html);
        $this->assertStringContainsString('data-config-id="theme/test@blank"', $html);
        $this->assertStringContainsString('data-config-id="theme/test@plain"', $html);
    }

    public function test_error_template_escapes_exception_messages(): void
    {
        $html = view(
            'theme.error',
            ['message' => '<script>alert(\"private\")</script>'],
        )->render();

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }
}

/**
 * Class FirstThemeFixture
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class FirstThemeFixture extends AbstractTheme
{
    protected static $id = 'theme/test@first';

    public static function getTitle()
    {
        return 'First theme';
    }

    public static function getDescription()
    {
        return '';
    }

    public static function getScreenshot()
    {
        return null;
    }

    public function render()
    {
        return '';
    }
}

/**
 * Class PlainThemeFixture
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
abstract class PlainThemeFixture extends FirstThemeFixture
{
    public static function hasSetting()
    {
        return false;
    }
}
