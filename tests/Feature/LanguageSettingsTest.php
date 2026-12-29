<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Requests\Lang\UpdateLanguageSettingsRequest;
use App\Services\LanguagePackService;
use App\Services\LanguageSettings;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator as FileTranslator;
use Illuminate\Validation\Factory;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\DatabaseTestCase;
use Xpressengine\Database\DatabaseHandler;
use Xpressengine\Keygen\Keygen;
use Xpressengine\Migrations\TranslationMigration;
use Xpressengine\Translation\Loaders\LangFileLoader;
use Xpressengine\Translation\Loaders\LangURLLoader;
use Xpressengine\Translation\TransCachedDatabase;
use Xpressengine\Translation\Translator;

final class LanguageSettingsTest extends DatabaseTestCase
{
    private string $storage;

    public function test_saved_settings_survive_a_new_boot_and_reset_restores_installation_values(): void
    {
        $files = new Filesystem;
        $config = $this->app['config'];
        $original = clone $config;
        $settings = new LanguageSettings($config, $files, new LanguagePackService($files));
        $settings->apply();
        self::assertNull($config->get('xe.lang.locale_type'));
        self::assertSame('en', $config->get('xe.lang.fallback'));
        $settings->save([
            'mode' => 'domain', 'default' => 'ja', 'fallback' => 'ko', 'auto_detect' => true,
            'locales' => ['ko', 'ja'], 'domains' => ['ko' => 'KR.example.com', 'ja' => 'jp.example.com'],
        ]);
        $config = $original;
        $next = new LanguageSettings($config, $files, new LanguagePackService($files));
        $next->apply();
        self::assertSame(['ja', 'ko'], $config->get('xe.lang.locales'));
        self::assertSame('kr.example.com', $config->get('xe.lang.locale_domains.ko'));
        self::assertSame('ko', $config->get('app.fallback_locale'));
        self::assertTrue($config->get('xe.lang.auto_detect'));
        $next->reset();
        self::assertSame(['en', 'ko'], $config->get('xe.lang.locales'));
        self::assertNull($config->get('xe.lang.locale_type'));
        self::assertSame('en', $config->get('app.fallback_locale'));
    }

    public static function invalidSettings(): iterable
    {
        yield 'no enabled language' => [['locales' => []]];
        yield 'unknown language' => [['locales' => ['ko', 'en', 'fr']]];
        yield 'disabled default' => [['default' => 'ja']];
        yield 'disabled fallback' => [['fallback' => 'ja']];
        yield 'duplicate host' => [['domains' => ['ko' => 'a.test', 'en' => 'A.test']]];
        yield 'missing domain' => [['domains' => ['ko' => 'a.test']]];
        yield 'path' => [['domains' => ['ko' => 'a.test/path', 'en' => 'b.test']]];
        yield 'scheme' => [['domains' => ['ko' => 'https://a.test', 'en' => 'b.test']]];
    }

    #[DataProvider('invalidSettings')]
    public function test_rejects_invalid_settings_before_writing(array $changes): void
    {
        (new TranslationMigration)->install();
        $this->app->instance(Translator::class, new Translator(
            config('xe.lang'),
            new Keygen,
            new TransCachedDatabase($this->app->make(DatabaseHandler::class)->connection()),
            new LangFileLoader(new Filesystem),
            new LangURLLoader,
        ));
        $data = $changes + [
            'mode' => 'domain', 'default' => 'ko', 'fallback' => 'en', 'locales' => ['en', 'ko'],
            'domains' => ['ko' => 'ko.test', 'en' => 'en.test'],
        ];
        $request = UpdateLanguageSettingsRequest::create('/', 'PUT', $data);
        $factory = new Factory(new FileTranslator(new ArrayLoader, 'en'));
        $validator = $factory->make($data, $request->rules());
        $validator->after($request->after());
        self::assertTrue($validator->fails());
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->storage = sys_get_temp_dir().'/xe-settings-'.bin2hex(random_bytes(8));
        $this->app->useStoragePath($this->storage);
        $this->app['config']->set('xe.lang', [
            'locales' => ['en', 'ko'],
            'localeTexts' => ['ko' => '한국어', 'en' => 'English', 'ja' => '日本語'],
            'locale_type' => null,
        ]);
    }

    protected function tearDown(): void
    {
        (new Filesystem)->deleteDirectory($this->storage);
        parent::tearDown();
    }
}
