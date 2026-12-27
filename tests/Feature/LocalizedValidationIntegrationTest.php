<?php

/**
 * Class LocalizedValidationIntegrationTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;
use Xpressengine\Translation\TranslationRules;
use Xpressengine\Translation\Translator;

/**
 * Class LocalizedValidationIntegrationTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class LocalizedValidationIntegrationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_keeps_paths_and_stores_only_submitted_lines(): void
    {
        $translator = xe_trans();
        $translator->setLocales(['ko', 'en']);
        $translator->setLocale('en');
        $fields = [
            'title' => [
                'required',
                'string',
                'max:5',
            ],
        ];
        $make = static fn (array $data) => app('validator')->make(
            $data,
            TranslationRules::make($fields, $data),
            ['title.ko.required' => '제목을 입력하세요.'],
        );

        foreach ([
            [
                'title' => '0',
            ],
            [
                'title' => [
                    'ko' => '0',
                ],
            ],
            [
                'translations' => [
                    'ko' => [
                        'title' => '0',
                    ],
                ],
            ],
        ] as $input) {
            $this->assertSame(
                ['title' => '0'],
                TranslationRules::normalize($make($input)->validated(), ['title']),
            );
        }

        $this->assertSame(
            '제목을 입력하세요.',
            $make([
                'title' => [
                    'en' => 'ok',
                ],
            ])
                ->errors()
                ->first('title.ko'),
        );

        foreach ([
            [
                [
                    'title' => [
                        'ko' => '  ',
                    ],
                ],
                'title.ko',
            ],
            [
                [
                    'title' => [
                        'ko' => 'ok',
                        'en' => 12,
                    ],
                ],
                'title.en',
            ],
            [
                [
                    'title' => 'ok',
                    'translations' => [
                        'en' => [
                            'title' => '123456',
                        ],
                    ],
                ],
                'translations.en.title',
            ],
            [
                [
                    'title' => [
                        'ko' => 'ok',
                        'fr' => 'x',
                    ],
                ],
                'title',
            ],
            [
                [
                    'title' => 'ok',
                    'translations' => [
                        'fr' => [],
                    ],
                ],
                'translations',
            ],
            [
                [
                    'title' => 'ok',
                    'translations' => ' ',
                ],
                'translations',
            ],
            [
                [
                    'title' => 'ok',
                    'translations' => [
                        'en' => '',
                    ],
                ],
                'translations.en',
            ],
            [
                [
                    'title' => 'ok',
                    'translations' => [
                        'en' => [
                            'other' => null,
                        ],
                    ],
                ],
                'translations.en',
            ],
            [
                [
                    'title' => 'ok',
                    'translations' => [
                        'ko' => [
                            'title' => 'ok',
                        ],
                    ],
                ],
                'translations.ko.title',
            ],
            [
                [
                    'title' => [
                        'ko' => 'ok',
                        'en' => null,
                    ],
                    'translations' => [
                        'en' => [
                            'title' => null,
                        ],
                    ],
                ],
                'translations.en.title',
            ],
        ] as [$input, $path]) {
            $this->assertTrue($make($input)->errors()->has($path), $path);
        }
    }

    public function test_patch_distinguishes_omissions_from_deletes(): void
    {
        xe_trans()->setLocales(['ko', 'en']);
        xe_trans()->setLocale('en');
        $fields = [
            'title' => [
                'sometimes',
                'required',
                'string',
            ],
        ];
        $make = static fn (array $data) => app('validator')->make($data, TranslationRules::make($fields, $data));

        $this->assertSame([], $make([])->validated());

        $this->assertSame(
            [
                'translations' => [
                    'en' => [
                        'title' => null,
                    ],
                ],
            ],
            TranslationRules::normalize(
                $make([
                    'title' => [
                        'en' => null,
                    ],
                ])->validated(),
                ['title'],
            ),
        );

        $this->assertTrue($make(['title' => ''])->fails());
        $this->assertTrue($make(['title' => 'user::foreign'])->fails());
        $this->assertTrue($make([
            'translations' => [
                'en' => [
                    'title' => 'user::foreign',
                ],
            ],
        ])->fails());
    }

    public function test_read_only_validation_uses_active_ui_locale(): void
    {
        xe_trans()->setLocales(['ko', 'en']);
        xe_trans()->setLocale('en');
        $prefix = 'xe_lang_preprocessor://form/seq/1';
        request()->merge([
            "{$prefix}/name" => 'title',
            "{$prefix}/locale/ko" => '제목',
            "{$prefix}/locale/en" => '',
        ]);

        $validate = static fn () => app('validator')->make(['title' => '제목'], ['title' => 'langRequired']);

        $this->assertTrue($validate()->fails());

        request()->merge(["{$prefix}/locale/en" => 'Title']);

        $this->assertTrue($validate()->passes());

        $connection = app('db')->connection();
        $connection->enableQueryLog();

        try {
            $data = [
                'title' => [
                    'ko' => '제목',
                    'en' => null,
                ],
            ];
            $rules = TranslationRules::make(
                [
                    'title' => [
                        'required',
                        'string',
                    ],
                ],
                $data,
            );

            $validated = app('validator')->make($data, $rules)->validated();

            $this->assertSame(
                [
                    'title' => '제목',
                    'translations' => [
                        'en' => [
                            'title' => null,
                        ],
                    ],
                ],
                TranslationRules::normalize($validated, ['title']),
            );

            $this->assertSame([], $connection->getQueryLog());
        } finally {
            $connection->disableQueryLog();
        }
    }

    public function test_lang_required_keeps_custom_message(): void
    {
        $validator = app('validator')->make(
            ['itemTitle' => ''],
            ['itemTitle' => 'langRequired'],
            [
                'itemTitle.lang_required' => 'A menu title is required.',
            ],
        );

        $this->assertTrue($validator->fails());
        $this->assertSame(
            'A menu title is required.',
            $validator->errors()->first('itemTitle'),
        );
    }

    public function test_required_values_use_default_locale(): void
    {
        $locale = app(Translator::class)->getLocale();
        $make = static fn ($value) => app('validator')->make(
            ['title' => $value],
            ['title' => 'langRequired'],
        );

        $this->assertTrue($make([
            $locale => '',
            'optional' => 'Filled fallback',
        ])->fails());
        $this->assertTrue($make([
            $locale => '   ',
            'optional' => 'Filled fallback',
        ])->fails());
        $this->assertTrue($make([
            $locale => 'Default title',
            'optional' => '',
        ])->passes());
    }
}
