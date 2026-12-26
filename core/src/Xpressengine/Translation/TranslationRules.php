<?php

/**
 * Class TranslationRules
 *
 * @category    Translation
 * @package     Xpressengine\Translation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Translation;

/**
 * Class TranslationRules
 *
 * @category    Translation
 * @package     Xpressengine\Translation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class TranslationRules
{
    /**
     * 원래 입력 경로를 유지해 오류 메시지와 old()가 같은 값을 가리키게 한다.
     * required는 기본 언어에만 적용하고 추가 언어의 null은 삭제로 허용한다.
     *
     * @param array<string, list<mixed>> $fields
     * @param array<string, mixed> $input 검증할 원본 데이터
     */
    public static function make(array $fields, array $input): array
    {
        $translator = xe_trans();
        $default = $translator->getDefaultLocale();
        $locales = $translator->getLocales();
        $localeRule = 'array:'.implode(',', $locales);
        $translations = $input['translations'] ?? [];
        // Laravel은 공백 문자열에 array 규칙을 실행하지 않는다.
        $rules = ['translations' => [is_array($translations) ? $localeRule : 'missing']];

        if (! is_array($translations)) {
            $translations = [];
        }
        $fieldRule = 'array:'.implode(',', array_keys($fields));

        foreach ($locales as $locale) {
            if (array_key_exists($locale, $translations)) {
                $rules["translations.{$locale}"] = [is_array($translations[$locale]) ? $fieldRule : 'missing'];
            }
        }

        foreach ($fields as $field => $constraints) {
            $lines = $input[$field] ?? null;

            if (is_array($lines)) {
                $rules[$field] = [$localeRule];
            }

            $constraints[] = 'not_regex:/^\s*user::/';
            $additional = null;

            foreach ($locales as $locale) {
                $primary = $locale === $default;
                $direct = is_array($lines) ? array_key_exists($locale, $lines)
                    : $primary && array_key_exists($field, $input);
                $legacy = is_array($translations[$locale] ?? null) && array_key_exists(
                    $field,
                    $translations[$locale],
                );

                if (! $primary && ! $direct && ! $legacy) {
                    continue;
                }

                $path = "translations.{$locale}.{$field}";

                if ($direct && $legacy) {
                    // 같은 값을 보내더라도 어느 쪽에도 우선권을 주지 않는다.
                    $rules[$path] = ['missing'];
                }

                if (! $legacy || $direct) {
                    $path = is_array($lines) ? "{$field}.{$locale}" : $field;
                }

                if ($primary) {
                    $rules[$path] = $constraints;
                } else {
                    $additional ??= [
                        'nullable',
                        ...array_filter($constraints, static fn ($rule) => $rule !== 'required'),
                    ];
                    $rules[$path] = $additional;
                }
            }
        }

        return $rules;
    }

    /**
     * validated() 결과를 saveTranslations()에 전달할 형태로 변환한다.
     * 누락된 값은 추가하지 않고 명시적인 null만 전달한다.
     *
     * @param list<string> $fields
     */
    public static function normalize(array $validated, array $fields): array
    {
        $default = xe_trans()->getDefaultLocale();

        foreach ($fields as $field) {
            if (is_array($validated[$field] ?? null)) {
                $lines = $validated[$field];
                unset($validated[$field]);

                foreach ($lines as $locale => $value) {
                    if ($locale === $default) {
                        $validated[$field] = $value;
                    } else {
                        $validated['translations'][$locale][$field] = $value;
                    }
                }
            }

            if (array_key_exists($field, $validated['translations'][$default] ?? [])) {
                $validated[$field] = $validated['translations'][$default][$field];
                unset($validated['translations'][$default][$field]);
            }
        }

        if (($validated['translations'][$default] ?? null) === []) {
            unset($validated['translations'][$default]);
        }

        if (($validated['translations'] ?? null) === []) {
            unset($validated['translations']);
        }

        return $validated;
    }
}
