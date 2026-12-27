<?php

declare(strict_types=1);

namespace Xpressengine\Translation;

use Closure;
use Illuminate\Support\Arr;
use Illuminate\Translation\Translator as FileTranslator;

final class RuntimeTranslator extends FileTranslator
{
    private ?Closure $loadPack = null;

    public function loadPackUsing(Closure $loader): void
    {
        $this->loadPack = $loader;
    }

    public function load($namespace, $group, $locale): void
    {
        if ($this->isLoaded($namespace, $group, $locale)) {
            return;
        }

        parent::load($namespace, $group, $locale);

        if ($this->loadPack !== null && $namespace === '*' && $group !== '*') {
            $this->loaded[$namespace][$group][$locale] = array_replace_recursive(
                $this->loaded[$namespace][$group][$locale],
                ($this->loadPack)($locale, $group),
            );
        }
    }

    public function get($key, array $replace = [], $locale = null, $fallback = true)
    {
        $locale = $locale ?: $this->locale;
        $line = $this->resolveLine($key, $locale, $fallback);

        if ($line === null) {
            $line = $this->handleMissingTranslationKey($key, $replace, $locale, $fallback);
        }

        if (is_array($line)) {
            if ($replace !== []) {
                array_walk_recursive($line, function (&$value) use ($replace) {
                    $value = $this->makeReplacements($value, $replace);
                });
            }

            return $line;
        }

        return $this->makeReplacements($line, $replace);
    }

    public function has($key, $locale = null, $fallback = true)
    {
        return $this->resolveLine($key, $locale ?: $this->locale, $fallback) !== null;
    }

    private function resolveLine($key, $locale, $fallback): string|array|null
    {
        // Try JSON and grouped files in each language before moving to the next.
        foreach ($fallback ? $this->localeArray($locale) : [$locale] as $candidate) {
            $this->load('*', '*', $candidate);
            $line = $this->loaded['*']['*'][$candidate][$key] ?? null;

            if (is_string($line) && trim($line) !== '') {
                return $line;
            }

            [$namespace, $group, $item] = $this->parseKey($key);
            $this->load($namespace, $group, $candidate);
            $line = Arr::get($this->loaded[$namespace][$group][$candidate], $item);

            if ((is_array($line) && $line !== []) || (is_string($line) && trim($line) !== '')) {
                return $line;
            }
        }

        return null;
    }
}
