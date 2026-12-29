<?php

/**
 * Trait HasTranslations
 *
 * @category    Database
 * @package     Xpressengine\Database\Eloquent\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Database\Eloquent\Concerns;

use Generator;
use Illuminate\Database\Eloquent\Attributes\Initialize;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use LogicException;
use Override;
use Xpressengine\Database\Eloquent\Casts\TranslationCast;
use Xpressengine\Database\Eloquent\Casts\TranslationKeyCast;

/**
 * Trait HasTranslations
 *
 * @category    Database
 * @package     Xpressengine\Database\Eloquent\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @mixin Model
 */
trait HasTranslations
{
    private const string LANG_KEY_SUFFIX = '_lang_key';

    /** @var list<string> */
    protected array $translatable = [];

    public function isTranslatable(string $column): bool
    {
        if ($this->translatable === []) {
            return false;
        }

        if (str_contains($column, '.')) {
            $prefix = $this->getTable().'.';

            if (! str_starts_with($column, $prefix)) {
                return false;
            }

            $column = substr($column, strlen($prefix));
        }

        return in_array($column, $this->translatable, true);
    }

    #[Override]
    public function newCollection(array $models = [])
    {
        if ($this->translatable !== [] && count($models) > 1) {
            $keys = $this->translationKeys($models);

            if ($keys->valid()) {
                xe_trans()->preload($keys);
            }
        }

        return parent::newCollection($models);
    }

    public function trans(string $field, ?string $locale = null): ?string
    {
        return TranslationCast::resolve($this->translationSource($field), $locale);
    }

    /**
     * @return array<string, string>
     */
    public function transAll(string $field): array
    {
        $value = $this->translationSource($field);

        if ($value === null || $value === '') {
            return [];
        }

        return TranslationKeyCast::isKey($value)
            ? xe_trans()->all($value)->all()
            : [xe_trans()->getDefaultLocale() => $value];
    }

    /**
     * 권한 확인과 fill 이후, 모델을 저장할 트랜잭션 안에서 호출한다.
     * 입력받은 키가 아닌 기존 모델의 원본 키만 수정한다.
     *
     * @param array<string, mixed> $inputs
     * @param list<string> $multiline
     */
    public function saveTranslations(array $inputs, array $multiline = []): void
    {
        $translator = xe_trans();
        $default = $translator->getDefaultLocale();
        $fields = [];

        foreach ($this->translatable as $field) {
            if (! array_key_exists($field, $inputs)) {
                continue;
            }

            $value = $inputs[$field];

            if ($this->exists && TranslationKeyCast::isKey($value) && $value === $this->getRawOriginal($field)) {
                continue;
            }

            $fields[$field][$default] = $value;
        }

        $translations = $inputs['translations'] ?? [];

        if (! is_array($translations)) {
            throw new InvalidArgumentException('Expected language-specific fields.');
        }

        foreach ($translations as $locale => $lines) {
            if (! is_array($lines) || ! in_array($locale, $translator->getLocales(), true)) {
                throw new InvalidArgumentException("Invalid translation locale [{$locale}].");
            }

            foreach ($this->translatable as $field) {
                if (array_key_exists($field, $lines)) {
                    $fields[$field][$locale] = $lines[$field];
                }
            }
        }

        foreach ($fields as $field => $values) {
            $original = $this->exists ? $this->getRawOriginal($field) : null;
            $key = TranslationKeyCast::isKey($original) ? $original : null;

            if ($key === null && $original !== null && $original !== '') {
                $values += [$default => $original];
            }

            $this->setAttribute(
                $field,
                $translator->saveUserLines($key, $values, in_array($field, $multiline, true)),
            );
        }
    }

    #[Initialize]
    protected function initializeTranslationAttributes(): void
    {
        if ($this->translatable === []) {
            return;
        }

        $casts = [];
        $appends = [];

        foreach ($this->translatable as $field) {
            $key = $field.self::LANG_KEY_SUFFIX;

            if (isset($casts[$field]) || isset($casts[$key])) {
                throw new LogicException("Conflicting translation attribute [{$field}].");
            }

            $casts[$field] = TranslationCast::class;
            $casts[$key] = TranslationKeyCast::class.':'.$field;
            $appends[] = $key;
        }

        // Laravel also initializes traits when restoring a serialized model.
        foreach ($casts as $column => $cast) {
            if (isset($this->casts[$column]) && $this->casts[$column] !== $cast) {
                throw new LogicException("Conflicting cast for translatable attribute [{$column}].");
            }
        }

        $this->mergeCasts($casts);
        $this->mergeAppends($appends);
    }

    #[Override]
    protected function getArrayableAppends(): array
    {
        $appends = parent::getArrayableAppends();

        if ($this->translatable === [] || $appends === []) {
            return $appends;
        }

        // 숨김 처리하거나 조회하지 않은 필드의 번역 키도 제외한다.
        $visible = $this->getArrayableAttributes();

        foreach ($this->translatable as $field) {
            if (! array_key_exists($field, $visible)) {
                unset($appends[$field.self::LANG_KEY_SUFFIX]);
            }
        }

        return $appends;
    }

    /**
     * @param array<array-key, Model> $models
     *
     * @return Generator<int, string>
     */
    private function translationKeys(array $models): Generator
    {
        foreach ($models as $model) {
            foreach ($this->translatable as $field) {
                $key = $model->getRawOriginal($field);

                if (TranslationKeyCast::isKey($key)) {
                    yield $key;
                }
            }
        }
    }

    private function translationSource(string $field): ?string
    {
        if (! in_array($field, $this->translatable, true)) {
            throw new InvalidArgumentException("Attribute [{$field}] is not translatable.");
        }

        return $this->getAttributeFromArray($field);
    }
}
