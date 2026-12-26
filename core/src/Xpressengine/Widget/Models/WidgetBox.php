<?php

/**
 * Class WidgetBox
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Models
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Widget\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\HasBuilder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use LogicException;
use Xpressengine\Database\Eloquent\DynamicModel;
use Xpressengine\Site\SiteHandler;
use Xpressengine\Widget\Consts\WidgetBoxField;
use Xpressengine\Widget\Models\Concerns\EnrichesWidgetBoxEditorData;
use Xpressengine\Widget\Models\Concerns\ResolvesWidgetPresenter;
use Xpressengine\Widget\Models\Observers\PresenterContainerPolicyObserver;
use Xpressengine\Widget\Models\Observers\WidgetBoxHistoryObserver;
use Xpressengine\Widget\WidgetLayoutNormalizer;

/**
 * Class WidgetBox
 *
 * Columns
 * @property string $id
 * @property string $title
 * @property array<int|string, mixed> $content
 * @property array<string, mixed> $options
 * @property string $site_key
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 *
 * @category    Widget
 * @package     Xpressengine\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WidgetBox extends DynamicModel
{
    use EnrichesWidgetBoxEditorData;

    /** @use HasBuilder<\Xpressengine\Database\Eloquent\Builder<static>> */
    use HasBuilder;

    use ResolvesWidgetPresenter;

    public $incrementing = false;

    protected $table = 'widgetbox';

    protected $fillable = [
        WidgetBoxField::ID,
        WidgetBoxField::TITLE,
        WidgetBoxField::CONTENT,
        WidgetBoxField::OPTIONS,
        WidgetBoxField::SITE_KEY,
    ];

    protected $keyType = 'string';

    public function getPresenter(): string
    {
        return $this->resolvePresenterFromOptions($this->getOptions());
    }

    public function isSupportContainer(): bool
    {
        $supportsContainerByPresenter = $this->isPresenterSupportingContainer($this->getPresenter());

        return $this->resolveSupportContainerFromOptions(
            $this->getOptions(),
            $supportsContainerByPresenter,
        );
    }

    public function getOptions(): array
    {
        $options = $this->getAttribute(WidgetBoxField::OPTIONS);

        return is_array($options) ? $options : [];
    }

    public function getSiteKey(): ?string
    {
        return $this->resolveSiteKey($this->getAttribute(WidgetBoxField::SITE_KEY));
    }

    public function getContent(): array
    {
        $content = $this->resolveContentArray();
        $supportsContainer = $this->isPresenterSupportingContainer($this->getPresenter());

        return $supportsContainer ? $this->normalizeContainerContent($content) : $this->normalizeRowContent($content);
    }

    public function save(array $options = [])
    {
        return $this->getConnection()->transaction(function () use ($options) {
            return parent::save($options);
        });
    }

    public function syncContentStructureToPresenter(): void
    {
        if ($this->exists) {
            $this->loadOriginalLayout();
        }
        $presenter = $this->getPresenter();
        $supports = $this->isPresenterSupportingContainer($presenter);
        $content = $this->resolveContentArray();

        if (
            filled($content)
            && array_key_exists(WidgetBoxField::OPTIONS, $this->getRawOriginal())
            && $this->hasPresenterContainerSupportChanged($supports)
        ) {
            $content = $this->resolvePresenterTransitionContent($content, $supports);
        }
        $this->setAttribute(WidgetBoxField::OPTIONS, array_merge($this->getOptions(), [
            WidgetBoxField::PRESENTER => $presenter,
            WidgetBoxField::SUPPORT_CONTAINER => $supports,
        ]));
        $this->setAttribute(
            WidgetBoxField::CONTENT,
            $supports ? $this->normalizeContainerContent($content) : $this->normalizeRowContent($content),
        );
    }

    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            WidgetBoxField::CONTENT => 'array',
            WidgetBoxField::OPTIONS => 'array',
        ]);
    }

    protected function setKeysForSelectQuery($query)
    {
        return parent::setKeysForSelectQuery($query)->where(
            WidgetBoxField::SITE_KEY,
            $this->originalSiteKey(),
        );
    }

    protected function setKeysForSaveQuery($query)
    {
        return parent::setKeysForSaveQuery($query)->where(
            WidgetBoxField::SITE_KEY,
            $this->siteKeyForWrite(),
        );
    }

    protected function performDeleteOnModel()
    {
        if ($this->setKeysForSaveQuery($this->newModelQuery())->delete() !== 1) {
            throw (new ModelNotFoundException)->setModel(self::class, [$this->getKey()]);
        }

        $this->exists = false;
    }

    protected function performUpdate(Builder $query)
    {
        if ($this->fireModelEvent('updating') === false) {
            return false;
        }

        if ($this->usesTimestamps()) {
            $this->updateTimestamps();
        }
        $dirty = $this->getDirtyForUpdate();

        if (filled($dirty)) {
            if ($this->setKeysForSaveQuery($query)->update($dirty) !== 1) {
                throw (new ModelNotFoundException)->setModel(self::class, [$this->getKey()]);
            }

            $this->syncChanges();
            $this->fireModelEvent('updated', false);
        }

        return true;
    }

    protected static function boot(): void
    {
        parent::boot();
        self::saving(static function (WidgetBox $model): void {
            if (! $model->exists && $model->getSiteKey() === null) {
                $siteKey = trim((string) app(SiteHandler::class)->getCurrentSiteKey());
                $model->setAttribute(WidgetBoxField::SITE_KEY, $siteKey);
            }
        });
    }

    protected static function booted(): void
    {
        parent::booted();
        self::observe([
            PresenterContainerPolicyObserver::class,
            WidgetBoxHistoryObserver::class,
        ]);
    }

    private function originalSiteKey()
    {
        if (! isset($this->original[WidgetBoxField::ID], $this->original[WidgetBoxField::SITE_KEY])) {
            throw new LogicException('WidgetBox requires both id and site_key.');
        }

        return $this->original[WidgetBoxField::SITE_KEY];
    }

    private function siteKeyForWrite()
    {
        $site = $this->originalSiteKey();

        if (! isset($this->attributes[WidgetBoxField::ID], $this->attributes[WidgetBoxField::SITE_KEY]) || $this->isDirty([
            WidgetBoxField::ID,
            WidgetBoxField::SITE_KEY,
        ])) {
            throw new LogicException('WidgetBox identity cannot be changed.');
        }

        return $site;
    }

    private function loadOriginalLayout(): void
    {
        $this->siteKeyForWrite();
        $fields = [WidgetBoxField::CONTENT, WidgetBoxField::OPTIONS];
        $stored = $this->setKeysForSelectQuery($this->newModelQuery())->useWritePdo()->lockForUpdate()
            ->firstOrFail($fields)->getAttributes();

        foreach ($fields as $field) {
            if (array_key_exists(
                $field,
                $this->original,
            ) && $this->original[$field] !== ($stored[$field] ?? null)) {
                throw new LogicException('WidgetBox was changed by another writer.');
            }
        }
        $this->original += $stored;
        $this->attributes += $stored;
    }

    private function hasPresenterContainerSupportChanged(bool $supports): bool
    {
        $originalPresenter = $this->resolveOriginalPresenter();

        return $supports !== $this->isPresenterSupportingContainer($originalPresenter);
    }

    private function resolveOriginalPresenter(): string
    {
        return $this->resolvePresenterFromOptions($this->getOriginalOptions());
    }

    private function getOriginalOptions(): array
    {
        $raw = $this->getRawOriginal(WidgetBoxField::OPTIONS);
        $options = is_string($raw) ? json_decode($raw, true) : $raw;

        return is_array($options) ? $options : [];
    }

    private function resolvePresenterTransitionContent(array $content, bool $supports): array
    {
        if ($supports) {
            return [$content];
        }

        return WidgetLayoutNormalizer::extractRowsFromContainerContent($content);
    }

    private function normalizeContainerContent(array $containers): array
    {
        $normalizedContainers = [];

        foreach ($containers as $index => $container) {
            $normalizedContainers[$index] = $this->normalizeContainerNode($container);
        }

        return $normalizedContainers;
    }

    private function normalizeContainerNode(mixed $container): mixed
    {
        if (! is_array($container)) {
            return $container;
        }

        if (WidgetLayoutNormalizer::isLegacyContainerPayload($container)) {
            $container = WidgetLayoutNormalizer::wrapLegacyContainerPayload($container);
        }

        if (! WidgetLayoutNormalizer::hasRowsArray($container)) {
            return $container;
        }

        return WidgetLayoutNormalizer::withRows(
            $container,
            $this->normalizeRowContent(WidgetLayoutNormalizer::resolveRows($container)),
        );
    }

    private function normalizeRowContent(array $rows): array
    {
        $rows = WidgetLayoutNormalizer::extractRowsFromContainerContent($rows);

        $normalizedRows = [];

        foreach ($rows as $index => $row) {
            $normalizedRows[$index] = $this->normalizeRowNode($row);
        }

        return $normalizedRows;
    }

    private function normalizeRowNode(mixed $row): mixed
    {
        if (! is_array($row)) {
            return $row;
        }

        if (WidgetLayoutNormalizer::isColumnPayload($row)) {
            return WidgetLayoutNormalizer::wrapLegacyRowPayload([$row]);
        }

        return WidgetLayoutNormalizer::isLegacyRowPayload($row) ? WidgetLayoutNormalizer::wrapLegacyRowPayload($row) : $row;
    }

    private function resolveContentArray(): array
    {
        $content = $this->getAttribute(WidgetBoxField::CONTENT);

        return is_array($content) ? $content : [];
    }

    private function resolveSiteKey(mixed $value): ?string
    {
        if (! is_string($value) && ! is_int($value)) {
            return null;
        }

        $siteKey = trim((string) $value);

        return $siteKey !== '' ? $siteKey : null;
    }
}
