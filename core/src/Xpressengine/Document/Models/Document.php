<?php

/**
 * Class Document
 *
 * @category    Document
 * @package     Xpressengine\Document\Models
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Document\Models;

use App\Facades\XeSite;
use Xpressengine\Database\Eloquent\DynamicModel;
use Xpressengine\Document\DocumentHandler;
use Xpressengine\Document\Exceptions\NotAllowedTypeException;
use Xpressengine\Document\Exceptions\ParentDocumentNotFoundException;
use Xpressengine\Document\Exceptions\ReplyLimitationException;
use Xpressengine\Document\Exceptions\ValueRequiredException;
use Xpressengine\Editor\PurifierModules\EditorContentHtmlModule;
use Xpressengine\Site\Site;
use Xpressengine\Support\Purifier;
use Xpressengine\Support\PurifierModules\Html5;

/**
 * Class Document
 *
 * Columns
 * @property string $id
 * @property string|null $parent_id
 * @property string|null $instance_id
 * @property string $type
 * @property string $user_type
 * @property string $user_id
 * @property string $writer
 * @property string|null $email
 * @property string $certify_key
 * @property int $read_count
 * @property int $comment_count
 * @property int $assent_count
 * @property int $dissent_count
 * @property int $approved
 * @property int $published
 * @property int $status
 * @property int $display
 * @property int $format
 * @property string $locale
 * @property string $title
 * @property string $content
 * @property string $pure_content
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property string|null $published_at
 * @property string|null $deleted_at
 * @property string $head
 * @property string $reply
 * @property string $ipaddress
 * @property string|null $site_key
 *
 * Relations
 * @property-read \Xpressengine\User\Models\User|null $user
 * @property-read \Xpressengine\Site\Site|null $site
 *
 * @category    Document
 * @package     Xpressengine\Document
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @phpstan-consistent-constructor
 */
class Document extends DynamicModel
{
    public const string TABLE_NAME = 'documents';

    public const int STATUS_TRASH = 0;

    public const int STATUS_TEMP = 10;

    public const int STATUS_PRIVATE = 20;

    public const int STATUS_PUBLIC = 30;

    public const int STATUS_NOTICE = 50;

    public const int STATUS_TRASH_NOTICE = 55;

    public const int APPROVED_REJECTED = 0;

    public const int APPROVED_WAITING = 10;

    public const int APPROVED_APPROVED = 30;

    public const int PUBLISHED_REJECTED = 0;

    public const int PUBLISHED_WAITING = 10;

    public const int PUBLISHED_RESERVED = 20;

    public const int PUBLISHED_PUBLISHED = 30;

    public const int DISPLAY_HIDDEN = 0;

    public const int DISPLAY_SECRET = 10;

    public const int DISPLAY_VISIBLE = 20;

    public const int FORMAT_NONE = 0;

    public const int FORMAT_HTML = 10;

    public const string USER_TYPE_GUEST = 'guest';

    public const string USER_TYPE_ANONYMITY = 'anonymity';

    public const string USER_TYPE_NORMAL = 'normal';

    public const string USER_TYPE_USER = 'user';

    public $table = self::TABLE_NAME;

    public $incrementing = false;

    protected $fillable = [
        'parent_id', 'instance_id', 'user_id', 'writer', 'approved',
        'published', 'status', 'display', 'format', 'locale', 'title',
        'content', 'pure_content', 'created_at', 'published_at', 'head', 'reply',
        'list_order', 'ipaddress', 'user_type', 'certify_key', 'email', 'site_key',
    ];

    protected $hidden = [
        'email',
        'certify_key',
        'ipaddress',
    ];

    protected $dynamic = true;

    protected $division = false;

    protected $config;

    protected static $replyCharLen = 3;

    protected $statuses = [
        self::STATUS_PUBLIC,
        self::STATUS_PRIVATE,
        self::STATUS_TEMP,
        self::STATUS_TRASH,
        self::STATUS_TRASH_NOTICE,
        self::STATUS_NOTICE,
    ];

    protected $displays = [
        self::DISPLAY_VISIBLE,
        self::DISPLAY_SECRET,
        self::DISPLAY_HIDDEN,
    ];

    protected $approves = [
        self::APPROVED_APPROVED,
        self::APPROVED_WAITING,
        self::APPROVED_REJECTED,
    ];

    protected $publishes = [
        self::PUBLISHED_PUBLISHED,
        self::PUBLISHED_RESERVED,
        self::PUBLISHED_WAITING,
        self::PUBLISHED_REJECTED,
    ];

    protected $keyType = 'string';

    public function setAttribute($key, $value)
    {
        $model = parent::setAttribute($key, $value);

        if (array_key_exists(
            $key,
            $this->dynamicAttributes,
        ) && array_key_exists(
            $key,
            $this->attributes,
        )) {
            $this->dynamicAttributes[$key] = $this->attributes[$key];
        }

        return $model;
    }

    public static function division($instanceId, $site_key = null)
    {
        $site_key = $site_key == null ? XeSite::getCurrentSiteKey() : $site_key;
        $instance = new static;
        $instance->setDivision($instanceId, $site_key);

        return $instance;
    }

    public function setDivision($instanceId, $site_key = null)
    {
        $site_key = $site_key == null ? XeSite::getCurrentSiteKey() : $site_key;
        $handler = app(DocumentHandler::class);
        $config = $handler->getConfig($instanceId, $site_key);

        if ($config !== null && $config->get('division') === true) {
            $tableName = $handler->getInstanceManager()->getDivisionTableName($config);
            $this->setTable($tableName);
        }
        $this->setProxyOptions($handler->proxyOption($config));

        return $this;
    }

    public function user()
    {
        return $this->belongsTo('Xpressengine\User\Models\User', 'user_id');
    }

    public function site()
    {
        return $this->belongsTo(Site::class, 'site_key', 'site_key');
    }

    public function checkRequired(array $attributes)
    {
        if ($attributes['user_id'] === null) {
            throw new ValueRequiredException(['name' => 'user_id']);
        }

        if ($attributes['writer'] === null) {
            throw new ValueRequiredException(['name' => 'writer']);
        }

        if ($attributes['instance_id'] === null) {
            throw new ValueRequiredException(['name' => 'instance_id']);
        }
    }

    public function fixedAttributes(array $attributes)
    {
        $attributes['pure_content'] = $this->getPureContent($attributes['content']);

        if (empty($attributes['user_type']) === true) {
            $attributes['user_type'] = $this::USER_TYPE_USER;
        }

        if (empty($attributes['approved']) === true) {
            $attributes['approved'] = $this::APPROVED_APPROVED;
        }

        if (empty($attributes['published']) === true) {
            $attributes['published'] = $this::PUBLISHED_PUBLISHED;
        }

        if (empty($attributes['status']) === true) {
            $attributes['status'] = $this::STATUS_PUBLIC;
        }

        if (empty($attributes['display']) === true) {
            $attributes['display'] = $this::DISPLAY_VISIBLE;
        }

        if ($attributes['published'] == 'published' && empty($attributes['published_at']) === true) {
            $attributes['published_at'] = $this->freshTimestamp();
        }

        if (empty($attributes['reply']) === true) {
            $attributes['reply'] = '';
        }

        if (empty($attributes['locale']) === true) {
            $attributes['locale'] = '';
        }

        return $attributes;
    }

    public function getPureContent($content)
    {
        $purifier = new Purifier;
        $purifier->allowModule(EditorContentHtmlModule::class);
        $purifier->allowModule(Html5::class);
        $content = $purifier->purify($content);
        $content = strip_tags($content);
        $content = str_replace([
            '&nbsp;',
            PHP_EOL,
        ], ' ', $content);
        $content = str_replace(mb_chr(160), '', $content);
        $content = preg_replace('/\s+/', ' ', $content);

        return $content;
    }

    public function setReply()
    {
        if ($this->getAttribute('created_at') != null) {
            $timestamp = $this->getAttribute('created_at')->timestamp;
        } else {
            $timestamp = time();
        }

        if ($this->parent_id === null || $this->parent_id === '') {
            $this->setAttribute('head', $timestamp.'-'.$this->id);
        } elseif ($this->parent_id !== $this->id) {
            $parent = static::find($this->parent_id);

            if ($parent === null) {
                throw new ParentDocumentNotFoundException;
            }

            $this->setAttribute('reply', $this->getReplyChar($parent));
            $this->setAttribute('head', $parent->head);
        }
        $this->setAttribute('list_order', $this->head.(isset($this->reply) ? $this->reply : ''));
    }

    public static function setReplyCharLen($len)
    {
        self::$replyCharLen = $len;
    }

    public static function getReplyCharLen()
    {
        return self::$replyCharLen;
    }

    public function getDepth()
    {
        return strlen($this->reply) / $this->getReplyCharLen();
    }

    public function setApproved($approved)
    {
        $approved = strtolower($approved);

        if (in_array($approved, $this->approves) === false) {
            throw new NotAllowedTypeException([
                'type' => $approved,
                'to' => 'Approved',
            ]);
        }

        $this->setAttribute('approved', $approved);
    }

    public function setDisplay($display)
    {
        $display = strtolower($display);

        if (in_array($display, $this->displays) === false) {
            throw new NotAllowedTypeException([
                'type' => $display,
                'to' => 'Display',
            ]);
        }

        $this->setAttribute('display', $display);
    }

    public function setStatus($status)
    {
        $status = strtolower($status);

        if (in_array($status, $this->statuses) === false) {
            throw new NotAllowedTypeException([
                'type' => $status,
                'to' => 'Status',
            ]);
        }

        $this->setAttribute('status', $status);
    }

    public function setPublished($published)
    {
        $published = strtolower($published);

        if (in_array($published, $this->publishes) === false) {
            throw new NotAllowedTypeException([
                'type' => $published,
                'to' => 'Published',
            ]);
        }

        $this->setAttribute('published', $published);
    }

    public function setApprove()
    {
        $this->setApproved(self::APPROVED_APPROVED);

        if ($this->display !== self::DISPLAY_SECRET) {
            $this->setDisplay(self::DISPLAY_VISIBLE);
        }

        return $this;
    }

    public function setReject()
    {
        $this->setApproved(self::APPROVED_REJECTED);
        $this->setDisplay(self::DISPLAY_HIDDEN);

        return $this;
    }

    public function setApproveWait()
    {
        $this->setApproved(self::APPROVED_WAITING);

        if ($this->display !== self::DISPLAY_SECRET) {
            $this->setDisplay(self::DISPLAY_HIDDEN);
        }

        return $this;
    }

    public function setPublish()
    {
        $this->setPublished(self::PUBLISHED_PUBLISHED);
        $this->setDisplay(self::DISPLAY_VISIBLE);

        return $this;
    }

    public function setReserve()
    {
        $this->setPublished(self::PUBLISHED_RESERVED);
        $this->setDisplay(self::DISPLAY_HIDDEN);

        return $this;
    }

    public function setTrash()
    {
        if ($this->status === self::STATUS_NOTICE) {
            $this->setStatus(self::STATUS_TRASH_NOTICE);
        } else {
            $this->setStatus(self::STATUS_TRASH);
        }

        if ($this->display !== self::DISPLAY_SECRET) {
            $this->setDisplay(self::DISPLAY_HIDDEN);
        }

        return $this;
    }

    public function setRestore()
    {
        if ($this->status === self::STATUS_TRASH_NOTICE) {
            $this->setStatus(self::STATUS_NOTICE);
        } else {
            $this->setStatus(self::STATUS_PUBLIC);
        }

        if ($this->display !== self::DISPLAY_SECRET) {
            $this->setDisplay(self::DISPLAY_VISIBLE);
        }

        return $this;
    }

    public function setTemporary()
    {
        $this->setStatus('temp');
        $this->setDisplay('hidden');

        return $this;
    }

    public function setNotice($notice = true)
    {
        if ($notice === true) {
            $this->setStatus(self::STATUS_NOTICE);
        } else {
            $this->setStatus(self::STATUS_PUBLIC);
        }

        return $this;
    }

    public static function boot()
    {
        parent::boot();
        self::creating(function ($model) {
            if (! isset($model->site_key)) {
                $model->site_key = XeSite::getCurrentSiteKey();
            }
        });
        self::updating(function ($model) {
            if (! isset($model->site_key)) {
                $model->site_key = XeSite::getCurrentSiteKey();
            }
        });
        self::saving(function ($model) {
            if (! isset($model->site_key)) {
                $model->site_key = XeSite::getCurrentSiteKey();
            }
        });
    }

    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'status' => 'int', 'approved' => 'int', 'published' => 'int',
            'display' => 'int', 'format' => 'int',
        ]);
    }

    protected function getReplyChar(Document $parent)
    {
        $lastReply = self::where('head', $parent->head)
            ->where('reply', 'like', $parent->reply.str_repeat(
                '_',
                self::$replyCharLen,
            ))->max('reply');
        $lastChar = null;

        if ($lastReply !== null) {
            $lastChar = substr($lastReply, -1 * self::getReplyCharLen());
        }

        return $parent->reply.$this->makeReplyChar($lastChar);
    }

    protected function makeReplyChar($prevChars = null)
    {
        $std = '0123456789abcdefghijklmnopqrstuvwxyz';
        $std = str_split($std, 1);

        if ($prevChars === null) {
            return str_repeat($std[0], self::getReplyCharLen());
        }

        if ($prevChars[strlen($prevChars) - 1] == end($std)) {
            if (strlen($prevChars) < 2) {
                throw new ReplyLimitationException;
            }

            reset($std);
            $new = $this->makeReplyChar(substr(
                $prevChars,
                0,
                strlen($prevChars) - 1,
            )).current($std);
        } else {
            $key = array_search($prevChars[strlen($prevChars) - 1], $std);
            $new = substr($prevChars, 0, strlen($prevChars) - 1).$std[$key + 1];
        }

        return $new;
    }

    protected function fireModelEvent($event, $halt = true)
    {
        $documentDispatcher = Document::getEventDispatcher();

        if (isset($documentDispatcher)) {
            $documentEvent = "eloquent.{$event}: ".Document::class;
            $method = $halt ? 'until' : 'dispatch';
            Document::getEventDispatcher()->$method($documentEvent, $this);
        }
        $class = static::class;

        if ($class != Document::class) {
            return parent::fireModelEvent($event, $halt);
        }
    }
}
