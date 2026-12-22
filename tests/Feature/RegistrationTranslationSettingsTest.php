<?php

namespace Tests\Feature;

use App\Http\Middleware\LangPreprocessor;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;
use Xpressengine\Http\Request;
use Xpressengine\User\Models\User;
use Xpressengine\User\Rating;
use Xpressengine\User\UserRegisterHandler;

class RegistrationTranslationSettingsTest extends TestCase
{
    use DatabaseTransactions;

    public function testChangingRegistrationKeepsTheTranslationButNotEditorFields(): void
    {
        $manager = new User;
        $manager->rating = Rating::MANAGER;
        $this->actingAs($manager);

        $configs = app('xe.config');
        $config = $configs->get('user.register');
        $config->set('xe_lang_preprocessor://lang/seq/old/name', 'display_name_caption');
        $config->set('extension_setting', 'preserved');
        $configs->modify($config);

        $middleware = app(LangPreprocessor::class);
        $translator = app('xe.translator');
        $translator->setLocales(['en', 'ko']);
        $key = null;
        foreach (['Nickname', 'Display name'] as $sequence => $caption) {
            $prefix = 'xe_lang_preprocessor://lang/seq/'.$sequence;
            $inputs = [
                'password_rules' => ['min' => 8],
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
            $middleware->handle($request, function (Request $request) use ($translator, $caption) {
                $values = $translator->getPreprocessorValues($request->all(), 'en');
                $this->assertSame($caption, $values['display_name_caption']);
                (new UserRegisterHandler)->updateConfig($request->all());

                return response()->noContent();
            });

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
