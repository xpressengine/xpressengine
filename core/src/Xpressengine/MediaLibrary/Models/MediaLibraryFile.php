<?php

/**
 * Class MediaLibraryFile
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary\Models
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\MediaLibrary\Models;

use App\Facades\XeSite;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Xpressengine\Database\Eloquent\DynamicModel;
use Xpressengine\MediaLibrary\Models\Builders\MediaLibraryFileBuilder;
use Xpressengine\Storage\Models\File;
use Xpressengine\User\Models\User;

/**
 * Class MediaLibraryFile
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MediaLibraryFile extends DynamicModel
{
    private const string TABLE = 'media_library_files';

    public $incrementing = false;

    protected $table = self::TABLE;

    protected $keyType = 'string';

    protected $fillable = [
        'file_id',
        'origin_file_id',
        'folder_id',
        'user_id',
        'title',
        'ext',
        'caption',
        'alt_text',
        'description',
        'site_key',
    ];

    public function file(): HasOne
    {
        return $this->hasOne(
            File::class,
            'id',
            'file_id',
        );
    }

    public function originFile(): HasOne
    {
        return $this->hasOne(
            File::class,
            'id',
            'origin_file_id',
        );
    }

    public function user(): HasOne
    {
        return $this->hasOne(
            User::class,
            'id',
            'user_id',
        );
    }

    public function newEloquentBuilder($query): MediaLibraryFileBuilder
    {
        return new MediaLibraryFileBuilder($query);
    }

    public function getTitleAttribute(): string
    {
        $title = $this->attributes['title'] ?? null;

        if (filled($title)) {
            return (string) $title;
        }

        $storedFile = $this->file;

        if ($storedFile instanceof File) {
            return (string) $storedFile->clientname;
        }

        return '';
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
