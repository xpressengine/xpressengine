<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Middleware\LangPreprocessor;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\ApplicationUserTestCase;
use Xpressengine\Http\Request;
use Xpressengine\Translation\Translator;
use Xpressengine\User\Rating;

final class SettingsWriteProtectionTest extends ApplicationUserTestCase
{
    public function test_cache_and_preview_actions_cannot_be_reached_by_navigation(): void
    {
        foreach ([
            'settings.setting.cache.clear' => 'POST',
            'settings.theme.set_preview' => 'POST',
            'settings.theme.stop_preview' => 'DELETE',
        ] as $name => $method) {
            $route = app('router')->getRoutes()->getByName($name);
            $url = route($name);
            $this->assertTrue($route->matches(Request::create($url, $method)), $name);
            $this->assertFalse($route->matches(Request::create($url, 'GET')), $name);
            $this->assertFalse($route->matches(Request::create($url, 'HEAD')), $name);
        }
    }

    public function test_resource_editor_cannot_replace_a_global_translation(): void
    {
        $this->actingAs($this->user(Rating::MANAGER));
        $translator = app(Translator::class);
        $locale = $translator->getDefaultLocale();
        $request = $this->editorRequest('settings.register.postSetting', 'POST');
        app(LangPreprocessor::class)->handle($request, fn () => response()->noContent());

        $key = $request->post('display_name_caption');
        $this->assertStringStartsWith('user::', $key);
        $this->assertSame('Local caption', $translator->trans($key, [], $locale));
        $this->assertNotSame('Local caption', $translator->trans('xe::userRating', [], $locale));
    }

    public function test_read_requests_and_unrelated_writes_do_not_process_editor_fields(): void
    {
        $this->actingAs($this->user(Rating::SUPER));
        $translator = app(Translator::class);
        $locale = $translator->getDefaultLocale();

        foreach (['GET', 'HEAD', 'OPTIONS', 'POST'] as $method) {
            $route = $method === 'POST' ? 'settings.setting.cache.clear' : 'settings.register.postSetting';
            $request = $this->editorRequest($route, $method);
            app(LangPreprocessor::class)->handle($request, fn () => response()->noContent());
            $this->assertSame('xe::userRating', $request->input('display_name_caption'));
            $this->assertNotSame('Local caption', $translator->trans('xe::userRating', [], $locale));
        }
    }

    #[TestWith(['manage.category.edit.item.store', 'word', 'label'])]
    #[TestWith(['manage.category.edit.item.update', 'description', 'placeholder'])]
    #[TestWith(['manage.dynamicField.store', 'label', 'word'])]
    #[TestWith(['manage.dynamicField.update', 'placeholder', 'description'])]
    public function test_editor_saves_only_the_resources_own_fields(string $route, string $field, string $other): void
    {
        $this->actingAs($this->user(Rating::MANAGER));
        $translator = app(Translator::class);
        $locale = $translator->getDefaultLocale();
        $request = $this->editorRequest($route, 'POST', $field);
        $prefix = 'xe_lang_preprocessor://lang/seq/2';
        $request->merge([
            $field => '',
            $other => 'unchanged',
            $prefix.'/name' => $other,
            $prefix.'/key' => 'xe::userRating',
            $prefix.'/locale/'.$locale => 'Other caption',
        ]);
        app(LangPreprocessor::class)->handle($request, static function (Request $input) use ($field, $other) {
            self::assertStringStartsWith('user::', $input->post($field));
            self::assertSame('unchanged', $input->post($other));

            return response()->noContent();
        });

        self::assertSame('Local caption', $translator->trans($request->post($field), [], $locale));
        self::assertNotSame('Other caption', $translator->trans('xe::userRating', [], $locale));
    }

    private function editorRequest(string $route, string $method, string $field = 'display_name_caption'): Request
    {
        $prefix = 'xe_lang_preprocessor://lang/seq/1';
        $locale = app(Translator::class)->getDefaultLocale();
        $request = Request::create('/', $method, [
            Translator::PREPROCESSOR_FLAG => 'Y',
            $prefix.'/name' => $field,
            $prefix.'/key' => 'xe::userRating',
            $prefix.'/locale/'.$locale => 'Local caption',
            $field => 'xe::userRating',
        ]);
        $request->setRouteResolver(fn () => app('router')->getRoutes()->getByName($route));

        return $request;
    }
}
