<?php

/**
 * Class RegistrationTranslationSettingsTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use App\Http\Controllers\RegisterSettingsController;
use App\Http\Middleware\LangPreprocessor;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Symfony\Component\DomCrawler\Crawler;
use Tests\TestCase;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Http\Request;
use Xpressengine\Translation\Translator;
use Xpressengine\User\Models\User;
use Xpressengine\User\Rating;
use Xpressengine\User\UserHandler;
use Xpressengine\User\UserRegisterHandler;

/**
 * Class RegistrationTranslationSettingsTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class RegistrationTranslationSettingsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_password_minimum_is_displayed_regardless_of_rule_position(): void
    {
        $manager = new User();
        $manager->rating = Rating::MANAGER;
        $this->actingAs($manager);

        $configs = app(ConfigManager::class);
        $config = $configs->get('user.register');

        foreach (
            [
                'min:8|required' => '8',
                'required|min:9|confirmed' => '9',
                'required|confirmed|min:10' => '10',
                'required|confirmed' => '6',
                'min:7|min:12' => '7',
                'required|min:0' => '0',
            ] as $rules => $expected
        ) {
            $config->set('password_rules', $rules);
            $configs->modify($config);

            $presentable = app(RegisterSettingsController::class)->editSetting(
                app(UserHandler::class),
            );

            $page = new Crawler($presentable->render());

            $this->assertSame(
                $expected,
                $page->filterXPath('//input[@name="password_rules[min]"]')->attr('value'),
                $rules,
            );
        }
    }

    public function test_registration_change_keeps_translation_not_editor_fields(): void
    {
        $manager = new User();
        $manager->rating = Rating::MANAGER;
        $this->actingAs($manager);

        $configs = app(ConfigManager::class);
        $config = $configs->get('user.register');
        $config->set('xe_lang_preprocessor://lang/seq/old/name', 'display_name_caption');
        $config->set('extension_setting', 'preserved');
        $configs->modify($config);

        $middleware = app(LangPreprocessor::class);
        $translator = app(Translator::class);
        $translator->setLocales([
            'en',
            'ko',
        ]);

        $key = null;

        foreach (
            [
                'Nickname',
                'Display name',
            ] as $sequence => $caption
        ) {
            $prefix = 'xe_lang_preprocessor://lang/seq/'.$sequence;
            $inputs = [
                'password_rules' => [
                    'min' => 8,
                ],
                'xe_use_request_preprocessor' => 'Y',
                $prefix.'/locale/en' => $caption,
                $prefix.'/name' => 'display_name_caption',
                $prefix.'/key' => $key,
                $prefix.'/locale/ko' => '표시 이름',
                'display_name_caption' => $key,
            ];

            if ($sequence === 1) {
                $inputs['joinable'] = 'on';
            }

            $request = Request::create('/', 'POST', $inputs);

            $middleware->handle(
                $request,
                function (Request $request) use ($translator, $caption) {
                    $values = $translator->getPreprocessorValues($request->all(), 'en');

                    $this->assertSame($caption, $values['display_name_caption']);

                    (new UserRegisterHandler())->updateConfig($request->all());

                    return response()->noContent();
                },
            );

            $saved = $configs->get('user.register')->getPureAll();

            $this->assertSame($sequence === 1, $saved['joinable']);
            $this->assertSame('preserved', $saved['extension_setting']);
            $this->assertArrayNotHasKey('xe_use_request_preprocessor', $saved);

            foreach (array_keys($saved) as $field) {
                $this->assertStringStartsNotWith('xe_lang_preprocessor://', $field);
            }

            $key ??= $saved['display_name_caption'];

            $this->assertSame($key, $saved['display_name_caption']);
            $this->assertSame($caption, $translator->trans($key, [], 'en'));
            $this->assertSame('표시 이름', $translator->trans($key, [], 'ko'));
        }
    }
}
