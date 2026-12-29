<?php

/**
 * Class TranslatorTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Translation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Translation;

include 'TranslationTestCase.php';

use ArrayObject;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator as FileTranslator;
use LogicException;
use Xpressengine\Database\Eloquent\DynamicModel;
use Xpressengine\Translation\Exceptions\EmptyLocaleException;
use Xpressengine\Translation\Loaders\LangFileLoader;
use Xpressengine\Translation\RuntimeTranslator;
use Xpressengine\Translation\Translator;

/**
 * Class TranslatorTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Translation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class TranslatorTest extends TranslationTestCase
{
    private $t = null;

    public function test_translates_message_keys(): void
    {
        $this->assertEquals('unknown', $this->t->trans('test::unknown'));
        $this->assertEquals('Welcome, :name!', $this->t->trans('test::welcome'));
        $this->assertEquals(
            'Welcome, XE3!',
            $this->t->trans('test::welcome', ['name' => 'XE3']),
        );
        $this->assertEquals(
            'msg! message!',
            $this->t->trans(
                'test::replacements',
                [
                    'long' => 'msg',
                    'longer' => 'message',
                ],
            ),
        );

        $this->assertEquals('monday', $this->t->trans('namespace::week.mon'));
        $this->assertEquals('monday', $this->t->trans('namespace::week.mon', [], 'en'));
        $this->assertEquals('월', $this->t->trans('namespace::week.mon', [], 'ko'));

        $this->assertEquals('There is none', $this->t->transChoice('test::choice', 0));
        $this->assertEquals('There are some', $this->t->transChoice('test::choice', 1));
        $this->assertEquals('There are some', $this->t->transChoice('test::choice', 19));
        $this->assertEquals('There are many', $this->t->transChoice('test::choice', 20));
        $this->assertEquals('There are many', $this->t->transChoice('test::choice', 9_999));
    }

    public function test_plural_bounds_preserve_text_and_count(): void
    {
        $this->assertSame('Information: -1', $this->t->transChoice('test::limits', -1));
        $this->assertSame('Information: 0', $this->t->transChoice('test::limits', 0));
        $this->assertSame('Infinite: 1', $this->t->transChoice('test::limits', 1));
        $this->assertSame('Infinite: 2', $this->t->transChoice(
            'test::limits',
            [
                'a',
                'b',
            ],
        ));
        $this->assertSame('Infinite: 2', $this->t->transChoice('test::limits', new ArrayObject([
            'a',
            'b',
        ])));
        $this->assertSame('많이 있습니다', $this->t->transChoice(
            'test::choice',
            20,
            [],
            'ko',
        ));
    }

    public function test_locales(): void
    {
        $this->assertEquals('en', $this->t->getLocale());

        $this->t->setLocale('unknown');

        $this->assertEquals('en', $this->t->getLocale());

        $this->assertEquals(
            [
                'en',
                'ko',
            ],
            $this->t->getLocales(),
        );

        $this->t->setLocale('ko');

        $this->assertEquals('ko', $this->t->getLocale());

        $this->assertEquals(
            [
                'ko',
                'en',
            ],
            $this->t->getLocales(),
        );

        $this->t->setLocales(['en']);
        $this->t->setLocale('en');

        $this->assertEquals('en', $this->t->getLocale());
        $this->assertEquals(['en'], $this->t->getLocales());

        $this->expectException(EmptyLocaleException::class);

        $this->t->setLocales([]);
    }

    public function test_preprocessor_pairs_by_sequence(): void
    {
        $inputs = [
            'xe_lang_preprocessor://form/seq/2/locale/ko' => '본문',
            'xe_lang_preprocessor://form/seq/1/name' => 'title',
            'unrelated' => 'ignored',
            'xe_lang_preprocessor://form/seq/2/name' => 'body',
            'xe_lang_preprocessor://form/seq/1/locale/en' => 'Title',
            'xe_lang_preprocessor://form/seq/2/locale/en' => 'Body',
            'xe_lang_preprocessor://form/seq/1/locale/ko' => '제목',
        ];

        $this->assertSame(
            [
                'title' => 'Title',
                'body' => 'Body',
            ],
            $this->t->getPreprocessorValues($inputs),
        );

        $this->assertSame(
            [
                'title' => '제목',
                'body' => '본문',
            ],
            $this->t->getPreprocessorValues($inputs, 'ko'),
        );
    }

    public function test_preprocessor_returns_null_for_missing_locale(): void
    {
        $this->assertSame(['title' => null], $this->t->getPreprocessorValues(
            [
                'xe_lang_preprocessor://form/seq/1/name' => 'title',
                'xe_lang_preprocessor://form/seq/1/locale/ko' => '제목',
            ],
            'en',
        ));
    }

    public function test_get_original_line(): void
    {
        $this->t->setLocale('en');

        $this->assertEquals('Welcome, :name!', $this->t->getOriginalLine('test::welcome'));

        $this->t->setLocale('ko');

        $this->assertEquals(
            ':name님 환영합니다!',
            $this->t->getOriginalLine('test::welcome'),
        );
    }

    public function test_gen_user_key(): void
    {
        $this->assertEquals(strlen($this->t->genUserKey()), strlen('user::') + 36);
        $this->assertNotEquals($this->t->genUserKey(), $this->t->genUserKey());
    }

    public function test_model_json_pairs_visible_keys_and_fields(): void
    {
        $previous = Container::getInstance();
        $container = new Container;
        $container->instance(Translator::class, $this->t);
        Container::setInstance($container);

        try {
            $this->t->save('user::name', 'en', 'Camera');
            $model = new #[Appends('display_code')] class() extends DynamicModel
            {
                protected array $translatable = [
                    'title',
                    'bundle_unit_name',
                    'origin',
                    'secret',
                    'missing',
                ];

                protected $appends = ['label'];

                protected $hidden = ['secret'];

                public function getLabelAttribute(): string
                {
                    return 'catalog';
                }

                protected function displayCode(): Attribute
                {
                    return Attribute::get(fn () => strtoupper($this->label));
                }
            };

            $model->setRawAttributes(
                [
                    'title' => 'user::name',
                    'bundle_unit_name' => 'user::name',
                    'origin' => '0',
                    'secret' => 'user::hidden',
                ],
                true,
            );

            self::assertEquals(
                [
                    'title' => 'Camera',
                    'title_lang_key' => 'user::name',
                    'bundle_unit_name' => 'Camera',
                    'bundle_unit_name_lang_key' => 'user::name',
                    'origin' => '0',
                    'origin_lang_key' => null,
                    'label' => 'catalog',
                    'display_code' => 'CATALOG',
                ],
                json_decode($model->toJson(), true),
            );

            self::assertSame('user::name', $model->bundle_unit_name_lang_key);
            self::assertSame('Camera', $model->title);
            self::assertSame('Camera', $model->trans('title', 'ko'));

            $this->t->save('user::name', 'ko', '카메라');

            self::assertSame('카메라', $model->trans('title', 'ko'));
            self::assertSame(['en' => 'Camera', 'ko' => '카메라'], $model->transAll('title'));

            $this->t->setLocale('ko');

            self::assertSame('카메라', $model->title);
            self::assertSame('user::name', $model->getRawOriginal('title'));
            self::assertSame(['en' => '0'], $model->transAll('origin'));
            self::assertFalse($model->isDirty());
            self::assertArrayNotHasKey(
                'title_lang_key',
                $model
                    ->makeHidden('title_lang_key')
                    ->toArray(),
            );
            self::assertSame(
                ['title' => '카메라'],
                $model
                    ->setVisible(['title', 'origin_lang_key'])
                    ->toArray(),
            );

            $this->expectException(LogicException::class);

            $model->title_lang_key = 'user::another';
        } finally {
            Container::setInstance($previous);
        }
    }

    public function test_saved_messages_can_be_translated(): void
    {
        $this->assertEquals('message', $this->t->trans('temp::message'));

        $this->t->save('temp::message', 'en', 'A temp message~!');

        $this->assertEquals('A temp message~!', $this->t->trans('temp::message'));

        $this->assertEquals('message', $this->t->trans('message'));

        $this->t->save('message', 'en', 'A temp message~!');

        $this->assertEquals('A temp message~!', $this->t->trans('message'));
    }

    public function test_blank_lines_fall_back_without_changing_raw_values_or_zero(): void
    {
        $translator = $this->createTranslator(
            [
                'locales' => [
                    'en',
                    'ko',
                ],
                'localeTexts' => [],
            ],
            [
                'edge.php' => [
                    'empty' => [
                        'en' => '',
                        'ko' => 'fallback',
                    ],
                    'zero' => [
                        'en' => '0',
                        'ko' => 'fallback',
                    ],
                ],
            ],
        );

        $translator->putFromLangDataSource('edge', 'edge.php');

        $this->assertSame('fallback', $translator->get('edge::empty'));
        $this->assertSame('0', $translator->get('edge::zero'));

        $this->assertSame(
            [
                'en' => '',
                'ko' => 'fallback',
            ],
            $translator->all('edge::empty')->all(),
        );

        $this->assertSame('missing', $translator->get('edge::missing', ['name' => 'member']));
    }

    public function test_configured_fallback_precedes_default_and_uses_its_plural_rules(): void
    {
        $translator = $this->createTranslator(
            ['locales' => ['fr', 'ko', 'en'], 'localeTexts' => [], 'fallback' => 'en'],
            [
                'edge.php' => [
                    'label' => ['fr' => 'Bonjour', 'ko' => '  ', 'en' => 'Hello :name'],
                    'items' => ['en' => 'one|many'],
                    'default' => ['fr' => 'Défaut'],
                ],
            ],
        );
        $translator->putFromLangDataSource('edge', 'edge.php');
        $translator->setLocale('ko');

        $this->assertSame('Hello :name', $translator->getOriginalLine('edge::label'));
        $this->assertSame('Hello Sam', $translator->get('edge::label', ['name' => 'Sam']));
        $this->assertSame('Bonjour', $translator->get('edge::label', [], 'fr'));
        $this->assertSame('many', $translator->choice('edge::items', 2));
        $this->assertSame('Défaut', $translator->get('edge::default'));
        $this->assertSame('ko', $translator->getLocale());
    }

    public function test_runtime_fallback_checks_each_languages_json_and_groups_and_respects_exact_lookups(): void
    {
        $loader = new ArrayLoader;
        $loader->addMessages('ko', '*', ['greeting' => ' ', 'zero' => '0']);
        $loader->addMessages('ko', 'ui', ['label' => '', 'save' => '저장']);
        $loader->addMessages('en', '*', ['greeting' => 'Hello :name', 'ui.save' => 'Save']);
        $loader->addMessages('en', 'ui', ['label' => 'Label']);
        $translator = new RuntimeTranslator($loader, 'ko');
        $translator->setFallback('en');

        $this->assertSame('Hello Sam', $translator->get('greeting', ['name' => 'Sam']));
        $this->assertSame('0', $translator->get('zero'));
        $this->assertSame('저장', $translator->get('ui.save'));
        $this->assertSame('Label', $translator->get('ui.label'));
        $this->assertFalse($translator->hasForLocale('greeting', 'ko'));
        $this->assertSame('ui.label', $translator->get('ui.label', [], 'ko', false));
    }

    public function test_fallback_keeps_locale_and_database_overrides(): void
    {
        $loader = new ArrayLoader;
        $loader->addMessages('ko', 'operation', ['recover' => ':id 복구']);

        $loader->addMessages(
            'en',
            'operation',
            [
                'recover' => 'Recover :id',
                'refresh' => 'Refresh',
            ],
        );

        $loader->addMessages('ko', 'other', ['label' => '기타']);
        $fileTranslator = new FileTranslator($loader, 'en');
        $fileTranslator->setFallback('en');

        $repo = $this->getRepo();
        $repo->putLine('laravel', 'operation.recover', 'en', 'Restore :id');
        $repo->putLine('laravel', 'operation.refresh', 'en', 'Refresh status');

        $translator = new Translator(
            [
                'locales' => [
                    'en',
                    'ko',
                ],
                'localeTexts' => [],
                'fileFallbackGroups' => [
                    'operation',
                ],
            ],
            $this->getKeyGen(),
            $repo,
            $this->getLoader(),
            $this->getLoader(),
            $fileTranslator,
        );

        $this->assertSame(
            '42 복구',
            $translator->get('operation.recover', ['id' => '42'], 'ko'),
        );
        $this->assertSame(
            'Restore 42',
            $translator->get('operation.recover', ['id' => '42'], 'en'),
        );
        $this->assertSame('Refresh status', $translator->get('operation.refresh', [], 'ko'));
        $this->assertSame('other.label', $translator->get('other.label', [], 'ko'));
    }

    public function test_xe_and_laravel_import_php_and_json(): void
    {
        $root = sys_get_temp_dir().'/xe-language-import-'.bin2hex(random_bytes(8));
        mkdir($root.'/en', 0777, true);

        file_put_contents(
            $root.'/group.php',
            "<?php return ['welcome' => ['en' => 'Hello']];",
        );

        file_put_contents(
            $root.'/en.json',
            '{"json":{"name":"JSON"},"JSON label":"Laravel JSON"}',
        );

        file_put_contents(
            $root.'/en/messages.php',
            "<?php return ['welcome' => 'Laravel PHP'];",
        );

        $translator = new Translator(
            [
                'locales' => [
                    'en',
                ],
                'localeTexts' => [],
            ],
            $this->getKeyGen(),
            $this->getRepo(),
            new LangFileLoader(new Filesystem),
            $this->getLoader(),
        );

        try {
            $translator->import('package', $root);

            $this->assertSame('Hello', $translator->get('package::group.welcome'));
            $this->assertSame('JSON', $translator->get('package::json.name'));

            symlink($root.'/en/messages.php', $root.'/en/linked.php');
            $translator->importLaravel($root);

            $this->assertSame('Laravel PHP', $translator->get('laravel::messages.welcome'));
            $this->assertTrue($translator->all('laravel::linked.welcome')->isEmpty());
            $this->assertSame('Laravel JSON', $translator->get('laravel::JSON label'));
        } finally {
            (new Filesystem)->deleteDirectory($root);
        }
    }

    protected function tearDown(): void
    {
        $this->t = null;
    }

    protected function setUp(): void
    {
        $this->t = $this->createTranslator(
            [
                'locales' => [
                    'en',
                    'ko',
                ],
                'localeTexts' => [
                    'ko' => '대한민국',
                    'en' => 'U.S.',
                ],
            ],
            [
                'source_1.php' => [
                    'previous' => [
                        'en' => 'Prev',
                        'ko' => '이전',
                    ],
                    'next' => [
                        'en' => 'Next',
                        'ko' => '다음',
                    ],
                    'week' => [
                        'mon' => [
                            'en' => 'monday',
                            'ko' => '월',
                        ],
                        'tue' => [
                            'en' => 'tueseday',
                            'ko' => '화',
                        ],
                    ],
                ],

                'source_2.php' => [
                    'welcome' => [
                        'en' => 'Hi, :name!',
                        'ko' => '안녕, :name!',
                    ],
                    'choice' => [
                        'en' => '{0} There is none|[1,19] There are some|[20,Inf] There are many',
                        'ko' => '{0} 없습니다|[1,19] 조금 있습니다|[20,Inf] 많이 있습니다',
                    ],
                    'limits' => [
                        'en' => '[-Inf,0] Information: :count|[1,+Inf] Infinite: :count',
                    ],
                    'replacements' => [
                        'en' => ':long! :longer!',
                        'ko' => ':long! :longer!',
                    ],
                ],

                'source_3.php' => [
                    'welcome' => [
                        'en' => 'Welcome, :name!',
                        'ko' => ':name님 환영합니다!',
                    ],
                ],
            ],
        );

        $this->t->setLocales([
            'en',
            'ko',
        ]);

        $this->t->putFromLangDataSource('namespace', 'source_1.php');

        $this->t->putFromLangDataSource(
            'test',
            'source_2.php',
            forceOrType: 'file',
        );

        $this->assertEquals('Hi, :name!', $this->t->trans('test::welcome'));

        $this->t->putFromLangDataSource('test', 'source_3.php', true);

        $this->assertEquals('Welcome, :name!', $this->t->trans('test::welcome'));
    }
}
