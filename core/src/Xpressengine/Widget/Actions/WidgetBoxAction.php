<?php

/**
 * Class WidgetBoxAction
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Widget\Actions;

use App\Facades\XeSite;
use Illuminate\Database\Eloquent\Builder;
use LogicException;
use RuntimeException;
use Xpressengine\Widget\Consts\WidgetBoxField;
use Xpressengine\Widget\Exceptions\IDAlreadyExistsException;
use Xpressengine\Widget\Exceptions\IDNotFoundException;
use Xpressengine\Widget\Exceptions\InvalidIDException;
use Xpressengine\Widget\Models\WidgetBox;
use Xpressengine\Widget\Presenters\Contracts\PresenterInterface;
use Xpressengine\Widget\Presenters\XEUIPresenter;
use Xpressengine\Widget\Stores\WidgetBoxPermissionStore;

/**
 * Class WidgetBoxAction
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class WidgetBoxAction
{
    private const array DEFAULT_OPTIONS = [WidgetBoxField::PRESENTER => XEUIPresenter::class];

    public function __construct(
        private WidgetBoxPermissionStore $permissionStore,
    ) {
    }

    public function create(array $data, ?string $siteKey = null): WidgetBox
    {
        $siteKey = $this->resolveSiteKey($siteKey);
        $id = $this->resolveWidgetBoxIdForCreate($data, $siteKey);
        $payload = $this->buildCreatePayload($data, $siteKey, $id);
        $model = new WidgetBox();

        return $model->getConnection()->transaction(function () use ($model, $payload, $id, $siteKey): WidgetBox {
            $model->fill($payload);

            if (! $model->save()) {
                throw new RuntimeException('WidgetBox creation failed.');
            }

            $this->permissionStore->registerDefaultEditPermission($id, $siteKey);

            return $model;
        });
    }

    public function update(WidgetBox|string $widgetBox, array $widgetBoxData = []): WidgetBox
    {
        $model = $this->resolveWidgetBox($widgetBox);

        foreach ([
            WidgetBoxField::ID => $model->getKey(),
            WidgetBoxField::SITE_KEY => $model->getSiteKey(),
        ] as $field => $identity) {
            if (array_key_exists($field, $widgetBoxData) && $widgetBoxData[$field] !== $identity) {
                throw new LogicException('WidgetBox identity cannot be changed.');
            }
        }

        if (! $model->update($widgetBoxData)) {
            throw new RuntimeException('WidgetBox update failed.');
        }

        return $model;
    }

    public function delete(WidgetBox|string $widgetBox): void
    {
        $model = $this->resolveWidgetBox($widgetBox);
        $id = $this->normalizeWidgetBoxId($model->getKey());
        $site = $model->getSiteKey();

        if ($id === null || $site === null) {
            throw new IDNotFoundException([
                WidgetBoxField::ID => $model->getKey(),
                WidgetBoxField::SITE_KEY => $site,
            ]);
        }

        $model->getConnection()->transaction(function () use ($model, $id, $site): void {
            if ($model->delete() === true) {
                $this->permissionStore->destroyEditPermission($id, $site);
            }
        });
    }

    private function resolveWidgetBox(WidgetBox|string $widgetBox): WidgetBox
    {
        if ($widgetBox instanceof WidgetBox) {
            $this->assertCurrentSite($widgetBox);

            return $widgetBox;
        }

        $widgetBoxId = $this->normalizeWidgetBoxId($widgetBox);

        if ($widgetBoxId === null) {
            throw new IDNotFoundException([WidgetBoxField::ID => $widgetBox]);
        }

        $found = $this->newWidgetBoxQuery()
            ->where(WidgetBoxField::SITE_KEY, $this->currentSiteKey())
            ->find($widgetBoxId);

        if (! $found instanceof WidgetBox) {
            throw new IDNotFoundException([WidgetBoxField::ID => $widgetBoxId]);
        }

        return $found;
    }

    private function assertCurrentSite(WidgetBox $widgetBox): void
    {
        $siteKey = $widgetBox->getSiteKey();

        if ($siteKey === null || $siteKey !== $this->currentSiteKey()) {
            throw new IDNotFoundException([
                WidgetBoxField::ID => $widgetBox->getKey(),
                WidgetBoxField::SITE_KEY => $siteKey,
            ]);
        }
    }

    private function resolveWidgetBoxIdForCreate(array $data, string $siteKey): string
    {
        $rawWidgetBoxId = $data[WidgetBoxField::ID] ?? null;

        if ($rawWidgetBoxId === null) {
            throw new IDNotFoundException([
                WidgetBoxField::ID => null,
                WidgetBoxField::SITE_KEY => $siteKey,
            ]);
        }

        $id = $this->normalizeWidgetBoxId($rawWidgetBoxId) ?? throw new InvalidIDException();

        if (str_contains($id, '.')) {
            throw new InvalidIDException();
        }

        $this->assertWidgetBoxIdIsAvailable($id, $siteKey);

        return $id;
    }

    private function assertWidgetBoxIdIsAvailable(string $id, string $siteKey): void
    {
        if ($this->newWidgetBoxQuery()->where(
            WidgetBoxField::SITE_KEY,
            $siteKey
        )->whereKey($id)->exists()) {
            throw new IDAlreadyExistsException();
        }
    }

    private function buildCreatePayload(array $data, string $siteKey, string $id): array
    {
        $normalizedTitle = $this->normalizeTitle($data[WidgetBoxField::TITLE] ?? null, $id);
        $rawContent = $data[WidgetBoxField::CONTENT] ?? null;
        $normalizedContent = is_array($rawContent) ? $rawContent : [];
        $rawOptions = $data[WidgetBoxField::OPTIONS] ?? self::DEFAULT_OPTIONS;
        $normalizedOptions = $this->normalizeCreateOptions($rawOptions);

        return [
            WidgetBoxField::ID => $id,
            WidgetBoxField::TITLE => $normalizedTitle,
            WidgetBoxField::CONTENT => $normalizedContent,
            WidgetBoxField::OPTIONS => $normalizedOptions,
            WidgetBoxField::SITE_KEY => $siteKey,
        ];
    }

    private function resolveSiteKey(?string $siteKey): string
    {
        $site = trim((string) $siteKey);

        return $site === '' ? $this->currentSiteKey() : $site;
    }

    private function currentSiteKey(): string
    {
        $site = trim((string) XeSite::getCurrentSiteKey());

        if ($site === '') {
            throw new LogicException('WidgetBox requires a site key.');
        }

        return $site;
    }

    private function newWidgetBoxQuery(): Builder
    {
        return WidgetBox::query();
    }

    private function normalizeWidgetBoxId(mixed $id): ?string
    {
        if (! is_string($id) && ! is_int($id)) {
            return null;
        }

        $normalizedId = trim((string) $id);

        return $normalizedId !== '' ? $normalizedId : null;
    }

    private function normalizeTitle(mixed $title, string $fallback): string
    {
        if (! is_scalar($title)) {
            return $fallback;
        }

        $normalizedTitle = trim((string) $title);

        return $normalizedTitle !== '' ? $normalizedTitle : $fallback;
    }

    private function normalizeCreateOptions(mixed $options): array
    {
        if (! is_array($options)) {
            return self::DEFAULT_OPTIONS;
        }

        $presenterOption = $options[WidgetBoxField::PRESENTER] ?? null;
        $normalizedPresenter = $this->normalizePresenterOption($presenterOption);
        $options[WidgetBoxField::PRESENTER] = $normalizedPresenter ?? self::DEFAULT_OPTIONS[WidgetBoxField::PRESENTER];

        $supportContainerOption = $options[WidgetBoxField::SUPPORT_CONTAINER] ?? null;
        $supportContainer = $this->normalizeSupportContainerOption($supportContainerOption);
        $this->applySupportContainerOption($options, $supportContainer);

        return $options;
    }

    private function normalizePresenterOption(mixed $presenter): ?string
    {
        if (! is_string($presenter)) {
            return null;
        }

        $presenter = ltrim(trim($presenter), '\\');

        if (! is_a($presenter, PresenterInterface::class, allow_string: true)) {
            return null;
        }

        return $presenter;
    }

    private function normalizeSupportContainerOption(mixed $value): ?bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if ((! is_int($value) && ! is_string($value)) || ($normalized = trim((string) $value)) === '') {
            return null;
        }

        return filter_var(
            $normalized,
            filter: FILTER_VALIDATE_BOOLEAN,
            options: FILTER_NULL_ON_FAILURE
        );
    }

    private function applySupportContainerOption(array &$options, ?bool $value): void
    {
        if ($value === null) {
            unset($options[WidgetBoxField::SUPPORT_CONTAINER]);

            return;
        }

        $options[WidgetBoxField::SUPPORT_CONTAINER] = $value;
    }
}
