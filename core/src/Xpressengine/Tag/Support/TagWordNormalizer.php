<?php

namespace Xpressengine\Tag\Support;

final class TagWordNormalizer
{
    public function normalize(array|string $words): array
    {
        $normalized = [];
        foreach ((array) $words as $word) {
            if (! is_string($word)) {
                continue;
            }
            $parts = str_contains($word, ',') ? explode(',', $word)
                : (str_contains($word, '#') ? explode('#', $word) : [$word]);
            foreach ($parts as $part) {
                $part = trim(preg_replace(['/,[\s]+/', '/#+/'], [',', ''], $part));
                if ($part !== '') {
                    $normalized[$part] = $part;
                }
            }
        }
        return array_values($normalized);
    }
}
