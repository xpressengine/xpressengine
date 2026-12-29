<?php

/**
 * Class FilesystemConfigStore
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Storage\Stores;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Psr\Log\LoggerInterface;
use Xpressengine\Storage\Consts\StorageMimeFilterType;

/**
 * Class FilesystemConfigStore
 *
 * Storage가 사용하는 filesystems 설정 접근을 한 경계로 모은다.
 *
 * - MIME filter, disk URL, 분산 저장 설정처럼 런타임 filesystems 설정을 읽는다.
 * - 설정 값을 사용하는 객체가 Laravel config key 구조를 직접 알지 않도록 캡슐화한다.
 * - 설정 변경이나 저장은 담당하지 않는다.
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class FilesystemConfigStore
{
    /**
     * Laravel config repository를 통해 filesystems 설정을 읽는다.
     */
    public function __construct(
        private ConfigRepository $configRepository,
        private ?LoggerInterface $logger = null,
    ) {
    }

    /**
     * 전체 filesystems 설정을 배열로 반환한다.
     *
     * @return array<string, mixed>
     */
    public function filesystems(): array
    {
        $filesystems = $this->configRepository->get('filesystems', []);

        return is_array($filesystems) ? $filesystems : [];
    }

    /**
     * 기본 storage disk 이름을 반환한다.
     */
    public function defaultDisk(): string
    {
        $defaultDisk = $this->filesystems()['default'] ?? '';

        return is_string($defaultDisk) ? $defaultDisk : '';
    }

    /**
     * 등록된 disk 설정 목록을 반환한다.
     *
     * @return array<string, array<string, mixed>>
     */
    public function disks(): array
    {
        $disks = $this->filesystems()['disks'] ?? [];

        return is_array($disks) ? $disks : [];
    }

    /**
     * 지정한 disk 설정을 반환한다.
     *
     * @return array<string, mixed>
     */
    public function disk(string $name): array
    {
        return $this->disks()[$name] ?? [];
    }

    public function isPublicPath(string $disk, string $path): bool
    {
        if ($disk === 'private') {
            return false;
        }

        $config = $this->disk($disk);

        if (isset($config['visibility'])) {
            return $config['visibility'] === 'public';
        }

        // The legacy local disk contains both storage/app/public and private data.
        return $disk === 'local' && ($config['driver'] ?? null) === 'local'
            && str_starts_with(ltrim($path, '/'), 'public/')
            && ! str_contains($path, '\\')
            && ! str_contains($path, '/.');
    }

    /**
     * 지정한 MIME filter map을 반환한다.
     *
     * @return array<string, mixed>
     */
    public function mimeMap(string $type): array
    {
        $mimes = $this->filesystems()['mimes'] ?? [];

        if ($type === 'blocked') {
            return $this->resolveUploadBlocklist(is_array($mimes) ? $mimes : []);
        }

        $map = $mimes[$type] ?? [];

        return is_array($map) ? $map : [];
    }

    /**
     * 기본 MIME filter 유형을 반환한다.
     */
    public function defaultMimeFilter(): string
    {
        $filter = $this->filesystems()['filter'] ?? 'none';

        return is_string($filter) ? $filter : 'none';
    }

    /**
     * 분산 저장 설정이 켜져 있는지 확인한다.
     */
    public function isDivisionEnabled(): bool
    {
        return ($this->filesystems()['division']['enable'] ?? false) === true;
    }

    /**
     * 분산 저장에 사용할 disk 목록을 반환한다.
     *
     * @return list<string>
     */
    public function divisionDisks(): array
    {
        $disks = $this->filesystems()['division']['disks'] ?? [];

        if (! is_array($disks)) {
            return [];
        }

        return array_values(array_filter($disks, 'is_string'));
    }

    /**
     * 기존 설정에는 기본 차단 목록을 적용하고, 사용자 규칙은 기본 규칙에 추가한다.
     * 빈 배열은 유효한 규칙이 없다는 뜻이므로 MimeFilter에서 모든 업로드를 거부한다.
     *
     * @return array<string, string|list<string>>
     */
    private function resolveUploadBlocklist(array $mimes): array
    {
        $defaults = StorageMimeFilterType::DEFAULT_BLOCKED;

        if (! array_key_exists('blocked', $mimes)
            && (is_array($mimes[StorageMimeFilterType::LISTED_CHECK] ?? null)
                || is_array($mimes[StorageMimeFilterType::ALLOWLIST] ?? null))) {
            return $defaults;
        }

        $configured = $mimes['blocked'] ?? null;

        if ($configured === $defaults) {
            return $defaults;
        }

        if (! is_array($configured) || $configured === []) {
            return $this->rejectInvalidBlocklist();
        }

        $blocklist = $defaults;

        foreach ($configured as $extension => $mimeTypes) {
            if (! $this->isValidExtensionPattern($extension)) {
                return $this->rejectInvalidBlocklist();
            }

            $mimeTypes = is_string($mimeTypes) ? [$mimeTypes] : $mimeTypes;

            if (! is_array($mimeTypes) || ! array_is_list($mimeTypes) || $mimeTypes === []) {
                return $this->rejectInvalidBlocklist();
            }

            $extension = strtolower($extension);
            $mergedTypes = (array) ($blocklist[$extension] ?? []);

            foreach ($mimeTypes as $mimeType) {
                if (! $this->isValidMimePattern($mimeType)) {
                    return $this->rejectInvalidBlocklist();
                }

                $mimeType = strtolower($mimeType);

                if (! in_array($mimeType, $mergedTypes, true)) {
                    $mergedTypes[] = $mimeType;
                }
            }
            $blocklist[$extension] = $mergedTypes;
        }

        return $blocklist;
    }

    private function isValidExtensionPattern(mixed $extension): bool
    {
        return $this->isValidBlockPattern($extension)
            && strpbrk($extension, './\\') === false;
    }

    private function isValidMimePattern(mixed $mimeType): bool
    {
        return $mimeType === '*' || (
            $this->isValidBlockPattern($mimeType)
            && substr_count($mimeType, '/') === 1
            && ! str_starts_with($mimeType, '/')
            && ! str_ends_with($mimeType, '/')
        );
    }

    private function isValidBlockPattern(mixed $pattern): bool
    {
        if (! is_string($pattern) || $pattern === '' || strpbrk($pattern, " \t\r\n\0;") !== false) {
            return false;
        }

        $wildcard = strpos($pattern, '*');

        return $wildcard === false || $wildcard === strlen($pattern) - 1;
    }

    private function rejectInvalidBlocklist(): array
    {
        $message = 'Invalid filesystems.mimes.blocked configuration; upload denied.';

        if ($this->logger !== null) {
            $this->logger->error($message);
        } else {
            error_log($message);
        }

        return [];
    }
}
