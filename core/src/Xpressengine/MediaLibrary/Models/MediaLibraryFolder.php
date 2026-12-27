<?php

/**
 * Class MediaLibraryFolder
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary\Models
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\MediaLibrary\Models;

use App\Facades\XeSite;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\HasBuilder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Xpressengine\MediaLibrary\Models\Builders\MediaLibraryFolderBuilder;
use Xpressengine\Support\Tree\Node;

/**
 * Class MediaLibraryFolder
 *
 * Columns
 * @property string $id
 * @property string|null $parent_id
 * @property string $disk
 * @property string $name
 * @property int $ordering
 * @property string|null $site_key
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 *
 * Accessors
 * @property-read int|null $file_count
 *
 * Relations
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Xpressengine\MediaLibrary\Models\MediaLibraryFile> $files
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[UseEloquentBuilder(MediaLibraryFolderBuilder::class)]
final class MediaLibraryFolder extends Node
{
    /** @use HasBuilder<MediaLibraryFolderBuilder> */
    use HasBuilder;

    private const string TABLE = 'media_library_folders';

    private const string CLOSURE_TABLE = 'media_library_folder_closure';

    private const string ANCESTOR_COLUMN = 'ancestor';

    private const string DESCENDANT_COLUMN = 'descendant';

    private const string DEPTH_COLUMN = 'depth';

    private const string PARENT_ID_COLUMN = 'parent_id';

    private const string ORDERING_COLUMN = 'ordering';

    private const string AGGREGATOR_KEY_COLUMN = 'folder_id';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = true;

    protected $table = self::TABLE;

    protected $fillable = [
        'disk',
        'parent_id',
        'name',
        'ordering',
        'site_key',
    ];

    protected $hidden = [
        'files',
    ];

    protected static ?string $aggregator = null;

    public function files(): HasMany
    {
        return $this->hasMany(
            MediaLibraryFile::class,
            'folder_id',
            'id',
        );
    }

    public function getClosureTable(): string
    {
        return self::CLOSURE_TABLE;
    }

    public function getAncestorName(): string
    {
        return self::ANCESTOR_COLUMN;
    }

    public function getDescendantName(): string
    {
        return self::DESCENDANT_COLUMN;
    }

    public function getDepthName(): string
    {
        return self::DEPTH_COLUMN;
    }

    public function getParentIdName(): string
    {
        return self::PARENT_ID_COLUMN;
    }

    public function getOrderKeyName(): string
    {
        return self::ORDERING_COLUMN;
    }

    public function getAggregatorModel(): ?string
    {
        return self::$aggregator;
    }

    public function getAggregatorKeyName(): string
    {
        return self::AGGREGATOR_KEY_COLUMN;
    }

    protected static function boot(): void
    {
        parent::boot();

        $currentSiteKeyResolver = static function (self $model): void {
            if (! isset($model->site_key)) {
                $model->site_key = XeSite::getCurrentSiteKey();
            }
        };

        self::creating($currentSiteKeyResolver);
        self::updating($currentSiteKeyResolver);
        self::saving($currentSiteKeyResolver);
    }
}
