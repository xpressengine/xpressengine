<?php

/**
 *  This file is part of the Xpressengine package.
 *
 * PHP version 7
 *
 * @category    Plugin
 * @package     Xpressengine\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */

namespace Xpressengine\Plugin;

use Exception;
use Xpressengine\Plugin\Constants\PluginFiles;
use Xpressengine\Plugin\Exceptions\InvaildPluginFileFormatException;
use Xpressengine\Plugin\Exceptions\PluginNotFoundException;

/**
 * @category    Plugin
 * @package     Xpressengine\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class PluginScanner
{
    /**
     * @var MetaFileReader
     */
    protected $metaFileReader;

    /**
     * @var string
     */
    protected $pluginDirectory;

    /**
     * @var string
     */
    protected $basePath;

    /**
     * PluginScanner constructor.
     *
     * @param MetaFileReader $metaFileReader metafile reader
     * @param string $pluginDirectory plugin root directory
     * @param string $basePath application base path
     */
    public function __construct(MetaFileReader $metaFileReader, string $pluginDirectory, string $basePath)
    {
        $this->metaFileReader = $metaFileReader;
        $this->pluginDirectory = $pluginDirectory;

        $path_char = '/';

        if (strtoupper(substr(PHP_OS, 0, 3)) == 'WIN') {
            $path_char = '\\';
        }

        $this->basePath = $basePath.$path_char;
    }

    /**
     * @return string
     */
    public function getPluginDirectory()
    {
        return $this->pluginDirectory;
    }

    /**
     * 플러그인 디렉토리에 있는 모든 플러그인을 스캔하며 플러그인 정보를 수집한다.
     * 만약 특정 플러그인이 주어졌을 경우 주어진 플러그인의 정보만 수집한다.
     *
     * @param string|null $pluginId 정보를 수집할 플러그인 아이디
     *
     * @return array
     * @throws PluginNotFoundException 플러그인 디렉토리에서 지정한 아이디를 찾지 못한 경우
     */
    public function refreshManifest(array $cachedManifest): array
    {
        $manifest = [];
        foreach (glob($this->pluginDirectory.'/*', GLOB_ONLYDIR) ?: [] as $directory) {
            $id = basename($directory);
            $entry = $directory.'/'.PluginFiles::ENTRY_FILE;
            if (str_starts_with($id, '_') || ! is_file($entry) || ! is_readable($entry)) {
                continue;
            }

            $fingerprint = hash('sha256', serialize([
                str_replace($this->basePath, '', $entry),
                hash_file('sha256', $entry),
                $this->metaFileReader->readContents($directory),
            ]));
            $cached = $cachedManifest[$id] ?? null;
            if (is_array($cached) && ($cached['fingerprint'] ?? null) === $fingerprint) {
                $manifest[$id] = $cached;
                continue;
            }

            $info = $this->buildPluginInfo($directory);
            if ($info !== null) {
                $manifest[$id] = [
                    'class' => $info['class'],
                    'path' => $info['path'],
                    'metaData' => $info['metaData'],
                    'fingerprint' => $fingerprint,
                ];
            }
        }

        return $manifest;
    }

    public function scanDirectory(?string $pluginId = null)
    {
        // scan plugin directory
        $directories = glob(
            $this->pluginDirectory.'/'.($pluginId ?: '*'),
            GLOB_ONLYDIR,
        );

        if (empty($directories)) {
            if ($pluginId !== null) {
                throw new PluginNotFoundException(['plugin' => $pluginId]);
            }

            return [];
        }

        $pluginInfos = [];

        foreach ($directories as $directory) {
            $pluginInfo = $this->buildPluginInfo($directory);

            if ($pluginInfo === null) {
                continue;
            }

            $pluginInfos[$pluginInfo['id']] = $pluginInfo;
        }

        return $pluginInfos;
    }

    /**
     * 3.1.3 스캐너에서 재정의하던 클래스명 조회 지점이다.
     */
    protected function getClassName($file, $withNamespace = true)
    {
        return $this->resolveClassName($file, $withNamespace);
    }

    /**
     * 주어진 파일에 포함된 클래스의 클래스명을 반환한다.
     *
     * @param string $file 반환할 파일의 경로
     * @param bool $withNamespace true일 경우 네임스페이스까지 포함된 클래스명을 반환한다.
     *
     * @return string 클래스명
     * @throws InvaildPluginFileFormatException 파일에서 클래스 선언을 찾지 못한 경우
     */
    protected function resolveClassName(string $file, bool $withNamespace = true): string
    {
        $tokens = token_get_all(file_get_contents($file));

        $namespace = '';
        $namespaceState = $withNamespace ? T_NAMESPACE : 0;
        $awaitingClassName = false;

        foreach ($tokens as $token) {
            if (is_string($token)) {
                continue;
            }

            [$id, $text] = $token;

            if ($namespaceState !== 0) {
                $namespaceState = $this->readNamespaceToken($namespaceState, $id, $text, $namespace);
            }

            if ($id === T_CLASS) {
                $awaitingClassName = true;
            } elseif ($awaitingClassName && $id === T_STRING) {
                return $namespace === '' ? $text : $namespace.'\\'.$text;
            }
        }

        throw new InvaildPluginFileFormatException([
            'path' => $file,
        ]);
    }

    /**
     * 다음에 기다릴 토큰을 반환한다. 0이면 네임스페이스 수집을 마친다.
     */
    private function readNamespaceToken(
        int $state,
        int $id,
        string $text,
        string &$namespace,
    ): int {
        if ($state === T_NAMESPACE) {
            return $id === T_NAMESPACE ? T_STRING : $state;
        }

        if ($state === T_NS_SEPARATOR && $id === T_WHITESPACE) {
            return 0;
        }

        if ($state === T_STRING && ($id === T_NAME_QUALIFIED || $id === T_NAME_FULLY_QUALIFIED)) {
            $namespace = ltrim($text, '\\');

            return 0;
        }

        if ($id !== $state) {
            return $state;
        }

        $namespace .= $text;

        return $state === T_STRING ? T_NS_SEPARATOR : T_STRING;
    }

    /**
     * 플러그인 디렉토리 하나에서 수집 가능한 정보를 조립한다.
     *
     * 숨김 디렉토리이거나 plugin.php 형식이 맞지 않으면 null을 반환한다.
     *
     * @return array{
     *     id: string,
     *     class: string,
     *     path: string,
     *     metaData: array<string, mixed>,
     * }|null
     */
    private function buildPluginInfo(string $directory): ?array
    {
        $id = basename($directory);

        // 플러그인 관리용 숨김 디렉토리는 스캔 결과에서 제외한다.
        if (strpos($id, '_') === 0) {
            return null;
        }

        $pluginFilePath = $directory.'/'.PluginFiles::ENTRY_FILE;

        if (! is_file($pluginFilePath) || ! is_readable($pluginFilePath)) {
            return null;
        }

        try {
            // plugin.php에서 클래스 선언을 읽지 못하면 플러그인 후보로 보지 않는다.
            $className = $this->getClassName($pluginFilePath);
        } catch (Exception $e) {
            return null;
        }

        $basePath = $this->basePath;

        return [
            'class' => $className,
            'id' => $id,
            'path' => str_replace($basePath, '', $pluginFilePath),
            'metaData' => $this->metaFileReader->read($directory),
        ];
    }
}
