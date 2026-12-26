<?php

/**
 * Class PluginScanner
 *
 * @category    Plugin
 * @package     Xpressengine\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Plugin;

use Xpressengine\Plugin\Constants\PluginFiles;
use Xpressengine\Plugin\Exceptions\InvalidPluginFileFormatException;
use Xpressengine\Plugin\Exceptions\PluginNotFoundException;

/**
 * Class PluginScanner
 *
 * @category    Plugin
 * @package     Xpressengine\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PluginScanner
{
    private string $basePath;

    public function __construct(
        private MetaFileReader $metaFileReader,
        private string $pluginDirectory,
        string $basePath,
    ) {

        $pathSeparator = '/';

        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            $pathSeparator = '\\';
        }

        $this->basePath = $basePath.$pathSeparator;
    }

    public function getPluginDirectory(): string
    {
        return $this->pluginDirectory;
    }

    public function scanDirectory(?string $pluginId = null): array
    {
        return $this->scanPlugins($pluginId, null);
    }

    /**
     * Scan current plugin sources and reuse unchanged manifest entries.
     *
     * @param array<string, array{
     *     class: string,
     *     path: string,
     *     metaData: mixed,
     *     fingerprint?: string
     * }> $cachedManifest
     * @return array<string, array{
     *     class: string,
     *     path: string,
     *     metaData: mixed,
     *     fingerprint: string
     * }>
     */
    public function refreshManifest(array $cachedManifest): array
    {
        return $this->scanPlugins(null, $cachedManifest);
    }

    private function scanPlugins(?string $onlyPluginId, ?array $cachedManifest): array
    {
        $directories = glob(
            pattern: $this->pluginDirectory.'/'.($onlyPluginId ?: '*'),
            flags: GLOB_ONLYDIR,
        );

        if ($directories === [] || $directories === false) {
            if ($onlyPluginId !== null) {
                throw new PluginNotFoundException([
                    'plugin' => $onlyPluginId,
                ]);
            }

            return [];
        }

        $entries = [];

        foreach ($directories as $directory) {
            $pluginId = basename($directory);
            $cachedEntry = $cachedManifest === null ? null : ($cachedManifest[$pluginId] ?? []);
            $entry = $this->scanPlugin($directory, $pluginId, $cachedEntry);

            if ($entry === null) {
                continue;
            }

            $entries[$pluginId] = $entry;
        }

        return $entries;
    }

    private function scanPlugin(string $directory, string $pluginId, ?array $cachedEntry): ?array
    {
        if (str_starts_with($pluginId, '_')) {
            return null;
        }

        $entryPath = $directory.'/'.PluginFiles::ENTRY_FILE;

        if (! is_file($entryPath)) {
            return null;
        }

        $entrySource = file_get_contents($entryPath);

        if ($entrySource === false) {
            return null;
        }

        $relativeEntryPath = str_replace($this->basePath, '', $entryPath);
        $metadataJson = null;
        $fingerprint = null;

        if ($cachedEntry !== null) {
            $metadataJson = $this->metaFileReader->readContents($directory);
            $fingerprint = hash(
                'sha256',
                serialize([$relativeEntryPath, $entrySource, $metadataJson]),
            );

            if (($cachedEntry['fingerprint'] ?? null) === $fingerprint
                && ($cachedEntry['path'] ?? null) === $relativeEntryPath
                && is_string($cachedEntry['class'] ?? null)
                && is_array($cachedEntry['metaData'] ?? null)) {
                return $cachedEntry;
            }
        }

        try {
            $className = $this->parseClassName($entryPath, $entrySource);
        } catch (InvalidPluginFileFormatException) {
            return null;
        }

        if ($fingerprint !== null) {
            return [
                'class' => $className,
                'path' => $relativeEntryPath,
                'metaData' => is_array($metadata = $this->metaFileReader->decode($metadataJson)) ? $metadata : [],
                'fingerprint' => $fingerprint,
            ];
        }

        return [
            'class' => $className,
            'id' => $pluginId,
            'path' => $relativeEntryPath,
            'metaData' => is_array($metadata = $this->metaFileReader->read($directory)) ? $metadata : [],
        ];
    }

    private function parseClassName(string $entryPath, string $entrySource): string
    {
        $tokens = token_get_all($entrySource);

        $namespace = '';
        $class = '';

        $namespaceGuess = T_NAMESPACE;
        $classGuess = T_CLASS;

        foreach ($tokens as $token) {
            if (! is_string($token)) {
                [$id, $text] = $token;

                if ($namespaceGuess) {
                    if ($namespaceGuess === T_NAMESPACE && $id === T_NAMESPACE) {
                        $namespaceGuess = T_STRING;
                    }

                    if (
                        $namespaceGuess === T_STRING
                        && defined('T_NAME_QUALIFIED')
                        && $id === T_NAME_QUALIFIED
                    ) {
                        $namespace = $text;
                        $namespaceGuess = 0;
                    }

                    if (
                        $namespaceGuess === T_STRING
                        && defined('T_NAME_FULLY_QUALIFIED')
                        && $id === T_NAME_FULLY_QUALIFIED
                    ) {
                        $namespace = ltrim($text, '\\');
                        $namespaceGuess = 0;
                    }

                    if ($namespaceGuess === T_STRING && $id === T_STRING) {
                        $namespace .= $text;
                        $namespaceGuess = T_NS_SEPARATOR;
                    }

                    if ($namespaceGuess === T_NS_SEPARATOR && $id === T_NS_SEPARATOR) {
                        $namespaceGuess = T_STRING;
                        $namespace .= $text;
                    }

                    // namespace ended
                    if ($namespaceGuess === T_NS_SEPARATOR && $id === T_WHITESPACE) {
                        $namespaceGuess = 0;
                    }
                }

                if ($classGuess === T_CLASS && $id === T_CLASS) {
                    $classGuess = T_STRING;
                }

                if ($classGuess === T_STRING && $id === T_STRING) {
                    $class .= $text;

                    break;
                }
            }
        }

        if ($class === '') {
            throw new InvalidPluginFileFormatException([
                'path' => $entryPath,
            ]);
        }

        return $namespace !== ''
            ? $namespace.'\\'.$class
            : $class;
    }
}
