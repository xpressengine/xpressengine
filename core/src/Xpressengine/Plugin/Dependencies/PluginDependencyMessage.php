<?php

namespace Xpressengine\Plugin\Dependencies;

final class PluginDependencyMessage
{
    public static function translate(string $key, string $fallback): string
    {
        // CLI and early bootstrap can run before the translation catalog is available.
        $translationKey = 'xe::'.$key;
        $message = xe_trans($translationKey);

        return $message === $key || $message === $translationKey
            ? $fallback
            : $message;
    }
}
