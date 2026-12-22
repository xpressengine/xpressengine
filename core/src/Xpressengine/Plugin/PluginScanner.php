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
final class PluginScanner
{
    /**
     * @var MetaFileReader
     */
    private $metaFileReader;

    /**
     * @var string
     */
    private $pluginDirectory;

    /**
     * @var string
     */
    private $basePath;

    /**
     * PluginScanner constructor.
     *
     * @param MetaFileReader $metaFileReader  metafile reader
     * @param string         $pluginDirectory plugin root directory
     * @param string         $basePath        application base path
     */
    public function __construct(MetaFileReader $metaFileReader, string $pluginDirectory, string $basePath)
    {
        $this->metaFileReader = $metaFileReader;
        $this->pluginDirectory = $pluginDirectory;

        $path_char = "/";

        if (strtoupper(substr(PHP_OS, 0, 3)) == "WIN") {
            $path_char = "\\";
        }

        $this->basePath = $basePath.$path_char;
    }

    /**
     * @return string
     */
    public function getPluginDirectory(): string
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
    public function scanDirectory(?string $pluginId = null): array
    {
        // scan plugin directory
        $directories = glob(
            $this->pluginDirectory.'/'.($pluginId ?: '*'),
            GLOB_ONLYDIR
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
     * 플러그인 디렉토리 하나에서 수집 가능한 정보를 조립한다.
     *
     * 숨김 디렉토리이거나 plugin.php 형식이 맞지 않으면 null을 반환한다.
     *
     * @return array{id: string, class: string, path: string, metaData: array<string, mixed>}|null
     */
    private function buildPluginInfo(string $directory): ?array
    {
        $id = basename($directory);

        // 플러그인 관리용 숨김 디렉토리는 스캔 결과에서 제외한다.
        if (strpos($id, '_') === 0) {
            return null;
        }

        $pluginFilePath = $directory.'/'.PluginFiles::ENTRY_FILE;

        if (!is_file($pluginFilePath) || !is_readable($pluginFilePath)) {
            return null;
        }

        try {
            // plugin.php에서 클래스 선언을 읽지 못하면 플러그인 후보로 보지 않는다.
            $className = $this->resolveClassName($pluginFilePath);
        } catch (\Exception $e) {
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

    /**
     * 주어진 파일에 포함된 클래스의 클래스명을 반환한다.
     *
     * @param string $file          반환할 파일의 경로
     * @param bool   $withNamespace true일 경우 네임스페이스까지 포함된 클래스명을 반환한다.
     *
     * @return string 클래스명
     * @throws InvaildPluginFileFormatException 파일에서 클래스 선언을 찾지 못한 경우
     */
    protected function resolveClassName(string $file, bool $withNamespace = true): string
    {
        $tokens = token_get_all(file_get_contents($file));

        $namespace = '';
        $class = '';

        // 네임스페이스와 클래스 선언을 각각 찾는 상태 기계로 token stream을 순회한다.
        $namespaceGuess = $withNamespace ? T_NAMESPACE : false;
        $classGuess = T_CLASS;

        foreach ($tokens as $token) {
            if (!is_string($token)) {
                list($id, $text) = $token;

                if ($namespaceGuess) {
                    // namespace 키워드 다음 토큰부터 실제 이름 조각을 수집한다.
                    if ($namespaceGuess == T_NAMESPACE && $id == T_NAMESPACE) {
                        $namespaceGuess = T_STRING;
                    }

                    if (
                        $namespaceGuess == T_STRING
                        && defined('T_NAME_QUALIFIED')
                        && $id == T_NAME_QUALIFIED
                    ) {
                        $namespace = $text;
                        $namespaceGuess = 0;
                    }

                    if (
                        $namespaceGuess == T_STRING
                        && defined('T_NAME_FULLY_QUALIFIED')
                        && $id == T_NAME_FULLY_QUALIFIED
                    ) {
                        $namespace = ltrim($text, '\\');
                        $namespaceGuess = 0;
                    }

                    if ($namespaceGuess == T_STRING && $id == T_STRING) {
                        $namespace .= $text;
                        $namespaceGuess = T_NS_SEPARATOR;
                    }

                    if ($namespaceGuess == T_NS_SEPARATOR && $id == T_NS_SEPARATOR) {
                        $namespaceGuess = T_STRING;
                        $namespace .= $text;
                    }

                    // namespace ended
                    if ($namespaceGuess == T_NS_SEPARATOR && $id == T_WHITESPACE) {
                        $namespaceGuess = 0;
                    }
                }

                if ($classGuess) {
                    // class 키워드 다음 첫 문자열 토큰을 클래스명으로 확정한다.
                    if ($classGuess == T_CLASS && $id == T_CLASS) {
                        $classGuess = T_STRING;
                    }

                    if ($classGuess == T_STRING && $id == T_STRING) {
                        $class .= $text;
                        // 클래스명은 한 번 찾으면 더 읽을 필요가 없다.
                        break;
                    }
                }
            }
        }

        if ($class === '') {
            // plugin.php에 class 선언이 없으면 유효한 플러그인 파일로 취급하지 않는다.
            throw new InvaildPluginFileFormatException([
                'path' => $file,
            ]);
        }

        return $withNamespace && $namespace !== ''
            ? $namespace.'\\'.$class
            : $class;
    }
}
