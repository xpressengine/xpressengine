<?php

/**
 * Class DynamicModelBuilderTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\DatabaseTestCase;
use Xpressengine\Database\DynamicQuery;
use Xpressengine\Database\Eloquent\Builder;
use Xpressengine\Database\Eloquent\DynamicModel;
use Xpressengine\Database\VirtualConnection;
use Xpressengine\MediaLibrary\Models\Builders\MediaLibraryFileBuilder;
use Xpressengine\MediaLibrary\Models\Builders\MediaLibraryFolderBuilder;
use Xpressengine\MediaLibrary\Models\MediaLibraryFile;
use Xpressengine\MediaLibrary\Models\MediaLibraryFolder;
use Xpressengine\Storage\Models\Builders\FileBuilder;
use Xpressengine\Storage\Models\File;
use Xpressengine\Tag\Models\Builders\TagBuilder;
use Xpressengine\Tag\Models\Tag;

/**
 * Class DynamicModelBuilderTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class DynamicModelBuilderTest extends DatabaseTestCase
{
    public function test_attribute_overrides_only_its_model_default(): void
    {
        self::assertSame(Builder::class, BuilderProduct::query()::class);
        self::assertSame(ProductBuilder::class, CustomBuilderProduct::query()::class);
        self::assertSame(FeaturedProductBuilder::class, FeaturedProduct::query()::class);
        self::assertSame(ProductBuilder::class, CustomBuilderProduct::query()::class);
        self::assertSame(Builder::class, BuilderProduct::query()::class);
    }

    public function test_core_models_keep_their_specialized_builders(): void
    {
        self::assertInstanceOf(FileBuilder::class, File::query());
        self::assertInstanceOf(TagBuilder::class, Tag::query());
        self::assertInstanceOf(MediaLibraryFileBuilder::class, MediaLibraryFile::query());
        self::assertInstanceOf(MediaLibraryFolderBuilder::class, MediaLibraryFolder::query());
    }

    #[TestWith([BuilderProduct::class, false])]
    #[TestWith([BuilderProduct::class, true])]
    #[TestWith([CustomBuilderProduct::class, false])]
    #[TestWith([CustomBuilderProduct::class, true])]
    #[TestWith([FeaturedProduct::class, false])]
    #[TestWith([FeaturedProduct::class, true])]
    public function test_field_and_translation_queries_keep_filters(
        string $class,
        bool $dynamic,
    ): void {
        $this->db->statement('create table products (id integer, title text, seller integer)');
        $this->db->statement('create table translation (namespace text, item text, locale text, value text)');

        $this->db->table('products')->insert([
            [
                'id' => 1,
                'title' => 'user::a',
                'seller' => 7,
            ],
            [
                'id' => 2,
                'title' => 'Alpha Camera',
                'seller' => 7,
            ],
            [
                'id' => 3,
                'title' => 'Other Camera',
                'seller' => 8,
            ],
            [
                'id' => 4,
                'title' => 'Phone',
                'seller' => 7,
            ],
        ]);

        $this->db->table('translation')->insert([
            'namespace' => 'user',
            'item' => 'a',
            'locale' => 'ko',
            'value' => 'Zoom Camera',
        ]);

        $model = new $class;
        $model->setProxyOptions(['group' => 'products'])->setDynamic($dynamic);
        $query = $model->newQuery();

        self::assertInstanceOf(DynamicQuery::class, $query->getQuery());
        self::assertInstanceOf(VirtualConnection::class, $query->getConnection());
        self::assertSame(
            $dynamic ? $query
                ->getConnection()
                ->getProxyManager() : null,
            $query->getProxyManager(),
        );

        $ids = $query
            ->where('seller', 7)
            ->whereTranslated('title', 'like', '%Camera%', ['en', 'ko'])
            ->orderByTranslated('title', ['en', 'ko'])
            ->get(['id'])
            ->modelKeys();

        self::assertSame([2, 1], $ids);
    }

    public function test_plugin_factory_can_add_conditions(): void
    {
        $this->db->statement('create table products (id integer, seller integer)');
        $this->db->statement('insert into products values (1, 7), (2, 8)');
        $model = new class extends CustomBuilderProduct
        {
            public function newEloquentBuilder($query): ProductBuilder
            {
                return parent::newEloquentBuilder($query)->where('seller', 7);
            }
        };

        self::assertSame([1], $model->newQuery()->pluck('id')->all());
    }
}

/**
 * Class BuilderProduct
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class BuilderProduct extends DynamicModel
{
    protected $table = 'products';

    protected array $translatable = ['title'];
}

/**
 * Class CustomBuilderProduct
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class CustomBuilderProduct extends BuilderProduct
{
    protected static string $builder = ProductBuilder::class;
}

/**
 * Class FeaturedProduct
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[UseEloquentBuilder(FeaturedProductBuilder::class)]
final class FeaturedProduct extends CustomBuilderProduct
{
}

/**
 * Class ProductBuilder
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ProductBuilder extends Builder
{
}

/**
 * Class FeaturedProductBuilder
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class FeaturedProductBuilder extends Builder
{
}
