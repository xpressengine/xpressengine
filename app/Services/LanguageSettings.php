<?php

declare(strict_types=1);

namespace App\Services;

use App\Facades\XeLang;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Filesystem\Filesystem;
use RuntimeException;
use Xpressengine\Translation\Translator;

final class LanguageSettings
{
    private readonly array $defaults;

    private readonly string $path;

    public function __construct(
        private readonly Repository $config,
        private readonly Filesystem $files,
        private readonly LanguagePackService $packs,
    ) {
        $this->defaults = $config->get('xe.lang') + ['fallback' => $config->get('app.fallback_locale')];
        $this->path = storage_path('app/language-settings.json');
    }

    public function apply(): void
    {
        $settings = $this->defaults;
        $packs = $this->packs->installed();
        $settings['localeTexts'] += $packs;
        $settings['packs'] = array_keys($packs);

        foreach ($settings['locales'] as $code) {
            $settings['localeTexts'][$code] ??= $code;
        }

        if ($this->files->isFile($this->path)) {
            $saved = $this->files->json($this->path, JSON_THROW_ON_ERROR);
            $saved['locales'] = array_values(array_intersect($saved['locales'], array_keys($settings['localeTexts'])));

            if ($saved['locales'] !== []) {
                $settings = array_replace($settings, $saved);
            }
        }

        $fallback = $settings['fallback'] ?? $settings['locales'][0];
        $settings['fallback'] = in_array($fallback, $settings['locales'], true) ? $fallback : $settings['locales'][0];
        $this->config->set('xe.lang', $settings);
        $this->config->set('app.fallback_locale', $settings['fallback']);

        if (app()->resolved(Translator::class)) {
            app()->forgetInstance(Translator::class);
            XeLang::clearResolvedInstance(Translator::class);
        }

        if (app()->resolved('translator')) {
            app('translator')->setFallback($settings['fallback']);
        }
    }

    public function save(array $data): void
    {
        $default = $data['default'];
        $locales = array_values(array_unique([$default, ...$data['locales']]));
        $domains = [];

        if ($data['mode'] === 'domain') {
            foreach ($locales as $code) {
                $domains[$code] = strtolower($data['domains'][$code]);
            }
        }

        $prefixes = $this->config->get('xe.lang.locale_type') === 'route'
            ? $this->config->get('xe.lang.locales')
            : $this->config->get('xe.lang.legacy_prefixes', []);

        $this->files->ensureDirectoryExists(dirname($this->path));
        $this->files->replace($this->path, json_encode([
            'locales' => $locales,
            'fallback' => $data['fallback'],
            'locale_type' => $data['mode'] === 'input' ? null : $data['mode'],
            'locale_domains' => $domains,
            'legacy_prefixes' => array_values(array_intersect($prefixes, $locales)),
            'auto_detect' => (bool) ($data['auto_detect'] ?? false),
        ], JSON_THROW_ON_ERROR), 0600);
        $this->apply();
    }

    public function reset(): void
    {
        if ($this->files->exists($this->path) && ! $this->files->delete($this->path)) {
            throw new RuntimeException('Cannot reset language settings.');
        }
        $this->apply();
    }
}
