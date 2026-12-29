<?php

/**
 * Class TranslatableAttributesTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Database
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\Database;

use Illuminate\Database\SQLiteConnection;
use PDO;
use PHPUnit\Framework\TestCase;
use Xpressengine\Database\Eloquent\Builder;
use Xpressengine\Database\Eloquent\DynamicModel;

/**
 * Class TranslatableAttributesTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Database
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class TranslatableAttributesTest extends TestCase
{
    private SQLiteConnection $db;

    public function test_search_matches_display_or_plain_title(): void
    {
        $locales = ['en', 'ko'];

        self::assertSame(
            [1, 3],
            $this->products()
                ->whereTranslated('products.title', 'like', '%Camera%', $locales)
                ->orderBy('id')
                ->pluck('id')
                ->all(),
        );
        self::assertSame(
            [],
            $this->products()
                ->whereTranslated('title', 'like', '%카메라%', $locales)
                ->pluck('id')
                ->all(),
        );
        self::assertSame(
            [2],
            $this->products()
                ->whereTranslated('title', '=', 'Alpha', $locales)
                ->pluck('id')
                ->all(),
        );
    }

    public function test_admin_search_scopes_locales_to_seller(): void
    {
        self::assertSame(
            [1],
            $this->products()
                ->whereAnyTranslationLike('title', '%카메라%')
                ->pluck('id')
                ->all(),
        );
        self::assertSame(
            [],
            $this->products()
                ->whereAnyTranslationLike('title', '%user::%')
                ->pluck('id')
                ->all(),
        );
        self::assertSame(
            [3],
            $this->products()
                ->where('id', '>', 1)
                ->whereAnyTranslationLike('title', '%Camera%')
                ->pluck('id')
                ->all(),
        );
    }

    public function test_sort_and_search_share_locale_order(): void
    {
        $locales = ['en', 'ko'];

        self::assertSame(
            [2, 3, 1],
            $this->products()
                ->orderByTranslated('title', $locales)
                ->pluck('id')
                ->all(),
        );
        self::assertSame(
            [1, 3, 2],
            $this->products()
                ->orderByTranslated('title', $locales, 'desc')
                ->pluck('id')
                ->all(),
        );
    }

    protected function setUp(): void
    {
        $this->db = new SQLiteConnection(new PDO('sqlite::memory:'), '', 'xe_');
        $this->db->statement('create table xe_products (id integer, title text)');
        $this->db->statement('create table xe_translation (namespace text, item text, locale text, value text)');

        $this->db->table('products')->insert([
            [
                'id' => 1,
                'title' => 'user::a',
            ],
            [
                'id' => 2,
                'title' => 'user::b',
            ],
            [
                'id' => 3,
                'title' => 'Camera',
            ],
        ]);

        $this->db->table('translation')->insert([
            [
                'namespace' => 'user',
                'item' => 'a',
                'locale' => 'ko',
                'value' => '카메라',
            ],
            [
                'namespace' => 'user',
                'item' => 'a',
                'locale' => 'en',
                'value' => 'Zoom Camera',
            ],
            [
                'namespace' => 'user',
                'item' => 'b',
                'locale' => 'ko',
                'value' => 'Alpha',
            ],
            [
                'namespace' => 'xe',
                'item' => 'b',
                'locale' => 'en',
                'value' => 'Camera',
            ],
        ]);
    }

    private function products(): Builder
    {
        $model = new class extends DynamicModel
        {
            protected $table = 'products';

            protected array $translatable = ['title'];
        };

        return $model->newEloquentBuilder($this->db->query())->setModel($model);
    }
}
