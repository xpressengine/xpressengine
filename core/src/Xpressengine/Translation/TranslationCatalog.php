<?php

/**
 * Class TranslationCatalog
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

use LogicException;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Database\DatabaseHandler;
use Xpressengine\Database\VirtualConnectionInterface;

/**
 * Class TranslationCatalog
 *
 * @category    Translation
 * @package     Xpressengine\Translation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class TranslationCatalog
{
    // Translation rows are shared by all sites, as is the original plugin snapshot.
    private const string SITE = 'default';

    private readonly array $messages;

    private readonly array $defaults;

    private readonly string $revision;

    private array $previous = [];

    public function __construct(
        private readonly Translator $translator,
        private readonly string $namespace,
        string $directory,
    ) {
        $this->messages = $this->load($directory);
        $defaults = [];

        foreach ($this->messages as $item => $lines) {
            foreach ($lines as $locale => $value) {
                $defaults[$item][$locale] = hash('sha256', $value);
            }
        }
        $this->defaults = $defaults;
        $this->revision = hash('sha256', serialize($defaults));
    }

    /**
     * @param array<string, array<string, string|list<string>>> $defaults
     */
    public function previousDefaults(array $defaults): self
    {
        foreach ($defaults as $item => $lines) {
            if (! is_string($item) || trim($item) === '' || ! is_array($lines) || $lines === []) {
                throw new LogicException('Invalid previous translation entry.');
            }

            foreach ($lines as $locale => $values) {
                if (! is_string($locale) || trim($locale) === '' || (array) $values === []) {
                    throw new LogicException("Invalid previous locale for {$item}.");
                }

                foreach ((array) $values as $value) {
                    if (! is_string($value) || trim($value) === '') {
                        throw new LogicException("Invalid previous translation for {$item}.");
                    }
                }
            }
        }
        $this->previous = $defaults;

        return $this;
    }

    public function isCurrent(): bool
    {
        // Read the writer, bypassing both site config caches and translation fallbacks.
        return app(DatabaseHandler::class)->connection()->transaction(function (VirtualConnectionInterface $db): bool {
            if (! $this->matches($this->state())) {
                return false;
            }

            $registered = $this->registered($db, false);

            foreach ($this->messages as $item => $lines) {
                foreach ($lines as $locale => $value) {
                    if (! isset($registered[$item][$locale])) {
                        return false;
                    }
                }
            }

            return true;
        });
    }

    public function sync(): void
    {
        app(DatabaseHandler::class)->connection()->transaction(function (VirtualConnectionInterface $db): void {
            $registered = $this->registered($db, true);
            $state = $this->state();
            $missing = [];
            $changed = false;

            foreach ($this->messages as $item => $lines) {
                foreach ($lines as $locale => $value) {
                    $stored = $registered[$item][$locale] ?? null;

                    if ($stored === null) {
                        $missing[] = [
                            'namespace' => $this->namespace,
                            'item' => $item,
                            'locale' => $locale,
                            'value' => $value,
                            'multiline' => false,
                        ];
                    } elseif ($stored !== '' && $stored !== $value && $this->wasDefault(
                        $state,
                        $item,
                        $locale,
                        $stored,
                    )) {
                        $db->table('translation')->where('namespace', $this->namespace)
                            ->where('item', $item)->where('locale', $locale)->update(['value' => $value]);
                        $changed = true;
                    }
                }
            }

            foreach (array_chunk($missing, 100) as $batch) {
                $db->table('translation')->insert($batch);
            }

            if (! $this->matches($state)) {
                app(ConfigManager::class)->set($this->namespace.'-translation', [
                    'revision' => $this->revision,
                    'defaults' => $this->defaults,
                ], siteKey: self::SITE);
            }

            if ($changed || $missing !== []) {
                $this->translator->refreshAfterCommit();
            }
        });
    }

    private function state(): array
    {
        return app(ConfigManager::class)->get(
            $this->namespace.'-translation',
            siteKey: self::SITE,
        )?->all() ?? [];
    }

    private function matches(array $state): bool
    {
        return ($state['revision'] ?? null) === $this->revision
            && ($state['defaults'] ?? null) === $this->defaults;
    }

    private function wasDefault(array $state, string $item, string $locale, string $stored): bool
    {
        if (isset($state['defaults'])) {
            return ($state['defaults'][$item][$locale] ?? null) === hash('sha256', $stored);
        }

        return in_array($stored, (array) ($this->previous[$item][$locale] ?? []), true);
    }

    private function registered(VirtualConnectionInterface $db, bool $lock): array
    {
        $query = $db->table('translation')->useWritePdo()->where('namespace', $this->namespace);

        if ($lock) {
            $query->lockForUpdate();
        }
        $registered = [];

        foreach ($query->get(['item', 'locale', 'value']) as $row) {
            $registered[$row->item][$row->locale] = $row->value;
        }

        return $registered;
    }

    private function load(string $directory): array
    {
        if (! preg_match('/\A[a-z0-9][a-z0-9_-]{0,49}\z/i', $this->namespace)
            || in_array(strtolower($this->namespace), ['user', 'xe'], true)) {
            throw new LogicException('Invalid plugin translation namespace.');
        }

        // A locally installed plugin may be linked; never follow links within it.
        $root = realpath(plugins_path($this->namespace));

        if ($root === false || ! in_array(
            $directory,
            [$root.'/langs', $root.'/resources/lang'],
            true,
        )
            || realpath($directory) !== $directory || ! is_dir($directory)) {
            throw new LogicException('Expected a complete plugin translation directory.');
        }

        $catalog = [];

        foreach (scandir($directory, SCANDIR_SORT_NONE) as $entry) {
            if (! str_ends_with(strtolower($entry), '.php')) {
                continue;
            }

            $file = $directory.'/'.$entry;

            if (is_link($file) || ! is_file($file)) {
                throw new LogicException("Invalid translation file: {$file}");
            }

            $messages = (static fn () => require $file)();

            if (! is_array($messages)) {
                throw new LogicException("Expected a translation array: {$file}");
            }

            foreach ($messages as $item => $lines) {
                if (! is_string($item) || trim($item) === '' || mb_strlen($item) > 100
                    || str_contains($item, '::') || ! is_array($lines) || $lines === []) {
                    throw new LogicException("Invalid translation entry: {$file}");
                }

                if (isset($catalog[$item])) {
                    throw new LogicException("Duplicate {$this->namespace} translation key: {$item}");
                }

                foreach ($lines as $locale => $value) {
                    if (! is_string($locale) || ! preg_match('/\A[a-z][a-z0-9_-]{0,5}\z/i', $locale)
                        || ! is_string($value) || trim($value) === '' || ! mb_check_encoding(
                            $value,
                            'UTF-8',
                        )) {
                        throw new LogicException("Invalid translation: {$item}");
                    }

                    $catalog[$item][$locale] = trim($value);
                }
                ksort($catalog[$item]);
            }
        }

        if ($catalog === []) {
            throw new LogicException("The {$this->namespace} translation catalog is empty.");
        }

        ksort($catalog);

        return $catalog;
    }
}
