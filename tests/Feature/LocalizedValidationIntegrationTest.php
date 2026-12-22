<?php

/**
 * Class LocalizedValidationIntegrationTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;
use Xpressengine\Translation\Translator;

final class LocalizedValidationIntegrationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_lang_required_preserves_custom_error_message(): void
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
            $validator->errors()->first('itemTitle')
        );
    }

    public function test_localized_required_values_use_default_locale(): void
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
