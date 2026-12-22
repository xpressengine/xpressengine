<?php
/**
 * WidgetBox Model
 *
 * PHP version 7
 *
 * @category    Widget
 * @package     Xpressengine\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */

namespace Xpressengine\Widget\Models;

use Illuminate\Support\Arr;
use Xpressengine\Database\Eloquent\DynamicModel;

/**
 * @category    Widget
 * @package     Xpressengine\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class WidgetBox extends DynamicModel
{
    use WidgetBoxDataTrait;

    /**
     * @var bool
     */
    public $incrementing = false;

    /**
     * @var string table name
     */
    protected $table = 'widgetbox';

    /**
     * @var array
     */
    protected $fillable = [
        'id',
        'title',
        'content',
        'options',
        'site_key'
    ];

    /**
     * @var string
     */
    protected $keyType = 'string';

    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'content' => 'array',
            'options' => 'array',
        ]);
    }

    // 같은 ID를 쓰는 다른 사이트의 위젯을 다시 불러오거나 변경하지 않는다.
    protected function setKeysForSelectQuery($query)
    {
        return parent::setKeysForSelectQuery($query)->where('site_key', $this->getRawOriginal('site_key'));
    }

    protected function setKeysForSaveQuery($query)
    {
        return parent::setKeysForSaveQuery($query)->where('site_key', $this->getRawOriginal('site_key'));
    }

    /**
     * get Support Container
     *
     * @return bool
     */
    public function isSupportContainer()
    {
        return Arr::get($this->getOptions(), 'supportContainer', $this->getPresenter()::SUPPORT_CONTAINER);
    }

    /**
     * Get presenter class
     *
     * @return string
     */
    public function getPresenter()
    {
        return Arr::get($this->getAttributeValue('options'), 'presenter');
    }

    /**
     * @return array
     */
    public function getOptions()
    {
        return $this->getAttributeValue('options');
    }

    /**
     * @return array
     */
    public function getContent()
    {
        $content = $this->getAttributeValue('content');

        return $this->getPresenter()::SUPPORT_CONTAINER
            ? $this->getContainersContent($content)
            : $this->getRowsContent($content);
    }

    /**
     * get containers content
     *
     * @param  array  $containers
     * @return array
     */
    private function getContainersContent(array $containers)
    {
        foreach ($containers as &$container) {
            $hasNotStringKeys = count(array_filter(array_keys($container), 'is_string')) === 0;

            if ($hasNotStringKeys && !array_key_exists('rows', $container)) {
                $container = $this->getContainerData($container);
            }


            if (array_key_exists('rows', $container)) {
                $container['rows'] = $this->getRowsContent($container['rows']);
            }
        }

        return $containers;
    }

    /**
     * make rows content
     *
     * @param  array  $rows
     * @return array
     */
    private function getRowsContent(array $rows)
    {
        $rows = $this->getContainersToRaws($rows);

        foreach ($rows as &$row) {
            $hasNotStringKeys = count(array_filter(array_keys($row), 'is_string')) === 0;

            if ($hasNotStringKeys && !array_key_exists('cols', $row)) {
                $row = $this->getRowData($row);
            }
        }

        return $rows;
    }

    /**
     * get container data
     *
     * @param $data
     * @return array
     */
    private function getContainerData($data)
    {
        return [
            'rows' => $data,
            'options' => [],
        ];
    }

    /**
     * get row data
     *
     * @param $data
     * @return array
     */
    private function getRowData($data)
    {
        return [
            'cols' => $data,
            'options' => [],
        ];
    }

    /**
     * @return void
     */
    protected static function boot()
    {
        parent::boot();

        self::creating(static function ($model) {
            if (!isset($model->site_key)) {
                $model->site_key = \XeSite::getCurrentSiteKey();
            }
        });

        self::updating(static function (WidgetBox $model) {
            $originalOptions = json_decode(
                $model->getRawOriginal('options'),
                JSON_OBJECT_AS_ARRAY
            );

            $originSupportContainer = $originalOptions['presenter']::SUPPORT_CONTAINER;
            $supportContainer = $model->getPresenter()::SUPPORT_CONTAINER;

            if ($supportContainer && !$originSupportContainer) {
                $rows = $model->getAttributeValue('content');
                if ($rows) {
                    $model->setAttribute('content', [$rows]);
                }
            }

            if (!isset($model->site_key)) {
                $model->site_key = \XeSite::getCurrentSiteKey();
            }

            $model->setAttribute(
                'options',
                array_merge($model->getOptions(), [
                    'supportContainer' => $supportContainer
                ])
            );

            $content = $model->getContent();
            $model->setAttribute('content', $content);
        });

        self::saving(static function ($model) {
            if (!isset($model->site_key)) {
                $model->site_key = \XeSite::getCurrentSiteKey();
            }
        });

        static::observe(WidgetBoxHistoryObserver::class);
    }

    /**
     * @param  array  $content
     * @return array
     */
    private function getContainersToRaws(array $content)
    {
        $rows = [];

        foreach ($content as $container) {
            if (array_key_exists('rows', $container) && empty($container) === false) {
                array_push($rows, ...$container['rows']);
            }
        }

        return count($rows) > 0 ? $rows : $content;
    }
}
