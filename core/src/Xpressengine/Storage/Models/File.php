<?php

/**
 * Class File
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Models
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Storage\Models;

use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\HasBuilder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use UnexpectedValueException;
use XeSite;
use Xpressengine\Database\Eloquent\DynamicModel;
use Xpressengine\Storage\Models\Builders\FileBuilder;
use Xpressengine\Storage\Stores\FilesystemConfigStore;
use Xpressengine\Storage\Support\UrlMaker;
use Xpressengine\User\UserInterface;

/**
 * Class File
 *
 * Columns
 * @property string $id
 * @property string|null $origin_id
 * @property-read File|null $origin
 * @property string|null $user_id
 * @property string $disk
 * @property string $path
 * @property string $filename
 * @property string $clientname
 * @property string $mime
 * @property int $size
 * @property int $use_count
 * @property int $download_count
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property string|null $site_key
 *
 * Accessors
 * @property-read string|null $url
 * @property-read string|null $download_url
 * @property-read string|null $thumbnail_url
 * @property-read int|null $width
 * @property-read int|null $height
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Models
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class File extends DynamicModel
{
    /** @use HasBuilder<FileBuilder<static>> */
    use HasBuilder;

    protected static string $builder = FileBuilder::class;

    public $incrementing = false;

    protected $table = 'files';

    protected string $fileableTable = 'fileables';

    protected $fillable = [
        'origin_id',
        'user_id',
        'disk',
        'path',
        'filename',
        'clientname',
        'mime',
        'size',
        'site_key',
    ];

    protected $visible = [
        'id',
        'user_id',
        'clientname',
        'mime',
        'size',
        'download_count',
    ];

    /**
     * @var string
     */
    protected $keyType = 'string';

    protected static $reader;

    protected static UrlMaker $urls;

    public static function setContentReader(callable $reader): void
    {
        static::$reader = $reader;
    }

    public static function setUrlMaker(UrlMaker $urlMaker): void
    {
        static::$urls = $urlMaker;
    }

    /**
     * @return BelongsTo<File, $this>
     */
    public function origin(): BelongsTo
    {
        return $this->belongsTo(self::class, 'origin_id');
    }

    public function belongsToSite(string $siteKey): bool
    {
        return $this->site_key === $siteKey;
    }

    public function isOwnedBy(UserInterface $user): bool
    {
        return $this->user_id && $this->user_id === $user->getId();
    }

    public function isPublicPath(FilesystemConfigStore $filesystems): bool
    {
        return $this->disk !== '' && $filesystems->isPublicPath($this->disk, $this->getPathname());
    }

    public function getPathname(): string
    {
        return rtrim($this->getAttribute('path'), '/').'/'.$this->getAttribute('filename');
    }

    public function getContent(): string
    {
        return call_user_func(static::$reader, $this);
    }

    public function url(?Closure $callback = null): string
    {
        return static::$urls->url($this, $callback);
    }

    /**
     * @return Collection<int, File>
     */
    public function getDerives(): Collection
    {
        return $this->fileCollection(
            static::query()
                ->whereDerivedFrom($this)
                ->get(),
        );
    }

    /**
     * @return Collection<int, File>
     */
    public function getRawDerives(): Collection
    {
        return $this->fileCollection(
            self::query()
                ->whereDerivedFrom($this)
                ->get(),
        );
    }

    public function getOriginKey(): string
    {
        return $this->getAttribute('origin_id') ?: $this->getKey();
    }

    public function getFileableTable(): string
    {
        return $this->fileableTable;
    }

    protected static function boot(): void
    {
        parent::boot();

        $currentSiteKeyResolver = static function (File $model): void {
            if (isset($model->site_key) === false) {
                $model->site_key = XeSite::getCurrentSiteKey();
            }
        };

        static::creating($currentSiteKeyResolver);
        static::updating($currentSiteKeyResolver);
        static::saving($currentSiteKeyResolver);
    }

    /**
     * @return Collection<int, File>
     */
    private function fileCollection(Collection $files): Collection
    {
        $storageFiles = [];

        foreach ($files as $file) {
            if (! $file instanceof self) {
                throw new UnexpectedValueException(
                    sprintf('Expected [%s], [%s] given.', self::class, $file::class),
                );
            }

            $storageFiles[] = $file;
        }

        return new Collection($storageFiles);
    }
}
