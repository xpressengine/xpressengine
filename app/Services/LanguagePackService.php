<?php

declare(strict_types=1);

namespace App\Services;

use DomainException;
use Illuminate\Filesystem\Filesystem;
use JsonException;
use RuntimeException;
use Throwable;
use Xpressengine\Database\DatabaseHandler;
use Xpressengine\Database\VirtualConnectionInterface;
use Xpressengine\Translation\Translator;

final class LanguagePackService
{
    private const array BUNDLED = ['ko', 'en', 'ja', 'zh', 'zh-TW'];

    private const string LOCALE = '/\A[a-z]{2,3}(?:-[A-Z]{2})?\z/';

    public function __construct(private readonly Filesystem $files)
    {
    }

    /**
     * @return array<string, string>
     */
    public function installed(): array
    {
        $labels = [];

        foreach ($this->files->glob($this->directory().'/*.json') as $path) {
            $locale = basename($path, '.json');

            if (! $this->optional($locale)) {
                continue;
            }

            // The first line contains only the label; avoid loading defaults during bootstrap.
            $header = $this->files->lines($path)->first();
            $name = json_decode(rtrim((string) $header, ",\r\n").'}', true)['name'] ?? null;

            if (is_string($name) && $this->plainText($name)) {
                $labels[$locale] = $name;
            }
        }

        return $labels;
    }

    public function install(string $json): void
    {
        if (strlen($json) > 2_097_152) {
            throw new DomainException('The language pack cannot exceed 2 MiB.');
        }

        try {
            $pack = json_decode($json, true, 4, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new DomainException('Upload a valid JSON language pack.');
        }

        if (! is_array($pack) || count($pack) !== 3 || ! $this->optional($pack['locale'] ?? null)
            || ! $this->plainText($pack['name'] ?? null) || mb_strlen($pack['name']) > 80
            || ! is_array($pack['translations'] ?? null) || $pack['translations'] === []) {
            throw new DomainException('Supply an optional locale, its native name and translations.');
        }

        foreach ($pack['translations'] as $key => $value) {
            if (! is_string($key) || ! preg_match('/\A(?:xe|laravel)::[a-zA-Z0-9_.-]{1,100}\z/', $key)
                || ! $this->plainText($value) || strlen($value) > 65_535) {
                throw new DomainException('Use xe:: or laravel:: keys and non-empty plain text translations.');
            }
        }

        $this->sync($pack['locale'], trim($pack['name']), $pack['translations']);
    }

    public function remove(string $locale): void
    {
        if (! $this->optional($locale) || in_array($locale, config('xe.lang.locales', []), true)) {
            throw new DomainException('Only disabled optional languages can be removed.');
        }

        $this->sync($locale, null, []);
    }

    private function optional(mixed $locale): bool
    {
        return is_string($locale) && preg_match(self::LOCALE, $locale) && ! in_array($locale, self::BUNDLED, true);
    }

    private function plainText(mixed $value): bool
    {
        return is_string($value) && trim($value) !== '' && ! preg_match('/[<\x00-\x08\x0B\x0C\x0E-\x1F]/', $value);
    }

    private function directory(): string
    {
        return storage_path('app/language-packs');
    }

    private function sync(string $locale, ?string $name, array $translations): void
    {
        $directory = $this->directory();
        $this->files->ensureDirectoryExists($directory, 0700);
        $path = $directory.'/'.$locale.'.json';
        $lock = fopen($directory.'/.lock', 'c');

        if (! $lock) {
            throw new RuntimeException('Cannot lock language pack storage.');
        }

        try {
            if (! flock($lock, LOCK_EX)) {
                throw new RuntimeException('Cannot lock language pack storage.');
            }
            $old = is_file($path) ? $this->files->get($path) : null;

            if ($old === null && $name === null) {
                throw new DomainException('This language pack is not installed.');
            }
            $defaults = $old === null ? [] : json_decode($old, true, 4, JSON_THROW_ON_ERROR)['defaults'];
            $db = app(DatabaseHandler::class)->connection();
            $written = false;

            try {
                $db->transaction(function (VirtualConnectionInterface $db) use ($path, $locale, $name, $translations, $defaults, &$written): void {
                    $owned = $this->merge($db, $locale, $translations, $defaults);

                    if ($name === null) {
                        if (! $this->files->delete($path)) {
                            throw new RuntimeException('Cannot remove language pack.');
                        }
                    } else {
                        $header = '{"name":'.json_encode($name, JSON_THROW_ON_ERROR).",\n";
                        $this->files->replace($path, $header.'"defaults":'.json_encode($owned, JSON_THROW_ON_ERROR).'}', 0600);
                    }
                    $written = true;
                });
            } catch (Throwable $error) {
                // A failed commit must not publish a new baseline for the next import.
                if ($written) {
                    if ($old === null) {
                        $this->files->delete($path);
                    } else {
                        $this->files->replace($path, $old, 0600);
                    }
                }

                throw $error;
            }
        } finally {
            fclose($lock);
        }
        app(Translator::class)->refreshAfterCommit();
    }

    /**
     * Only rows matching a previously imported default belong to this pack.
     */
    private function merge(VirtualConnectionInterface $db, string $locale, array $translations, array $defaults): array
    {
        $rows = $db->table('translation')->useWritePdo()->where('locale', $locale)
            ->whereIn('namespace', ['xe', 'laravel'])->lockForUpdate();
        $existing = [];

        foreach ($rows->get(['namespace', 'item', 'value']) as $stored) {
            $key = $stored->namespace.'::'.$stored->item;

            if (! isset($defaults[$key]) || $stored->value !== $defaults[$key]) {
                unset($translations[$key]);

                continue;
            }

            $existing[$key] = true;

            if (($translations[$key] ?? null) === $stored->value) {
                continue;
            }

            $row = $db->table('translation')->where('locale', $locale)
                ->where('namespace', $stored->namespace)->where('item', $stored->item);

            if (isset($translations[$key])) {
                $row->update(['value' => $translations[$key]]);
            } else {
                $row->delete();
            }
        }

        $missing = [];

        foreach ($translations as $key => $value) {
            if (isset($existing[$key])) {
                continue;
            }
            [$namespace, $item] = explode('::', $key, 2);
            $missing[] = compact('namespace', 'item', 'locale', 'value') + ['multiline' => false];

            if (count($missing) === 100) {
                $db->table('translation')->insert($missing);
                $missing = [];
            }
        }

        if ($missing !== []) {
            $db->table('translation')->insert($missing);
        }

        return $translations;
    }
}
