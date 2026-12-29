<?php

/**
 * Class Translator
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

use Illuminate\Contracts\Translation\Translator as TranslatorContract;
use Illuminate\Support\Collection;
use Illuminate\Translation\MessageSelector;
use Illuminate\Translation\Translator as FileTranslator;
use InvalidArgumentException;
use LogicException;
use UnexpectedValueException;
use Xpressengine\Keygen\Keygen;
use Xpressengine\Translation\Exceptions\EmptyLocaleException;
use Xpressengine\Translation\Loaders\LoaderInterface;

/**
 * Class Translator
 *
 * @category    Translation
 * @package     Xpressengine\Translation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class Translator extends NamespacedItemResolver implements TranslatorContract
{
    public const string PREPROCESSOR_FLAG = 'xe_use_request_preprocessor';

    public const string PREPROCESSOR_PROTOCOL = 'xe_lang_preprocessor://';

    protected array $locales = [];

    private string $defaultLocale;

    private ?string $fallbackLocale;

    protected array $texts = [];

    protected static array $aliases = [];

    private string $userKeyPrefix = 'user';

    private string $preprocessorProtocol = self::PREPROCESSOR_PROTOCOL;

    private ?MessageSelector $selector = null;

    private array $fileFallbackGroups;

    public function __construct(
        array $config,
        private Keygen $keyGen,
        private Repository $repo,
        private LoaderInterface $fileLoader,
        private LoaderInterface $urlLoader,
        private ?FileTranslator $fileTranslator = null,
    ) {
        $this->setLocales($config['locales']);
        $this->fallbackLocale = $config['fallback'] ?? null;
        $this->setLocaleTexts($config['localeTexts']);
        $this->fileFallbackGroups = array_fill_keys($config['fileFallbackGroups'] ?? [], true);
    }

    public function getLocales(): array
    {
        return $this->locales;
    }

    public function setLocales(array $locales): void
    {
        $this->locales = array_values(array_filter(
            array_unique($locales),
            static fn ($locale): bool => $locale !== '',
        ));

        if ($this->locales === []) {
            throw new EmptyLocaleException;
        }

        $this->defaultLocale = $this->locales[0];
    }

    public function getDefaultLocale(): string
    {
        return $this->defaultLocale;
    }

    public function getLocale(): string
    {
        return $this->locales[0];
    }

    public function setLocale($locale): void
    {
        if (! in_array($locale, $this->locales, true)) {
            return;
        }

        $this->locales = array_values(array_unique([
            (string) $locale,
            ...$this->locales,
        ]));
    }

    public function setLocaleTexts(array $texts): void
    {
        $this->texts = array_merge($this->texts, $texts);
    }

    public function getLocaleText($locale = null): string
    {
        $locale ??= $this->getLocale();

        return $this->texts[$locale] ?? $locale;
    }

    public function trans($key, array $replace = [], $locale = null)
    {
        return $this->get($key, $replace, $locale);
    }

    public function transChoice(
        $key,
        $number,
        array $replace = [],
        $locale = null,
    ): string {
        return $this->choice($key, $number, $replace, $locale);
    }

    public function get($key, array $replace = [], $locale = null)
    {
        return $this->resolveLine($key, $locale, $replace) ?? $this->makeUnknownSentence($key);
    }

    public function choice(
        $key,
        $number,
        array $replace = [],
        $locale = null,
    ): string {
        $locale = $locale ?: $this->getLocale();
        $line = $this->normalizePluralLine(
            $this->resolveLine($key, $locale, $replace) ?? $this->makeUnknownSentence($key),
        );

        if (is_countable($number)) {
            $number = count($number);
        }
        $replace['count'] = $number;

        return $this->makeReplacements(
            $this->getSelector()->choose($line, $number, $locale),
            $replace,
        );
    }

    public function all($key): Collection
    {
        [$namespace, $item] = $this->parseKey($key);
        $namespace = $this->getOriginNamespace($namespace);
        $lines = [];

        foreach ($this->locales as $locale) {
            $line = $this->repo->getLine($namespace, $item, $locale);

            if ($line !== null) {
                $lines[$locale] = $line;
            }
        }

        return new Collection($lines);
    }

    public function getOriginalLine($key): mixed
    {
        $locale = null;

        return $this->resolveLine($key, $locale, []);
    }

    public function getFallbackLocale(): string
    {
        return in_array($this->fallbackLocale, $this->locales, true)
            ? $this->fallbackLocale
            : $this->defaultLocale;
    }

    public function putFromLangDataSource(
        $namespace,
        $source,
        $forceOrType = false,
        $type = 'file',
    ): void {
        $force = $forceOrType;

        if (is_string($forceOrType) && $type === 'file') {
            $type = $forceOrType;
            $force = false;
        }
        $loader = $type === 'url' ? $this->urlLoader : $this->fileLoader;
        $this->putLangData($namespace, $loader->load($source), (bool) $force);
    }

    public function putLangData($namespace, LangData $langData, $force = false): void
    {
        $this->repo->putLangData($namespace, $langData, (bool) $force);
    }

    public function getSelector(): MessageSelector
    {
        return $this->selector ??= new MessageSelector;
    }

    /**
     * @param iterable<string|null> $keys
     */
    public function preload(iterable $keys): void
    {
        if ($this->repo instanceof TransCache) {
            $this->repo->preloadUsers($keys);
        }
    }

    public function genUserKey(): string
    {
        return $this->userKeyPrefix.'::'.$this->keyGen->generate();
    }

    public function save(
        $key,
        $locale,
        $value,
        $multiLine = false,
    ): void {
        [$namespace, $item] = $this->parseKey($key);
        $this->repo->putLine(
            $namespace,
            $item,
            (string) $locale,
            (string) $value,
            (bool) $multiLine,
            true,
        );
    }

    /**
     * @param array<array-key, mixed> $values Submitted locales are validated before saving.
     */
    public function saveUserLines(?string $key, array $values, bool $multiline = false): ?string
    {
        $prefix = $this->userKeyPrefix.'::';

        if ($key !== null && (! str_starts_with($key, $prefix) || $key === $prefix)) {
            throw new InvalidArgumentException('Expected a user translation key.');
        }

        $hasText = false;

        foreach ($values as $locale => $value) {
            if (! in_array(
                $locale,
                $this->locales,
                true,
            ) || ($value !== null && ! is_string($value))) {
                throw new InvalidArgumentException("Invalid translation for [{$locale}].");
            }

            if ($value === null || trim($value) === '') {
                $values[$locale] = null;

                continue;
            }

            if (str_starts_with(trim($value), $prefix)) {
                throw new InvalidArgumentException('Translation keys cannot be assigned.');
            }

            $hasText = true;
        }

        if ($values === [] || ($key === null && ! $hasText)) {
            return $key;
        }

        if (! $this->repo instanceof TransCache && ! $this->repo instanceof TransCachedDatabase) {
            throw new LogicException('Model translations require the XE database store.');
        }

        $key ??= $this->genUserKey();
        $this->repo->writeUserLines(substr($key, strlen($prefix)), $values, $multiline);

        return $key;
    }

    public function parsePreprocessor($key): ?array
    {
        $protocol = $this->preprocessorProtocol;

        if (! str_starts_with((string) $key, $protocol)) {
            return null;
        }

        $segments = explode('/', substr((string) $key, strlen($protocol)));
        array_shift($segments);

        return $segments === [] ? null : $segments;
    }

    public function getPreprocessorValues(array $inputs, $sessionLocale = null): array
    {
        $names = [];
        $expressions = [];

        foreach ($inputs as $key => $value) {
            $segments = $this->parsePreprocessor((string) $key);

            if ($segments === null || count($segments) < 3) {
                continue;
            }

            [, $seq, $command] = $segments;

            if ($command === 'name') {
                $names[$seq] = $value;

                continue;
            }

            if ($command === 'locale' && ($segments[3] ?? null) === ($sessionLocale ?: $this->getLocale())) {
                $expressions[$seq] = $value;
            }
        }
        $values = [];

        foreach ($names as $seq => $name) {
            $values[$name] = $expressions[$seq] ?? null;
        }

        return $values;
    }

    public static function alias($origin, $alias): void
    {
        static::$aliases[$alias] = $origin;
    }

    public function catalog(string $namespace, string $directory): TranslationCatalog
    {
        return new TranslationCatalog($this, $namespace, $directory);
    }

    public function refreshAfterCommit(): void
    {
        if ($this->repo instanceof TransCache) {
            $this->repo->refreshAfterCommit();
        }
    }

    public function import(string $namespace, ?string $path = null, bool $force = false): void
    {
        $path ??= app()->langPath();

        if (! is_dir($path)) {
            return;
        }

        $langData = new LangData;

        foreach (scandir($path) ?: [] as $entry) {
            if (in_array($entry, [
                '.',
                '..',
                'vendor',
            ], true)) {
                continue;
            }

            $entryPath = $path.DIRECTORY_SEPARATOR.$entry;

            if (is_file($entryPath) && preg_match('#\.json$#i', $entry) === 1) {
                $this->importJsonFile($langData, $entryPath, $entry);

                continue;
            }

            if (! is_file($entryPath) || preg_match('#\.php$#i', $entry) !== 1) {
                continue;
            }

            $group = substr($entry, 0, -4);
            $this->fileLoader->load($entryPath)->each(function ($item, $locale, $value) use ($langData, $group) {
                $langData->setLine($group.($item === '' ? '' : '.'.$item), $locale, $value);
            });
        }
        $this->putLangData($namespace, $langData, $force);
    }

    public function importLaravel($path, $force = false): void
    {
        if (! is_dir($path)) {
            return;
        }

        $this->putLangData($this->getLaravelNamespace(), $this->loadLaravel($path), (bool) $force);
    }

    public function loadLaravel(string $path): LaravelLangData
    {
        $langData = new LaravelLangData;

        foreach (scandir($path) ?: [] as $entry) {
            if (in_array($entry, [
                '.',
                '..',
                'vendor',
            ], true)) {
                continue;
            }

            $localePath = $path.DIRECTORY_SEPARATOR.$entry;

            if (is_link($localePath)) {
                continue;
            }

            if (is_file($localePath) && preg_match('#\.json$#i', $entry) === 1) {
                $this->importLaravelJsonFile($langData, $localePath, $entry);

                continue;
            }

            if (! is_dir($localePath)) {
                continue;
            }

            $langData->setLocale((string) $entry);
            $data = [];

            foreach (scandir($localePath) ?: [] as $groupFile) {
                $pathname = $localePath.DIRECTORY_SEPARATOR.$groupFile;

                if (is_link($pathname) || ! is_file($pathname) || preg_match(
                    '#\.php$#i',
                    $groupFile,
                ) !== 1) {
                    continue;
                }

                $groupData = require $pathname;

                if (! is_array($groupData)) {
                    throw new UnexpectedValueException('Language file must return an array.');
                }

                $data[substr($groupFile, 0, -4)] = $groupData;
            }
            $langData->setData($data);
        }

        return $langData;
    }

    public function getUserNamespace(): string
    {
        return $this->userKeyPrefix;
    }

    protected function makeUnknownSentence($id): string
    {
        if (! str_contains((string) $id, '::')) {
            return (string) $id;
        }

        $userKeyHead = $this->userKeyPrefix.'::';

        if (str_starts_with((string) $id, $userKeyHead)) {
            return '';
        }

        $parts = explode('::', (string) $id);
        $keyBody = (string) array_pop($parts);
        $bodyParts = explode('.', $keyBody);

        return (string) array_pop($bodyParts);
    }

    protected function getLine(
        $namespace,
        $item,
        $locale,
        array $replace,
    ): ?string {
        $namespace = $this->getOriginNamespace($namespace);
        $line = $this->repo->getLine($namespace, $item, $locale);

        if (
            ($line === null || trim($line) === '')
            && $this->fileTranslator !== null
            && $namespace === $this->getLaravelNamespace()
            && isset($this->fileFallbackGroups[strstr($item, '.', true)])
            && in_array($locale, $this->locales, true)
        ) {
            $fileLine = $this->fileTranslator->get($item, [], $locale, fallback: false);
            $line = is_string($fileLine) && $fileLine !== $item ? $fileLine : null;
        }

        return $line === null || trim($line) === '' ? null : $this->makeReplacements($line, $replace);
    }

    protected function makeReplacements($line, array $replace): mixed
    {
        if ($line === null || $replace === []) {
            return $line;
        }

        $replace = $this->sortReplacements($replace);

        foreach ($replace as $key => $value) {
            if ($value instanceof self) {
                continue;
            }

            $line = str_replace(':'.$key, (string) $value, (string) $line);
        }

        return $line;
    }

    protected function sortReplacements(array $replace): array
    {
        if (count($replace) > 1) {
            $replace = (new Collection($replace))
                ->sortByDesc(static fn ($value, $key): int => mb_strlen((string) $key))
                ->all();
        }

        return $replace;
    }

    protected function parseLocale($locale): array
    {
        return array_values(array_unique([
            $locale ?: $this->getLocale(),
            $this->getLocale(),
            $this->getFallbackLocale(),
            $this->defaultLocale,
            ...$this->locales,
        ]));
    }

    protected function getOriginNamespace($namespace): string
    {
        return static::$aliases[$namespace] ?? $namespace;
    }

    private function resolveLine($key, &$locale, array $replace): ?string
    {
        [$namespace, $item] = $this->parseKey($key);

        foreach ($this->parseLocale($locale) as $candidateLocale) {
            $line = $this->getLine($namespace, $item, $candidateLocale, $replace);

            if ($line !== null) {
                $locale = $candidateLocale;

                return $line;
            }
        }

        return null;
    }

    private function importJsonFile(LangData $langData, string $path, string $entry): void
    {
        $contents = file_get_contents($path);

        if ($contents === false) {
            return;
        }

        $data = json_decode($contents, true);

        if (! is_array($data)) {
            return;
        }

        $locale = substr($entry, 0, -5);

        foreach (array_dot($data) as $key => $value) {
            $langData->setLine((string) $key, $locale, $value);
        }
    }

    private function importLaravelJsonFile(LaravelLangData $langData, string $path, string $entry): void
    {
        $contents = file_get_contents($path);

        if ($contents === false) {
            return;
        }

        $data = json_decode($contents, true);

        if (! is_array($data)) {
            return;
        }

        $langData->setLocale(substr($entry, 0, -5));
        $langData->setData($data);
    }

    private function normalizePluralLine(string $line): string
    {
        if (strpos($line, 'Inf') === false) {
            return $line;
        }

        return preg_replace_callback(
            '/(^|\|)\[\s*(-Inf|-?\d+(?:\.\d+)?)\s*,\s*(\+?Inf|-?\d+(?:\.\d+)?)\s*\]/',
            static function ($bounds) {
                $from = $bounds[2] === '-Inf' ? '*' : $bounds[2];
                $to = $bounds[3] === 'Inf' || $bounds[3] === '+Inf' ? '*' : $bounds[3];

                return $bounds[1].'['.$from.','.$to.']';
            },
            $line,
        );
    }
}
